<?php

namespace App\Support;

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

abstract class ClashProfile extends AbstractProtocol
{
    public static function parseTemplate(string $template): ?array
    {
        try {
            $config = Yaml::parse($template);
        } catch (ParseException) {
            return null;
        }

        if (!is_array($config['proxy-groups'] ?? null) || !is_array($config['rules'] ?? null)
            || !array_is_list($config['proxy-groups']) || !array_is_list($config['rules'])
            || !is_array($config['proxies'] ?? [])) {
            return null;
        }
        foreach ($config['rules'] as $rule) {
            if (!is_string($rule)) {
                return null;
            }
        }
        foreach ($config['proxy-groups'] as $group) {
            if (!is_string($group['name'] ?? null) || !is_string($group['type'] ?? null)
                || !is_array($group['proxies'] ?? []) || !array_is_list($group['proxies'] ?? [])) {
                return null;
            }
            foreach ($group['proxies'] ?? [] as $member) {
                if (!is_string($member)) {
                    return null;
                }
            }
        }
        return $config;
    }

    protected function loadProfile(string $name, string $appName): array
    {
        $template = subscribe_template($name);
        $config = filled($template) ? self::parseTemplate($template) : null;
        $config ??= Yaml::parseFile(base_path(static::DEFAULT_TEMPLATE_FILE));

        // Substitute before adding user nodes and before YAML quoting.
        return $this->replaceAppName($config, $appName);
    }

    private function replaceAppName(array $values, string $appName): array
    {
        $result = [];
        foreach ($values as $key => $value) {
            if (is_string($key)) {
                $key = str_replace('$app_name', $appName, $key);
            }
            $result[$key] = match (true) {
                is_array($value) => $this->replaceAppName($value, $appName),
                is_string($value) => str_replace('$app_name', $appName, $value),
                default => $value,
            };
        }
        return $result;
    }

    protected function populateGroups(array $groups, array $nodeNames): array
    {
        foreach ($groups as &$group) {
            $external = !empty($group['use']) || !empty($group['include-all'])
                || !empty($group['include-all-proxies']) || !empty($group['include-all-providers']);
            $members = [];
            $matches = [];
            $filtered = false;
            foreach ($group['proxies'] ?? [] as $entry) {
                if ($this->isRegex($entry)) {
                    $filtered = true;
                    foreach ($nodeNames as $node) {
                        if (preg_match($entry, $node) === 1) {
                            $matches[] = $node;
                        }
                    }
                } else {
                    $members[] = $entry;
                }
            }
            if ($filtered) {
                $members = array_merge($members, $matches);
            } elseif (!$external) {
                $members = array_merge($members, $nodeNames);
            }
            if ($external && !$members && !isset($group['proxies'])) {
                continue;
            }
            // Keep references from other groups and rules valid when no nodes match.
            $group['proxies'] = $members || $external
                ? array_values(array_unique($members))
                : ['REJECT'];
        }
        return $groups;
    }
}
