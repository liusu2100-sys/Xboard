<?php

namespace Tests\Feature;

use App\Http\Controllers\V1\User\UserController;
use App\Models\User;
use App\Support\Setting;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubscriptionQrCodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->instance(Setting::class, new class extends Setting {
            public function __construct() {}

            public function get(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'subscribe_url' => 'http://localhost',
                    'app_name' => '订阅测试',
                    default => $default,
                };
            }
        });
    }

    #[DataProvider('subscriptionTargets')]
    public function test_qr_content_preserves_token_host_and_client_format(string $target): void
    {
        $data = $this->qr(['target' => $target]);
        $parts = parse_url($data['content']);
        parse_str($parts['query'] ?? '', $query);

        $this->assertSame('https', $parts['scheme']);
        $this->assertSame('panel.example.test', $parts['host']);
        $this->assertSame('/s/qr-test-token', $parts['path']);
        $this->assertSame($target === 'raw' ? null : $target, $query['flag'] ?? null);
        $this->assertSame($data['subscribe_url'], $data['content']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $data['image']);
        $svg = base64_decode(substr($data['image'], strlen('data:image/svg+xml;base64,')), true);
        $this->assertIsString($svg);
        $this->assertStringContainsString('<svg', $svg);
    }

    public static function subscriptionTargets(): array
    {
        return array_map(static fn($target) => [$target], [
            'raw', 'clash', 'meta', 'flclash', 'stash', 'surge', 'surfboard',
            'sing-box', 'hiddify', 'nekobox', 'v2rayng', 'loon', 'shadowrocket',
        ]);
    }

    public function test_shadowrocket_import_encodes_the_complete_subscription_url(): void
    {
        $data = $this->qr(['target' => 'shadowrocket', 'mode' => 'import']);
        $this->assertSame($data['import_url'], $data['content']);
        $this->assertStringStartsWith('shadowrocket://add/sub://', $data['content']);
        $encoded = explode('?', substr($data['content'], strlen('shadowrocket://add/sub://')), 2)[0];

        $this->assertSame($data['subscribe_url'], base64_decode(strtr($encoded, '-_', '+/'), true));
    }

    public function test_hiddify_import_keeps_the_subscription_url_and_name_separate(): void
    {
        $data = $this->qr(['target' => 'hiddify', 'mode' => 'import']);
        $this->assertStringStartsWith('hiddify://import/', $data['content']);
        [$encoded, $name] = explode('#', substr($data['content'], strlen('hiddify://import/')), 2);

        $this->assertSame($data['subscribe_url'], rawurldecode($encoded));
        $this->assertSame('订阅测试', rawurldecode($name));
    }

    public function test_cached_images_do_not_leak_another_users_subscription(): void
    {
        $first = $this->qr(['target' => 'flclash']);
        $second = $this->qr(['target' => 'flclash'], 'another-qr-test-token');

        $this->assertNotSame($first['content'], $second['content']);
        $this->assertNotSame($first['image'], $second['image']);
        $this->assertSame($first['image'], $this->qr(['target' => 'flclash'])['image']);
    }

    private function qr(array $params, string $token = 'qr-test-token'): array
    {
        $request = Request::create(
            'https://panel.example.test/api/v1/user/subscribe/qrcode',
            'GET',
            array_replace(['mode' => 'subscribe', 'size' => 420, 'use_current_host' => true], $params)
        );
        $request->setUserResolver(static fn() => new User(['token' => $token]));
        $response = app(UserController::class)->getSubscribeQrCode($request);
        $this->assertSame(200, $response->getStatusCode());

        return $response->getData(true)['data'];
    }
}
