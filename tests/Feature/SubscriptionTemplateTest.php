<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\ConfigSave;
use App\Models\SubscribeTemplate;
use App\Protocols\Clash;
use App\Protocols\ClashMeta;
use App\Protocols\SingBox;
use App\Protocols\Stash;
use App\Protocols\Surfboard;
use App\Protocols\Surge;
use App\Support\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class SubscriptionTemplateTest extends TestCase
{
    public const SITE = "测试: O'Brien #1";
    private const USER = ['token' => 'test', 'uuid' => 'test', 'u' => 0, 'd' => 0, 'transfer_enable' => 1, 'expired_at' => null];

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.stores.redis' => ['driver' => 'array']]);
        Cache::forgetDriver('redis');
        Schema::create('v2_subscribe_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('content')->nullable();
            $table->timestamps();
        });
        app()->instance('request', Request::create('https://panel.example.test:8443/s/test'));
        app()->instance(Setting::class, new class extends Setting {
            public function __construct() {}
            public function get(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'app_name' => SubscriptionTemplateTest::SITE,
                    'app_url' => 'https://panel.example.test',
                    default => $default,
                };
            }
        });
    }

    public static function yamlFormats(): array
    {
        return [['clash', Clash::class], ['clashmeta', ClashMeta::class], ['stash', Stash::class]];
    }

    #[DataProvider('yamlFormats')]
    public function test_empty_and_broken_templates_keep_default_group_references(string $name, string $class): void
    {
        foreach ([null, 'proxy-groups: [', "proxy-groups: [broken]\nrules: []"] as $template) {
            SubscribeTemplate::setContent($name, $template);
            $profile = Yaml::parse((new $class(self::USER, []))->handle()->getContent());
            $groups = array_column($profile['proxy-groups'], 'proxies', 'name');
            $this->assertContains('自动选择', $groups[self::SITE]);
            $this->assertSame(['REJECT'], $groups['自动选择']);
            $this->assertSame(['REJECT'], $groups['故障转移']);
            $this->assertContains('DOMAIN,panel.example.test,DIRECT', $profile['rules']);
        }
    }

    #[DataProvider('yamlFormats')]
    public function test_filters_and_provider_groups_keep_their_own_members(string $name, string $class): void
    {
        $template = [
            'proxy-providers' => ['remote' => ['type' => 'file', 'path' => './remote.yaml']],
            'proxy-groups' => [
                ['name' => '$app_name', 'type' => 'select', 'proxies' => ['/HK/', '/Hong|HK/', 'DIRECT']],
                ['name' => 'provider', 'type' => 'select', 'use' => ['remote']],
                ['name' => 'empty', 'type' => 'select', 'proxies' => ['/JP/']],
            ],
            'rules' => ['MATCH,$app_name'],
        ];
        SubscribeTemplate::setContent($name, Yaml::dump($template, 6));
        $node = ['name' => 'HK-$app_name', 'type' => 'trojan', 'host' => 'node.example.test', 'port' => 443,
            'password' => '$app_name', 'protocol_settings' => ['network' => 'tcp']];
        $profile = Yaml::parse((new $class(self::USER, [$node]))->handle()->getContent());
        $groups = array_column($profile['proxy-groups'], null, 'name');
        $this->assertSame(['DIRECT', 'HK-$app_name'], $groups[self::SITE]['proxies']);
        $this->assertSame(['remote'], $groups['provider']['use']);
        $this->assertArrayNotHasKey('proxies', $groups['provider']);
        $this->assertSame(['REJECT'], $groups['empty']['proxies']);
        $this->assertSame('$app_name', $profile['proxies'][0]['password']);
        $this->assertContains('MATCH,' . self::SITE, $profile['rules']);
    }

    public function test_singbox_populates_omitted_member_list_and_skips_self_fallback(): void
    {
        SubscribeTemplate::setContent('singbox', json_encode([
            'outbounds' => [
                ['type' => 'direct', 'tag' => 'direct'],
                ['type' => 'selector', 'tag' => 'manual', 'include' => 'no-match', 'fallback' => ['manual', 'direct']],
            ],
            'route' => ['rules' => []],
        ]));
        $profile = json_decode((new SingBox(self::USER, []))->handle()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['direct'], $profile['outbounds'][1]['outbounds']);
    }

    public function test_singbox_migrates_legacy_dns_responses_for_modern_cores_only(): void
    {
        $template = [
            'dns' => [
                'servers' => [
                    ['tag' => 'local', 'address' => '1.1.1.1'],
                    ['tag' => 'empty', 'address' => 'rcode://success'],
                    ['tag' => 'missing', 'address' => 'rcode://name_error'],
                ],
                'rules' => [['domain' => ['ad.example'], 'server' => 'missing', 'disable_cache' => true]],
                'final' => 'empty',
            ],
            'outbounds' => [['type' => 'direct', 'tag' => 'direct']],
            'route' => ['rules' => []],
        ];
        SubscribeTemplate::setContent('singbox', json_encode($template));
        $modern = json_decode((new SingBox(self::USER, [], 'sing-box', '1.14.7'))->handle()->getContent(), true);
        $this->assertSame(['local'], array_column($modern['dns']['servers'], 'tag'));
        $this->assertSame([
            ['domain' => ['ad.example'], 'rcode' => 'NXDOMAIN', 'action' => 'predefined'],
            ['action' => 'predefined', 'rcode' => 'NOERROR'],
        ], $modern['dns']['rules']);
        $this->assertArrayNotHasKey('final', $modern['dns']);
        $legacy = json_decode((new SingBox(self::USER, [], 'sing-box', '1.10.0'))->handle()->getContent(), true);
        $this->assertSame($template['dns'], $legacy['dns']);
    }

    public function test_singbox_explains_unusable_group_instead_of_sending_an_invalid_profile(): void
    {
        $response = (new SingBox(self::USER, []))->handle();
        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringContainsString('没有可用节点', $response->getContent());
    }

    public function test_mihomo_preserves_explicit_fingerprints_and_migrates_the_global_default(): void
    {
        SubscribeTemplate::setContent('clashmeta', Yaml::dump([
            'global-client-fingerprint' => 'firefox',
            'proxies' => [
                ['type' => 'trojan', 'name' => 'one'],
                ['type' => 'vless', 'name' => 'two', 'client-fingerprint' => 'safari'],
            ],
            'proxy-groups' => [],
            'rules' => ['MATCH,DIRECT'],
        ], 5));
        $profile = Yaml::parse((new ClashMeta(self::USER, []))->handle()->getContent());
        $this->assertSame(['firefox', 'safari'], array_column($profile['proxies'], 'client-fingerprint'));
        $this->assertArrayNotHasKey('global-client-fingerprint', $profile);
    }

    public function test_conf_templates_fall_back_and_preserve_literals_in_inserted_values(): void
    {
        foreach (['surge' => Surge::class, 'surfboard' => Surfboard::class] as $name => $class) {
            $node = ['name' => 'HK-$subscribe_info', 'type' => 'trojan', 'host' => 'node.example.test',
                'port' => 443, 'password' => '$proxy_group', 'protocol_settings' => []];
            $body = (new $class(self::USER, [$node]))->handle()->getContent();
            $this->assertStringContainsString('[Proxy Group]', $body);
            $this->assertStringContainsString('HK-$subscribe_info', $body);
            $this->assertStringContainsString('$proxy_group', $body);
            if ($name === 'surge') {
                $this->assertStringNotContainsString('external-controller-access', $body);
                $this->assertStringContainsString('https://panel.example.test:8443/', $body);
                $this->assertStringContainsString('DOMAIN,panel.example.test,DIRECT', $body);
            }
        }
    }

    public function test_factory_update_preserves_custom_content_and_can_be_retried(): void
    {
        $factory = file_get_contents(resource_path('rules/default.surfboard.conf'));
        $marker = "DOMAIN-SUFFIX,edgecastcdn.net,Proxy";
        $legacy = str_replace($marker, $marker . "\nDOMAIN-SUFFIX,edgekey.net,Proxy", $factory);
        SubscribeTemplate::setContent('surfboard', $legacy);
        SubscribeTemplate::setContent('surge', "# Custom profile\n" . $legacy);
        $migration = require database_path('migrations/2026_12_02_000001_refresh_factory_subscription_templates.php');
        $migration->up();
        $migration->up();
        $this->assertSame($factory, SubscribeTemplate::getContent('surfboard'));
        $this->assertSame("# Custom profile\n" . $legacy, SubscribeTemplate::getContent('surge'));
    }

    public function test_admin_rejects_malformed_structured_templates_before_save(): void
    {
        $request = ConfigSave::create('/config/save', 'POST', [
            'subscribe_template_stash' => 'rules: [',
            'subscribe_template_singbox' => '{"outbounds":["broken"],"route":{"rules":[]}}',
            'subscribe_template_surge' => ['broken'],
            'subscribe_template_clash' => null,
        ]);
        $request->setContainer(app())->setRedirector(app('redirect'));
        try {
            $request->validateResolved();
            $this->fail('Expected invalid templates to be rejected');
        } catch (ValidationException $e) {
            $this->assertEqualsCanonicalizing(['subscribe_template_stash', 'subscribe_template_surge', 'subscribe_template_singbox'], array_keys($e->errors()));
        }
    }
}
