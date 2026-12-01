<?php

namespace Tests\Unit;

use App\Exceptions\ApiException;
use App\Models\Order;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Plugin\Epay\Plugin;

class EpayPluginTest extends TestCase
{
    private const KEY = 'isolated-epay-test-secret';

    private Capsule $database;
    private ?ConnectionResolverInterface $previousResolver;
    private Plugin $plugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousResolver = Model::getConnectionResolver();
        $this->database = new Capsule();
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->database->bootEloquent();
        $this->database->getConnection()->getSchemaBuilder()->create('v2_order', function (Blueprint $table) {
            $table->increments('id');
            $table->string('trade_no')->unique();
            $table->integer('payment_id');
            $table->integer('total_amount');
            $table->integer('handling_amount')->nullable();
            $table->integer('status')->default(Order::STATUS_PENDING);
        });
        $this->database->getConnection()->table('v2_order')->insert([
            'trade_no' => 'EPAY-ORDER-1',
            'payment_id' => 7,
            'total_amount' => 10000,
            'handling_amount' => 250,
        ]);

        require_once dirname(__DIR__, 2) . '/plugins-core/Epay/Plugin.php';
        $this->plugin = new Plugin('epay');
        $this->plugin->setConfig($this->config());
    }

    protected function tearDown(): void
    {
        $this->database->getConnection()->disconnect();
        if ($this->previousResolver === null) {
            Model::unsetConnectionResolver();
        } else {
            Model::setConnectionResolver($this->previousResolver);
        }

        parent::tearDown();
    }

    public function test_accepts_matching_callback_including_handling_fee_and_retries(): void
    {
        $params = $this->sign($this->notification());
        $expected = ['trade_no' => 'EPAY-ORDER-1', 'callback_no' => 'GATEWAY-1'];

        $this->assertSame($expected, $this->plugin->notify($params));
        $this->assertSame($expected, $this->plugin->notify($params));
        $this->assertSame(Order::STATUS_PENDING, Order::first()->status);
    }

    public function test_rejects_signed_callback_before_payment_succeeds(): void
    {
        $params = $this->sign($this->notification(['trade_status' => 'WAIT_BUYER_PAY']));

        $this->assertFalse($this->plugin->notify($params));
    }

    public function test_rejects_signed_callback_with_wrong_amount(): void
    {
        $params = $this->sign($this->notification(['money' => '100.00']));

        $this->assertFalse($this->plugin->notify($params));
    }

    public function test_accepts_callback_with_empty_optional_parameter(): void
    {
        $params = $this->sign($this->notification(['param' => '']));

        $this->assertIsArray($this->plugin->notify($params));
    }

    public function test_accepts_null_optional_parameter_after_http_middleware(): void
    {
        $params = $this->sign($this->notification(['param' => '']));
        $params['param'] = null;

        $this->assertIsArray($this->plugin->notify($params));
    }

    public function test_preserves_backslashes_percent_sequences_and_zero_when_verifying(): void
    {
        $params = $this->sign($this->notification([
            'name' => 'VIP\\Plan + 50% & details=1',
            'param' => '0',
        ]));

        $this->assertIsArray($this->plugin->notify($params));
    }

    #[DataProvider('invalidNotificationFields')]
    public function test_rejects_signed_invalid_notification_fields(array $changes): void
    {
        $this->assertFalse($this->plugin->notify($this->sign($this->notification($changes))));
    }

    public static function invalidNotificationFields(): array
    {
        return [
            'wrong merchant' => [['pid' => '9999']],
            'missing merchant' => [['pid' => null]],
            'missing amount' => [['money' => null]],
            'zero amount' => [['money' => '0.00']],
            'negative amount' => [['money' => '-102.50']],
            'overpayment' => [['money' => '102.51']],
            'underpayment' => [['money' => '102.49']],
            'extra decimal places' => [['money' => '102.500']],
            'scientific notation' => [['money' => '1.025e2']],
            'integer overflow' => [['money' => '92233720368547758.08']],
            'unknown order' => [['out_trade_no' => 'UNKNOWN-ORDER']],
            'missing order' => [['out_trade_no' => '']],
            'missing gateway transaction' => [['trade_no' => '']],
            'missing success status' => [['trade_status' => null]],
            'unsupported signature algorithm' => [['sign_type' => 'RSA']],
        ];
    }

    public function test_requires_callback_to_match_order_payment_configuration(): void
    {
        $this->database->getConnection()->table('v2_order')->update(['payment_id' => 8]);

        $this->assertFalse($this->plugin->notify($this->sign($this->notification())));
    }

    public function test_accepts_money_without_unnecessary_decimal_places(): void
    {
        $this->database->getConnection()->table('v2_order')->update(['handling_amount' => null]);
        foreach (['100', '100.0', '100.00', '000100.00'] as $money) {
            $this->assertIsArray($this->plugin->notify($this->sign($this->notification(['money' => $money]))));
        }
    }

    public function test_accepts_legacy_notification_without_explicit_signature_type(): void
    {
        $params = $this->sign($this->notification());
        unset($params['sign_type']);

        $this->assertIsArray($this->plugin->notify($params));
    }

    public function test_rejects_tampered_notification(): void
    {
        $params = $this->sign($this->notification());
        $params['trade_no'] = 'TAMPERED-GATEWAY-TRANSACTION';

        $this->assertFalse($this->plugin->notify($params));
    }

    #[DataProvider('malformedNotifications')]
    public function test_rejects_malformed_notifications_without_throwing(mixed $params): void
    {
        $this->assertFalse($this->plugin->notify($params));
    }

    public static function malformedNotifications(): array
    {
        return [
            'null' => [null],
            'string' => ['not-an-array'],
            'boolean' => [false],
            'empty array' => [[]],
            'signature array' => [['sign' => ['invalid']]],
            'nested field' => [['sign' => str_repeat('a', 32), 'param' => ['invalid']]],
        ];
    }

    #[DataProvider('invalidConfigurations')]
    public function test_rejects_notifications_for_invalid_configuration(array $changes): void
    {
        $config = $this->config($changes);
        $this->plugin->setConfig($config);
        $secret = is_string($config['key']) ? $config['key'] : '';

        $this->assertFalse($this->plugin->notify($this->sign($this->notification(), $secret)));
    }

    public static function invalidConfigurations(): array
    {
        return [
            'empty key' => [['key' => '']],
            'whitespace key' => [['key' => '   ']],
            'null key' => [['key' => null]],
            'non-string key' => [['key' => 123]],
            'empty merchant' => [['pid' => '']],
            'missing payment identifier' => [['id' => null]],
        ];
    }

    public function test_submit_url_has_exact_decimal_amount_and_valid_signature(): void
    {
        $result = $this->plugin->pay($this->order());
        $this->assertSame(1, $result['type']);
        $this->assertSame('https://pay.example.test/submit.php', strtok($result['data'], '?'));
        parse_str(parse_url($result['data'], PHP_URL_QUERY), $params);
        $this->assertSame('102.50', $params['money']);
        $this->assertSame('https://panel.example.test/#/order/EPAY-ORDER-1', $params['return_url']);
        $this->assertSame($this->sign($params)['sign'], $params['sign']);
    }

    public function test_submit_url_formats_a_one_cent_order(): void
    {
        $result = $this->plugin->pay(array_replace($this->order(), ['total_amount' => 1]));
        parse_str(parse_url($result['data'], PHP_URL_QUERY), $params);

        $this->assertSame('0.01', $params['money']);
    }

    public function test_checkout_rejects_empty_signing_key(): void
    {
        $this->plugin->setConfig($this->config(['key' => '']));
        $this->expectException(ApiException::class);

        $this->plugin->pay($this->order());
    }

    private function config(array $changes = []): array
    {
        return array_replace([
            'id' => 7,
            'url' => 'https://pay.example.test/',
            'pid' => '1001',
            'key' => self::KEY,
            'type' => 'alipay',
        ], $changes);
    }

    private function notification(array $changes = []): array
    {
        return array_replace([
            'pid' => '1001',
            'trade_no' => 'GATEWAY-1',
            'out_trade_no' => 'EPAY-ORDER-1',
            'type' => 'alipay',
            'name' => 'VIP Plan',
            'money' => '102.50',
            'trade_status' => 'TRADE_SUCCESS',
        ], $changes);
    }

    private function order(): array
    {
        return [
            'trade_no' => 'EPAY-ORDER-1',
            'total_amount' => 10250,
            'notify_url' => 'https://panel.example.test/api/v1/guest/payment/notify/EPay/test-payment',
            'return_url' => 'https://panel.example.test/#/order/EPAY-ORDER-1',
        ];
    }

    private function sign(array $params, string $key = self::KEY): array
    {
        // Gateway-side V1 rule: sign raw non-empty values; preserve the received fields.
        $toSign = $params;
        unset($toSign['sign'], $toSign['sign_type']);
        $toSign = array_filter($toSign, static fn($value) => $value !== '' && $value !== null);
        ksort($toSign, SORT_STRING);
        $pairs = [];
        foreach ($toSign as $name => $value) {
            $pairs[] = $name . '=' . $value;
        }
        $params['sign'] = md5(implode('&', $pairs) . $key);
        $params['sign_type'] ??= 'MD5';

        return $params;
    }
}
