const PENDING_QR_KEY = 'rocket_pending_payment_qr'
const PENDING_QR_TTL_MS = 5 * 60 * 1000

export function isAllowedPayUrl(url) {
  if (typeof url !== 'string') return false
  const trimmed = url.trim()
  if (!trimmed || /[\x00-\x1F\x7F]/.test(trimmed)) return false
  return /^(https?:\/\/|\/api\/|alipays?:\/\/|weixin:\/\/|mqqapi:\/\/)/i.test(trimmed)
}

export function parseCheckoutResult(res) {
  if (res && typeof res === 'object' && ('type' in res || 'data' in res)) {
    const payType = Number(res.type)
    return {
      payType: Number.isFinite(payType) ? payType : null,
      payData: res.data
    }
  }
  return {
    payType: null,
    payData: res
  }
}

/**
 * 在用户点击事件的同步阶段预开空白支付窗口，避免 iOS / macOS Safari 在异步 await 后拦截 window.open。
 * 打开后立即切断 opener 引用防止 reverse tabnabbing。
 */
export function openPendingPayWindow() {
  try {
    const win = window.open('about:blank', '_blank')
    if (win) {
      try {
        win.opener = null
      } catch {
        // Ignore cross-origin opener restrictions
      }
      return win
    }
  } catch {
    // Popup blocked by browser
  }
  return null
}

export function closePendingPayWindow(win) {
  if (!win) return
  try {
    if (!win.closed) {
      win.close()
    }
  } catch {
    // Ignore close restrictions
  }
}

export function navigatePayWindow(win, url) {
  if (!isAllowedPayUrl(url)) return false
  const targetUrl = url.trim()
  if (win && !win.closed) {
    try {
      win.opener = null
    } catch {
      // Ignore
    }
    try {
      win.location.replace(targetUrl)
      return true
    } catch {
      // Fall through to window.open
    }
  }
  try {
    const opened = window.open(targetUrl, '_blank', 'noopener,noreferrer')
    return Boolean(opened)
  } catch {
    return false
  }
}

export function savePendingQr(tradeNo, qrText) {
  if (!tradeNo || !qrText) return
  try {
    sessionStorage.setItem(PENDING_QR_KEY, JSON.stringify({
      tradeNo: String(tradeNo),
      qrText: String(qrText),
      ts: Date.now()
    }))
  } catch {
    // Ignore private-mode storage failures
  }
}

export function consumePendingQr(tradeNo) {
  if (!tradeNo) return ''
  try {
    const raw = sessionStorage.getItem(PENDING_QR_KEY)
    if (!raw) return ''
    const parsed = JSON.parse(raw)
    if (!parsed || String(parsed.tradeNo) !== String(tradeNo)) return ''
    sessionStorage.removeItem(PENDING_QR_KEY)
    if (Date.now() - Number(parsed.ts || 0) > PENDING_QR_TTL_MS) return ''
    return typeof parsed.qrText === 'string' ? parsed.qrText.trim() : ''
  } catch {
    return ''
  }
}
