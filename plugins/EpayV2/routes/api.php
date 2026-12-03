<?php

use Illuminate\Support\Facades\Route;
use Plugin\EpayV2\Controllers\BridgeController;

// 使用 Controller 注册中转路由（兼容 php artisan route:cache）并挂载基础限流
if (!Route::has('epay_v2.submit')) {
    Route::get('/api/v1/guest/payment/epay-v2/submit/{token}', [BridgeController::class, 'submit'])
        ->where('token', '[a-f0-9]{32}')
        ->middleware('throttle:60,1')
        ->name('epay_v2.submit');
}

if (!Route::has('epay_v2.return')) {
    Route::get('/api/v1/guest/payment/epay-v2/return/{trade_no}', [BridgeController::class, 'returnPage'])
        ->where('trade_no', '[A-Za-z0-9_-]{1,64}')
        ->middleware('throttle:60,1')
        ->name('epay_v2.return');
}

if (!Route::has('epay_v2.qrcode')) {
    Route::post('/api/v1/user/payment/epay-v2/qrcode', [BridgeController::class, 'qrcode'])
        ->middleware(['user', 'throttle:60,1'])
        ->name('epay_v2.qrcode');
}
