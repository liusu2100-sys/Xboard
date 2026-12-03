<?php

namespace Plugin\EpayV2;

use App\Contracts\PaymentInterface;
use App\Exceptions\ApiException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\Plugin\AbstractPlugin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Plugin\EpayV2\Library\EpayV2Client;

class Plugin extends AbstractPlugin implements PaymentInterface
{
    public const SUBMIT_CACHE_PREFIX = 'epay_v2:submit:';
    public const SUBMIT_TTL_SECONDS = 300;
    public const RECONCILE_LOCK_PREFIX = 'epay_v2:reconcile:';
    public const RECONCILE_LOCK_SECONDS = 10;
    public const MIN_NOTIFY_CLOCK_SKEW = 300;
    public const MAX_NOTIFY_CLOCK_SKEW = 604800;
    public function boot(): void
    {
        $this->filter('available_payment_methods', function ($methods) {
            if ($this->getConfig('enabled', true)) {
                $methods['EPayV2'] = [
                    'name' => $this->getConfig('display_name', '易支付 V2 (RSA)'),
                    'icon' => $this->getConfig('icon', '💳'),
                    'plugin_code' => $this->getPluginCode(),
                    'type' => 'plugin',
                ];
            }
            return $methods;
        });
    }

    public function form(): array
    {
        return [
            'url' => [
                'label' => '支付网关地址',
                'type' => 'string',
                'required' => true,
                'default' => 'https://50pay.xingaochengtai.com',
                'placeholder' => 'https://50pay.xingaochengtai.com',
                'description' => '填写支付平台根地址（含 https://，末尾无需加 /api/pay/submit）',
            ],
            'pid' => [
                'label' => '商户ID (PID)',
                'type' => 'string',
                'required' => true,
                'placeholder' => '例如：1001',
                'description' => '在支付平台商户后台获取的商户ID',
            ],
            'merchant_private_key' => [
                'label' => '商户私钥 (RSA Private Key)',
                'type' => 'text',
                'required' => true,
                'placeholder' => '粘贴商户私钥（支持单行 Base64 或完整 PEM 格式）',
                'description' => '在商户后台 -> 个人资料 -> API信息 生成的商户私钥，用于请求签名',
            ],
            'platform_public_key' => [
                'label' => '平台公钥 (RSA Public Key)',
                'type' => 'text',
                'required' => true,
                'placeholder' => '粘贴平台公钥（支持单行 Base64 或完整 PEM 格式）',
                'description' => '在商户后台 -> 个人资料 -> API信息 获取的平台公钥，用于回调与响应验签',
            ],
            'type' => [
                'label' => '支付方式 (type)',
                'type' => 'string',
                'placeholder' => 'alipay / wxpay / qqpay / usdt，留空跳转收银台',
                'description' => '指定渠道：alipay(支付宝)、wxpay(微信)、qqpay(QQ钱包)、usdt(USDT)；留空则跳转平台收银台',
            ],
            'pay_mode' => [
                'label' => '接口模式',
                'type' => 'select',
                'default' => 'submit',
                'placeholder' => '选择支付接口模式',
                'description' => '默认使用「页面跳转支付」（/api/pay/submit）；如需服务端 POST 统一下单可选择「统一下单跳转」',
                'select_options' => [
                    [
                        'value' => 'submit',
                        'label' => '页面跳转支付 (/api/pay/submit · 推荐)',
                    ],
                    [
                        'value' => 'create_jump',
                        'label' => '统一下单跳转 (/api/pay/create · POST跳转)',
                    ],
                    [
                        'value' => 'create_web',
                        'label' => '统一下单网页 (/api/pay/create · 支持二维码)',
                    ],
                ],
            ],
            'product_name' => [
                'label' => '自定义商品名称',
                'type' => 'string',
                'placeholder' => '留空默认使用 站点名称-订单号',
                'description' => '展示在支付页面的商品名称，超过 127 字节会自动截断',
            ],
            'channel_id' => [
                'label' => '自定义通道ID (可选)',
                'type' => 'string',
                'placeholder' => '未进件商户请留空',
                'description' => '对应进件商户列表的通道ID（正整数），普通商户请留空',
            ],
            'notify_max_skew' => [
                'label' => '异步通知时间容忍窗口 (秒)',
                'type' => 'string',
                'default' => '86400',
                'placeholder' => '默认 86400（范围 300~604800 秒）',
                'description' => '异步回调时间戳允许偏差秒数（300~604800，默认 86400），适当放宽可避免支付平台延迟重试或人工补发通知被拒（订单状态本身幂等防重放）',
            ],
        ];
    }

    public function pay($order): array
    {
        try {
            $client = $this->createClient();

            $tradeNo = trim((string) ($order['trade_no'] ?? ''));
            $totalAmount = (int) ($order['total_amount'] ?? 0);
            $notifyUrl = trim((string) ($order['notify_url'] ?? ''));
            $returnUrl = trim((string) ($order['return_url'] ?? ''));

            if ($tradeNo === '' || $totalAmount <= 0 || $notifyUrl === '' || $returnUrl === '') {
                throw new ApiException('订单参数无效');
            }

            if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $tradeNo)) {
                throw new ApiException('订单号格式无效');
            }

            // 防止将支付网关域名误填到后台「通知域名」中导致异步回调发回支付平台自身
            $gatewayHost = strtolower((string) (parse_url(EpayV2Client::normalizeGatewayUrl((string) $this->getConfig('url', '')), PHP_URL_HOST) ?? ''));
            $notifyHost = strtolower((string) (parse_url($notifyUrl, PHP_URL_HOST) ?? ''));
            if ($gatewayHost !== '' && $notifyHost === $gatewayHost) {
                throw new ApiException('「通知域名」配置错误：请留空或填写您自己的站点域名，不要填写支付平台地址');
            }

            $rawReturnUrl = $returnUrl;
            $notifyUrl = $this->normalizeCallbackUrl($notifyUrl);
            $returnUrl = $this->buildHashFreeReturnUrl($rawReturnUrl, $tradeNo);

            $productName = trim((string) $this->getConfig('product_name', ''));
            if ($productName === '') {
                $appName = trim((string) admin_setting('app_name', 'XBoard'));
                $productName = ($appName !== '' ? $appName . '-' : '') . $tradeNo;
            }
            $productName = mb_strcut($productName, 0, 127, 'UTF-8');

            $params = [
                'out_trade_no' => $tradeNo,
                'notify_url' => $notifyUrl,
                'return_url' => $returnUrl,
                'name' => $productName,
                'money' => number_format($totalAmount / 100, 2, '.', ''),
            ];

            $paymentType = trim((string) $this->getConfig('type', ''));
            if ($paymentType !== '') {
                if (!preg_match('/^[a-zA-Z0-9_-]{1,32}$/', $paymentType)) {
                    throw new ApiException('支付方式参数格式无效');
                }
                $params['type'] = $paymentType;
            }

            $channelId = trim((string) $this->getConfig('channel_id', ''));
            if ($channelId !== '') {
                if (!preg_match('/^[1-9]\d*$/', $channelId)) {
                    throw new ApiException('自定义通道ID必须为正整数');
                }
                $params['channel_id'] = $channelId;
            }

            $payMode = trim((string) $this->getConfig('pay_mode', 'submit'));
            if (!in_array($payMode, ['submit', 'create_jump', 'create_web'], true)) {
                $payMode = 'submit';
            }

            if ($payMode === 'submit') {
                // 使用服务端暂存 + 自动 POST 表单中转页提交至 /api/pay/submit，
                // 避免 ThinkPHP 路由系易支付 V2 网关在 GET 请求下因路由参数混入导致 RSA 签名校验失败
                $formData = $client->buildSubmitFormData($params);
                $formData['trade_no'] = $tradeNo;
                $submitToken = bin2hex(random_bytes(16));
                Cache::put(
                    self::SUBMIT_CACHE_PREFIX . $submitToken,
                    $formData,
                    now()->addSeconds(self::SUBMIT_TTL_SECONDS)
                );

                $origin = $this->resolveReturnOrigin($rawReturnUrl);
                if ($origin === null) {
                    throw new ApiException('请先在后台「系统配置 → 站点网址 (app_url)」配置公网访问地址，否则 App 无法打开支付中转链接');
                }
                $submitBridgeUrl = rtrim($origin, '/')
                    . '/api/v1/guest/payment/epay-v2/submit/' . $submitToken;

                return [
                    'type' => 1,
                    'data' => $submitBridgeUrl,
                ];
            }

            // 统一下单接口要求明确支付方式与用户 IP
            if (empty($params['type'])) {
                throw new ApiException('统一下单模式必须配置支付方式（如 alipay、wxpay、qqpay、usdt）');
            }

            $params['method'] = $payMode === 'create_web' ? 'web' : 'jump';
            $params['clientip'] = $this->resolveClientIp();
            if ($payMode === 'create_web') {
                $params['device'] = $this->detectDeviceType();
            }

            $response = $client->createOrder($params);
            $payType = strtolower(trim((string) ($response['pay_type'] ?? '')));
            $payInfo = isset($response['pay_info']) ? trim((string) $response['pay_info']) : '';

            if ($payInfo === '') {
                throw new ApiException('支付网关未返回有效支付参数');
            }

            if ($payType === 'qrcode') {
                if (preg_match('/[\x00-\x1F\x7F<>]/', $payInfo)) {
                    throw new ApiException('支付网关返回的二维码内容无效');
                }
                return [
                    'type' => 0,
                    'data' => $payInfo,
                ];
            }

            if ($payType === 'jump' || $payType === 'urlscheme') {
                if (!EpayV2Client::isSafeRedirectUrl($payInfo, $payType === 'urlscheme')) {
                    Log::warning('EPayV2 blocked unsafe redirect URL from gateway', [
                        'trade_no' => $tradeNo,
                        'pay_type' => $payType,
                    ]);
                    throw new ApiException('支付网关返回的跳转链接不安全');
                }
                return [
                    'type' => 1,
                    'data' => $payInfo,
                ];
            }

            // 拒绝直接透传原始 HTML（防范 XSS），提示管理员切换跳转模式
            $safePayType = preg_replace('/[^a-z0-9_-]/', '', $payType) ?: 'unknown';
            throw new ApiException('当前通道返回了不支持的支付形态（' . $safePayType . '），请在后台将接口模式切换为「页面跳转支付」或「统一下单跳转」');
        } catch (ApiException $e) {
            throw $e;
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            Log::warning('EPayV2 pay rejected or misconfigured', [
                'trade_no' => $order['trade_no'] ?? null,
                'message' => $e->getMessage(),
            ]);
            throw new ApiException($e->getMessage());
        } catch (\Throwable $e) {
            Log::error('EPayV2 pay unexpected error', [
                'trade_no' => $order['trade_no'] ?? null,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);
            throw new ApiException('发起支付失败，请稍后重试或检查支付配置');
        }
    }

    public function notify($params): array|bool
    {
        if (!is_array($params)) {
            return false;
        }

        // TODO(security): Payment webhook is server-to-server and authenticated via RSA-SHA256
        // signature + timestamp anti-replay window rather than session cookies/CSRF tokens.
        try {
            $client = $this->createClient();
        } catch (\Throwable $e) {
            Log::error('EPayV2 notify config error', ['message' => $e->getMessage()]);
            return false;
        }

        $notifySkew = $this->resolveNotifyMaxSkew();
        if (!$client->verify($params, $notifySkew)) {
            Log::warning('EPayV2 notify signature or timestamp verification failed', [
                'out_trade_no' => is_scalar($params['out_trade_no'] ?? null) ? (string) $params['out_trade_no'] : null,
                'trade_no' => is_scalar($params['trade_no'] ?? null) ? (string) $params['trade_no'] : null,
            ]);
            return false;
        }

        if (!is_scalar($params['trade_status'] ?? null) || (string) $params['trade_status'] !== 'TRADE_SUCCESS') {
            return false;
        }

        $configuredPid = trim((string) $this->getConfig('pid', ''));
        $incomingPid = is_scalar($params['pid'] ?? null) ? trim((string) $params['pid']) : '';
        if ($configuredPid === '' || $incomingPid === '' || !hash_equals($configuredPid, $incomingPid)) {
            Log::warning('EPayV2 notify pid mismatch', [
                'out_trade_no' => is_scalar($params['out_trade_no'] ?? null) ? (string) $params['out_trade_no'] : null,
            ]);
            return false;
        }

        $outTradeNo = is_scalar($params['out_trade_no'] ?? null) ? trim((string) $params['out_trade_no']) : '';
        $callbackNo = is_scalar($params['trade_no'] ?? null) ? trim((string) $params['trade_no']) : '';
        $moneyStr = is_scalar($params['money'] ?? null) ? trim((string) $params['money']) : '';

        if ($outTradeNo === '' || $callbackNo === '') {
            return false;
        }

        $paidCents = EpayV2Client::parseMoneyToCents($moneyStr);
        if ($paidCents === null || $paidCents <= 0) {
            Log::warning('EPayV2 notify invalid money format', [
                'out_trade_no' => $outTradeNo,
            ]);
            return false;
        }

        // 核验本地订单存在、归属当前支付方式且回调金额与应付总额（含手续费）严格一致
        $order = Order::where('trade_no', $outTradeNo)->first();
        if (!$order) {
            Log::warning('EPayV2 notify order not found', [
                'out_trade_no' => $outTradeNo,
            ]);
            return false;
        }

        $configuredPaymentId = (int) $this->getConfig('id', 0);
        if ($configuredPaymentId <= 0 || (int) $order->payment_id !== $configuredPaymentId) {
            Log::warning('EPayV2 notify payment_id mismatch', [
                'out_trade_no' => $outTradeNo,
                'configured_payment_id' => $configuredPaymentId,
                'order_payment_id' => $order->payment_id,
            ]);
            return false;
        }

        $expectedCents = (int) $order->total_amount + (int) ($order->handling_amount ?? 0);
        if ($paidCents !== $expectedCents) {
            Log::error('EPayV2 notify amount mismatch', [
                'out_trade_no' => $outTradeNo,
                'expected_cents' => $expectedCents,
                'paid_cents' => $paidCents,
            ]);
            return false;
        }

        return [
            'trade_no' => $outTradeNo,
            'callback_no' => $callbackNo,
        ];
    }

    /**
     * 校验 /api/pay/query 已验签的响应载荷是否与本地订单严格匹配，匹配则返回平台流水号
     */
    public static function verifyPaidQueryPayload(array $response, string $configuredPid, Order $order): ?string
    {
        if (!is_scalar($response['status'] ?? null) || trim((string) $response['status']) !== '1') {
            return null;
        }

        $configuredPid = trim($configuredPid);
        $incomingPid = is_scalar($response['pid'] ?? null) ? trim((string) $response['pid']) : '';
        if ($configuredPid === '' || $incomingPid === '' || !hash_equals($configuredPid, $incomingPid)) {
            return null;
        }

        $outTradeNo = is_scalar($response['out_trade_no'] ?? null) ? trim((string) $response['out_trade_no']) : '';
        if ($outTradeNo === '' || !hash_equals((string) $order->trade_no, $outTradeNo)) {
            return null;
        }

        $callbackNo = is_scalar($response['trade_no'] ?? null) ? trim((string) $response['trade_no']) : '';
        if ($callbackNo === '') {
            return null;
        }

        $moneyStr = is_scalar($response['money'] ?? null) ? trim((string) $response['money']) : '';
        $paidCents = EpayV2Client::parseMoneyToCents($moneyStr);
        $expectedCents = (int) $order->total_amount + (int) ($order->handling_amount ?? 0);
        if ($paidCents === null || $paidCents <= 0 || $paidCents !== $expectedCents) {
            return null;
        }

        return $callbackNo;
    }

    /**
     * 主动向支付网关核单补单（带短窗口防抖锁与 RSA 验签），用于同步回跳兜底或异常掉单恢复
     */
    public static function reconcilePendingOrder(Order $order, int $timeout = 5): bool
    {
        if ((int) $order->status !== Order::STATUS_PENDING || empty($order->payment_id)) {
            return false;
        }

        $lockKey = self::RECONCILE_LOCK_PREFIX . $order->trade_no;
        if (!Cache::add($lockKey, 1, now()->addSeconds(self::RECONCILE_LOCK_SECONDS))) {
            return false;
        }

        $payment = Payment::find($order->payment_id);
        if (!$payment || !$payment->enable || $payment->payment !== 'EPayV2') {
            return false;
        }

        $config = is_array($payment->config) ? $payment->config : json_decode((string) $payment->config, true);
        if (!is_array($config)) {
            return false;
        }

        try {
            $client = new EpayV2Client(
                (string) ($config['url'] ?? ''),
                (string) ($config['pid'] ?? ''),
                (string) ($config['merchant_private_key'] ?? ''),
                (string) ($config['platform_public_key'] ?? '')
            );
            $response = $client->queryOrder((string) $order->trade_no, false, $timeout);
        } catch (\Throwable $e) {
            Log::info('EPayV2 active reconcile query skipped or failed', [
                'trade_no' => $order->trade_no,
                'message' => $e->getMessage(),
            ]);
            return false;
        }

        $callbackNo = self::verifyPaidQueryPayload($response, (string) ($config['pid'] ?? ''), $order);
        if ($callbackNo === null) {
            return false;
        }

        $orderService = new OrderService($order);
        return (bool) $orderService->paid($callbackNo);
    }

    public function resolveNotifyMaxSkew(): int
    {
        $raw = $this->getConfig('notify_max_skew', EpayV2Client::DEFAULT_NOTIFY_MAX_CLOCK_SKEW);
        if (!is_scalar($raw) || trim((string) $raw) === '' || !is_numeric(trim((string) $raw))) {
            return EpayV2Client::DEFAULT_NOTIFY_MAX_CLOCK_SKEW;
        }

        $value = (int) trim((string) $raw);
        if ($value < self::MIN_NOTIFY_CLOCK_SKEW) {
            return self::MIN_NOTIFY_CLOCK_SKEW;
        }
        if ($value > self::MAX_NOTIFY_CLOCK_SKEW) {
            return self::MAX_NOTIFY_CLOCK_SKEW;
        }

        return $value;
    }

    private function createClient(): EpayV2Client
    {
        return new EpayV2Client(
            (string) $this->getConfig('url', ''),
            (string) $this->getConfig('pid', ''),
            (string) $this->getConfig('merchant_private_key', ''),
            (string) $this->getConfig('platform_public_key', '')
        );
    }

    private function resolveClientIp(): string
    {
        $ip = function_exists('request') ? (string) request()->ip() : '';
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return $ip;
        }
        return '127.0.0.1';
    }

    /**
     * 当未配置自定义通知域名且反代未传递 HTTPS/域名信息时，自动回退/升级为站点配置 app_url
     */
    private function normalizeCallbackUrl(string $notifyUrl): string
    {
        $customNotifyDomain = trim((string) $this->getConfig('notify_domain', ''));
        if ($customNotifyDomain !== '') {
            return $notifyUrl;
        }

        $parsed = parse_url($notifyUrl);
        $path = (string) ($parsed['path'] ?? '');
        if ($path === '') {
            return $notifyUrl;
        }

        $host = strtolower((string) ($parsed['host'] ?? ''));
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $appOrigin = $this->getValidatedAppOrigin();

        if ($appOrigin === null) {
            return $notifyUrl;
        }

        $appParsed = parse_url($appOrigin);
        $appHost = strtolower((string) ($appParsed['host'] ?? ''));
        $appScheme = strtolower((string) ($appParsed['scheme'] ?? ''));

        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || ($host === $appHost && $scheme === 'http' && $appScheme === 'https')) {
            return $appOrigin . $path;
        }

        return $notifyUrl;
    }

    /**
     * 构造不含 "#" 锚点的同步跳转地址，避免易支付/支付宝截断 "#" 或拼接参数破坏 SPA 路由
     */
    private function buildHashFreeReturnUrl(string $rawReturnUrl, string $tradeNo): string
    {
        $origin = $this->resolveReturnOrigin($rawReturnUrl);
        if ($origin === null) {
            return $rawReturnUrl;
        }

        return rtrim($origin, '/') . '/api/v1/guest/payment/epay-v2/return/' . $tradeNo;
    }

    private function resolveReturnOrigin(string $rawReturnUrl): ?string
    {
        $parsed = parse_url($rawReturnUrl);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = (string) ($parsed['host'] ?? '');
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';

        $origin = null;
        if (in_array($scheme, ['https', 'http'], true) && $host !== '' && !in_array(strtolower($host), ['localhost', '127.0.0.1'], true)) {
            $origin = "{$scheme}://{$host}{$port}";
        }

        $appOrigin = $this->getValidatedAppOrigin();
        if ($origin === null) {
            $origin = $appOrigin;
        } elseif ($appOrigin !== null) {
            $appParsed = parse_url($appOrigin);
            if (
                strtolower((string) ($appParsed['host'] ?? '')) === strtolower($host)
                && strtolower((string) ($appParsed['scheme'] ?? '')) === 'https'
                && $scheme === 'http'
            ) {
                $origin = $appOrigin;
            }
        }

        return $origin;
    }

    private function getValidatedAppOrigin(): ?string
    {
        if (!function_exists('admin_setting')) {
            return null;
        }

        $appUrl = rtrim(trim((string) admin_setting('app_url', '')), '/');
        if ($appUrl === '' || filter_var($appUrl, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parsed = parse_url($appUrl);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = (string) ($parsed['host'] ?? '');
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';

        if (!in_array($scheme, ['https', 'http'], true) || $host === '' || in_array(strtolower($host), ['localhost', '127.0.0.1'], true)) {
            return null;
        }

        return "{$scheme}://{$host}{$port}";
    }

    private function detectDeviceType(): string
    {
        if (function_exists('request')) {
            $platform = strtolower(trim((string) request()->header('X-Platform', '')));
            if ($platform === 'android' || $platform === 'ios') {
                return 'mobile';
            }
            if ($platform === 'windows' || $platform === 'macos' || $platform === 'linux') {
                return 'pc';
            }
        }

        $ua = function_exists('request') ? (string) request()->userAgent() : '';
        if (stripos($ua, 'MicroMessenger') !== false) {
            return 'wechat';
        }
        if (stripos($ua, 'AlipayClient') !== false) {
            return 'alipay';
        }
        if (stripos($ua, 'QQ/') !== false) {
            return 'qq';
        }
        if (preg_match('/Mobile|Android|iPhone|iPad|iPod/i', $ua)) {
            return 'mobile';
        }
        return 'pc';
    }
}
