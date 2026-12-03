<?php

namespace Tests\Unit;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\Attributes\DataProvider;
use Plugin\EpayV2\Controllers\BridgeController;
use Plugin\EpayV2\Library\EpayV2Client;
use Plugin\EpayV2\Plugin;
use Tests\TestCase;

class EpayV2PluginTest extends TestCase
{
    private static string $merchantPrivatePem = '';
    private static string $platformPrivatePem = '';
    private static string $platformPublicPem = '';

    private Plugin $plugin;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $merchantKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($merchantKey, self::$merchantPrivatePem);

        $platformKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($platformKey, self::$platformPrivatePem);
        $platformDetails = openssl_pkey_get_details($platformKey);
        self::$platformPublicPem = $platformDetails['key'];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('v2_order');
        Schema::create('v2_order', function (Blueprint $table) {
            $table->increments('id');
            $table->string('trade_no')->unique();
            $table->integer('payment_id')->nullable();
            $table->integer('total_amount');
            $table->integer('handling_amount')->nullable();
            $table->integer('status')->default(Order::STATUS_PENDING);
            $table->integer('created_at')->nullable();
            $table->integer('updated_at')->nullable();
        });

        Order::unguard();
        Order::create([
            'trade_no' => 'EPAYV2-ORDER-1',
            'payment_id' => 12,
            'total_amount' => 10000,
            'handling_amount' => 250,
            'status' => Order::STATUS_PENDING,
        ]);
        Order::reguard();

        $this->plugin = new Plugin('epay_v2');
        $this->plugin->setConfig($this->config());
    }

    public function test_accepts_valid_rsa_callback_with_handling_fee_and_proxy_space_in_sign(): void
    {
        $params = $this->signAsPlatform($this->notification([
            'param' => '0',
            'empty_optional' => '',
            'null_optional' => null,
        ]));

        $expected = ['trade_no' => 'EPAYV2-ORDER-1', 'callback_no' => 'PLAT-202612030001'];
        $this->assertSame($expected, $this->plugin->notify($params));

        // 模拟反代未编码 "+" 导致 base64 签名中出现空格
        if (str_contains($params['sign'], '+')) {
            $paramsWithSpaces = $params;
            $paramsWithSpaces['sign'] = str_replace('+', ' ', $params['sign']);
            $this->assertSame($expected, $this->plugin->notify($paramsWithSpaces));
        }
    }

    public function test_rejects_callback_when_order_belongs_to_different_payment_id(): void
    {
        Order::where('trade_no', 'EPAYV2-ORDER-1')->update(['payment_id' => 99]);

        $this->assertFalse($this->plugin->notify($this->signAsPlatform($this->notification())));
    }

    public function test_rejects_callback_when_plugin_payment_id_is_missing(): void
    {
        $this->plugin->setConfig($this->config(['id' => null]));

        $this->assertFalse($this->plugin->notify($this->signAsPlatform($this->notification())));
    }

    public function test_rejects_tampered_and_downgraded_callbacks(): void
    {
        $tampered = $this->signAsPlatform($this->notification());
        $tampered['money'] = '102.51';
        $this->assertFalse($this->plugin->notify($tampered));

        $downgraded = $this->signAsPlatform($this->notification());
        $downgraded['sign_type'] = 'MD5';
        $this->assertFalse($this->plugin->notify($downgraded));
    }

    #[DataProvider('invalidNotificationFields')]
    public function test_rejects_signed_invalid_notification_fields(array $changes): void
    {
        $params = $this->signAsPlatform($this->notification($changes));

        $this->assertFalse($this->plugin->notify($params));
    }

    public static function invalidNotificationFields(): array
    {
        return [
            'wrong pid' => [['pid' => '9999']],
            'pending status' => [['trade_status' => 'WAIT_BUYER_PAY']],
            'wrong amount under' => [['money' => '102.49']],
            'wrong amount over' => [['money' => '102.51']],
            'zero amount' => [['money' => '0.00']],
            'negative amount' => [['money' => '-102.50']],
            'extra decimals' => [['money' => '102.500']],
            'scientific notation' => [['money' => '1.025e2']],
            'integer overflow' => [['money' => '92233720368547758.08']],
            'unknown order' => [['out_trade_no' => 'UNKNOWN-ORDER']],
            'empty callback trade_no' => [['trade_no' => '']],
            'expired timestamp' => [['timestamp' => (string) (time() - 90000)]],
        ];
    }

    #[DataProvider('malformedNotifications')]
    public function test_rejects_malformed_notifications_without_warning_or_exception(mixed $params): void
    {
        $this->assertFalse($this->plugin->notify($params));
    }

    public static function malformedNotifications(): array
    {
        return [
            'null' => [null],
            'string' => ['invalid'],
            'bool' => [false],
            'empty' => [[]],
            'array sign' => [['sign' => ['bad'], 'timestamp' => (string) time()]],
            'array timestamp' => [['sign' => 'abc', 'timestamp' => ['1234567890']]],
            'array sign_type' => [['sign' => 'abc', 'timestamp' => (string) time(), 'sign_type' => ['RSA']]],
            'array pid' => [['sign' => 'abc', 'timestamp' => (string) time(), 'pid' => ['1001']]],
        ];
    }

    public function test_notify_max_skew_clamping(): void
    {
        $this->plugin->setConfig($this->config(['notify_max_skew' => '']));
        $this->assertSame(86400, $this->plugin->resolveNotifyMaxSkew());

        $this->plugin->setConfig($this->config(['notify_max_skew' => '60']));
        $this->assertSame(300, $this->plugin->resolveNotifyMaxSkew());

        $this->plugin->setConfig($this->config(['notify_max_skew' => '9999999']));
        $this->assertSame(604800, $this->plugin->resolveNotifyMaxSkew());

        $this->plugin->setConfig($this->config(['notify_max_skew' => '3600']));
        $this->assertSame(3600, $this->plugin->resolveNotifyMaxSkew());
    }

    public function test_parse_money_to_cents_handles_boundaries_and_overflow(): void
    {
        $this->assertSame(1, EpayV2Client::parseMoneyToCents('0.01'));
        $this->assertSame(10000, EpayV2Client::parseMoneyToCents('100'));
        $this->assertSame(10050, EpayV2Client::parseMoneyToCents('100.5'));
        $this->assertSame(10000, EpayV2Client::parseMoneyToCents('000100.00'));
        $this->assertSame(PHP_INT_MAX, EpayV2Client::parseMoneyToCents('92233720368547758.07'));
        $this->assertNull(EpayV2Client::parseMoneyToCents('92233720368547758.08'));
        $this->assertNull(EpayV2Client::parseMoneyToCents('999999999999999999999.00'));
        $this->assertNull(EpayV2Client::parseMoneyToCents('-1.00'));
        $this->assertNull(EpayV2Client::parseMoneyToCents('1.234'));
    }

    public function test_extract_origin_and_safe_redirect_url(): void
    {
        $this->assertSame('https://pay.example.test', EpayV2Client::extractOrigin('https://pay.example.test/api/pay/submit'));
        $this->assertSame('https://pay.example.test:8443', EpayV2Client::extractOrigin('https://pay.example.test:8443/api/pay/submit'));
        $this->assertNull(EpayV2Client::extractOrigin('javascript:alert(1)'));
        $this->assertNull(EpayV2Client::extractOrigin('alipays://platformapi/startapp'));

        $this->assertFalse(EpayV2Client::isSafeRedirectUrl('javascript:alert(1)', true));
        $this->assertFalse(EpayV2Client::isSafeRedirectUrl('alipays://platformapi/startapp', false));
        $this->assertTrue(EpayV2Client::isSafeRedirectUrl('alipays://platformapi/startapp', true));
        $this->assertTrue(EpayV2Client::isSafeRedirectUrl('weixin://wxpay/bizpayurl?pr=abc', true));
    }

    public function test_verify_paid_query_payload(): void
    {
        $order = Order::where('trade_no', 'EPAYV2-ORDER-1')->firstOrFail();

        $paid = [
            'status' => '1',
            'pid' => '1228',
            'out_trade_no' => 'EPAYV2-ORDER-1',
            'trade_no' => 'PLAT-QUERY-999',
            'money' => '102.50',
        ];
        $this->assertSame('PLAT-QUERY-999', Plugin::verifyPaidQueryPayload($paid, '1228', $order));

        $unpaid = array_replace($paid, ['status' => '0']);
        $this->assertNull(Plugin::verifyPaidQueryPayload($unpaid, '1228', $order));

        $wrongMoney = array_replace($paid, ['money' => '100.00']);
        $this->assertNull(Plugin::verifyPaidQueryPayload($wrongMoney, '1228', $order));

        $wrongPid = array_replace($paid, ['pid' => '9999']);
        $this->assertNull(Plugin::verifyPaidQueryPayload($wrongPid, '1228', $order));
    }

    public function test_bridge_controller_submit_pins_csp_origin_and_blocks_non_pending_orders(): void
    {
        $controller = new BridgeController();

        // 无效/过期 token 返回 410 且 form-action 'none'
        $expired = $controller->submit(str_repeat('a', 32));
        $this->assertSame(410, $expired->getStatusCode());
        $this->assertStringContainsString("form-action 'none'", (string) $expired->headers->get('Content-Security-Policy'));

        // 待支付订单返回 200 且精确锁定网关 Origin 并严格转义字段
        $token = str_repeat('b', 32);
        Cache::put(Plugin::SUBMIT_CACHE_PREFIX . $token, [
            'trade_no' => 'EPAYV2-ORDER-1',
            'action' => 'https://50pay.example.test/api/pay/submit',
            'params' => [
                'out_trade_no' => 'EPAYV2-ORDER-1',
                'name' => 'Plan<"xss">',
                'money' => '102.50',
            ],
        ], now()->addMinutes(5));

        $resp = $controller->submit($token);
        $this->assertSame(200, $resp->getStatusCode());
        $csp = (string) $resp->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('form-action https://50pay.example.test;', $csp);
        $this->assertStringNotContainsString('form-action https: http:', $csp);
        $this->assertStringContainsString('Plan&lt;&quot;xss&quot;&gt;', (string) $resp->getContent());

        // 订单已支付后再次访问中转链接直接 302 回订单详情页，防止重复拉起支付
        Order::where('trade_no', 'EPAYV2-ORDER-1')->update(['status' => Order::STATUS_COMPLETED]);
        $alreadyPaid = $controller->submit($token);
        $this->assertSame(302, $alreadyPaid->getStatusCode());
        $this->assertSame('/#/order/EPAYV2-ORDER-1?trade_status=TRADE_SUCCESS', $alreadyPaid->headers->get('Location'));
    }

    public function test_bridge_controller_return_page_and_qrcode(): void
    {
        $controller = new BridgeController();

        // 无效订单号安全回退至订单列表
        $invalid = $controller->returnPage(Request::create('/return', 'GET'), '../evil');
        $this->assertSame(302, $invalid->getStatusCode());
        $this->assertSame('/#/order', $invalid->headers->get('Location'));

        // 已完成订单自动附带 trade_status=TRADE_SUCCESS
        Order::where('trade_no', 'EPAYV2-ORDER-1')->update(['status' => Order::STATUS_COMPLETED]);
        $completed = $controller->returnPage(Request::create('/return', 'GET'), 'EPAYV2-ORDER-1');
        $this->assertSame(302, $completed->getStatusCode());
        $this->assertSame('/#/order/EPAYV2-ORDER-1?trade_status=TRADE_SUCCESS', $completed->headers->get('Location'));

        // 二维码生成接口校验合法与非法输入
        $badQr = $controller->qrcode(Request::create('/qrcode', 'POST', ['text' => '<script>alert(1)</script>']));
        $this->assertSame(422, $badQr->getStatusCode());

        $goodQr = $controller->qrcode(Request::create('/qrcode', 'POST', [
            'text' => 'https://qr.alipay.com/bax123456',
            'size' => 260,
        ]));
        $this->assertSame(200, $goodQr->getStatusCode());
        $payload = $goodQr->getData(true);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', (string) ($payload['data']['image'] ?? ''));
    }

    private function config(array $changes = []): array
    {
        return array_replace([
            'id' => 12,
            'url' => 'https://50pay.example.test',
            'pid' => '1228',
            'merchant_private_key' => self::$merchantPrivatePem,
            'platform_public_key' => self::$platformPublicPem,
            'type' => 'alipay',
            'pay_mode' => 'submit',
            'notify_max_skew' => '86400',
        ], $changes);
    }

    private function notification(array $changes = []): array
    {
        return array_replace([
            'pid' => '1228',
            'trade_no' => 'PLAT-202612030001',
            'out_trade_no' => 'EPAYV2-ORDER-1',
            'type' => 'alipay',
            'name' => 'TestPlan-EPAYV2-ORDER-1',
            'money' => '102.50',
            'trade_status' => 'TRADE_SUCCESS',
            'timestamp' => (string) time(),
        ], $changes);
    }

    private function signAsPlatform(array $params): array
    {
        $client = new EpayV2Client(
            'https://50pay.example.test',
            '1228',
            self::$platformPrivatePem,
            self::$platformPublicPem
        );
        unset($params['sign'], $params['sign_type']);
        $params['sign'] = $client->sign($params);
        $params['sign_type'] = 'RSA';

        return $params;
    }
}
