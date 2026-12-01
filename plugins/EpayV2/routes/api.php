<?php

use Illuminate\Support\Facades\Route;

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

