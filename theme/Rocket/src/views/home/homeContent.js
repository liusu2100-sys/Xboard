// 宣传首页的数据：主题设置解析、图标、国旗、第一屏地球的几何数据、套餐卡片。
// 页面结构和文案来自 Netboard 首页（public/home.php）。
import FLAG_CODES from './flagCodes.js'

const BASE = import.meta.env.BASE_URL

export function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch])
}

// 只放行站内路径、锚点和 http(s) 链接
export function safeUrl(url) {
  const value = String(url ?? '').trim()
  return /^(https?:\/\/|\/|#)/i.test(value) ? value : ''
}

// /#/ticket、#/ticket 这类站内页面返回路由路径（/ticket），其他返回 null
export function routePath(url) {
  const m = /^\/?#(\/.*)$/.exec(String(url ?? '').trim())
  return m ? m[1] : null
}

// 每行一条，字段之间用 | 分隔，# 开头的行当注释；最后一个字段包含剩下的全部内容
function rows(text, fields, max) {
  const out = []
  for (const raw of String(text ?? '').split(/\r?\n/)) {
    const line = raw.trim()
    if (line === '' || line.startsWith('#')) continue
    const parts = line.split('|')
    const row = parts.slice(0, fields - 1).map((s) => s.trim())
    row.push(parts.slice(fields - 1).join('|').trim())
    while (row.length < fields) row.push('')
    out.push(row.slice(0, fields))
    if (out.length >= max) break
  }
  return out
}

export function flagCode(code) {
  let c = String(code ?? '').trim().toLowerCase()
  if (c === 'cn-hk' || c === 'hongkong') c = 'hk'
  if (c === 'en' || c === 'uk') c = 'gb'
  return c.replace(/[^a-z-]/g, '')
}

// 国旗图片地址；没有对应图片时返回空字符串
export function flagSrc(code) {
  const c = flagCode(code)
  return c && FLAG_CODES.has(c) ? `${BASE}assets/flags/${c}.svg` : ''
}

// 没有国旗图片时用的国旗表情
export function flagEmoji(code) {
  const letters = flagCode(code).replace(/[^a-z]/g, '').slice(0, 2).toUpperCase()
  if (letters.length !== 2) return '•'
  return String.fromCodePoint(127397 + letters.charCodeAt(0), 127397 + letters.charCodeAt(1))
}

// 同上，拼成 HTML（给动画脚本换卡片内容用）；已转义
export function flagHtml(code, name) {
  const src = flagSrc(code)
  if (src) {
    return `<img class="node-flag" src="${src}" alt="${escapeHtml(name)}" width="28" height="20" loading="lazy" decoding="async">`
  }
  return '<b>' + flagEmoji(code) + '</b>'
}

// 首页各区块默认标题与说明（与初始静态文案逐字一致）
const DEFAULT_SECTIONS = {
  nodes: {
    eyebrow: '全球网络',
    title: '全球分布式边缘网络',
    description: '高速节点已覆盖全球 {countries}+ 个国家与地区。',
  },
  features: {
    eyebrow: '为什么选择 {brand}',
    title: '把复杂留给我们，把流畅留给你',
    description: '从线路到售后，每一个环节都为日常稳定使用而设计。',
  },
  clients: {
    eyebrow: '全平台客户端',
    title: '全终端极速体验',
    description: '为您的每一个设备提供原生且流畅的支持，订阅链接一键导入。',
  },
  steps: {
    eyebrow: '快速上手',
    title: '三步开始使用',
    description: '无需复杂配置，几分钟即可连接全球网络。',
  },
  apps: {
    eyebrow: '流媒体全解锁',
    title: '全球APP无限制自由访问',
    description: '覆盖全球视频网站，全部解锁，ChatGPT，Telegram、Youtube 等全球 App 无限制随时随地自由访问',
  },
  plans: {
    eyebrow: '套餐定价',
    title: '简单透明的套餐定价',
    description: '',
  },
  security: {
    eyebrow: '隐私安全',
    title: '隐私保护，全程加密',
    description: '流量经加密隧道与中转节点转发，访问全球服务的同时守护你的每一次连接。',
  },
  faq: {
    eyebrow: '常见问题',
    title: '你可能想知道',
    description: '没有找到答案？登录用户中心提交工单，我们会尽快回复。',
  },
  service: {
    eyebrow: '服务支持',
    title: '',
    description: '',
  },
}

const DEFAULT_STEPS = [
  {
    title: '注册账号',
    description: '使用邮箱注册账号，所有订阅和订单都在用户中心统一管理。',
  },
  {
    title: '选择套餐',
    description: '按流量、设备数和使用周期选择合适的套餐，支付成功后立即开通。',
  },
  {
    title: '一键导入',
    description: '复制订阅链接或扫码导入客户端，选择节点即可畅连全球。',
  },
]

const DEFAULT_SECURITY_FLOW = [
  { title: '您的设备', description: '手机 · 电脑 · 平板' },
  { title: '高速中转', description: '智能选择最优入口' },
  { title: '隧道加密', description: '全程加密不可窥探' },
  { title: '全球节点', description: '{countries}+ 国家与地区' },
  { title: '全球服务', description: '{apps}' },
]

const DEFAULT_MISC = {
  hero_kicker: '新一代全平台互联',
  globe_title: '{countries}+ 国家与地区',
  globe_status: '全球节点实时在线',
  footer_copyright: '© {year} {brand}. 保留所有权利。',
}

function replaceTokens(template, tokens) {
  return String(template ?? '').replace(/\{[a-z_]+\}/g, (token) => (
    Object.prototype.hasOwnProperty.call(tokens, token) ? tokens[token] : token
  ))
}

// 按 {countries} / {countries}+ 切分文本，渲染为纯文本 + <strong class="accent">，避免使用 v-html
function splitCountriesAccent(template, tokens) {
  const raw = String(template ?? '')
  const parts = []
  const re = /\{countries\}\+?/g
  let lastIndex = 0
  let match
  while ((match = re.exec(raw)) !== null) {
    if (match.index > lastIndex) {
      parts.push({ text: replaceTokens(raw.slice(lastIndex, match.index), tokens), accent: false })
    }
    const suffix = match[0].endsWith('+') ? '+' : ''
    parts.push({ text: (tokens['{countries}'] ?? '0') + suffix, accent: true })
    lastIndex = match.index + match[0].length
  }
  if (lastIndex < raw.length) {
    parts.push({ text: replaceTokens(raw.slice(lastIndex), tokens), accent: false })
  }
  return parts
}

function parseSections(rawText, tokens) {
  const overrides = {}
  for (const [idRaw, eyebrow, title, description] of rows(rawText, 4, 20)) {
    const id = idRaw.toLowerCase()
    if (Object.prototype.hasOwnProperty.call(DEFAULT_SECTIONS, id)) {
      overrides[id] = { eyebrow, title, description }
    }
  }
  const sections = {}
  for (const [id, def] of Object.entries(DEFAULT_SECTIONS)) {
    const ov = overrides[id] || {}
    const rawEyebrow = ov.eyebrow || def.eyebrow
    const rawTitle = ov.title || def.title
    const rawDesc = ov.description || def.description
    sections[id] = {
      eyebrow: replaceTokens(rawEyebrow, tokens),
      title: replaceTokens(rawTitle, tokens),
      description: replaceTokens(rawDesc, tokens),
    }
    if (id === 'nodes') {
      sections[id].descParts = splitCountriesAccent(rawDesc, tokens)
    }
  }
  return sections
}

function parseSteps(rawText, tokens) {
  const parsed = rows(rawText, 2, 3)
  return DEFAULT_STEPS.map((def, index) => {
    const [title, description] = parsed[index] || []
    return {
      title: replaceTokens(title || def.title, tokens),
      description: replaceTokens(description || def.description, tokens),
    }
  })
}

function parseSecurityFlow(rawText, tokens, countriesCount, apps) {
  const appsSummary = (apps.length ? apps : ['ChatGPT', 'YouTube', 'Netflix']).slice(0, 3).join(' · ')
  const flowTokens = { ...tokens, '{apps}': appsSummary }
  const parsed = rows(rawText, 2, 5)
  return DEFAULT_SECURITY_FLOW.map((def, index) => {
    const [title, description] = parsed[index] || []
    const rawDesc = description || def.description
    const resolvedDesc = index === 3 && countriesCount === 0 && rawDesc === def.description
      ? '多地区出口'
      : replaceTokens(rawDesc, flowTokens)
    return {
      title: replaceTokens(title || def.title, flowTokens),
      description: resolvedDesc,
    }
  })
}

function parseMiscTexts(rawText, tokens, heroCountryCount, year) {
  const overrides = {}
  for (const [keyRaw, value] of rows(rawText, 2, 20)) {
    const key = keyRaw.toLowerCase()
    if (Object.prototype.hasOwnProperty.call(DEFAULT_MISC, key) && value) {
      overrides[key] = value
    }
  }
  const baseTokens = { ...tokens, '{year}': String(year) }
  const globeTokens = { ...baseTokens, '{countries}': String(heroCountryCount) }
  return {
    heroKicker: replaceTokens(overrides.hero_kicker || DEFAULT_MISC.hero_kicker, baseTokens),
    globeTitle: replaceTokens(overrides.globe_title || DEFAULT_MISC.globe_title, globeTokens),
    globeStatus: replaceTokens(overrides.globe_status || DEFAULT_MISC.globe_status, globeTokens),
    footerCopyright: replaceTokens(overrides.footer_copyright || DEFAULT_MISC.footer_copyright, baseTokens),
  }
}

/** 读取 window.settings（由主题的 dashboard.blade.php 输出，未保存过的设置项已用 config.json 的默认值补齐） */
export function readHomeSettings(settings = window.settings || {}) {
  const home = settings.home || {}
  const text = (key, fallback = '') => {
    const value = String(home[key] ?? '').trim()
    return value !== '' ? value : fallback
  }

  const countries = []
  for (const [code, name, status] of rows(home.countries, 3, 60)) {
    const c = flagCode(code)
    if (c || name) countries.push({ code: c, name: name || c.toUpperCase(), status })
  }
  const clients = rows(home.clients, 6, 12).map(([platform, title, description, download, doc, tag]) => ({
    platform: platform.toLowerCase(),
    title,
    description,
    downloadUrl: safeUrl(download),
    docUrl: safeUrl(doc),
    tag,
  }))
  const apps = [...new Set(String(home.apps ?? '').split(/[,，、\r\n]+/).map((s) => s.trim()).filter(Boolean))].slice(0, 24)
  const brand = text('site_title', 'Rocket')
  const tokens = { '{brand}': brand, '{countries}': String(countries.length), '{clients}': String(clients.length) }
  const stats = rows(home.stats, 2, 6).map(([value, label]) => ({
    value: value.replace(/\{countries\}|\{clients\}/g, (t) => tokens[t]),
    label,
  }))
  const heroCountryCount = Math.max(countries.length, heroCountries(countries).length)
  const year = new Date().getFullYear()

  return {
    brand,
    logo: safeUrl(settings.logo),
    heroTitle: String(settings.home_slogan ?? '').trim() || brand,
    subtitle: text('hero_subtitle', text('site_description')),
    announcement: text('announcement'),
    announcementUrl: safeUrl(text('announcement_url')),
    stats,
    countries,
    features: rows(home.features, 2, 12).map(([title, description]) => ({ title, description })),
    clients,
    apps,
    faqs: rows(home.faqs, 2, 20).map(([question, answer]) => ({ question, answer })),
    plansNote: text('plans_note', '按需选择套餐，支付成功后立即开通'),
    currency: text('currency_symbol', '¥'),
    serviceTitle: text('service_title', '7×24 小时服务响应'),
    serviceDescription: text('service_description'),
    serviceLabel: text('service_link_label', '提交工单'),
    serviceUrl: safeUrl(text('service_link_url', '/#/ticket')) || '/#/ticket',
    registerEnabled: home.register_enabled !== false,
    sections: parseSections(home.home_sections, tokens),
    steps: parseSteps(home.home_steps, tokens),
    securityFlow: parseSecurityFlow(home.home_security_flow, tokens, countries.length, apps),
    misc: parseMiscTexts(home.home_misc_texts, tokens, heroCountryCount, year),
  }
}

const ICONS = {
  rocket: '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
  bolt: '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>',
  play: '<rect x="2" y="5" width="20" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/>',
  shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
  devices: '<rect x="2" y="4" width="14" height="11" rx="2"/><path d="M6 19h6"/><rect x="17" y="8" width="5" height="12" rx="1.5"/>',
  chart: '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>',
  headset: '<path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 15a2 2 0 0 1-2 2h-1v-5h1a2 2 0 0 1 2 2z"/><path d="M3 15a2 2 0 0 0 2 2h1v-5H5a2 2 0 0 0-2 2z"/><path d="M19 17v1a3 3 0 0 1-3 3h-3"/>',
  apple: '<path d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.1-2.8.9-3.5.9s-1.8-.8-3-.8C7 7.3 5.5 8.2 4.7 9.7c-1.7 2.9-.4 7.2 1.2 9.6.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3 .7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.7 0 0-2.5-1-2.5-4z"/><path d="M14.2 5.7c.6-.8 1.1-1.8 1-2.9-.9 0-2.1.6-2.7 1.4-.6.7-1.1 1.8-1 2.8 1 .1 2.1-.5 2.7-1.3z"/>',
  windows: '<path d="M3 5.5 10.5 4.5v7H3z"/><path d="M12.5 4.2 21 3v8.5h-8.5z"/><path d="M3 12.5h7.5v7L3 18.5z"/><path d="M12.5 12.5H21V21l-8.5-1.2z"/>',
  android: '<path d="M5 10a7 7 0 0 1 14 0v7a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1z"/><path d="m7 4 1.5 2.5M17 4l-1.5 2.5"/><circle cx="9.5" cy="10.5" r=".6"/><circle cx="14.5" cy="10.5" r=".6"/>',
  terminal: '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m6 9 3 3-3 3M12 15h5"/>',
  globe: '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/>',
}

export function icon(name) {
  return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' + (ICONS[name] || ICONS.globe) + '</svg>'
}

export const FEATURE_ICONS = ['bolt', 'play', 'shield', 'devices', 'chart', 'headset']

export function platformLabel(p) {
  return { ios: 'iOS', mac: 'macOS', macos: 'macOS', windows: 'Windows', win: 'Windows', android: 'Android', linux: 'Linux' }[p] || 'App'
}

export function platformIcon(p) {
  return { ios: 'apple', mac: 'apple', macos: 'apple', windows: 'windows', win: 'windows', android: 'android', linux: 'terminal' }[p] || 'globe'
}

export function bentoClass(p) {
  return { mac: 'bento-mac', macos: 'bento-mac', ios: 'bento-ios', windows: 'bento-win', win: 'bento-win', android: 'bento-android', linux: 'bento-linux' }[p] || 'bento-other'
}

// 客户端卡片上笔记本、手机屏幕里的内容（.mock-app 的子元素）；已转义
export function mockScreen(countries) {
  const node = countries[0] || { code: 'hk', name: '中国香港' }
  return '<div class="mock-ring"><span>' + icon('bolt') + '</span></div>'
    + '<strong>已连接</strong>'
    + '<div class="mock-node">' + flagHtml(node.code, node.name) + '<span>' + escapeHtml(node.name) + '</span><i></i></div>'
    + '<svg class="mock-spark" viewBox="0 0 120 30" preserveAspectRatio="none"><path d="M0 22 L12 18 L24 20 L36 11 L48 15 L60 8 L72 13 L84 6 L96 10 L108 4 L120 7"/></svg>'
}

// 没有笔记本、手机装饰的平台，卡片上用平台图标做水印
export function watermarkIcon(cls) {
  return { 'bento-win': 'windows', 'bento-android': 'android', 'bento-linux': 'terminal' }[cls] || 'globe'
}

// 第一屏地球的 SVG：经纬线、节点和流动的连线（没有画布动画时也能看）
export function globeGeometry() {
  const cx = 260, cy = 260, r = 190, dur = 18
  const fmt = (v) => {
    const s = (Math.round(v * 10) / 10).toFixed(1)
    return s.replace(/\.0$/, '')
  }
  const rxValues = []
  for (let k = 0; k <= 12; k++) rxValues.push(fmt(Math.abs(r * Math.cos(k * Math.PI / 12))))
  let meridians = ''
  let staticMeridians = ''
  for (let i = 0; i < 6; i++) {
    meridians += `<ellipse cx="${cx}" cy="${cy}" rx="${r}" ry="${r}"><animate attributeName="rx" values="${rxValues.join(';')}" dur="${dur}s" begin="${fmt(-i * dur / 6)}s" repeatCount="indefinite"/></ellipse>`
    staticMeridians += `<ellipse cx="${cx}" cy="${cy}" rx="${fmt(Math.abs(r * Math.cos(i * Math.PI / 6)))}" ry="${r}"/>`
  }
  let latitudes = ''
  for (const deg of [-60, -30, 0, 30, 60]) {
    const phi = deg * Math.PI / 180
    const rx = r * Math.cos(phi)
    latitudes += `<ellipse cx="${cx}" cy="${fmt(cy - r * Math.sin(phi))}" rx="${fmt(rx)}" ry="${fmt(rx * 0.16)}"/>`
  }
  const nodes = [[178, 188], [332, 162], [374, 286], [236, 334], [288, 238], [146, 282]]
  let arcs = ''
  let packets = ''
  ;[[0, 1], [1, 2], [3, 2], [0, 3], [4, 1], [5, 4], [5, 3], [4, 2]].forEach(([a, b], index) => {
    const [x1, y1] = nodes[a]
    const [x2, y2] = nodes[b]
    const mx = (x1 + x2) / 2
    const my = (y1 + y2) / 2
    const d = `M${x1} ${y1} Q${fmt(mx + (mx - cx) * 0.45)} ${fmt(my + (my - cy) * 0.45 - 34)} ${x2} ${y2}`
    arcs += `<path d="${d}"/>`
    packets += `<path d="${d}" pathLength="100" style="animation-delay:-${fmt(index * 0.7)}s"/>`
  })
  let dots = ''
  nodes.forEach(([x, y], index) => {
    dots += `<circle class="hv-pulse" cx="${x}" cy="${y}" r="4" style="animation-delay:-${fmt(index * 0.45)}s"/><circle class="hv-node" cx="${x}" cy="${y}" r="4"/>`
  })
  return { cx, cy, r, meridians, staticMeridians, latitudes, arcs, packets, dots }
}

// 第一屏四周的国家卡片：最多 12 个，没有设置时用 4 个默认地区
export function heroCountries(countries) {
  const list = countries.filter((c) => c.code).slice(0, 12).map((c) => ({
    code: c.code,
    name: c.name,
    status: c.status || '在线',
    flag: flagHtml(c.code, c.name),
  }))
  if (list.length) return list
  return [['hk', '中国香港', '低延迟'], ['jp', '日本', '流媒体'], ['sg', '新加坡', '稳定'], ['us', '美国', 'AI 加速']]
    .map(([code, name, status]) => ({ code, name, status, flag: flagHtml(code, name) }))
}

// ---------- 套餐 ----------

// 价格字段（单位：分）、周期名称、价格后面的单位
const PERIODS = [
  ['month_price', '月付', '/ 月'],
  ['quarter_price', '季付', '/ 季'],
  ['half_year_price', '半年付', '/ 半年'],
  ['year_price', '年付', '/ 年'],
  ['two_year_price', '两年付', '/ 两年'],
  ['three_year_price', '三年付', '/ 三年'],
  ['onetime_price', '一次性', '一次性'],
]

export function money(cents, symbol) {
  const value = Math.round(Number(cents))
  if (!(value > 0)) return '免费'
  return symbol + (value % 100 === 0 ? String(value / 100) : (value / 100).toFixed(2))
}

// 套餐说明有两种写法：JSON 数组 [{feature, support}]，或 Markdown / HTML 文本
export function parsePlanContent(content) {
  const raw = String(content ?? '').trim()
  const result = { text: '', items: [] }
  if (raw === '') return result
  if (raw.startsWith('[')) {
    try {
      const list = JSON.parse(raw)
      if (Array.isArray(list)) {
        for (const item of list) {
          if (item && item.feature) result.items.push({ text: String(item.feature), on: !!item.support })
        }
        return result
      }
    } catch {
      // 不是 JSON，按文本处理
    }
  }
  const html = raw
    .replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1\s*>/gi, '')
    .replace(/<\s*br\s*\/?>/gi, '\n')
    .replace(/<\s*\/\s*(p|div|li|h[1-6])\s*>/gi, '\n')
    .replace(/<\s*li[^>]*>/gi, '\n- ')
  const plain = new DOMParser().parseFromString(html, 'text/html').documentElement.textContent || ''
  const clean = (s) => s
    .replace(/!\[[^\]]*\]\([^)]*\)/g, '')
    .replace(/\[([^\]]*)\]\([^)]*\)/g, '$1')
    .replace(/\*\*|__|~~|`/g, '')
    .replace(/^#+\s*/, '')
    .trim()
  const desc = []
  for (const raw2 of plain.split('\n')) {
    const line = raw2.trim()
    // 列表项：- 、* 、+ 、• 或 1. 开头
    const bullet = /^(?:[-+*•]\s+|\d+[.)]\s+)(.+)$/.exec(line)
    if (bullet) {
      if (clean(bullet[1])) result.items.push({ text: clean(bullet[1]), on: true })
    } else if (line && !/^[-=|:*\s]+$/.test(line) && clean(line)) {
      desc.push(clean(line))
    }
  }
  result.text = desc.slice(0, 2).join(' ')
  return result
}

/** 接口返回的套餐 → 卡片数据（前端只显示文字，不插入 HTML） */
export function planCards(list, symbol) {
  const plans = (Array.isArray(list) ? list : (list && typeof list === 'object' ? Object.values(list) : []))
    .filter((p) => p && p.id !== undefined && p.show !== false && p.sell !== false)
  return plans.map((plan, index) => {
    const prices = PERIODS.filter(([key]) => plan[key] !== null && plan[key] !== undefined && plan[key] !== '')
    const premium = index === 1 || plans.length === 1
    const tags = Array.isArray(plan.tags) ? plan.tags.filter(Boolean) : []
    const content = parsePlanContent(plan.content)
    let items = content.items.slice(0, 6)
    if (!items.length) {
      const transfer = Number(plan.transfer_enable)
      items = [
        { text: transfer > 0 ? '流量 ' + (transfer >= 1024 && transfer % 1024 === 0 ? transfer / 1024 + ' TB' : transfer + ' GB') : '流量不限', on: true },
        { text: '设备 ' + (Number(plan.device_limit) > 0 ? plan.device_limit + ' 台' : '不限'), on: true },
        { text: '速率 ' + (Number(plan.speed_limit) > 0 ? plan.speed_limit + ' Mbps' : '不限'), on: true },
        { text: '全平台客户端导入', on: true },
      ]
    }
    return {
      id: plan.id,
      name: String(plan.name ?? ''),
      premium,
      badge: tags.length ? String(tags[0]) : (premium && plans.length > 1 ? '最受欢迎' : ''),
      price: prices.length ? money(plan[prices[0][0]], symbol) : '—',
      unit: prices.length ? prices[0][2] : '',
      periods: prices.length > 1 ? '另有 ' + prices.slice(1, 4).map(([key, label]) => label + ' ' + money(plan[key], symbol)).join(' · ') : '',
      description: content.text || '支付成功后立即开通，订阅链接一键导入客户端',
      items,
    }
  })
}
