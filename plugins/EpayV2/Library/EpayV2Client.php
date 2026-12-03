<?php

namespace Plugin\EpayV2\Library;

use Illuminate\Support\Facades\Log;

class EpayV2Client
{
    public const SIGN_TYPE = 'RSA';
    public const DEFAULT_MAX_CLOCK_SKEW = 300;
    public const DEFAULT_NOTIFY_MAX_CLOCK_SKEW = 86400;

    private string $gatewayUrl;
    private string $pid;
    private string $merchantPrivateKey;
    private string $platformPublicKey;

    public function __construct(
        string $gatewayUrl,
        string $pid,
        string $merchantPrivateKey,
        string $platformPublicKey
    ) {
        $this->gatewayUrl = self::normalizeGatewayUrl($gatewayUrl);
        $this->pid = trim($pid);
        $this->merchantPrivateKey = trim($merchantPrivateKey);
        $this->platformPublicKey = trim($platformPublicKey);

        if ($this->pid === '') {
            throw new \InvalidArgumentException('商户ID不能为空');
        }
    }

    /**
     * 规范化并校验支付网关基础地址（仅允许 http / https，去除尾部斜杠）
     */
    public static function normalizeGatewayUrl(string $url): string
    {
        $url = rtrim(trim($url), '/');
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new \InvalidArgumentException('支付网关地址格式无效');
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (!in_array($scheme, ['https', 'http'], true) || $host === '') {
            throw new \InvalidArgumentException('支付网关地址仅支持 http 或 https 协议');
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new \InvalidArgumentException('支付网关地址不能包含凭据、查询参数或锚点');
        }

        return $url;
    }

    /**
     * 构建页面跳转支付 URL (/api/pay/submit)
     */
    public function buildSubmitUrl(array $params): string
    {
        $signedParams = $this->buildSignedRequestParams($params);
        return $this->gatewayUrl . '/api/pay/submit?' . http_build_query($signedParams);
    }

    /**
     * 构建页面跳转支付 POST 表单数据 (/api/pay/submit)
     *
     * @return array{action: string, params: array<string, string>}
     */
    public function buildSubmitFormData(array $params): array
    {
        return [
            'action' => $this->gatewayUrl . '/api/pay/submit',
            'params' => $this->buildSignedRequestParams($params),
        ];
    }

    /**
     * 调用统一下单接口 (/api/pay/create) 并校验平台 RSA 响应签名
     */
    public function createOrder(array $params, int $timeout = 15): array
    {
        return $this->postSignedEndpoint('/api/pay/create', $params, $timeout, 'createOrder', '下单失败');
    }

    /**
     * 调用订单查询接口 (/api/pay/query) 并校验平台 RSA 响应签名
     */
    public function queryOrder(string $tradeNo, bool $isPlatformTradeNo = false, int $timeout = 10): array
    {
        $tradeNo = trim($tradeNo);
        if ($tradeNo === '' || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $tradeNo)) {
            throw new \InvalidArgumentException('订单号格式无效');
        }

        $params = $isPlatformTradeNo
            ? ['trade_no' => $tradeNo]
            : ['out_trade_no' => $tradeNo];

        return $this->postSignedEndpoint('/api/pay/query', $params, $timeout, 'queryOrder', '查单失败');
    }

    /**
     * 向支付网关发起带 RSA 签名的 POST 请求并校验平台 RSA 响应签名
     */
    private function postSignedEndpoint(
        string $path,
        array $params,
        int $timeout,
        string $logTag,
        string $defaultErrorPrefix
    ): array {
        $endpoint = $this->gatewayUrl . $path;
        $resolvedTarget = $this->resolveAndValidateExternalEndpoint($endpoint);
        $signedParams = $this->buildSignedRequestParams($params);

        $ch = curl_init($endpoint);
        if ($ch === false) {
            throw new \RuntimeException('初始化网络请求失败');
        }

        $effectiveTimeout = max(3, min($timeout, 30));
        $curlOptions = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($signedParams),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_CONNECTTIMEOUT => min(10, $effectiveTimeout),
            CURLOPT_TIMEOUT => $effectiveTimeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Language: zh-CN,zh;q=0.8',
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                'Connection: close',
            ],
        ];

        if ($resolvedTarget['resolve_entry'] !== null) {
            $curlOptions[CURLOPT_RESOLVE] = [$resolvedTarget['resolve_entry']];
        }

        curl_setopt_array($ch, $curlOptions);

        $rawResponse = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false || $curlErrno !== 0) {
            Log::error("EPayV2 {$logTag} network error", [
                'errno' => $curlErrno,
                'error' => $curlError,
            ]);
            throw new \RuntimeException('连接支付网关失败，请稍后重试');
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            Log::error("EPayV2 {$logTag} unexpected HTTP status", [
                'http_code' => $httpCode,
            ]);
            throw new \RuntimeException('支付网关响应异常');
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            Log::error("EPayV2 {$logTag} invalid JSON response");
            throw new \RuntimeException('支付网关返回数据格式异常');
        }

        if (!isset($decoded['code']) || !is_scalar($decoded['code']) || (int) $decoded['code'] !== 0) {
            $gatewayMsg = isset($decoded['msg']) && is_string($decoded['msg']) ? trim($decoded['msg']) : '';
            Log::warning("EPayV2 {$logTag} rejected by gateway", [
                'code' => is_scalar($decoded['code'] ?? null) ? $decoded['code'] : null,
                'msg' => $gatewayMsg,
            ]);
            throw new \RuntimeException($gatewayMsg !== '' ? ($defaultErrorPrefix . '：' . $gatewayMsg) : ('支付网关' . $defaultErrorPrefix));
        }

        if (!$this->verify($decoded)) {
            Log::error("EPayV2 {$logTag} response signature verification failed", [
                'trade_no' => is_scalar($decoded['trade_no'] ?? null) ? $decoded['trade_no'] : null,
            ]);
            throw new \RuntimeException('支付网关响应验签失败');
        }

        return $decoded;
    }

    /**
     * 构造带 pid、timestamp、sign、sign_type 的请求参数
     */
    public function buildSignedRequestParams(array $params): array
    {
        $params['pid'] = $this->pid;
        $params['timestamp'] = (string) time();
        unset($params['sign'], $params['sign_type']);

        $params['sign'] = $this->sign($params);
        $params['sign_type'] = self::SIGN_TYPE;

        return $params;
    }

    /**
     * 按 V2 文档规范生成待签名字符串（ASCII 升序，跳过空值、数组及 sign/sign_type，保留 "0"）
     */
    public function buildSignContent(array $params): string
    {
        ksort($params, SORT_STRING);

        $pairs = [];
        foreach ($params as $key => $value) {
            if ($key === 'sign' || $key === 'sign_type') {
                continue;
            }
            if ($value === null || is_array($value) || is_object($value) || is_bool($value)) {
                continue;
            }
            $strValue = (string) $value;
            if (trim($strValue) === '') {
                continue;
            }
            $pairs[] = $key . '=' . $strValue;
        }

        return implode('&', $pairs);
    }

    /**
     * 使用商户私钥进行 SHA256WithRSA 签名
     */
    public function sign(array $params): string
    {
        $privateKey = $this->loadPrivateKey();
        $signContent = $this->buildSignContent($params);

        $signature = '';
        $ok = openssl_sign($signContent, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if ($ok !== true || $signature === '') {
            throw new \RuntimeException('RSA 签名计算失败');
        }

        return base64_encode($signature);
    }

    /**
     * 使用平台公钥进行 SHA256WithRSA 验签，并校验 sign_type 与时间戳防重放窗口
     */
    public function verify(array $params, int $maxClockSkew = self::DEFAULT_MAX_CLOCK_SKEW): bool
    {
        if (empty($params) || !isset($params['sign']) || !is_string($params['sign']) || trim($params['sign']) === '') {
            return false;
        }

        if (isset($params['sign_type'])) {
            if (!is_scalar($params['sign_type']) || strtoupper(trim((string) $params['sign_type'])) !== self::SIGN_TYPE) {
                return false;
            }
        }

        if (!isset($params['timestamp']) || !is_scalar($params['timestamp']) || !preg_match('/^\d{10}$/', (string) $params['timestamp'])) {
            return false;
        }

        if (abs(time() - (int) $params['timestamp']) > $maxClockSkew) {
            return false;
        }

        // 兼容部分反向代理未正确编码 GET 查询串中 "+" 导致被还原为空格的场景
        // 注意：PHP 的 base64_decode($s, true) 在严格模式下也会静默跳过空格，因此必须在解码前先还原 "+"
        $signStr = trim($params['sign']);
        if (str_contains($signStr, ' ')) {
            $signStr = str_replace(' ', '+', $signStr);
        }
        $rawSign = base64_decode($signStr, true);
        if ($rawSign === false || $rawSign === '') {
            return false;
        }

        try {
            $publicKey = $this->loadPublicKey();
        } catch (\Throwable $e) {
            Log::error('EPayV2 public key load error', ['message' => $e->getMessage()]);
            return false;
        }

        $signContent = $this->buildSignContent($params);
        $verifyResult = openssl_verify($signContent, $rawSign, $publicKey, OPENSSL_ALGO_SHA256);

        return $verifyResult === 1;
    }

    /**
     * 校验跳转链接协议安全，防范 javascript:/data: 等 XSS 注入
     */
    public static function isSafeRedirectUrl(string $url, bool $allowAppSchemes = false): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme'])) {
            return false;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $allowedSchemes = $allowAppSchemes
            ? ['https', 'http', 'weixin', 'alipays', 'alipay', 'mqqapi']
            : ['https', 'http'];

        if (!in_array($scheme, $allowedSchemes, true)) {
            return false;
        }

        if (in_array($scheme, ['https', 'http'], true)) {
            return filter_var($url, FILTER_VALIDATE_URL) !== false && !empty($parts['host']);
        }

        return true;
    }

    /**
     * 提取规范化的 HTTP(S) Origin（用于严格收敛 CSP form-action 等响应头）
     */
    public static function extractOrigin(string $url): ?string
    {
        if (!self::isSafeRedirectUrl($url, false)) {
            return null;
        }

        $parts = parse_url(trim($url));
        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['https', 'http'], true) || $host === '' || preg_match('/[\s;\'"<>]/', $host)) {
            return null;
        }

        $portSuffix = '';
        if (isset($parts['port'])) {
            $port = (int) $parts['port'];
            if ($port < 1 || $port > 65535) {
                return null;
            }
            $portSuffix = ':' . $port;
        }

        return "{$scheme}://{$host}{$portSuffix}";
    }

    /**
     * 将元为单位的金额字符串精确解析为分（避免浮点精度误差及整数溢出）
     */
    public static function parseMoneyToCents(string $money): ?int
    {
        $money = trim($money);
        if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $money, $matches)) {
            return null;
        }

        $fen = isset($matches[2]) ? (int) str_pad($matches[2], 2, '0', STR_PAD_RIGHT) : 0;
        $yuanStr = ltrim($matches[1], '0');
        if ($yuanStr === '') {
            $yuanStr = '0';
        }

        $maxYuanStr = (string) intdiv(PHP_INT_MAX - $fen, 100);
        if (
            strlen($yuanStr) > strlen($maxYuanStr)
            || (strlen($yuanStr) === strlen($maxYuanStr) && strcmp($yuanStr, $maxYuanStr) > 0)
        ) {
            return null;
        }

        return ((int) $yuanStr * 100) + $fen;
    }

    /**
     * 解析并校验商户私钥（兼容纯 Base64 与完整 PEM，支持 PKCS#8 / PKCS#1）
     */
    private function loadPrivateKey(): \OpenSSLAsymmetricKey
    {
        if ($this->merchantPrivateKey === '') {
            throw new \InvalidArgumentException('商户私钥未配置');
        }

        $candidates = [];
        if (str_contains($this->merchantPrivateKey, '-----BEGIN')) {
            $candidates[] = str_replace(["\r\n", "\r"], "\n", $this->merchantPrivateKey);
        } else {
            $cleaned = preg_replace('/\s+/', '', $this->merchantPrivateKey);
            $wrapped = wordwrap((string) $cleaned, 64, "\n", true);
            $candidates[] = "-----BEGIN PRIVATE KEY-----\n" . $wrapped . "\n-----END PRIVATE KEY-----";
            $candidates[] = "-----BEGIN RSA PRIVATE KEY-----\n" . $wrapped . "\n-----END RSA PRIVATE KEY-----";
        }

        foreach ($candidates as $pem) {
            $key = @openssl_pkey_get_private($pem);
            if ($key instanceof \OpenSSLAsymmetricKey) {
                $details = openssl_pkey_get_details($key);
                if (is_array($details) && ($details['type'] ?? null) === OPENSSL_KEYTYPE_RSA) {
                    return $key;
                }
            }
        }

        throw new \InvalidArgumentException('商户私钥格式无效，请检查 RSA 私钥配置');
    }

    /**
     * 解析并校验平台公钥（兼容纯 Base64 与完整 PEM）
     */
    private function loadPublicKey(): \OpenSSLAsymmetricKey
    {
        if ($this->platformPublicKey === '') {
            throw new \InvalidArgumentException('平台公钥未配置');
        }

        if (str_contains($this->platformPublicKey, '-----BEGIN')) {
            $pem = str_replace(["\r\n", "\r"], "\n", $this->platformPublicKey);
        } else {
            $cleaned = preg_replace('/\s+/', '', $this->platformPublicKey);
            $wrapped = wordwrap((string) $cleaned, 64, "\n", true);
            $pem = "-----BEGIN PUBLIC KEY-----\n" . $wrapped . "\n-----END PUBLIC KEY-----";
        }

        $key = @openssl_pkey_get_public($pem);
        if (!$key instanceof \OpenSSLAsymmetricKey) {
            throw new \InvalidArgumentException('平台公钥格式无效，请检查 RSA 公钥配置');
        }

        $details = openssl_pkey_get_details($key);
        if (!is_array($details) || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA) {
            throw new \InvalidArgumentException('平台公钥不是有效的 RSA 公钥');
        }

        return $key;
    }

    /**
     * SSRF 防护：校验外部目标地址不指向回环/私网/保留 IP，并固定解析结果防 DNS Rebinding
     *
     * @return array{resolve_entry: ?string}
     */
    private function resolveAndValidateExternalEndpoint(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = trim((string) ($parts['host'] ?? ''), '[]');
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        if ($host === '') {
            throw new \InvalidArgumentException('支付网关主机地址无效');
        }

        $lowerHost = strtolower($host);
        if ($lowerHost === 'localhost' || str_ends_with($lowerHost, '.localhost') || str_ends_with($lowerHost, '.local')) {
            throw new \InvalidArgumentException('支付网关地址不允许指向本地或内网域名');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new \InvalidArgumentException('支付网关地址不允许指向私网或保留 IP');
            }
            return ['resolve_entry' => null];
        }

        $ipv4List = [];
        $ipv6List = [];
        $recordsA = @dns_get_record($host, DNS_A) ?: [];
        foreach ($recordsA as $record) {
            if (!empty($record['ip']) && is_string($record['ip'])) {
                $ipv4List[] = $record['ip'];
            }
        }

        // Alpine/musl 环境下 dns_get_record(DNS_A) 遇到 CDN CNAME 偶发返回空数组；
        // 只要 IPv4 列表为空，都必须通过 gethostbynamel() 补全 IPv4，避免在纯 IPv4 服务器上误落到 IPv6 导致 0ms 连接失败
        if (empty($ipv4List)) {
            $fallbackIpv4s = @gethostbynamel($host);
            if (is_array($fallbackIpv4s)) {
                foreach ($fallbackIpv4s as $ip) {
                    if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                        $ipv4List[] = $ip;
                    }
                }
            }
        }

        $recordsAAAA = @dns_get_record($host, DNS_AAAA) ?: [];
        foreach ($recordsAAAA as $record) {
            if (!empty($record['ipv6']) && is_string($record['ipv6'])) {
                $ipv6List[] = $record['ipv6'];
            }
        }

        if (empty($ipv4List) && empty($ipv6List)) {
            $fallbackIp = gethostbyname($host);
            if ($fallbackIp !== $host && filter_var($fallbackIp, FILTER_VALIDATE_IP) !== false) {
                if (str_contains($fallbackIp, ':')) {
                    $ipv6List[] = $fallbackIp;
                } else {
                    $ipv4List[] = $fallbackIp;
                }
            }
        }

        $allIps = array_values(array_unique(array_merge($ipv4List, $ipv6List)));
        if (empty($allIps)) {
            throw new \RuntimeException('无法解析支付网关域名');
        }

        foreach ($allIps as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new \InvalidArgumentException('支付网关域名解析到了不允许的私网或保留 IP');
            }
        }

        // 优先使用全部合法 IPv4 列表（cURL CURLOPT_RESOLVE 支持逗号分隔多 IP 自动容灾回退），
        // 避免纯 IPv4 服务器偶发固定到 IPv6 或单 CDN 节点抖动导致下单失败。
        $preferredIps = !empty($ipv4List)
            ? array_values(array_unique($ipv4List))
            : array_values(array_unique($ipv6List));
        $formattedIps = array_map(
            static fn (string $ip): string => str_contains($ip, ':') ? "[{$ip}]" : $ip,
            array_slice($preferredIps, 0, 8)
        );

        return [
            'resolve_entry' => "{$host}:{$port}:" . implode(',', $formattedIps),
        ];
    }
}

