<template>
  <div v-if="shouldRenderBox" class="captcha-wrap">
    <div v-if="status === 'loading'" class="captcha-state">
      <span class="captcha-spinner" aria-hidden="true"></span>
      <span>正在加载安全验证...</span>
    </div>
    <div v-else-if="status === 'error'" class="captcha-state captcha-state--error">
      <span>{{ errorText }}</span>
      <button type="button" class="captcha-retry" @click="reloadWidget">重试</button>
    </div>
    <div
      ref="containerRef"
      class="captcha-host"
      :class="{ 'captcha-host--hidden': status !== 'ready' }"
    ></div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'

const scriptPromises = new Map()

function loadExternalScript(id, src) {
  if (scriptPromises.has(id)) return scriptPromises.get(id)

  const promise = new Promise((resolve, reject) => {
    const existing = document.getElementById(id)
    if (existing) {
      if (existing.dataset.loaded === '1') {
        resolve()
        return
      }
      existing.addEventListener('load', () => resolve(), { once: true })
      existing.addEventListener('error', () => {
        scriptPromises.delete(id)
        reject(new Error('验证脚本加载失败'))
      }, { once: true })
      return
    }

    // TODO(security): Official Cloudflare Turnstile / Google reCAPTCHA loader scripts
    // rotate dynamically at the provider edge and do not support static SRI hashes.
    const script = document.createElement('script')
    script.id = id
    script.src = src
    script.async = true
    script.defer = true
    script.onload = () => {
      script.dataset.loaded = '1'
      resolve()
    }
    script.onerror = () => {
      script.remove()
      scriptPromises.delete(id)
      reject(new Error('验证脚本加载失败，请检查网络连接'))
    }
    document.head.appendChild(script)
  })

  scriptPromises.set(id, promise)
  return promise
}

const props = defineProps({
  config: { type: Object, default: null },
  action: { type: String, default: 'submit' }
})

const emit = defineEmits(['verified', 'expired', 'error'])

const containerRef = ref(null)
const token = ref('')
const status = ref('idle') // idle | loading | ready | error
const errorText = ref('')

let widgetId = null
let unmounted = false
let renderSeq = 0

const isEnabled = computed(() => {
  const cfg = props.config
  if (!cfg) return false
  return Number(cfg.is_captcha ?? cfg.is_recaptcha ?? 0) === 1
})

const captchaType = computed(() => {
  return String(props.config?.captcha_type || 'recaptcha').trim().toLowerCase()
})

const siteKey = computed(() => {
  const cfg = props.config
  if (!cfg) return ''
  if (captchaType.value === 'turnstile') return String(cfg.turnstile_site_key || '').trim()
  if (captchaType.value === 'recaptcha-v3') return String(cfg.recaptcha_v3_site_key || '').trim()
  return String(cfg.recaptcha_site_key || '').trim()
})

const isActive = computed(() => isEnabled.value && !!siteKey.value)
const shouldRenderBox = computed(() => isActive.value && (captchaType.value === 'turnstile' || captchaType.value === 'recaptcha'))

function currentTheme() {
  return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'
}

function cleanupWidget() {
  if (widgetId !== null) {
    try {
      if (captchaType.value === 'turnstile' && window.turnstile?.remove) {
        window.turnstile.remove(widgetId)
      }
    } catch {
      // Ignore widget already detached
    }
    widgetId = null
  }
  if (containerRef.value) {
    containerRef.value.replaceChildren()
  }
  token.value = ''
}

function waitForGlobal(getter, timeoutMs = 8000) {
  return new Promise((resolve, reject) => {
    const start = Date.now()
    const check = () => {
      const value = getter()
      if (value) {
        resolve(value)
        return
      }
      if (Date.now() - start > timeoutMs) {
        reject(new Error('验证组件初始化超时'))
        return
      }
      setTimeout(check, 80)
    }
    check()
  })
}

async function mountWidget() {
  const seq = ++renderSeq
  cleanupWidget()

  if (!isActive.value) {
    status.value = 'idle'
    errorText.value = ''
    return
  }

  status.value = 'loading'
  errorText.value = ''

  try {
    if (captchaType.value === 'turnstile') {
      await loadExternalScript(
        'cf-turnstile-api',
        'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'
      )
      const turnstile = await waitForGlobal(() => window.turnstile && typeof window.turnstile.render === 'function' ? window.turnstile : null)
      await nextTick()
      if (unmounted || seq !== renderSeq || !containerRef.value) return

      containerRef.value.replaceChildren()
      const narrow = window.innerWidth < 360
      widgetId = turnstile.render(containerRef.value, {
        sitekey: siteKey.value,
        theme: currentTheme(),
        size: narrow ? 'compact' : 'flexible',
        language: 'zh-CN',
        action: props.action,
        callback: (value) => {
          token.value = String(value || '')
          emit('verified', token.value)
        },
        'expired-callback': () => {
          token.value = ''
          emit('expired')
        },
        'timeout-callback': () => {
          token.value = ''
          emit('expired')
        },
        'error-callback': () => {
          token.value = ''
          emit('error')
        }
      })
      status.value = 'ready'
      return
    }

    if (captchaType.value === 'recaptcha') {
      await loadExternalScript(
        'google-recaptcha-v2-api',
        'https://www.google.com/recaptcha/api.js?render=explicit'
      )
      const grecaptcha = await waitForGlobal(() => window.grecaptcha && typeof window.grecaptcha.render === 'function' ? window.grecaptcha : null)
      await nextTick()
      if (unmounted || seq !== renderSeq || !containerRef.value) return

      containerRef.value.replaceChildren()
      widgetId = grecaptcha.render(containerRef.value, {
        sitekey: siteKey.value,
        theme: currentTheme(),
        size: window.innerWidth < 360 ? 'compact' : 'normal',
        callback: (value) => {
          token.value = String(value || '')
          emit('verified', token.value)
        },
        'expired-callback': () => {
          token.value = ''
          emit('expired')
        },
        'error-callback': () => {
          token.value = ''
          emit('error')
        }
      })
      status.value = 'ready'
      return
    }

    if (captchaType.value === 'recaptcha-v3') {
      await loadExternalScript(
        `google-recaptcha-v3-api-${siteKey.value}`,
        `https://www.google.com/recaptcha/api.js?render=${encodeURIComponent(siteKey.value)}`
      )
      await waitForGlobal(() => window.grecaptcha && typeof window.grecaptcha.ready === 'function' ? window.grecaptcha : null)
      if (unmounted || seq !== renderSeq) return
      status.value = 'ready'
    }
  } catch (err) {
    if (unmounted || seq !== renderSeq) return
    status.value = 'error'
    errorText.value = err?.message || '人机验证加载失败，请重试'
    emit('error', errorText.value)
  }
}

function reloadWidget() {
  mountWidget()
}

function reset() {
  token.value = ''
  if (!isActive.value) return
  try {
    if (captchaType.value === 'turnstile' && widgetId !== null && window.turnstile?.reset) {
      window.turnstile.reset(widgetId)
    } else if (captchaType.value === 'recaptcha' && widgetId !== null && window.grecaptcha?.reset) {
      window.grecaptcha.reset(widgetId)
    }
  } catch {
    mountWidget()
  }
}

async function getPayload() {
  if (!isActive.value) return {}

  if (captchaType.value === 'turnstile') {
    if (!token.value) {
      throw new Error('请先完成人机安全验证')
    }
    return { turnstile_token: token.value }
  }

  if (captchaType.value === 'recaptcha') {
    if (!token.value) {
      throw new Error('请先完成人机安全验证')
    }
    return { recaptcha_data: token.value }
  }

  if (captchaType.value === 'recaptcha-v3') {
    if (!window.grecaptcha?.ready) {
      await mountWidget()
    }
    const v3Token = await new Promise((resolve, reject) => {
      window.grecaptcha.ready(() => {
        window.grecaptcha.execute(siteKey.value, { action: props.action })
          .then(resolve)
          .catch(() => reject(new Error('人机验证执行失败，请重试')))
      })
    })
    if (!v3Token) throw new Error('人机验证失败，请重试')
    return { recaptcha_v3_token: v3Token }
  }

  return {}
}

watch(
  () => [isEnabled.value, captchaType.value, siteKey.value],
  () => {
    mountWidget()
  }
)

onMounted(() => {
  if (isActive.value) {
    mountWidget()
  }
})

onBeforeUnmount(() => {
  unmounted = true
  cleanupWidget()
})

defineExpose({
  isActive,
  hasToken: computed(() => !!token.value),
  getPayload,
  reset,
  reload: reloadWidget
})
</script>

<style scoped>
.captcha-wrap {
  width: 100%;
  min-height: 65px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.captcha-host {
  width: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
  overflow: hidden;
}

.captcha-host--hidden {
  height: 0;
  opacity: 0;
  pointer-events: none;
}

.captcha-state {
  width: 100%;
  min-height: 54px;
  padding: 10px 14px;
  border-radius: var(--r-sm);
  border: 1px dashed var(--c-border);
  background: var(--c-bg-elevated);
  color: var(--c-text-3);
  font-size: var(--fs-xs);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.captcha-state--error {
  border-color: color-mix(in srgb, var(--c-danger) 40%, var(--c-border));
  color: var(--c-danger);
  justify-content: space-between;
}

.captcha-spinner {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  border: 2px solid var(--c-border-light);
  border-top-color: var(--c-primary);
  animation: captchaSpin 0.8s linear infinite;
  flex-shrink: 0;
}

@keyframes captchaSpin {
  to { transform: rotate(360deg); }
}

.captcha-retry {
  padding: 4px 10px;
  border-radius: var(--r-sm);
  border: 1px solid color-mix(in srgb, var(--c-danger) 45%, transparent);
  background: transparent;
  color: var(--c-danger);
  font-size: var(--fs-xs);
  font-weight: var(--fw-semibold);
  cursor: pointer;
  flex-shrink: 0;
}

.captcha-retry:hover {
  background: rgba(239, 68, 68, 0.1);
}
</style>
