export function formatBytes(bytes) {
  const value = Number(bytes)
  if (!Number.isFinite(value) || value <= 0) return '0 B'
  const k = 1024
  const sizes = ['B', 'KB', 'MB', 'GB', 'TB', 'PB']
  const index = Math.min(Math.max(0, Math.floor(Math.log(value) / Math.log(k))), sizes.length - 1)
  const scaled = value / Math.pow(k, index)
  const decimals = index === 0 ? 0 : (scaled >= 100 ? 1 : 2)
  return `${parseFloat(scaled.toFixed(decimals))} ${sizes[index]}`
}

export function normalizeTimestamp(value) {
  if (value === null || value === undefined || value === '') return null
  if (typeof value === 'number') {
    if (!Number.isFinite(value) || value <= 0) return null
    const ms = value > 1e12 ? value : value * 1000
    const date = new Date(ms)
    return Number.isNaN(date.getTime()) ? null : date
  }
  if (typeof value === 'string') {
    const trimmed = value.trim()
    if (!trimmed) return null
    if (/^\d+$/.test(trimmed)) {
      const numeric = Number(trimmed)
      if (!Number.isFinite(numeric) || numeric <= 0) return null
      const ms = numeric > 1e12 ? numeric : numeric * 1000
      const date = new Date(ms)
      return Number.isNaN(date.getTime()) ? null : date
    }
    const date = new Date(trimmed)
    return Number.isNaN(date.getTime()) ? null : date
  }
  return null
}

export function formatDateYMD(value) {
  const date = value instanceof Date ? value : normalizeTimestamp(value)
  if (!date) return ''
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}/${month}/${day}`
}

export function formatDateTimeCompact(value) {
  const date = value instanceof Date ? value : normalizeTimestamp(value)
  if (!date) return '-'
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  return `${year}/${month}/${day} ${hours}:${minutes}`
}

export function formatRelativeTime(value, nowMs = Date.now()) {
  const date = value instanceof Date ? value : normalizeTimestamp(value)
  if (!date) return { text: '未知', tone: 'muted' }
  const diffSec = Math.floor((nowMs - date.getTime()) / 1000)
  if (diffSec < 60) return { text: '刚刚活跃', tone: 'fresh' }
  const diffMin = Math.floor(diffSec / 60)
  if (diffMin < 60) return { text: `${diffMin} 分钟前`, tone: 'fresh' }
  const diffHour = Math.floor(diffMin / 60)
  if (diffHour < 24) return { text: `${diffHour} 小时前`, tone: 'recent' }
  const diffDay = Math.floor(diffHour / 24)
  if (diffDay < 30) return { text: `${diffDay} 天前`, tone: diffDay <= 7 ? 'recent' : 'muted' }
  const diffMonth = Math.floor(diffDay / 30)
  if (diffMonth < 12) return { text: `${diffMonth} 个月前`, tone: 'stale' }
  const diffYear = Math.floor(diffDay / 365)
  return { text: `${diffYear} 年前`, tone: 'stale' }
}

export function getTrafficMetrics(subscription) {
  const upload = Math.max(0, Number(subscription?.u) || 0)
  const download = Math.max(0, Number(subscription?.d) || 0)
  const used = upload + download
  const total = Math.max(0, Number(subscription?.transfer_enable) || 0)
  const remaining = Math.max(0, total - used)
  const overused = total > 0 && used > total
  const usedPercent = total > 0 ? Math.min(100, Math.round((used / total) * 100)) : 0
  const remainingPercent = total > 0 ? Math.max(0, Math.min(100, Math.round((remaining / total) * 100))) : 0

  let level = 'normal'
  if (total <= 0) {
    level = 'empty'
  } else if (remaining <= 0) {
    level = 'exhausted'
  } else if (remainingPercent <= 10) {
    level = 'danger'
  } else if (remainingPercent <= 25) {
    level = 'warning'
  }

  return {
    upload,
    download,
    used,
    total,
    remaining,
    overused,
    usedPercent,
    remainingPercent,
    level,
    uploadText: formatBytes(upload),
    downloadText: formatBytes(download),
    usedText: formatBytes(used),
    totalText: formatBytes(total),
    remainingText: formatBytes(remaining)
  }
}

export function getResetInfo(subscription, { hasSubscription = false, isExpired = false, nowMs = Date.now() } = {}) {
  if (!hasSubscription) {
    return {
      primary: '未激活',
      secondary: '选购套餐后生效',
      dateText: '',
      status: 'none'
    }
  }

  if (isExpired) {
    return {
      primary: '已暂停',
      secondary: '续费后恢复重置',
      dateText: '',
      status: 'expired'
    }
  }

  const nextResetDate = normalizeTimestamp(subscription?.next_reset_at)
  const rawResetDay = subscription?.reset_day
  const parsedResetDay = (rawResetDay === null || rawResetDay === undefined || rawResetDay === '')
    ? null
    : Number(rawResetDay)
  const hasResetDay = parsedResetDay !== null && Number.isFinite(parsedResetDay)

  if (nextResetDate) {
    const dateText = formatDateYMD(nextResetDate)
    const days = hasResetDay
      ? Math.max(0, Math.ceil(parsedResetDay))
      : Math.max(0, Math.ceil((nextResetDate.getTime() - nowMs) / 86400000))

    if (days <= 0) {
      return {
        primary: '今日重置',
        secondary: `重置日期 ${dateText}`,
        dateText,
        status: 'soon'
      }
    }
    return {
      primary: `${days} 天后重置`,
      secondary: `下次重置 ${dateText}`,
      dateText,
      status: days <= 3 ? 'soon' : 'scheduled'
    }
  }

  if (hasResetDay) {
    const days = Math.max(0, Math.ceil(parsedResetDay))
    if (days <= 0) {
      return {
        primary: '今日重置',
        secondary: '周期流量即将清零',
        dateText: '',
        status: 'soon'
      }
    }
    return {
      primary: `${days} 天后重置`,
      secondary: '按套餐周期自动重置',
      dateText: '',
      status: days <= 3 ? 'soon' : 'scheduled'
    }
  }

  return {
    primary: '无需重置',
    secondary: '一次性或永久流量套餐',
    dateText: '',
    status: 'never'
  }
}

export function getExpireInfo(subscription, { hasSubscription = false, isExpired = false, daysRemaining = 0 } = {}) {
  if (!hasSubscription) {
    return {
      primary: '未订阅',
      secondary: '前往商店选购套餐',
      status: 'none'
    }
  }

  const expireDate = normalizeTimestamp(subscription?.expired_at)
  if (!expireDate) {
    return {
      primary: '永久有效',
      secondary: '不限使用期限',
      status: 'lifetime'
    }
  }

  const dateText = formatDateYMD(expireDate)
  if (isExpired) {
    return {
      primary: dateText,
      secondary: '套餐已过期，请续费',
      status: 'expired'
    }
  }

  const days = Math.max(0, Number(daysRemaining) || 0)
  if (days <= 7) {
    return {
      primary: dateText,
      secondary: days <= 1 ? '即将到期，请及时续费' : `剩余 ${days} 天到期`,
      status: 'warning'
    }
  }

  return {
    primary: dateText,
    secondary: `剩余 ${days} 天`,
    status: 'active'
  }
}

