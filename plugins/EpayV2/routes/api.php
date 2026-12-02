<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Plugin\EpayV2\Library\EpayV2Client;
use Plugin\EpayV2\Plugin as EpayV2Plugin;

// 自动 POST 表单提交中转路由：将签名参数以标准 POST 表单提交到易支付 V2 /api/pay/submit，
// 避免部分 ThinkPHP 网关在 GET 请求下因路由参数混入导致 RSA 签名校验失败，同时隐藏 URL 中的签名串
if (!Route::has('epay_v2.submit')) {
    Route::get('/api/v1/guest/payment/epay-v2/submit/{token}', function (string $token) {
        $nonce = base64_encode(random_bytes(16));
        $baseHeaders = [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; style-src 'nonce-{$nonce}'; script-src 'nonce-{$nonce}'; form-action https: http:; frame-ancestors 'none'; base-uri 'none'",
        ];

        $expiredResponse = static function () use ($nonce, $baseHeaders) {
            $html = '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
                . '<meta name="viewport" content="width=device-width,initial-scale=1">'
                . '<title>支付链接已过期</title>'
                . '<style nonce="' . $nonce . '">body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f4f7fa;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC",sans-serif;color:#0f172a}.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 32px;max-width:400px;width:90%;text-align:center;box-shadow:0 8px 24px rgba(15,23,42,.06)}h1{font-size:18px;margin:0 0 10px}p{font-size:14px;color:#64748b;margin:0 0 20px;line-height:1.6}a{display:inline-block;padding:10px 22px;background:#14b8a6;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600}</style>'
                . '</head><body><div class="card"><h1>支付链接已过期</h1><p>当前支付会话已超时或失效，请返回订单页面重新发起支付。</p><a href="/#/order">返回我的订单</a></div></body></html>';

            return response($html, 410, $baseHeaders);
        };

        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return $expiredResponse();
        }

        $payload = Cache::get(EpayV2Plugin::SUBMIT_CACHE_PREFIX . $token);
        if (!is_array($payload) || empty($payload['action']) || !is_array($payload['params'] ?? null)) {
            return $expiredResponse();
        }

        $action = (string) $payload['action'];
        if (!EpayV2Client::isSafeRedirectUrl($action, false)) {
            return $expiredResponse();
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
            return $expiredResponse();
        }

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

        return response($html, 200, $baseHeaders);
    })->where('token', '[a-f0-9]{32}')->name('epay_v2.submit');
}

// 无 # 锚点的同步跳转中转路由：兼容易支付/支付宝/微信等对 return_url 中 "#" 截断或拼接查询串导致无法回跳原站的问题
if (!Route::has('epay_v2.return')) {
    Route::get('/api/v1/guest/payment/epay-v2/return/{trade_no}', function (string $tradeNo) {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $tradeNo)) {
            return response('', 302, [
                'Location' => '/#/order',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // 使用同源相对路径，避免反代缺少 X-Forwarded-Proto 导致 HTTPS 降级，并彻底杜绝开放重定向
        return response('', 302, [
            'Location' => '/#/order/' . $tradeNo,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->where('trade_no', '[A-Za-z0-9_-]{1,64}')->name('epay_v2.return');
}
