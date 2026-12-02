<!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title>{{$title}}</title>
  <meta name="description" content="{{$description}}" />
  <link rel="icon" href="data:," />
  @php
    // 宣传首页的设置：主题升级后新加的设置项还没保存过，用 config.json 里的默认值补齐
    $nbSchema = json_decode((string) @file_get_contents(public_path('theme/' . $theme . '/config.json')), true) ?: [];
    $nbDefaults = [];
    foreach (($nbSchema['configs'] ?? []) as $nbField) {
        $nbDefaults[$nbField['field_name']] = $nbField['default_value'] ?? '';
    }
    $nbConfig = array_merge($nbDefaults, is_array($theme_config ?? null) ? $theme_config : []);
    $nbHome = [
        'site_title' => (string) ($title ?? ''),
        'site_description' => (string) ($description ?? ''),
        'register_enabled' => !(function_exists('admin_setting') && (int) admin_setting('stop_register', 0) === 1),
    ];
    foreach (['guest_entry', 'hero_subtitle', 'announcement', 'announcement_url', 'stats', 'countries', 'features', 'clients', 'apps', 'plans_note', 'currency_symbol', 'faqs', 'service_title', 'service_description', 'service_link_label', 'service_link_url', 'home_sections', 'home_steps', 'home_security_flow', 'home_misc_texts'] as $nbKey) {
        $nbHome[$nbKey] = (string) ($nbConfig[$nbKey] ?? '');
    }
  @endphp
  <script>
    window.settings = {
      title: '{{$title}}',
      version: '{{$version}}',
      description: '{{$description}}',
      logo: '{{$logo}}',
      assets_path: '/theme/{{$theme}}/assets',
      i18n: [
        'zh-CN',
        'en-US',
        'ja-JP',
        'vi-VN',
        'ko-KR',
        'zh-TW',
        'fa-IR'
      ],
      theme_color: '{{ $theme_config["theme_color"] ?? "default" }}',
      background_url: '{{ $theme_config["background_url"] ?? "" }}',
      home_slogan: @json($theme_config['home_slogan'] ?? '无限制畅享全球网络加速'),
      promo_enable: '{{ $theme_config["promo_enable"] ?? "1" }}',
      promo_title: @json($theme_config['promo_title'] ?? 'EveryOne 收下这份礼物吧！'),
      promo_subtitle: @json($theme_config['promo_subtitle'] ?? '本次优惠金额'),
      promo_amount: @json($theme_config['promo_amount'] ?? '0.00'),
      promo_coupon_code: @json($theme_config['promo_coupon_code'] ?? ''),
      promo_ends_at: @json($theme_config['promo_ends_at'] ?? ''),
      home: @json($nbHome)
    };
  </script>
  @php
    $themePath = public_path('theme/' . $theme);
    $manifestPath = $themePath . '/assets/.vite/manifest.json';
    $manifest = [];
    if (file_exists($manifestPath)) {
        $manifest = json_decode(file_get_contents($manifestPath), true) ?: [];
    }

    $stableJs = 'assets/app.js';
    $stableCss = 'assets/style.css';
    $manifestJs = $manifest['index.html']['file'] ?? null;
    $manifestCss = $manifest['style.css']['file'] ?? null;

    // Prefer stable filenames to avoid blank pages when .vite is not uploaded
    // or CDN/browser cache still points at removed hashed assets.
    $jsFile = file_exists($themePath . '/' . $stableJs)
        ? $stableJs
        : (($manifestJs && file_exists($themePath . '/' . $manifestJs)) ? $manifestJs : 'assets/app.js');
    $cssFile = file_exists($themePath . '/' . $stableCss)
        ? $stableCss
        : (($manifestCss && file_exists($themePath . '/' . $manifestCss)) ? $manifestCss : 'assets/style.css');
    $assetVersion = file_exists($themePath . '/' . $jsFile)
        ? filemtime($themePath . '/' . $jsFile)
        : time();
  @endphp
  <script type="module" crossorigin src="/theme/{{$theme}}/{{ $jsFile }}"></script>
  <link rel="stylesheet" crossorigin href="/theme/{{$theme}}/{{ $cssFile }}?v={{ $assetVersion }}" />
</head>
<body>
  <div id="app"></div>
  {!! $theme_config['custom_html'] ?? '' !!}
</body>
</html>
