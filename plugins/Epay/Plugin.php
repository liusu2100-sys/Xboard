<?php

namespace Plugin\Epay;

use App\Exceptions\ApiException;
use App\Models\Order;
use App\Services\Plugin\AbstractPlugin;
use App\Contracts\PaymentInterface;

class Plugin extends AbstractPlugin implements PaymentInterface
{
    public function boot(): void
    {
        $this->filter('available_payment_methods', function ($methods) {
            if ($this->getConfig('enabled', true)) {
                $methods['EPay'] = [
                    'name' => $this->getConfig('display_name', '易支付'),
                    'icon' => $this->getConfig('icon', '💳'),
                    'plugin_code' => $this->getPluginCode(),
                    'type' => 'plugin'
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
                'description' => '请填写完整的支付网关地址，包括协议（http或https）'
            ],
            'pid' => [
                'label' => '商户ID',
                'type' => 'string',
                'description' => '请填写商户ID',
                'required' => true
            ],
            'key' => [
                'label' => '通信密钥',
                'type' => 'string',
                'required' => true,
                'description' => '请填写通信密钥'
            ],
            'type' => [
                'label' => '支付类型',
                'type' => 'string',
                'description' => '支付类型，如: alipay, wxpay, qqpay 等，可自定义'
            ],
        ];
    }

    public function pay($order): array
    {
        $credentials = $this->credentials();
        if ($credentials === null) {
            throw new ApiException('请正确配置易支付商户ID和通信密钥');
        }
        if (!is_array($order)) {
            throw new ApiException('订单参数无效');
        }
        foreach (['trade_no', 'notify_url', 'return_url'] as $field) {
            if (!is_string($order[$field] ?? null) || trim($order[$field]) === '') {
                throw new ApiException('订单参数无效');
            }
        }
        $amount = $order['total_amount'] ?? null;
        if ((!is_int($amount) && !is_string($amount))
            || ($amount = filter_var($amount, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) === false) {
            throw new ApiException('订单金额无效');
        }

        $gateway = rtrim(trim((string) $this->getConfig('url', '')), '/');
        $parts = parse_url($gateway);
        if (filter_var($gateway, FILTER_VALIDATE_URL) === false
            || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new ApiException('支付网关地址无效，请填写 http 或 https 根地址');
        }

        $params = [
            'money' => intdiv($amount, 100) . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT),
            'name' => $order['trade_no'],
            'notify_url' => $order['notify_url'],
            'return_url' => $order['return_url'],
            'out_trade_no' => $order['trade_no'],
            'pid' => $credentials['pid']
        ];

        if ($paymentType = $this->getConfig('type')) {
            if (!is_string($paymentType)) {
                throw new ApiException('支付类型配置无效');
            }
            $params['type'] = $paymentType;
        }

        $params['sign'] = $this->sign($params, $credentials['key']);
        $params['sign_type'] = 'MD5';

        return [
            'type' => 1,
            'data' => $gateway . '/submit.php?' . http_build_query($params)
        ];
    }

    public function notify($params): array|bool
    {
        $credentials = $this->credentials();
        if ($credentials === null || !is_array($params)) {
            return false;
        }
        foreach ($params as $value) {
            if ($value !== null && !is_string($value) && !is_int($value)) {
                return false;
            }
        }
        foreach (['out_trade_no', 'trade_no', 'sign'] as $field) {
            if (!is_string($params[$field] ?? null) || trim($params[$field]) === '') {
                return false;
            }
        }
        if (($params['trade_status'] ?? null) !== 'TRADE_SUCCESS'
            || (string) ($params['pid'] ?? '') !== $credentials['pid']
            || ($params['sign_type'] ?? 'MD5') !== 'MD5'
            || !preg_match('/^[a-f0-9]{32}$/D', $params['sign'])) {
            return false;
        }

        if (!hash_equals($this->sign($params, $credentials['key']), $params['sign'])) {
            return false;
        }

        $paidAmount = $this->moneyToCents((string) ($params['money'] ?? ''));
        $paymentId = $this->getConfig('id');
        if ($paidAmount === null || $paidAmount <= 0
            || (!is_int($paymentId) && !is_string($paymentId))
            || filter_var($paymentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return false;
        }

        $order = Order::where('trade_no', $params['out_trade_no'])
            ->where('payment_id', $paymentId)
            ->first();
        if (!$order) {
            return false;
        }
        $totalAmount = (int) $order->total_amount;
        $handlingAmount = (int) ($order->handling_amount ?? 0);
        if ($totalAmount < 0 || $handlingAmount < 0 || $totalAmount > PHP_INT_MAX - $handlingAmount
            || $paidAmount !== $totalAmount + $handlingAmount) {
            return false;
        }

        return [
            'trade_no' => $params['out_trade_no'],
            'callback_no' => $params['trade_no']
        ];
    }

    private function credentials(): ?array
    {
        $key = $this->getConfig('key');
        $pid = $this->getConfig('pid');
        if (!is_string($key) || trim($key) === ''
            || (!is_string($pid) && !is_int($pid)) || trim((string) $pid) === '') {
            return null;
        }

        return ['pid' => trim((string) $pid), 'key' => $key];
    }

    private function sign(array $params, string $key): string
    {
        unset($params['sign'], $params['sign_type']);
        ksort($params, SORT_STRING);
        $pairs = [];
        foreach ($params as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $pairs[] = $name . '=' . $value;
        }

        return md5(implode('&', $pairs) . $key);
    }

    private function moneyToCents(string $money): ?int
    {
        if (!preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', $money, $matches)) {
            return null;
        }

        // Compare digit strings before casting so oversized notifications cannot overflow.
        $cents = ltrim($matches[1] . str_pad($matches[2] ?? '', 2, '0'), '0');
        $max = (string) PHP_INT_MAX;
        if (strlen($cents) > strlen($max) || (strlen($cents) === strlen($max) && strcmp($cents, $max) > 0)) {
            return null;
        }

        return $cents === '' ? 0 : (int) $cents;
    }
}
