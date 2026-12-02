const ALLOWED_IMPORT_SCHEMES = [
  'clash:',
  'flclash:',
  'shadowrocket:',
  'sing-box:',
  'surge:',
  'surfboard:',
  'stash:',
  'hiddify:',
  'quantumult-x:',
  'v2rayng:',
  'loon:'
]

function getDefaultOrigin() {
  if (typeof window !== 'undefined' && window.location?.origin) {
    return window.location.origin
  }
  return 'https://example.com'
}

export function normalizeSubscribeUrl(url, fallbackOrigin = getDefaultOrigin()) {
  if (!url) return ''
  try {
    const parsed = new URL(url, fallbackOrigin)
    if (['localhost', '127.0.0.1', '0.0.0.0', '::1'].includes(parsed.hostname)) {
      const origin = new URL(fallbackOrigin)
      parsed.protocol = origin.protocol
      parsed.hostname = origin.hostname
      parsed.port = origin.port
    }
    return parsed.toString()
  } catch {
    return String(url)
  }
}

export function appendSubscribeFlag(url, flag, fallbackOrigin = getDefaultOrigin()) {
  if (!url) return ''
  if (!flag) return url
  try {
    const next = new URL(url, fallbackOrigin)
    next.searchParams.set('flag', flag)
    return next.toString()
  } catch {
    const joiner = url.includes('?') ? '&' : '?'
    return `${url}${joiner}flag=${encodeURIComponent(flag)}`
  }
}

export function base64UrlEncode(value) {
  const bytes = new TextEncoder().encode(String(value))
  let binary = ''
  bytes.forEach((byte) => {
    binary += String.fromCharCode(byte)
  })
  return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
}

export function isAllowedImportUri(uri) {
  if (typeof uri !== 'string' || !uri) return false
  const lower = uri.toLowerCase()
  return ALLOWED_IMPORT_SCHEMES.some((scheme) => lower.startsWith(scheme))
}

export function detectUserOs(userAgent) {
  const ua = typeof userAgent === 'string'
    ? userAgent
    : (typeof navigator !== 'undefined' ? navigator.userAgent || '' : '')
  if (!ua) return ''
  if (/iphone|ipad|ipod/i.test(ua)) return 'ios'
  if (/android/i.test(ua)) return 'android'
  if (/macintosh|mac os x/i.test(ua)) {
    if (typeof navigator !== 'undefined' && navigator.maxTouchPoints > 1) return 'ios'
    return 'macos'
  }
  if (/windows|win32|win64/i.test(ua)) return 'windows'
  return ''
}

export const CLIENT_CATALOG = {
  flclash: {
    id: 'flclash',
    name: 'FlClash',
    subtitle: '全平台推荐',
    flag: 'flclash',
    qrTarget: 'flclash',
    accent: '#3b82f6'
  },
  'clash-verge': {
    id: 'clash-verge',
    name: 'Clash Verge',
    subtitle: 'Win / Mac',
    flag: 'clash',
    qrTarget: 'meta',
    accent: '#ec4899'
  },
  shadowrocket: {
    id: 'shadowrocket',
    name: 'Shadowrocket',
    subtitle: 'iOS 热门',
    flag: 'shadowrocket',
    qrTarget: 'shadowrocket',
    accent: '#8b5cf6'
  },
  singbox: {
    id: 'singbox',
    name: 'Sing-box',
    subtitle: '全平台内核',
    flag: 'sing-box',
    qrTarget: 'sing-box',
    accent: '#0ea5e9'
  },
  surge: {
    id: 'surge',
    name: 'Surge',
    subtitle: 'iOS / Mac',
    flag: 'surge',
    qrTarget: 'surge',
    accent: '#6366f1'
  },
  stash: {
    id: 'stash',
    name: 'Stash',
    subtitle: 'iOS / Mac',
    flag: 'stash',
    qrTarget: 'stash',
    accent: '#06b6d4'
  },
  hiddify: {
    id: 'hiddify',
    name: 'Hiddify',
    subtitle: '全平台开源',
    flag: 'hiddify',
    qrTarget: 'hiddify',
    accent: '#f59e0b'
  },
  'quantumult-x': {
    id: 'quantumult-x',
    name: 'Quantumult X',
    subtitle: 'iOS / Mac',
    flag: 'quantumult-x',
    qrTarget: 'raw',
    accent: '#2563eb'
  },
  loon: {
    id: 'loon',
    name: 'Loon',
    subtitle: 'iOS 规则',
    flag: 'loon',
    qrTarget: 'loon',
    accent: '#a855f7'
  },
  v2rayng: {
    id: 'v2rayng',
    name: 'V2rayNG',
    subtitle: 'Android',
    flag: 'v2rayng',
    qrTarget: 'v2rayng',
    accent: '#14b8a6'
  },
  surfboard: {
    id: 'surfboard',
    name: 'Surfboard',
    subtitle: 'Android',
    flag: 'surfboard',
    qrTarget: 'surfboard',
    accent: '#10b981'
  },
  'clash-meta': {
    id: 'clash-meta',
    name: 'Clash Meta',
    subtitle: 'Android / 通用',
    flag: 'meta',
    qrTarget: 'meta',
    accent: '#0284c7'
  },
  clash: {
    id: 'clash',
    name: 'Clash',
    subtitle: '通用协议',
    flag: 'clash',
    qrTarget: 'clash',
    accent: '#64748b'
  },
  nekobox: {
    id: 'nekobox',
    name: 'NekoBox',
    subtitle: 'Android',
    flag: 'nekobox',
    qrTarget: 'nekobox',
    accent: '#64748b'
  },
  nekoray: {
    id: 'nekoray',
    name: 'NekoRay',
    subtitle: 'Windows',
    flag: 'nekobox',
    qrTarget: 'nekobox',
    accent: '#3b82f6'
  },
  clashx: {
    id: 'clashx',
    name: 'ClashX',
    subtitle: 'macOS',
    flag: 'clash',
    qrTarget: 'clash',
    accent: '#0ea5e9'
  },
  'clashx-meta': {
    id: 'clashx-meta',
    name: 'ClashX Meta',
    subtitle: 'macOS 推荐',
    flag: 'meta',
    qrTarget: 'meta',
    accent: '#0284c7'
  }
}

export const OS_TABS = [
  { id: 'popular', name: '常用推荐' },
  { id: 'ios', name: 'iOS' },
  { id: 'android', name: 'Android' },
  { id: 'windows', name: 'Windows' },
  { id: 'macos', name: 'macOS' }
]

export const OS_CLIENT_IDS = {
  popular: ['flclash', 'clash-verge', 'shadowrocket', 'singbox', 'surge', 'stash', 'hiddify', 'quantumult-x'],
  ios: ['shadowrocket', 'stash', 'surge', 'quantumult-x', 'loon', 'singbox', 'hiddify'],
  android: ['flclash', 'clash-meta', 'v2rayng', 'surfboard', 'singbox', 'hiddify', 'nekobox', 'clash'],
  windows: ['flclash', 'clash-verge', 'clash', 'singbox', 'hiddify', 'nekoray'],
  macos: ['flclash', 'clash-verge', 'clashx-meta', 'clashx', 'surge', 'stash', 'quantumult-x', 'singbox', 'hiddify']
}

export const QR_TARGET_OPTIONS = [
  { key: 'flclash', label: 'FlClash', target: 'flclash', flag: 'flclash' },
  { key: 'shadowrocket', label: 'Shadowrocket', target: 'shadowrocket', flag: 'shadowrocket' },
  { key: 'meta', label: 'Clash Meta', target: 'meta', flag: 'meta' },
  { key: 'sing-box', label: 'Sing-box', target: 'sing-box', flag: 'sing-box' },
  { key: 'surge', label: 'Surge', target: 'surge', flag: 'surge' },
  { key: 'stash', label: 'Stash', target: 'stash', flag: 'stash' },
  { key: 'hiddify', label: 'Hiddify', target: 'hiddify', flag: 'hiddify' },
  { key: 'v2rayng', label: 'V2rayNG', target: 'v2rayng', flag: 'v2rayng' },
  { key: 'surfboard', label: 'Surfboard', target: 'surfboard', flag: 'surfboard' },
  { key: 'loon', label: 'Loon', target: 'loon', flag: 'loon' },
  { key: 'raw', label: '通用订阅', target: 'raw', flag: '' }
]

export function buildClientImportLink(clientId, subscribeUrl, subscribeName = 'Rocket', fallbackOrigin = getDefaultOrigin()) {
  const client = CLIENT_CATALOG[clientId]
  const normalized = normalizeSubscribeUrl(subscribeUrl, fallbackOrigin)
  if (!client || !normalized) return ''

  const safeName = String(subscribeName || 'Rocket').trim() || 'Rocket'
  const encodedName = encodeURIComponent(safeName)
  const flaggedUrl = appendSubscribeFlag(normalized, client.flag, fallbackOrigin)
  const encodedUrl = encodeURIComponent(flaggedUrl)

  switch (clientId) {
    case 'shadowrocket':
      return `shadowrocket://add/sub://${base64UrlEncode(flaggedUrl)}?remark=${encodedName}`
    case 'surge':
      return `surge:///install-config?url=${encodedUrl}&name=${encodedName}`
    case 'stash':
      return `stash://install-config?url=${encodedUrl}&name=${encodedName}`
    case 'quantumult-x': {
      const payload = encodeURIComponent(JSON.stringify({
        server_remote: [`${flaggedUrl}, tag=${safeName}`]
      }))
      return `quantumult-x:///update-configuration?remote-resource=${payload}`
    }
    case 'hiddify':
      return `hiddify://import/${encodedUrl}#${encodedName}`
    case 'singbox':
      return `sing-box://import-remote-profile?url=${encodedUrl}#${encodedName}`
    case 'loon':
      return `loon://import?sub=${encodedUrl}`
    case 'flclash':
      return `flclash://install-config?url=${encodedUrl}&name=${encodedName}`
    case 'v2rayng':
      return `v2rayng://install-sub?url=${encodedUrl}&name=${encodedName}`
    case 'surfboard':
      return `surfboard:///install-config?url=${encodedUrl}&name=${encodedName}`
    case 'clash':
    case 'clash-meta':
    case 'clash-verge':
    case 'clashx':
    case 'clashx-meta':
    case 'nekobox':
    case 'nekoray':
    default:
      return `clash://install-config?url=${encodedUrl}&name=${encodedName}`
  }
}

export function buildClientFlaggedUrl(clientId, subscribeUrl, fallbackOrigin = getDefaultOrigin()) {
  const client = CLIENT_CATALOG[clientId]
  const normalized = normalizeSubscribeUrl(subscribeUrl, fallbackOrigin)
  if (!client || !normalized) return ''
  return appendSubscribeFlag(normalized, client.flag, fallbackOrigin)
}

export function getClientsForOs(osId, subscribeUrl, subscribeName = 'Rocket', fallbackOrigin = getDefaultOrigin()) {
  const ids = OS_CLIENT_IDS[osId] || OS_CLIENT_IDS.popular
  return ids
    .map((id) => {
      const meta = CLIENT_CATALOG[id]
      if (!meta) return null
      return {
        ...meta,
        flaggedUrl: buildClientFlaggedUrl(id, subscribeUrl, fallbackOrigin),
        importLink: buildClientImportLink(id, subscribeUrl, subscribeName, fallbackOrigin)
      }
    })
    .filter(Boolean)
}

