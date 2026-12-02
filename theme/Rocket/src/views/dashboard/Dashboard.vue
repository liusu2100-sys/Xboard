<template>
  <div class="dashboard-page anim-fade-up">
    <div class="dash-layout">
      <!-- Left Main Column -->
      <main class="dash-main">
        <!-- Hero Subscription Card -->
        <div class="sub-hero">
          <div class="sub-hero__left">
            <div class="user-header">
              <div class="user-avatar">
                <span class="avatar-text">{{ avatarInitial }}</span>
              </div>
              <div class="user-header__meta">
                <h2 class="user-name">Halo, {{ displayName }}</h2>
                <span class="hero-status" :class="`hero-status--${statusTone}`">{{ statusText }}</span>
              </div>
            </div>

            <div class="sub-info">
              <div class="sub-title-row">
                <div>
                  <div class="sub-label">我的订阅</div>
                  <div class="sub-title">{{ planName }}</div>
                </div>
                <router-link v-if="hasSubscription" to="/traffic" class="sub-traffic-link">
                  <span>流量明细</span>
                  <Icon name="arrow-up-right" :size="14" />
                </router-link>
              </div>

              <!-- 剩余可用流量可视化 -->
              <div class="hero-traffic-card">
                <div class="hero-traffic-head">
                  <div class="hero-traffic-main">
                    <span class="hero-traffic-label">剩余可用流量</span>
                    <div class="hero-traffic-value-row">
                      <span class="hero-traffic-value" :class="`is-${trafficMetrics.level}`">
                        {{ trafficMetrics.level === 'exhausted' ? '已耗尽' : trafficMetrics.remainingText }}
                      </span>
                      <span v-if="trafficMetrics.total > 0" class="hero-traffic-pill" :class="`is-${trafficMetrics.level}`">
                        {{ trafficMetrics.overused ? '已超额' : `剩余 ${trafficMetrics.remainingPercent}%` }}
                      </span>
                    </div>
                  </div>
                  <div v-if="trafficMetrics.total > 0" class="hero-traffic-summary">
                    <div class="hero-traffic-ratio">已用 <strong>{{ trafficMetrics.usedText }}</strong> / {{ trafficMetrics.totalText }}</div>
                    <div class="hero-traffic-split">↑ {{ trafficMetrics.uploadText }} · ↓ {{ trafficMetrics.downloadText }}</div>
                  </div>
                </div>

                <div
                  class="hero-progress-track"
                  role="progressbar"
                  :aria-valuenow="trafficMetrics.total > 0 ? trafficMetrics.remainingPercent : 0"
                  aria-valuemin="0"
                  aria-valuemax="100"
                  aria-label="剩余可用流量比例"
                >
                  <div
                    class="hero-progress-fill"
                    :class="`is-${trafficMetrics.level}`"
                    :style="{ width: `${trafficMetrics.total > 0 ? trafficMetrics.remainingPercent : 0}%` }"
                  ></div>
                </div>
              </div>

              <!-- 到期时间 & 流量重置时间 -->
              <div class="hero-meta-grid">
                <div class="hero-meta-card">
                  <div class="hero-meta-card__head">
                    <Icon name="clock" :size="14" />
                    <span>到期时间</span>
                  </div>
                  <div class="hero-meta-card__val" :class="`is-${expireInfo.status}`">{{ expireInfo.primary }}</div>
                  <div class="hero-meta-card__sub">{{ expireInfo.secondary }}</div>
                </div>

                <div class="hero-meta-card">
                  <div class="hero-meta-card__head">
                    <Icon name="refresh" :size="14" />
                    <span>流量重置时间</span>
                  </div>
                  <div class="hero-meta-card__val" :class="`is-${resetInfo.status}`">{{ resetInfo.primary }}</div>
                  <div class="hero-meta-card__sub">{{ resetInfo.secondary }}</div>
                </div>
              </div>
            </div>
          </div>
          
          <div class="sub-hero__right">
            <div class="recommend-card">
              <div class="recommend-header">
                <span class="recommend-tag">套餐推荐</span>
                <Icon name="diamond" :size="20" class="recommend-icon" />
              </div>
              <h3 class="recommend-title">{{ recommendedPlanTitle }}</h3>
              <div class="recommend-price-row">
                <span class="price"><span class="currency">¥</span> {{ recommendedPlanPrice }}</span>
                <router-link :to="recommendedPlanLink" class="btn btn--primary btn--sm">立即购买</router-link>
              </div>
              <div class="recommend-footer">
                {{ recommendedPlanMeta }}
              </div>
            </div>
          </div>
        </div>

        <!-- Quick Import Section -->
        <div class="import-section card">
          <div class="import-left">
            <h3 class="import-title">一键导入配置</h3>
            <p class="import-desc">支持 iOS, Android, macOS, Windows 全平台主流客户端一键导入</p>
          </div>
          <button class="btn btn--primary import-cta" @click="showSubscribeModal = true">
            导入订阅
          </button>
        </div>

        <!-- Official Clients -->
        <div class="official-clients card">
          <h3 class="clients-title">官方客户端</h3>
          <div class="clients-grid">
            <a :href="appLinks.ios || 'javascript:void(0)'" :target="appLinks.ios ? '_blank' : ''" class="client-item" :class="{'disabled': !appLinks.ios}">
              <div class="client-icon client-icon--ios">
                <Icon name="apple" :size="24" />
              </div>
              <span class="client-name">iOS</span>
            </a>
            <a :href="appLinks.android || 'javascript:void(0)'" :target="appLinks.android ? '_blank' : ''" class="client-item" :class="{'disabled': !appLinks.android}">
              <div class="client-icon client-icon--android">
                <Icon name="android" :size="24" />
              </div>
              <span class="client-name">Android</span>
            </a>
            <a :href="appLinks.macos || 'javascript:void(0)'" :target="appLinks.macos ? '_blank' : ''" class="client-item" :class="{'disabled': !appLinks.macos}">
              <div class="client-icon client-icon--macos">
                <Icon name="monitor" :size="24" />
              </div>
              <span class="client-name">MacOS</span>
            </a>
            <a :href="appLinks.windows || 'javascript:void(0)'" :target="appLinks.windows ? '_blank' : ''" class="client-item" :class="{'disabled': !appLinks.windows}">
              <div class="client-icon client-icon--windows">
                <Icon name="grid" :size="24" />
              </div>
              <span class="client-name">Windows</span>
            </a>
          </div>
        </div>

        <!-- App Tutorials -->
        <div class="app-tutorials">
          <a href="#/knowledge" class="app-card app-card--ios">
            <span class="app-tag">热门</span>
            <div class="app-icon-wrap">
              <svg viewBox="0 0 24 24" class="app-logo" fill="currentColor"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91 1.65.17 2.76.81 3.5 1.88-3 1.8-2.52 5.5.58 6.74-.71 1.76-1.56 3.4-2.29 4.04zM15.42 5.37c.78-.96 1.3-2.28 1.15-3.62-1.15.05-2.56.78-3.37 1.74-.71.84-1.33 2.19-1.15 3.49 1.29.1 2.58-.65 3.37-1.61z"/></svg>
            </div>
            <div class="app-info">
              <h3>IOS | Shadowrocket</h3>
              <p>视频教程, 保姆教学</p>
            </div>
            <div class="app-action">
              <span>点击播放视频教程</span>
              <Icon name="play-circle" :size="16" />
            </div>
          </a>

          <a href="#/knowledge" class="app-card app-card--windows">
            <span class="app-tag">推荐</span>
            <div class="app-icon-wrap">
              <svg viewBox="0 0 24 24" class="app-logo" fill="currentColor"><path d="M2.5 5.5L10.5 4.5V11.5H2.5V5.5ZM11.5 4.5L21.5 3V11.5H11.5V4.5ZM2.5 12.5H10.5V19.5L2.5 18.5V12.5ZM11.5 12.5H21.5V21L11.5 19.5V12.5Z"/></svg>
            </div>
            <div class="app-info">
              <h3>Windows | Clash</h3>
              <p>图文教程, 轻松掌握</p>
            </div>
            <div class="app-action">
              <span>下载/查看教程</span>
              <Icon name="arrow-up-right" :size="16" />
            </div>
          </a>

          <a href="#/knowledge" class="app-card app-card--android">
            <div class="app-icon-wrap">
              <svg viewBox="0 0 24 24" class="app-logo" fill="currentColor"><path d="M17.6 9.48l1.84-3.18c.16-.31.04-.69-.26-.85-.29-.15-.65-.06-.81.24l-1.92 3.32C15.12 8.44 13.62 8 12 8c-1.62 0-3.12.44-4.45 1.01L5.63 5.69c-.15-.29-.52-.39-.81-.24-.31.16-.42.54-.26.85l1.84 3.18C3.78 10.85 2 13.22 2 16h20c0-2.78-1.78-5.15-4.4-6.52zM7 14.25c-.41 0-.75-.34-.75-.75s.34-.75.75-.75.75.34.75.75-.34.75-.75.75zm10 0c-.41 0-.75-.34-.75-.75s.34-.75.75-.75.75.34.75.75-.34.75-.75.75z"/></svg>
            </div>
            <div class="app-info">
              <h3>安卓 | Clash</h3>
              <p>图文教程, 轻松掌握</p>
            </div>
            <div class="app-action">
              <span>下载/查看教程</span>
              <Icon name="arrow-up-right" :size="16" />
            </div>
          </a>
        </div>

        <!-- Invite Banner -->
        <div class="invite-banner">
          <div class="invite-content">
            <h2>邀请好友<br>赚取丰厚佣金</h2>
            <div class="invite-tags">
              <span class="tag-percent">10<small>%</small></span>
              <span class="tag-label">佣金比例</span>
            </div>
            <p>立刻赚钱丰厚佣金返现，可提现或用于消费</p>
            <router-link to="/invite" class="btn btn--primary invite-btn">立即邀请</router-link>
          </div>
          <div class="invite-image">
            <img src="@/assets/images/invite_robot.png" alt="Invite" />
          </div>
        </div>
      </main>

      <!-- Right Aside Column -->
      <aside class="dash-sidebar">
        <div class="promo-card card">
          <div class="promo-header">
            <h3 class="font-bold">重要通知</h3>
            <button class="notice-bell-btn" title="查看全部通知" @click="showNoticesDrawer = true">
              <Icon name="bell" :size="22" class="text-primary" />
              <span class="notice-badge" v-if="user.notices && user.notices.length > 0"></span>
            </button>
          </div>
          
          <div class="promo-graphic">
            <img src="@/assets/images/promo_gift.png" alt="Promo" class="promo-img" />
            <div class="promo-overlay">
              <div class="promo-timer">{{ promoBadgeText }}</div>
              <div class="promo-price">{{ promoAmount }} <small>元</small></div>
              <div class="promo-desc">{{ promoTitle }}</div>
            </div>
            <button class="btn btn--primary promo-btn" @click="goPromoShop">点击领券下单</button>
          </div>
        </div>
      </aside>
    </div>

    <!-- Notifications Drawer -->
    <Teleport to="body">
      <div class="notice-drawer-overlay" v-if="showNoticesDrawer" @click="showNoticesDrawer = false"></div>
      <div class="notice-drawer" :class="{ 'notice-drawer--open': showNoticesDrawer }">
        <div class="notice-drawer__header">
          <button class="notice-drawer__close" @click="showNoticesDrawer = false">
            <Icon name="x" :size="20" />
          </button>
          <h3 class="notice-drawer__title">全部通知</h3>
        </div>
        <div class="notice-drawer__body">
          <div v-if="!user.notices || user.notices.length === 0" class="notice-empty">暂无通知</div>
          <div class="notice-item" v-for="notice in user.notices" :key="notice.id">
            <div class="notice-item__header" @click="activeNotice = activeNotice === notice.id ? null : notice.id">
              <span class="notice-item__title">{{ notice.title }}</span>
              <Icon :name="activeNotice === notice.id ? 'chevron-up' : 'chevron-down'" :size="16" class="notice-item__icon" />
            </div>
            <div class="notice-item__date">{{ new Date(notice.created_at * 1000).toLocaleString() }}</div>
            <transition name="notice-expand">
              <div class="notice-item__content" v-if="activeNotice === notice.id" v-html="notice.content"></div>
            </transition>
          </div>
        </div>
      </div>
    </Teleport>
    
    <SubscribeModal 
      v-model:show="showSubscribeModal" 
      :subscribe-url="subscribeUrl" 
      :subscribe-name="subscribeName"
      @open-qr="openQrModal" 
    />

    <Teleport to="body">
      <div v-if="qrModalOpen" class="modal-overlay" @click.self="qrModalOpen = false">
        <div class="qr-modal">
          <div class="qr-modal__header">
            <div>
              <h3>扫描二维码订阅</h3>
              <p>使用各端支持扫码的客户端导入订阅</p>
            </div>
            <button class="qr-modal__close" @click="qrModalOpen = false" title="关闭">
              <Icon name="x" :size="18" />
            </button>
          </div>
          <div class="qr-modal__body">
            <div class="qr-modal__code">
              <div v-if="qrLoading" class="qr-modal__empty">二维码生成中...</div>
              <img v-else-if="qrImage" :src="qrImage" alt="订阅二维码" class="qr-modal__image">
              <div v-else class="qr-modal__empty">{{ qrError || '二维码生成失败' }}</div>
            </div>
            <div class="qr-modal__targets">
              <button
                v-for="option in qrOptions"
                :key="option.key"
                class="qr-target"
                :class="{ 'qr-target--active': selectedQrKey === option.key }"
                @click="selectQrOption(option.key)"
              >
                {{ option.label }}
              </button>
            </div>
          </div>
          <div class="qr-modal__actions">
            <button class="btn btn--secondary" @click="copyQrLink">
              <Icon :name="qrCopied ? 'check' : 'copy'" :size="16" />
              <span>{{ qrCopied ? '已复制' : '复制扫码链接' }}</span>
            </button>
            <button class="btn btn--primary" @click="qrModalOpen = false">完成</button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import Icon from '@/components/ui/Icon.vue'
import SubscribeModal from '@/components/ui/SubscribeModal.vue'
import { useUserStore } from '@/stores/user'
import { useAppStore } from '@/stores/app'
import * as userApi from '@/api/user'
import { copyText } from '@/utils/clipboard'
import { listFromPayload } from '@/api/normalizers'
import {
  formatBytes as formatTrafficBytes,
  getExpireInfo,
  getResetInfo,
  getTrafficMetrics
} from '@/utils/subscriptionFormat'

const user = useUserStore()
const appStore = useAppStore()
const copied = ref(false)
const qrCopied = ref(false)
const qrModalOpen = ref(false)
const qrLoading = ref(false)
const qrImage = ref('')
const qrContent = ref('')
const qrError = ref('')
const qrCache = new Map()
const activeNotice = ref(null)
const showNoticesDrawer = ref(false)
const showSubscribeModal = ref(false)
const selectedQrKey = ref('flclash')
const recommendedPlan = ref(null)
const appLinks = ref({
  ios: '',
  android: '',
  macos: '',
  windows: ''
})
const activeNoticeObj = computed(() => {
  if (!activeNotice.value) return null
  return user.notices.find(n => n.id === activeNotice.value)
})
const importantNotices = computed(() => (user.notices || []).slice(0, 3))
const tutorialCards = [
  { title: 'iOS 使用教程', tag: 'Shadowrocket / Stash', desc: '扫码或一键导入订阅，快速完成移动端配置。', icon: 'shield', to: '/knowledge' },
  { title: 'Windows 使用教程', tag: 'Clash Meta / FlClash', desc: '适合桌面端长期使用，支持规则分流和测速。', icon: 'monitor', to: '/knowledge' },
  { title: 'Android 使用教程', tag: 'Hiddify / V2rayNG', desc: '支持常见安卓客户端订阅导入与节点切换。', icon: 'zap', to: '/knowledge' }
]
const periodDict = {
  month_price: '月付',
  quarter_price: '季付',
  half_year_price: '半年付',
  year_price: '年付',
  two_year_price: '两年付',
  three_year_price: '三年付',
  onetime_price: '一次性',
  reset_price: '重置流量包'
}
const periodKeys = {
  monthly: '月付',
  quarterly: '季付',
  half_yearly: '半年付',
  yearly: '年付',
  two_yearly: '两年付',
  three_yearly: '三年付',
  onetime: '一次性',
  reset_traffic: '重置包'
}

const circumference = 2 * Math.PI * 52
const dashOffset = computed(() => {
  return circumference - (user.trafficPercent / 100) * circumference
})

const subscribeUrl = computed(() => normalizeSubscribeUrl(user.subscribe?.subscribe_url || ''))
const subscribeName = computed(() => window.settings?.title || 'Xboard')
const subApps = computed(() => buildSubscribeApps(subscribeUrl.value, subscribeName.value))
const qrOptions = [
  { key: 'shadowrocket', label: 'Shadowrocket', target: 'shadowrocket', flag: 'shadowrocket', mode: 'subscribe' },
  { key: 'flclash', label: 'FlClash', target: 'flclash', flag: 'flclash', mode: 'subscribe' },
  { key: 'meta', label: 'Clash Meta', target: 'meta', flag: 'meta', mode: 'subscribe' },
  { key: 'stash', label: 'Stash', target: 'stash', flag: 'stash', mode: 'subscribe' },
  { key: 'surge', label: 'Surge', target: 'surge', flag: 'surge', mode: 'subscribe' },
  { key: 'surfboard', label: 'Surfboard', target: 'surfboard', flag: 'surfboard', mode: 'subscribe' },
  { key: 'sing-box', label: 'Sing-box', target: 'sing-box', flag: 'sing-box', mode: 'subscribe' },
  { key: 'hiddify', label: 'Hiddify', target: 'hiddify', flag: 'hiddify', mode: 'subscribe' },
  { key: 'nekobox', label: 'NekoBox', target: 'nekobox', flag: 'nekobox', mode: 'subscribe' },
  { key: 'v2rayng', label: 'V2rayNG', target: 'v2rayng', flag: 'v2rayng', mode: 'subscribe' },
  { key: 'loon', label: 'Loon', target: 'loon', flag: 'loon', mode: 'subscribe' },
  { key: 'raw', label: '原始订阅', target: 'raw', flag: '', mode: 'subscribe' }
]
const activeQrOption = computed(() => qrOptions.find(option => option.key === selectedQrKey.value) || qrOptions[0])
const qrSubscribeLink = computed(() => buildQrContent(activeQrOption.value))
const hasSubscription = computed(() => !!(user.subscribe?.plan?.name || user.info?.plan?.name || user.subscription?.plan_id))
const planName = computed(() => user.subscribe?.plan?.name || user.info?.plan?.name || '未订阅')
const recommendedPrimaryPeriod = computed(() => getPrimaryPeriod(recommendedPlan.value))
const recommendedPlanTitle = computed(() => recommendedPlan.value?.name || '暂无可售套餐')
const recommendedPlanPrice = computed(() => {
  if (!recommendedPrimaryPeriod.value) return '0.00'
  return (recommendedPrimaryPeriod.value.price / 100).toFixed(2)
})
const recommendedPlanLink = computed(() => {
  if (!recommendedPlan.value?.id) return '/shop'
  return { path: '/shop', query: { plan: recommendedPlan.value.id } }
})
const recommendedPlanMeta = computed(() => {
  if (!recommendedPlan.value) return '暂无套餐数据'
  return `套餐流量:${formatPlanTrafficCompact(recommendedPlan.value.transfer_enable)} / 带宽速率:${formatPlanSpeed(recommendedPlan.value.speed_limit)}`
})
const promoTitle = computed(() => String(window.settings?.promo_title || 'EveryOne 收下这份礼物吧！').trim())
const promoAmount = computed(() => {
  const num = Number(window.settings?.promo_amount)
  return Number.isFinite(num) && num >= 0 ? num.toFixed(2) : '0.00'
})
const promoBadgeText = computed(() => {
  const subtitle = String(window.settings?.promo_subtitle || '').trim()
  const endsAt = String(window.settings?.promo_ends_at || '').trim()
  if (endsAt) {
    const targetMs = Date.parse(endsAt.replace(' ', 'T'))
    if (Number.isFinite(targetMs) && targetMs > Date.now()) {
      const diffHours = Math.ceil((targetMs - Date.now()) / 3600000)
      return diffHours >= 24 ? `剩余 ${Math.ceil(diffHours / 24)} 天` : `剩余 ${diffHours} 小时`
    }
  }
  return subtitle || '限时优惠'
})
function goPromoShop() {
  const coupon = String(window.settings?.promo_coupon_code || '').trim()
  if (coupon) {
    window.location.hash = `#/shop?coupon=${encodeURIComponent(coupon)}`
    return
  }
  window.location.hash = '#/shop'
}
const displayName = computed(() => {
  const email = user.info?.email || ''
  return user.info?.name || (email ? email.split('@')[0] : 'User')
})
const avatarInitial = computed(() => {
  const source = displayName.value || user.info?.email || 'U'
  return String(source).trim().charAt(0).toUpperCase()
})
const trafficMetrics = computed(() => getTrafficMetrics(user.subscription))

const expireInfo = computed(() => getExpireInfo(user.subscription, {
  hasSubscription: hasSubscription.value,
  isExpired: user.isExpired,
  daysRemaining: user.daysRemaining
}))

const resetInfo = computed(() => getResetInfo(user.subscription, {
  hasSubscription: hasSubscription.value,
  isExpired: user.isExpired
}))

const expireDate = computed(() => expireInfo.value.primary)

const statusTone = computed(() => {
  if (!hasSubscription.value) return 'idle'
  if (user.isExpired) return 'danger'
  if (user.subscription?.expired_at && user.daysRemaining <= 7) return 'warning'
  return 'active'
})

const statusClass = computed(() => {
  if (user.isExpired) return 'status--danger'
  if (user.subscription?.expired_at && user.daysRemaining <= 7) return 'status--warning'
  return 'status--active'
})

const statusText = computed(() => {
  if (!hasSubscription.value) return '未订阅'
  if (user.isExpired) return '已过期'
  if (user.subscription?.expired_at && user.daysRemaining <= 7) return `${user.daysRemaining} 天后到期`
  return '使用中'
})

function buildSubscribeApps(url, name) {
  if (!url) return []

  const encodedName = encodeURIComponent(name)
  const withFlag = (flag) => appendSubscribeFlag(url, flag)
  const encodedUrl = (flag) => encodeURIComponent(withFlag(flag))
  const rawUrl = (flag) => withFlag(flag)
  const base64Url = (flag) => base64UrlEncode(withFlag(flag))
  const quantumultRemote = encodeURIComponent(JSON.stringify({
    server_remote: [`${rawUrl('quantumult-x')}, tag=${name}`]
  }))

  return [
    {
      name: 'Clash',
      title: '导入 Clash 订阅配置',
      link: `clash://install-config?url=${encodedUrl('clash')}&name=${encodedName}`
    },
    {
      name: 'Clash Meta',
      title: '导入 Clash Meta / Mihomo 订阅配置',
      link: `clash://install-config?url=${encodedUrl('meta')}&name=${encodedName}`
    },
    {
      name: 'FlClash',
      title: '导入 FlClash 订阅配置',
      link: buildFlClashImportLink(url, name)
    },
    {
      name: 'Stash',
      title: '导入 Stash 订阅配置',
      link: `stash://install-config?url=${encodedUrl('stash')}&name=${encodedName}`
    },
    {
      name: 'Surge',
      title: '导入 Surge 订阅配置',
      link: `surge:///install-config?url=${encodedUrl('surge')}&name=${encodedName}`
    },
    {
      name: 'Surfboard',
      title: '导入 Surfboard 订阅配置',
      link: `surfboard:///install-config?url=${encodedUrl('surfboard')}&name=${encodedName}`
    },
    {
      name: 'Sing-box',
      title: '导入 sing-box 远程配置',
      link: `sing-box://import-remote-profile?url=${encodedUrl('sing-box')}#${encodedName}`
    },
    {
      name: 'Hiddify',
      title: '导入 Hiddify 订阅配置',
      link: buildImportLink('hiddify', rawUrl('hiddify'), name)
    },
    {
      name: 'NekoBox',
      title: '导入 NekoBox / ClashMeta 订阅配置',
      link: `clash://install-config?url=${encodedUrl('nekobox')}&name=${encodedName}`
    },
    {
      name: 'V2rayNG',
      title: '导入 V2rayNG 订阅配置',
      link: `v2rayng://install-sub?url=${encodedUrl('v2rayng')}&name=${encodedName}`
    },
    {
      name: 'Loon',
      title: '导入 Loon 远程订阅配置',
      link: `loon://import?sub=${encodedUrl('loon')}`
    },
    {
      name: 'Shadowrocket',
      title: '导入 Shadowrocket 订阅配置',
      link: `shadowrocket://add/sub://${base64Url('shadowrocket')}?remark=${encodedName}`
    },
    {
      name: 'Quantumult X',
      title: '导入 Quantumult X 订阅配置',
      link: `quantumult-x:///update-configuration?remote-resource=${quantumultRemote}`
    }
  ]
}

function buildFlClashImportLink(url, name) {
  if (!url) return ''
  return buildImportLink('flclash', appendSubscribeFlag(url, 'flclash'), name)
}

function buildQrContent(option) {
  if (!subscribeUrl.value || !option) return ''
  const targetUrl = option.target === 'raw'
    ? subscribeUrl.value
    : appendSubscribeFlag(subscribeUrl.value, option.flag || option.target)
  return option.mode === 'import'
    ? buildImportLink(option.target, targetUrl, subscribeName.value)
    : targetUrl
}

function buildImportLink(target, url, name) {
  if (!url) return ''
  const encodedName = encodeURIComponent(name)
  const encodedUrl = encodeURIComponent(url)
  switch (target) {
    case 'stash':
      return `stash://install-config?url=${encodedUrl}&name=${encodedName}`
    case 'surge':
      return `surge:///install-config?url=${encodedUrl}&name=${encodedName}`
    case 'surfboard':
      return `surfboard:///install-config?url=${encodedUrl}&name=${encodedName}`
    case 'sing-box':
      return `sing-box://import-remote-profile?url=${encodedUrl}#${encodedName}`
    case 'hiddify':
      return `hiddify://import/${encodedUrl}#${encodedName}`
    case 'v2rayng':
      return `v2rayng://install-sub?url=${encodedUrl}&name=${encodedName}`
    case 'loon':
      return `loon://import?sub=${encodedUrl}`
    case 'raw':
      return url
    default:
      return `clash://install-config?url=${encodedUrl}&name=${encodedName}`
  }
}

function normalizeSubscribeUrl(url) {
  if (!url) return ''
  try {
    const parsed = new URL(url, window.location.origin)
    if (['localhost', '127.0.0.1', '0.0.0.0', '::1'].includes(parsed.hostname)) {
      const origin = new URL(window.location.origin)
      parsed.protocol = origin.protocol
      parsed.hostname = origin.hostname
      parsed.port = origin.port
    }
    return parsed.toString()
  } catch (error) {
    return url
  }
}

function appendSubscribeFlag(url, flag) {
  try {
    const next = new URL(url, window.location.origin)
    next.searchParams.set('flag', flag)
    return next.toString()
  } catch (error) {
    const joiner = url.includes('?') ? '&' : '?'
    return `${url}${joiner}flag=${encodeURIComponent(flag)}`
  }
}

function base64UrlEncode(value) {
  const bytes = new TextEncoder().encode(value)
  let binary = ''
  bytes.forEach(byte => binary += String.fromCharCode(byte))
  return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
}

function getAvailablePeriodsForPlan(plan) {
  if (!plan) return []
  const periods = []

  if (plan.prices && typeof plan.prices === 'object') {
    Object.entries(plan.prices).forEach(([key, price]) => {
      const normalizedPrice = normalizePrice(price)
      if (normalizedPrice !== null && periodKeys[key]) {
        periods.push({ key, name: periodKeys[key], price: normalizedPrice })
      }
    })
  } else {
    Object.entries(periodDict).forEach(([key, name]) => {
      const normalizedPrice = normalizePrice(plan[key])
      if (normalizedPrice !== null) {
        periods.push({ key, name, price: normalizedPrice })
      }
    })
  }

  return periods
}

function getPrimaryPeriod(plan) {
  const periods = getAvailablePeriodsForPlan(plan)
  if (periods.length === 0) return null
  return periods.reduce((lowest, period) => period.price < lowest.price ? period : lowest, periods[0])
}

function normalizePrice(price) {
  if (price === null || price === undefined || price === '') return null
  const normalized = Number(price)
  if (!Number.isFinite(normalized) || normalized < 0) return null
  return normalized
}

function formatPlanTrafficCompact(traffic) {
  const value = Number(traffic || 0)
  if (!value) return '0GB'
  if (value >= 1024 && value % 1024 === 0) return `${value / 1024}TB`
  if (value >= 1024) return `${(value / 1024).toFixed(1)}TB`
  return `${value}GB`
}

function formatPlanSpeed(speed) {
  const value = Number(speed || 0)
  if (!value) return '1000Mbps以上'
  return `${value}Mbps`
}

async function fetchRecommendedPlan() {
  try {
    const res = await userApi.getPlans()
    const plans = listFromPayload(res)
      .filter(plan => plan.show !== false && plan.sell !== false && getAvailablePeriodsForPlan(plan).length > 0)
      .sort((a, b) => {
        const aPeriod = getPrimaryPeriod(a)
        const bPeriod = getPrimaryPeriod(b)
        const priceDiff = (aPeriod?.price || Number.MAX_SAFE_INTEGER) - (bPeriod?.price || Number.MAX_SAFE_INTEGER)
        if (priceDiff !== 0) return priceDiff
        return Number(a.sort || 0) - Number(b.sort || 0)
      })
    recommendedPlan.value = plans[0] || null
  } catch (error) {
    console.warn('Failed to fetch recommended plan', error)
  }
}

function formatBytes(bytes) {
  return formatTrafficBytes(bytes)
}

function formatDate(ts) {
  if (!ts) return ''
  const d = new Date(ts * 1000)
  return d.toLocaleDateString('zh-CN', { month: 'short', day: 'numeric' })
}

async function copySubscribe() {
  const url = subscribeUrl.value
  if (!url) return appStore.showToast('暂无订阅链接', 'warning')
  const ok = await copyText(url)
  if (ok) {
    copied.value = true
    appStore.showToast('已复制到剪贴板', 'success')
    setTimeout(() => copied.value = false, 2000)
  } else {
    appStore.showToast('复制失败，请手动复制', 'error')
  }
}

function openQrModal() {
  if (!subscribeUrl.value) return appStore.showToast('暂无订阅链接', 'warning')
  qrModalOpen.value = true
  fetchSubscribeQrCode()
}

function selectQrOption(key) {
  if (selectedQrKey.value === key) return
  selectedQrKey.value = key
  if (qrModalOpen.value) fetchSubscribeQrCode()
}

async function copyQrLink() {
  const url = qrContent.value || qrSubscribeLink.value
  if (!url) return appStore.showToast('暂无订阅链接', 'warning')
  const ok = await copyText(url)
  if (ok) {
    qrCopied.value = true
    appStore.showToast('已复制扫码链接', 'success')
    setTimeout(() => qrCopied.value = false, 2000)
  } else {
    appStore.showToast('复制失败，请手动复制', 'error')
  }
}

async function fetchSubscribeQrCode() {
  const option = activeQrOption.value
  const fallbackContent = buildQrContent(option)
  const cacheKey = `${option.target}:${option.mode}:${fallbackContent}`
  qrLoading.value = true
  qrError.value = ''
  qrImage.value = ''
  qrContent.value = ''
  try {
    qrContent.value = fallbackContent
    if (!fallbackContent) throw new Error('无效的订阅链接')

    if (qrCache.has(cacheKey)) {
      const cached = qrCache.get(cacheKey)
      qrImage.value = cached.image
      qrContent.value = cached.content
      return
    }
    
    const data = await userApi.getSubscribeQrCode({
      target: option.target,
      mode: option.mode,
      size: 360,
      use_current_host: 1
    })
    qrImage.value = data.image || ''
    qrContent.value = data.content || data.subscribe_url || fallbackContent
    if (!qrImage.value) throw new Error('二维码生成失败')
    qrCache.set(cacheKey, {
      image: qrImage.value,
      content: qrContent.value
    })
  } catch (error) {
    qrError.value = error.message || '二维码生成失败'
    qrContent.value = fallbackContent
    qrImage.value = ''
    if (!qrContent.value) appStore.showToast('二维码生成失败，请复制链接导入', 'error')
  } finally {
    qrLoading.value = false
  }
}

async function resetSubscribe() {
  if (!confirm('重置后旧的订阅链接将失效，确定重置？')) return
  try {
    await userApi.resetSecurity()
    appStore.showToast('重置成功，请重新导入订阅', 'success')
    user.fetchAll()
  } catch (e) {
    appStore.showToast(e.message, 'error')
  }
}

async function fetchAppVersion() {
  try {
    if (!user.isLoaded) {
      await user.fetchAll()
    }
    const url = user.subscribe?.subscribe_url || ''
    let token = ''
    const match = url.match(/token=([^&]+)/)
    if (match) {
      token = match[1]
    } else {
      const paths = url.split('/')
      token = paths[paths.length - 1] || ''
    }
    
    if (!token) return

    const res = await userApi.getAppVersion(token)
    if (res) {
      appLinks.value.android = res.android_download_url || ''
      appLinks.value.macos = res.macos_download_url || ''
      appLinks.value.windows = res.windows_download_url || ''
      appLinks.value.ios = res.macos_version || ''
    }
  } catch (error) {
    console.warn('Failed to fetch app version', error)
  }
}

onMounted(() => {
  if (!user.isLoaded) user.fetchAll()
  fetchRecommendedPlan()
  fetchAppVersion()
})
</script>
<style scoped>
.dashboard-page {
  width: 100%;
}
.dash-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 332px;
  gap: 20px;
  align-items: start;
}
.dash-main {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

/* Official Clients */
.official-clients {
  padding: 24px;
  background: var(--gradient-panel);
}
.clients-title {
  font-size: var(--fs-md);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
  margin: 0 0 16px;
}
.clients-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
}
.client-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 18px 12px;
  background: var(--c-bg-elevated);
  border-radius: var(--r-md);
  border: 1px solid var(--c-border);
  text-decoration: none;
  color: var(--c-text-1);
  transition: transform var(--t-fast), border-color var(--t-fast), box-shadow var(--t-fast), background var(--t-fast);
}
.client-item:hover:not(.disabled) {
  transform: translateY(-2px);
  background: var(--c-bg-card);
  box-shadow: var(--shadow-md);
  border-color: var(--c-primary);
}
.client-item.disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.client-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 10px;
}
.client-icon--ios {
  background: rgba(59, 130, 246, 0.12);
  color: #3b82f6;
}
.client-icon--android {
  background: rgba(34, 197, 94, 0.12);
  color: #22c55e;
}
.client-icon--macos {
  background: rgba(100, 116, 139, 0.14);
  color: var(--c-text-2);
}
.client-icon--windows {
  background: rgba(14, 165, 233, 0.12);
  color: #0ea5e9;
}
.client-name {
  font-size: var(--fs-sm);
  font-weight: var(--fw-semibold);
}
@media (max-width: 640px) {
  .clients-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
  }
}

/* Sub Hero */
.sub-hero {
  display: flex;
  align-items: stretch;
  background: linear-gradient(135deg, #a7f3d0 0%, #6ee7b7 100%);
  border-radius: var(--r-xl);
  padding: 26px 28px;
  gap: 24px;
  position: relative;
  overflow: hidden;
  box-shadow: var(--shadow-card);
}
.sub-hero__left {
  flex: 1;
  min-width: 0;
  color: #064e3b;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.user-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}
.user-header__meta {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  min-width: 0;
}
.user-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  font-weight: 800;
  color: #0d9488;
  overflow: hidden;
  box-shadow: var(--shadow-sm);
  flex-shrink: 0;
}
.user-avatar .avatar-text {
  font-size: 18px;
  font-weight: 800;
  color: #0d9488;
}
.user-name {
  font-size: 1.25rem;
  font-weight: 800;
  margin: 0;
  line-height: 1.3;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.hero-status {
  display: inline-flex;
  align-items: center;
  padding: 3px 10px;
  border-radius: var(--r-full);
  font-size: 11px;
  font-weight: 700;
  line-height: 1.25;
  white-space: nowrap;
}
.hero-status--active {
  background: rgba(6, 78, 59, 0.14);
  color: #064e3b;
}
.hero-status--warning {
  background: rgba(245, 158, 11, 0.22);
  color: #92400e;
}
.hero-status--danger {
  background: rgba(239, 68, 68, 0.18);
  color: #991b1b;
}
.hero-status--idle {
  background: rgba(255, 255, 255, 0.6);
  color: #475569;
}
.sub-info {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.sub-title-row {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.sub-label {
  font-size: var(--fs-xs);
  opacity: 0.78;
  font-weight: 600;
}
.sub-title {
  font-size: 1.65rem;
  font-weight: 800;
  margin-top: 2px;
  line-height: 1.2;
  letter-spacing: -0.02em;
}
.sub-traffic-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 5px 11px;
  border-radius: var(--r-full);
  background: rgba(255, 255, 255, 0.56);
  border: 1px solid rgba(255, 255, 255, 0.72);
  color: #065f46;
  font-size: var(--fs-xs);
  font-weight: 700;
  text-decoration: none;
  transition: background var(--t-fast), transform var(--t-fast);
}
.sub-traffic-link:hover {
  background: rgba(255, 255, 255, 0.85);
  color: #064e3b;
  transform: translateY(-1px);
}

/* Hero Traffic Card */
.hero-traffic-card {
  background: rgba(255, 255, 255, 0.66);
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255, 255, 255, 0.78);
  border-radius: var(--r-md);
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.hero-traffic-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.hero-traffic-main {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.hero-traffic-label {
  font-size: var(--fs-xs);
  font-weight: 600;
  color: #047857;
}
.hero-traffic-value-row {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.hero-traffic-value {
  font-size: 1.45rem;
  font-weight: 800;
  color: #064e3b;
  font-variant-numeric: tabular-nums;
  line-height: 1.15;
}
.hero-traffic-value.is-warning {
  color: #b45309;
}
.hero-traffic-value.is-danger,
.hero-traffic-value.is-exhausted {
  color: #dc2626;
}
.hero-traffic-pill {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  border-radius: var(--r-full);
  font-size: 11px;
  font-weight: 700;
  background: rgba(16, 185, 129, 0.16);
  color: #065f46;
}
.hero-traffic-pill.is-warning {
  background: rgba(245, 158, 11, 0.18);
  color: #b45309;
}
.hero-traffic-pill.is-danger,
.hero-traffic-pill.is-exhausted {
  background: rgba(239, 68, 68, 0.16);
  color: #dc2626;
}
.hero-traffic-summary {
  text-align: right;
  font-variant-numeric: tabular-nums;
}
.hero-traffic-ratio {
  font-size: var(--fs-xs);
  color: #065f46;
}
.hero-traffic-ratio strong {
  color: #064e3b;
  font-weight: 700;
}
.hero-traffic-split {
  font-size: 11px;
  color: #047857;
  opacity: 0.85;
  margin-top: 2px;
}
.hero-progress-track {
  height: 8px;
  width: 100%;
  border-radius: var(--r-full);
  background: rgba(6, 78, 59, 0.12);
  overflow: hidden;
}
.hero-progress-fill {
  height: 100%;
  border-radius: var(--r-full);
  background: linear-gradient(90deg, #0d9488 0%, #10b981 100%);
  transition: width 0.35s ease;
}
.hero-progress-fill.is-warning {
  background: linear-gradient(90deg, #d97706 0%, #f59e0b 100%);
}
.hero-progress-fill.is-danger,
.hero-progress-fill.is-exhausted {
  background: linear-gradient(90deg, #dc2626 0%, #ef4444 100%);
}

/* Hero Meta Grid (Expire + Traffic Reset) */
.hero-meta-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}
.hero-meta-card {
  background: rgba(255, 255, 255, 0.58);
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255, 255, 255, 0.72);
  border-radius: var(--r-md);
  padding: 11px 14px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.hero-meta-card__head {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 11px;
  font-weight: 600;
  color: #047857;
}
.hero-meta-card__val {
  font-size: var(--fs-base);
  font-weight: 800;
  color: #064e3b;
  font-variant-numeric: tabular-nums;
  line-height: 1.3;
}
.hero-meta-card__val.is-warning,
.hero-meta-card__val.is-soon {
  color: #b45309;
}
.hero-meta-card__val.is-expired {
  color: #dc2626;
}
.hero-meta-card__sub {
  font-size: 11px;
  color: #065f46;
  opacity: 0.85;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Recommend Card */
.sub-hero__right {
  width: 288px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
}
.recommend-card {
  background: var(--c-bg-card);
  border: 1px solid rgba(255, 255, 255, 0.5);
  border-radius: var(--r-lg);
  padding: 20px;
  width: 100%;
  box-shadow: var(--shadow-md);
}
.recommend-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}
.recommend-tag {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  font-weight: 600;
}
.recommend-icon { color: var(--c-primary); }
.recommend-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: var(--c-primary-hover);
  margin: 0 0 14px;
  line-height: 1.35;
}
.recommend-price-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}
.recommend-price-row .price {
  font-size: 1.45rem;
  font-weight: 800;
  color: var(--c-text-1);
  font-variant-numeric: tabular-nums;
}
.recommend-price-row .currency {
  font-size: 0.95rem;
}
.recommend-footer {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  text-align: center;
  padding-top: 12px;
  border-top: 1px dashed var(--c-border);
}

/* App Tutorials */
.app-tutorials {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}
.app-card {
  position: relative;
  border-radius: var(--r-lg);
  padding: 20px;
  display: flex;
  flex-direction: column;
  text-decoration: none;
  overflow: hidden;
  transition: transform var(--t-base), box-shadow var(--t-base);
}
.app-card:hover {
  transform: translateY(-3px);
  box-shadow: var(--shadow-md);
}
.app-card--ios {
  background: linear-gradient(135deg, #c4b5fd 0%, #a78bfa 100%);
  color: #4c1d95;
}
.app-card--windows {
  background: linear-gradient(135deg, #bae6fd 0%, #7dd3fc 100%);
  color: #0c4a6e;
}
.app-card--android {
  background: linear-gradient(135deg, #a7f3d0 0%, #6ee7b7 100%);
  color: #064e3b;
}
.app-tag {
  position: absolute;
  top: 14px; left: 14px;
  background: rgba(255, 255, 255, 0.72);
  padding: 2px 9px;
  border-radius: var(--r-full);
  font-size: 11px;
  font-weight: 700;
}
.app-card--ios .app-tag { color: #dc2626; }
.app-card--windows .app-tag { color: #0284c7; }
.app-icon-wrap {
  display: flex;
  justify-content: center;
  margin: 14px 0 18px;
}
.app-logo {
  width: 44px; height: 44px;
  opacity: 0.85;
}
.app-info {
  margin-bottom: 18px;
}
.app-info h3 {
  font-size: 1rem;
  font-weight: 800;
  margin: 0 0 4px;
  text-align: center;
  line-height: 1.35;
}
.app-info p {
  font-size: var(--fs-xs);
  opacity: 0.85;
  margin: 0;
  text-align: center;
}
.app-action {
  margin-top: auto;
  padding-top: 14px;
  border-top: 1px solid rgba(0, 0, 0, 0.08);
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: var(--fs-xs);
  font-weight: 600;
}

/* Import Section */
.import-section {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 22px 24px;
  gap: 20px;
  border-radius: var(--r-lg);
  background: var(--gradient-panel);
}
.import-left {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.import-title {
  font-size: var(--fs-md);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
  margin: 0;
}
.import-desc {
  color: var(--c-text-2);
  font-size: var(--fs-sm);
  margin: 0;
  line-height: 1.5;
}
.import-cta {
  padding: 10px 22px;
  border-radius: 10px;
  flex-shrink: 0;
}
.import-field label, .client-icons label {
  display: block;
  font-size: var(--fs-sm);
  color: var(--c-text-2);
  font-weight: 600;
}
.client-list {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}
.copyable-input {
  position: relative;
  cursor: pointer;
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  border-radius: var(--r-md);
  transition: all var(--t-fast);
  display: block; /* override flex */
}
.copyable-input:hover {
  border-color: var(--c-primary);
}
.copyable-input .form-input {
  width: 100%;
  padding: 12px 48px 12px 16px;
  background: transparent;
  border: none;
  color: var(--c-text-1);
  cursor: pointer;
  outline: none;
}
.copyable-input .copy-icon {
  position: absolute;
  right: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--c-text-1);
}
.client-svg {
  width: 22px;
  height: 22px;
}
.client-btn {
  width: 44px; height: 44px;
  border-radius: 12px;
  background: #fff;
  border: 1px solid var(--c-border);
  display: flex; align-items: center; justify-content: center;
  cursor: pointer;
  color: var(--c-text-1);
  transition: all var(--t-fast);
  box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}
.client-btn:hover {
  background: #fff;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.06);
  border-color: var(--c-border);
}

.import-right {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding-left: 32px;
  border-left: 1px dashed var(--c-border);
}
.qr-container {
  padding: 8px;
  background: #fff;
  border-radius: var(--r-md);
  box-shadow: var(--shadow-sm);
}
.qr-text {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  text-align: center;
  line-height: 1.5;
}

/* Invite Banner */
.invite-banner {
  background: linear-gradient(100deg, #f59e0b 0%, #ea580c 100%);
  border-radius: var(--r-xl);
  display: flex;
  position: relative;
  overflow: hidden;
  color: #fff;
  min-height: 196px;
  box-shadow: var(--shadow-card);
}
.invite-content {
  padding: 28px 30px;
  flex: 1;
  position: relative;
  z-index: 2;
}
.invite-content h2 {
  font-size: 1.65rem;
  font-weight: 800;
  margin: 0 0 14px;
  line-height: 1.25;
}
.invite-tags {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
}
.tag-percent {
  background: #fff;
  color: #ea580c;
  padding: 4px 14px;
  border-radius: var(--r-full);
  font-size: 1.35rem;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
}
.tag-percent small { font-size: 0.9rem; }
.tag-label {
  background: rgba(0, 0, 0, 0.25);
  padding: 5px 14px;
  border-radius: var(--r-full);
  font-size: var(--fs-xs);
  font-weight: 600;
}
.invite-content p {
  font-size: var(--fs-sm);
  opacity: 0.92;
  margin: 0 0 18px;
}
.invite-btn {
  background: #451a03;
  color: #fff;
  border: none;
  height: 40px;
  padding: 0 22px;
  border-radius: 10px;
  box-shadow: 0 6px 16px rgba(69, 26, 3, 0.24);
}
.invite-btn:hover {
  background: #78350f;
  color: #fff;
  box-shadow: 0 8px 20px rgba(69, 26, 3, 0.32);
}
.invite-image {
  position: absolute;
  right: -12px;
  bottom: -16px;
  width: 280px;
  height: 220px;
  z-index: 1;
  pointer-events: none;
}
.invite-image img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

/* Sidebar Promo */
.dash-sidebar {
  display: flex;
  flex-direction: column;
  position: sticky;
  top: calc(var(--topbar-h, 68px) + 20px);
}
.promo-card {
  padding: 22px;
  border-radius: var(--r-xl);
}
.promo-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.promo-header h3 {
  margin: 0;
  font-size: var(--fs-md);
  color: var(--c-text-1);
}
.promo-graphic {
  position: relative;
  border-radius: var(--r-lg);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 22px 18px 20px;
  background: linear-gradient(160deg, #fda4af 0%, #f43f5e 100%);
}
.promo-img {
  width: 100%;
  max-width: 172px;
  height: auto;
  margin-bottom: 14px;
  position: relative;
  z-index: 1;
  filter: drop-shadow(0 10px 20px rgba(190, 18, 60, 0.35));
}
.promo-overlay {
  text-align: center;
  position: relative;
  z-index: 2;
  margin-bottom: 18px;
}
.promo-timer {
  display: inline-block;
  font-size: var(--fs-xs);
  font-weight: 700;
  color: #fff;
  background: rgba(255, 255, 255, 0.22);
  padding: 4px 12px;
  border-radius: var(--r-full);
  margin-bottom: 10px;
  letter-spacing: 0.03em;
}
.promo-price {
  font-size: 2.5rem;
  font-weight: 800;
  color: #fff;
  text-shadow: 0 2px 10px rgba(190, 18, 60, 0.4);
  line-height: 1.05;
  margin-bottom: 8px;
  font-variant-numeric: tabular-nums;
}
.promo-price small {
  font-size: 1.1rem;
  font-weight: 700;
}
.promo-desc {
  font-size: var(--fs-sm);
  color: rgba(255, 255, 255, 0.94);
  font-weight: 600;
  line-height: 1.4;
}
.promo-btn {
  background: #fff;
  color: #e11d48;
  border: none;
  width: 100%;
  border-radius: var(--r-full);
  height: 42px;
  font-size: var(--fs-sm);
  font-weight: 700;
  position: relative;
  z-index: 2;
  box-shadow: 0 8px 18px rgba(136, 19, 55, 0.22);
}
.promo-btn:hover:not(:disabled) {
  background: #fff5f7;
  color: #be123c;
  box-shadow: 0 10px 22px rgba(136, 19, 55, 0.3);
}

/* Notice Bell Button */
.notice-bell-btn {
  position: relative;
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 8px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all var(--t-fast);
}
.notice-bell-btn:hover {
  background: rgba(0,0,0,0.05);
}
.notice-badge {
  position: absolute;
  top: 6px;
  right: 6px;
  width: 8px;
  height: 8px;
  background-color: #ef4444;
  border-radius: 50%;
  border: 2px solid #fff;
}

/* Notice Drawer */
.notice-drawer-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  backdrop-filter: blur(2px);
  z-index: 1000;
}
.notice-drawer {
  position: fixed;
  top: 0;
  right: 0;
  bottom: 0;
  width: 400px;
  max-width: 100vw;
  background: var(--c-bg-base);
  box-shadow: var(--shadow-lg);
  z-index: 1001;
  transform: translateX(100%);
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  flex-direction: column;
}
.notice-drawer--open {
  transform: translateX(0);
}
.notice-drawer__header {
  display: flex;
  align-items: center;
  padding: 24px;
  border-bottom: 1px solid var(--c-border);
  gap: 16px;
}
.notice-drawer__close {
  background: transparent;
  border: none;
  cursor: pointer;
  color: var(--c-text-2);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 4px;
  border-radius: var(--r-sm);
  transition: all var(--t-fast);
}
.notice-drawer__close:hover {
  background: var(--c-bg-hover);
  color: var(--c-text-1);
}
.notice-drawer__title {
  font-size: 1.1rem;
  font-weight: 800;
  margin: 0;
  color: var(--c-text-1);
}
.notice-drawer__body {
  flex: 1;
  overflow-y: auto;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.notice-empty {
  text-align: center;
  color: var(--c-text-3);
  padding: 40px 0;
}
.notice-item {
  background: var(--c-bg-card);
  border-radius: var(--r-md);
  padding: 16px;
  border: 1px solid var(--c-border);
}
.notice-item__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  cursor: pointer;
  user-select: none;
}
.notice-item__title {
  font-weight: 700;
  color: var(--c-text-1);
  font-size: var(--fs-base);
}
.notice-item__icon {
  color: var(--c-text-3);
  transition: transform var(--t-fast);
}
.notice-item__date {
  font-size: 12px;
  color: var(--c-text-3);
  margin-top: 4px;
}
.notice-item__content {
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px dashed var(--c-border);
  font-size: var(--fs-sm);
  color: var(--c-text-2);
  line-height: 1.6;
}

.notice-expand-enter-active,
.notice-expand-leave-active {
  transition: all 0.2s ease-out;
  overflow: hidden;
}
.notice-expand-enter-from,
.notice-expand-leave-to {
  opacity: 0;
  max-height: 0;
  padding-top: 0;
  margin-top: 0;
  border-color: transparent;
}
.notice-expand-enter-to,
.notice-expand-leave-from {
  opacity: 1;
  max-height: 1000px; /* arbitrary large value */
}

@media (max-width: 1080px) {
  .dash-layout { grid-template-columns: 1fr; }
  .dash-sidebar { position: static; }
  .app-tutorials { grid-template-columns: 1fr; }
  .import-section { flex-direction: column; align-items: stretch; }
  .import-cta { width: 100%; }
  .sub-hero { flex-direction: column; padding: 22px 20px; }
  .sub-hero__right { width: 100%; }
}
@media (max-width: 640px) {
  .invite-content { padding: 22px 20px; }
  .invite-image { width: 180px; height: 150px; opacity: 0.32; }
  .hero-traffic-summary { text-align: left; }
}
@media (max-width: 480px) {
  .hero-meta-grid { grid-template-columns: 1fr; }
}

/* QR Modal Styles */
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(15, 23, 42, 0.52);
  backdrop-filter: blur(8px);
}
.qr-modal {
  width: min(460px, 100%);
  background: var(--c-bg-card);
  border: 1px solid var(--c-border);
  border-radius: var(--r-lg);
  box-shadow: var(--shadow-lg);
  overflow: hidden;
}
.qr-modal__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding: 18px 24px 16px;
  border-bottom: 1px solid var(--c-border);
}
.qr-modal__header h3 {
  margin: 0 0 4px;
  color: var(--c-text-1);
  font-size: var(--fs-md);
  font-weight: 700;
}
.qr-modal__header p {
  margin: 0;
  color: var(--c-text-3);
  font-size: var(--fs-xs);
}
.qr-modal__close {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--c-text-3);
  border-radius: 8px;
  background: transparent;
  border: none;
  cursor: pointer;
  transition: all 0.2s;
}
.qr-modal__close:hover {
  color: var(--c-text-1);
  background: var(--c-bg-hover);
}
.qr-modal__body {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
  padding: 22px 24px;
}
.qr-modal__code {
  width: 260px;
  height: 260px;
  padding: 12px;
  box-sizing: border-box;
  background: #fff;
  border-radius: 12px;
  border: 1px solid var(--c-border);
  display: flex;
  align-items: center;
  justify-content: center;
}
.qr-modal__image {
  display: block;
  width: 100%;
  height: 100%;
  image-rendering: pixelated;
}
.qr-modal__empty {
  color: #64748b;
  font-size: 0.875rem;
}
.qr-modal__targets {
  width: 100%;
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 8px;
}
.qr-target {
  height: 32px;
  padding: 0 12px;
  border-radius: 999px;
  border: 1px solid var(--c-border);
  background: var(--c-bg-elevated);
  color: var(--c-text-2);
  font-size: 0.8125rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}
.qr-target:hover {
  border-color: var(--c-primary);
  color: var(--c-primary);
}
.qr-target--active {
  border-color: var(--c-primary);
  background: var(--c-primary);
  color: #fff;
}
.qr-target--active:hover {
  color: #fff;
}
.qr-modal__actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 16px 24px 18px;
  border-top: 1px solid var(--c-border);
  background: var(--c-bg-elevated);
}
</style>
