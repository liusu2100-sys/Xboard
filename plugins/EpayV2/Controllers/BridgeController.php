<?php

namespace Plugin\EpayV2\Controllers;

use App\Models\Order;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Plugin\EpayV2\Library\EpayV2Client;
use Plugin\EpayV2\Plugin as EpayV2Plugin;

/**
 * EPay V2 支付中转控制器（替代 routes/api.php 匿名闭包，兼容 php artisan route:cache）。
 */
class BridgeController extends Controller
{
    /**
     * 自动 POST 表单提交中转页：将签名参数以标准 POST 表单提交到易支付 V2 /api/pay/submit，
     * 避免 ThinkPHP 路由系网关在 GET 请求下因路由参数混入导致 RSA 签名校验失败，同时隐藏 URL 中的签名串。
     */
    public function submit(string $token): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $expiredHeaders = $this->buildSecurityHeaders($nonce, "'none'");

        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return $this->expiredResponse($nonce, $expiredHeaders);
        }

        $payload = Cache::get(EpayV2Plugin::SUBMIT_CACHE_PREFIX . $token);
        if (!is_array($payload) || empty($payload['action']) || !is_array($payload['params'] ?? null)) {
            return $this->expiredResponse($nonce, $expiredHeaders);
        }

        // 若订单已支付或已取消，阻止重复向网关提交表单并直接回跳订单详情页
        $tradeNo = is_scalar($payload['trade_no'] ?? null)
            ? trim((string) $payload['trade_no'])
            : (is_scalar($payload['params']['out_trade_no'] ?? null) ? trim((string) $payload['params']['out_trade_no']) : '');
        if ($tradeNo !== '' && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $tradeNo)) {
            try {
                $orderStatus = Order::where('trade_no', $tradeNo)->value('status');
                if ($orderStatus !== null && (int) $orderStatus !== Order::STATUS_PENDING) {
                    $suffix = in_array((int) $orderStatus, [Order::STATUS_PROCESSING, Order::STATUS_COMPLETED], true)
                        ? '?trade_status=TRADE_SUCCESS'
                        : '';
                    return response('', 302, [
                        'Location' => '/#/order/' . $tradeNo . $suffix,
                        'Cache-Control' => 'no-store',
                        'X-Content-Type-Options' => 'nosniff',
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('EPayV2 submit order status check skipped', [
                    'trade_no' => $tradeNo,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $action = (string) $payload['action'];
        $gatewayOrigin = EpayV2Client::extractOrigin($action);
        if ($gatewayOrigin === null) {
            return $this->expiredResponse($nonce, $expiredHeaders);
        }

        $escape = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $inputsHtml = '';
        foreach ($payload['params'] as $key => $value) {
            if (!is_string($key) || $key === '' || (!is_scalar($value) && $value !== null)) {
                continue;
            }
            $strVal = (string) $value;
            if ($strVal === '') {
                continue;
            }
            $inputsHtml .= '<input type="hidden" name="' . $escape($key) . '" value="' . $escape($strVal) . '">';
        }

        if ($inputsHtml === '') {
            return $this->expiredResponse($nonce, $expiredHeaders);
        }

        $submitHeaders = $this->buildSecurityHeaders($nonce, $gatewayOrigin);

        $html = '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>正在跳转至支付平台...</title>'
            . '<style nonce="' . $nonce . '">body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f4f7fa;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC",sans-serif;color:#0f172a}.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:30px 32px;max-width:400px;width:90%;text-align:center;box-shadow:0 8px 24px rgba(15,23,42,.06)}.spinner{width:32px;height:32px;margin:0 auto 14px;border:3px solid #e2e8f0;border-top-color:#14b8a6;border-radius:50%;animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}h1{font-size:17px;margin:0 0 8px}p{font-size:13px;color:#64748b;margin:0 0 18px}button{padding:10px 22px;background:#14b8a6;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer}</style>'
            . '</head><body><div class="card"><div class="spinner"></div><h1>正在安全跳转至支付平台...</h1><p>请稍候，如页面未自动跳转请点击下方按钮</p>'
            . '<form id="epay-v2-submit-form" method="post" action="' . $escape($action) . '">'
            . $inputsHtml
            . '<button type="submit">立即前往支付</button></form></div>'
            . '<script nonce="' . $nonce . '">document.getElementById("epay-v2-submit-form").submit();</script>'
            . '</body></html>';

        return response($html, 200, $submitHeaders);
    }

    /**
     * 无 # 锚点的同步跳转中转路由：兼容易支付/支付宝/微信等对 return_url 中 "#" 截断或拼接查询串导致无法回跳原站的问题，
     * 并在订单仍为待支付时触发短窗口防抖的 RSA 验签主动查单兜底。
     */
    public function returnPage(Request $request, string $tradeNo): Response
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $tradeNo)) {
            return response('', 302, [
                'Location' => '/#/order',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // 保留必要的 trade_status 查询标识，便于前端/App 识别同步回跳成功信号；同源相对路径杜绝开放重定向
        $status = strtoupper(trim((string) $request->query('trade_status', '')));
        if (!in_array($status, ['TRADE_SUCCESS', 'TRADE_FINISHED'], true)) {
            $status = '';
        }

        try {
            $order = Order::where('trade_no', $tradeNo)->first();
            if ($order) {
                $currentStatus = (int) $order->status;
                if ($currentStatus === Order::STATUS_PENDING) {
                    if (EpayV2Plugin::reconcilePendingOrder($order, 5)) {
                        $status = 'TRADE_SUCCESS';
                    }
                } elseif (in_array($currentStatus, [Order::STATUS_PROCESSING, Order::STATUS_COMPLETED], true)) {
                    $status = 'TRADE_SUCCESS';
                }
            }
        } catch (\Throwable $e) {
            Log::warning('EPayV2 returnPage reconcile skipped', [
                'trade_no' => $tradeNo,
                'message' => $e->getMessage(),
            ]);
        }

        $suffix = $status !== '' ? '?trade_status=' . $status : '';

        return response('', 302, [
            'Location' => '/#/order/' . $tradeNo . $suffix,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * 为已登录用户的统一下单二维码模式（type=0）生成本地 SVG Data URI 二维码，避免调用第三方外部二维码接口。
     */
    public function qrcode(Request $request): JsonResponse
    {
        $rawText = $request->input('text', '');
        if (!is_string($rawText)) {
            return response()->json(['message' => '二维码内容无效'], 422);
        }

        $text = trim($rawText);
        if ($text === '' || strlen($text) > 1024 || preg_match('/[\x00-\x1F\x7F<>]/', $text)) {
            return response()->json(['message' => '二维码内容格式不受支持'], 422);
        }

        $sizeInput = $request->input('size', 280);
        $size = is_numeric($sizeInput) ? (int) $sizeInput : 280;
        $size = max(160, min($size, 480));

        if (!class_exists(Writer::class)) {
            return response()->json(['message' => '服务端二维码组件不可用'], 503);
        }

        $cacheKey = 'epay_v2:qr:' . sha1($text . '|' . $size);
        $image = Cache::remember($cacheKey, now()->addMinutes(10), static function () use ($text, $size): string {
            $renderer = new ImageRenderer(
                new RendererStyle($size, 4),
                new SvgImageBackEnd()
            );
            $svg = (new Writer($renderer))->writeString(
                $text,
                'UTF-8',
                ErrorCorrectionLevel::L()
            );

            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        });

        return response()->json([
            'data' => [
                'image' => $image,
            ],
        ], 200, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function buildSecurityHeaders(string $nonce, string $formAction): array
    {
        return [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; style-src 'nonce-{$nonce}'; script-src 'nonce-{$nonce}'; form-action {$formAction}; frame-ancestors 'none'; base-uri 'none'",
        ];
    }

    private function expiredResponse(string $nonce, array $baseHeaders): Response
    {
        $html = '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>支付链接已过期</title>'
            . '<style nonce="' . $nonce . '">body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f4f7fa;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC",sans-serif;color:#0f172a}.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 32px;max-width:400px;width:90%;text-align:center;box-shadow:0 8px 24px rgba(15,23,42,.06)}h1{font-size:18px;margin:0 0 10px}p{font-size:14px;color:#64748b;margin:0 0 20px;line-height:1.6}a{display:inline-block;padding:10px 22px;background:#14b8a6;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600}</style>'
            . '</head><body><div class="card"><h1>支付链接已过期</h1><p>当前支付会话已超时或失效，请返回订单页面重新发起支付。</p><a href="/#/order">返回我的订单</a></div></body></html>';

        return response($html, 410, $baseHeaders);
    }
}

