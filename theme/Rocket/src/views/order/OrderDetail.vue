<template>
  <div class="page order-detail-page">
    <div class="page-header">
      <button type="button" class="btn-back" @click="router.push('/order')">
        <Icon name="arrow-left" :size="18" />
        <span>返回订单列表</span>
      </button>
      <h2 class="page-title">订单详情</h2>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="loading-state">
      <div class="anim-spin"><Icon name="loader" :size="32" /></div>
      <p>正在获取订单信息...</p>
    </div>

    <div v-else-if="error" class="error-state">
      <Icon name="alert-circle" :size="32" class="text-danger" />
      <p>{{ error }}</p>
      <button type="button" class="btn btn--primary" @click="fetchDetail()">重试</button>
    </div>

    <div v-else-if="order" class="order-content">
      <div class="order-grid">
        <!-- Left: Order Info -->
        <div class="card order-info">
          <div class="card-header">
            <div class="order-no-wrap">
              <span class="order-no-label">订单编号</span>
              <h3>{{ order.trade_no }}</h3>
            </div>
            <span class="order-status" :class="getStatusClass(order.status)">
              {{ getStatusText(order.status) }}
            </span>
          </div>

          <div class="info-list">
            <div class="info-row">
              <span class="label">套餐名称</span>
              <span class="value">{{ order.plan ? order.plan.name : '未知套餐' }}</span>
            </div>
            <div class="info-row">
              <span class="label">订阅周期</span>
              <span class="value">{{ getPeriodName(order.period) }}</span>
            </div>
            <div class="info-row">
              <span class="label">订单金额</span>
              <span class="value">¥{{ formatYuan(order.total_amount) }}</span>
            </div>
            <div class="info-row" v-if="Number(order.handling_amount || 0) > 0">
              <span class="label">支付手续费</span>
              <span class="value">¥{{ formatYuan(order.handling_amount) }}</span>
            </div>
            <div class="info-row">
              <span class="label">实付总额</span>
              <span class="value price">¥{{ formatYuan(payableAmount) }}</span>
            </div>
            <div class="info-row">
              <span class="label">下单时间</span>
              <span class="value">{{ formatDate(order.created_at) }}</span>
            </div>
            <div class="info-row" v-if="order.paid_at">
              <span class="label">支付时间</span>
              <span class="value">{{ formatDate(order.paid_at) }}</span>
            </div>
          </div>
        </div>

        <!-- Right: Pending Checkout -->
        <div class="card checkout-section" v-if="order.status === 0">
          <h3>{{ awaitingPayment ? '等待支付确认' : '支付订单' }}</h3>

          <!-- Live polling banner when awaiting payment -->
          <div v-if="awaitingPayment" class="awaiting-banner">
            <div class="awaiting-banner__head">
              <span class="poll-dot"></span>
              <strong>正在实时监测支付结果...</strong>
            </div>
            <p class="awaiting-banner__desc">
              请在新打开的支付页面完成付款。付款完成后，本页将在数秒内自动更新并提示支付成功，无需手动刷新。
            </p>
            <div class="awaiting-banner__actions">
              <button type="button" class="btn btn--primary btn--sm" :disabled="checkingNow" @click="manualCheckStatus">
                <Icon name="refresh" :size="14" :class="{ 'anim-spin': checkingNow }" />
                <span>{{ checkingNow ? '查询中...' : '我已完成支付' }}</span>
              </button>
              <button
                v-if="qrText"
                type="button"
                class="btn btn--outline btn--sm"
                @click="openQrModal(qrText)"
              >
                <Icon name="qr" :size="14" />
                <span>查看支付二维码</span>
              </button>
              <button
                v-if="lastPayUrl"
                type="button"
                class="btn btn--outline btn--sm"
                @click="reopenPayUrl"
              >
                <Icon name="arrow-up-right" :size="14" />
                <span>重新打开支付页</span>
              </button>
            </div>
          </div>

          <div v-if="isFreeOrder" class="free-order-note">
            该订单无需支付，确认后将自动开通套餐。
          </div>

          <div class="payment-methods" v-else-if="paymentMethods.length > 0">
            <label class="form-label">选择支付方式</label>
            <div class="method-grid">
              <button
                v-for="method in paymentMethods"
                :key="method.id"
                type="button"
                class="method-card"
                :class="{ 'method-card--active': selectedPaymentId === method.id }"
                @click="selectedPaymentId = method.id"
              >
                <div class="method-icon">
                  <Icon name="credit-card" :size="22" />
                </div>
                <span class="method-name">{{ method.name }}</span>
              </button>
            </div>
          </div>
          <div v-else class="empty-payment">
            该站点尚未配置任何支付方式。
          </div>

          <div class="checkout-footer">
            <div class="checkout-total">
              <span>实付金额</span>
              <span class="total-price">¥{{ formatYuan(payableAmount) }}</span>
            </div>
            <button
              type="button"
              class="btn btn--primary btn--lg w-full"
              :disabled="(!isFreeOrder && !selectedPaymentId) || processing"
              @click="handleCheckout"
            >
              <span v-if="processing" class="anim-spin">⟳</span>
              <span>{{ isFreeOrder ? '立即开通' : (awaitingPayment ? '重新发起支付' : '立即支付') }}</span>
            </button>
            <button
              type="button"
              class="btn btn--outline btn--lg w-full mt-2"
              :disabled="processing"
              @click="showCancelConfirm = true"
            >
              取消订单
            </button>
          </div>
        </div>

        <!-- Right: Processing / Activating (status === 1) -->
        <div class="card result-card result-card--processing" v-else-if="order.status === 1">
          <div class="result-icon result-icon--processing">
            <Icon name="loader" :size="30" class="anim-spin" />
          </div>
          <h3 class="result-title">支付成功，正在开通套餐...</h3>
          <p class="result-desc">
            已收到您的付款，系统正在为您激活订阅并分配流量，通常只需 1-3 秒。
          </p>
          <button type="button" class="btn btn--outline" :disabled="checkingNow" @click="manualCheckStatus">
            <Icon name="refresh" :size="15" :class="{ 'anim-spin': checkingNow }" />
            <span>{{ checkingNow ? '查询中...' : '刷新开通状态' }}</span>
          </button>
        </div>

        <!-- Right: Completed (status === 3) -->
        <div class="card result-card result-card--success" v-else-if="order.status === 3">
          <div class="result-icon result-icon--success">
            <Icon name="check-circle" :size="34" />
          </div>
          <h3 class="result-title">支付成功，套餐已开通</h3>
          <p class="result-desc">
            您的订单 <strong>{{ order.plan ? order.plan.name : '' }}</strong>（{{ getPeriodName(order.period) }}）已完成支付并生效，现在可以前往仪表盘或订阅中心导入客户端使用。
          </p>
          <div class="result-actions">
            <router-link to="/dashboard" class="btn btn--primary btn--lg w-full">
              前往仪表盘
            </router-link>
            <router-link to="/profile" class="btn btn--outline btn--lg w-full">
              前往订阅中心导入客户端
            </router-link>
          </div>
        </div>

        <!-- Right: Converted (status === 4) -->
        <div class="card result-card result-card--info" v-else-if="order.status === 4">
          <div class="result-icon result-icon--info">
            <Icon name="check-circle" :size="32" />
          </div>
          <h3 class="result-title">订单已完成折算</h3>
          <p class="result-desc">
            该订单已完成套餐折算处理，相关余额或订阅变更已同步至您的账号。
          </p>
          <div class="result-actions">
            <router-link to="/dashboard" class="btn btn--primary btn--lg w-full">前往仪表盘</router-link>
          </div>
        </div>

        <!-- Right: Cancelled (status === 2) -->
        <div class="card result-card result-card--cancelled" v-else-if="order.status === 2">
          <div class="result-icon result-icon--cancelled">
            <Icon name="alert-circle" :size="32" />
          </div>
          <h3 class="result-title">订单已取消</h3>
          <p class="result-desc">
            该订单已取消或超时关闭。如需购买订阅，请前往商店重新下单。
          </p>
          <div class="result-actions">
            <router-link to="/shop" class="btn btn--primary btn--lg w-full">重新选购套餐</router-link>
          </div>
        </div>
      </div>
    </div>

    <!-- Custom QR Code Payment Modal -->
    <Teleport to="body">
      <div v-if="showQrModal" class="modal-overlay" @click.self="showQrModal = false">
        <div class="modal-content qr-pay-modal" role="dialog" aria-modal="true" aria-label="扫码支付">
          <div class="modal-header">
            <h3>扫码支付</h3>
            <button type="button" class="close-btn" @click="showQrModal = false" aria-label="关闭">
              <Icon name="x" :size="20" />
            </button>
          </div>
          <div class="modal-body qr-pay-body">
            <div class="qr-amount-row">
              <span class="qr-amount-label">实付金额</span>
              <strong class="qr-amount-value">¥{{ formatYuan(payableAmount) }}</strong>
            </div>

            <div class="qr-box">
              <div v-if="qrLoading" class="qr-placeholder">
                <div class="anim-spin"><Icon name="loader" :size="28" /></div>
                <span>正在生成支付二维码...</span>
              </div>
              <div v-else-if="qrError" class="qr-placeholder qr-placeholder--error">
                <Icon name="alert-circle" :size="26" class="text-danger" />
                <span>{{ qrError }}</span>
                <button type="button" class="btn btn--outline btn--sm" @click="loadQrImage(qrText)">重试生成</button>
              </div>
              <img v-else-if="qrImage" :src="qrImage" alt="支付二维码" class="qr-image" />
            </div>

            <div class="qr-poll-hint">
              <span class="poll-dot"></span>
              <span>请使用对应支付 App 扫码付款，完成后本页将自动确认开通</span>
            </div>

            <div class="qr-actions">
              <button type="button" class="btn btn--primary w-full" :disabled="checkingNow" @click="manualCheckStatus">
                <Icon name="refresh" :size="15" :class="{ 'anim-spin': checkingNow }" />
                <span>{{ checkingNow ? '查询中...' : '我已完成支付' }}</span>
              </button>
              <div class="qr-actions-sub">
                <button
                  v-if="isAllowedPayUrl(qrText)"
                  type="button"
                  class="btn btn--outline btn--sm flex-1"
                  @click="openQrDirectLink"
                >
                  <Icon name="arrow-up-right" :size="14" />
                  <span>直接拉起支付</span>
                </button>
                <button type="button" class="btn btn--outline btn--sm flex-1" @click="copyQrText">
                  <Icon :name="qrCopied ? 'check' : 'copy'" :size="14" />
                  <span>{{ qrCopied ? '已复制链接' : '复制支付链接' }}</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Custom Cancel Confirmation Modal -->
    <Teleport to="body">
      <div v-if="showCancelConfirm" class="modal-overlay" @click.self="showCancelConfirm = false">
        <div class="modal-content confirm-modal" role="dialog" aria-modal="true" aria-label="取消订单">
          <div class="modal-header">
            <h3>取消订单</h3>
            <button type="button" class="close-btn" @click="showCancelConfirm = false" aria-label="关闭">
              <Icon name="x" :size="20" />
            </button>
          </div>
          <div class="modal-body">
            <p class="confirm-text">确定要取消订单 {{ order?.trade_no }} 吗？若您已付款请勿取消，可点击「我已完成支付」查询状态。</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn--outline" :disabled="processing" @click="showCancelConfirm = false">暂不取消</button>
            <button type="button" class="btn btn--danger" :disabled="processing" @click="handleCancel">
              <span v-if="processing" class="anim-spin">⟳</span>
              <span>确认取消</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, ref, watch, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Icon from '@/components/ui/Icon.vue'
import { getOrderDetail, getPaymentMethod, checkout, cancelOrder, checkOrder, getPaymentQrCode } from '@/api/user'
import { listFromPayload, objectFromPayload, unwrapPayload } from '@/api/normalizers'
import {
  isAllowedPayUrl,
  parseCheckoutResult,
  openPendingPayWindow,
  closePendingPayWindow,
  navigatePayWindow,
  consumePendingQr
} from '@/utils/paymentFlow'
import { useAppStore } from '@/stores/app'
import { useUserStore } from '@/stores/user'

const route = useRoute()
const router = useRouter()
const app = useAppStore()
const user = useUserStore()

const tradeNo = computed(() => String(route.params.tradeNo || ''))
const hasReturnSuccessSignal = computed(() => {
  const status = String(route.query.trade_status || '').toUpperCase()
  return status === 'TRADE_SUCCESS' || status === 'TRADE_FINISHED'
})
const loading = ref(true)
const error = ref(null)
const order = ref(null)

const paymentMethods = ref([])
const selectedPaymentId = ref(null)
const processing = ref(false)
const checkingNow = ref(false)
const awaitingPayment = ref(route.query.awaiting === '1' || hasReturnSuccessSignal.value)
const lastPayUrl = ref('')
const showCancelConfirm = ref(false)

// QR Payment Modal State
const showQrModal = ref(false)
const qrText = ref('')
const qrImage = ref('')
const qrLoading = ref(false)
const qrError = ref('')
const qrCopied = ref(false)

let pollTimer = null
let deferredInitTimer = null
let pollInFlight = false
let announcedCompletion = false
let isUnloading = false

const isFreeOrder = computed(() => Number(order.value?.total_amount || 0) <= 0)
const payableAmount = computed(() => {
  const base = Number(order.value?.total_amount || 0)
  const fee = Number(order.value?.handling_amount || 0)
  return base + fee
})

const periodDict = {
  month_price: '月付', monthly: '月付',
  quarter_price: '季付', quarterly: '季付',
  half_year_price: '半年付', half_yearly: '半年付',
  year_price: '年付', yearly: '年付',
  two_year_price: '两年付', two_yearly: '两年付',
  three_year_price: '三年付', three_yearly: '三年付',
  onetime_price: '一次性', onetime: '一次性',
  reset_price: '重置流量包', reset_traffic: '流量包'
}

function formatYuan(cents) {
  return (Number(cents || 0) / 100).toFixed(2)
}

function stopPolling() {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

function startPolling() {
  stopPolling()
  const status = order.value?.status
  if (status !== 0 && status !== 1) return

  const intervalMs = (status === 1 || awaitingPayment.value) ? 2500 : 4000
  pollTimer = setInterval(() => {
    if (document.visibilityState === 'hidden') return
    pollOrderStatus(false)
  }, intervalMs)
}

async function pollOrderStatus(isManual = false) {
  if (pollInFlight || !tradeNo.value) return
  pollInFlight = true
  if (isManual) checkingNow.value = true

  try {
    const res = await checkOrder(tradeNo.value)
    const rawStatus = unwrapPayload(res)
    const nextStatus = Number(rawStatus)
    if (!Number.isFinite(nextStatus)) return

    const prevStatus = order.value?.status
    if (nextStatus !== prevStatus) {
      await fetchDetail({ silent: true })
      if (nextStatus === 3 && !announcedCompletion) {
        announcedCompletion = true
        awaitingPayment.value = false
        showQrModal.value = false
        stopPolling()
        user.fetchAll().catch(() => {})
        app.showToast('支付成功！套餐已自动开通', 'success')
      } else if (nextStatus === 1) {
        showQrModal.value = false
        app.showToast('已收到付款，正在为您开通套餐...', 'success')
        startPolling()
      } else if (nextStatus === 2) {
        awaitingPayment.value = false
        showQrModal.value = false
        stopPolling()
        app.showToast('订单已取消', 'warning')
      } else if (nextStatus === 4) {
        awaitingPayment.value = false
        showQrModal.value = false
        stopPolling()
        user.fetchAll().catch(() => {})
        app.showToast('订单已完成折算', 'success')
      }
    } else if (isManual) {
      if (nextStatus === 3) {
        showQrModal.value = false
        app.showToast('订单已完成支付并开通', 'success')
        stopPolling()
      } else if (nextStatus === 1) {
        showQrModal.value = false
        app.showToast('已收到付款，套餐正在开通中，请稍候几秒', 'info')
      } else if (nextStatus === 0) {
        app.showToast('暂未检测到到账回调，如刚完成付款请稍等几秒再试', 'info')
      }
    }
  } catch {
    if (isManual) {
      app.showToast('查询订单状态失败，请稍后重试', 'error')
    }
  } finally {
    pollInFlight = false
    if (isManual) checkingNow.value = false
  }
}

function manualCheckStatus() {
  pollOrderStatus(true)
}

function clearDeferredInit() {
  if (deferredInitTimer) {
    clearTimeout(deferredInitTimer)
    deferredInitTimer = null
  }
}

function refreshOnReturn() {
  isUnloading = false
  clearDeferredInit()
  if (!order.value || error.value) {
    fetchDetail()
    return
  }
  if (order.value.status === 0 || order.value.status === 1) {
    pollOrderStatus(false)
  }
}

function handleVisibilityChange() {
  if (document.visibilityState === 'visible') {
    refreshOnReturn()
  }
}

function handlePageShow(event) {
  if (event?.persisted || !order.value || error.value || order.value?.status === 0 || order.value?.status === 1) {
    refreshOnReturn()
  }
}

function handlePageHide() {
  isUnloading = true
  clearDeferredInit()
}

async function fetchDetail({ silent = false } = {}) {
  if (!tradeNo.value) return
  if (!silent) {
    loading.value = true
    error.value = null
  }
  try {
    const res = await getOrderDetail(tradeNo.value)
    const data = objectFromPayload(res, null)
    order.value = data
    error.value = null

    if (data?.status === 0 && !isFreeOrder.value && paymentMethods.value.length === 0) {
      await fetchPaymentMethods()
    }

    if (data?.status === 0 || data?.status === 1) {
      if (hasReturnSuccessSignal.value) {
        awaitingPayment.value = true
      }
      startPolling()
    } else {
      stopPolling()
      showQrModal.value = false
      if (data?.status === 3) {
        awaitingPayment.value = false
        const shouldAnnounce = !silent && (route.query.awaiting === '1' || hasReturnSuccessSignal.value) && !announcedCompletion
        if (shouldAnnounce) {
          announcedCompletion = true
          user.fetchAll().catch(() => {})
          app.showToast('支付成功！套餐已自动开通', 'success')
        } else if (!silent) {
          user.fetchAll().catch(() => {})
        }
      }
    }
  } catch (err) {
    // 页面正在跳往支付网关导致请求被浏览器中止时，不覆盖为错误页，避免 Safari 返回看到报错
    if (!silent && !isUnloading) {
      error.value = err.message || '无法获取订单详情'
    }
  } finally {
    if (!silent) loading.value = false
  }
}

async function fetchPaymentMethods() {
  try {
    const res = await getPaymentMethod()
    paymentMethods.value = listFromPayload(res)
    if (paymentMethods.value.length > 0 && !selectedPaymentId.value) {
      const preferred = order.value?.payment_id
        ? paymentMethods.value.find((m) => String(m.id) === String(order.value.payment_id))
        : null
      selectedPaymentId.value = preferred ? preferred.id : paymentMethods.value[0].id
    }
  } catch {
    // Non-fatal: empty payment state will be displayed
  }
}

async function loadQrImage(text) {
  if (!text) return
  qrLoading.value = true
  qrError.value = ''
  try {
    const res = await getPaymentQrCode({ text, size: 280 })
    const img = res?.image || res?.data?.image || ''
    if (typeof img === 'string' && img.startsWith('data:image/svg+xml;base64,')) {
      qrImage.value = img
    } else {
      qrError.value = '二维码生成结果异常，请重试或直接打开支付链接'
    }
  } catch (err) {
    qrError.value = err?.message || '生成二维码失败，请重试'
  } finally {
    qrLoading.value = false
  }
}

function openQrModal(text) {
  const cleaned = String(text || '').trim()
  if (!cleaned) return
  qrText.value = cleaned
  qrCopied.value = false
  showQrModal.value = true
  awaitingPayment.value = true
  startPolling()
  loadQrImage(cleaned)
}

function openQrDirectLink() {
  if (!isAllowedPayUrl(qrText.value)) return
  if (!navigatePayWindow(null, qrText.value)) {
    window.location.href = qrText.value.trim()
  }
}

async function copyQrText() {
  if (!qrText.value) return
  try {
    await navigator.clipboard.writeText(qrText.value)
    qrCopied.value = true
    app.showToast('支付链接已复制', 'success')
    setTimeout(() => { qrCopied.value = false }, 2200)
  } catch {
    app.showToast('复制失败，请长按链接手动复制', 'warning')
  }
}

function reopenPayUrl() {
  if (!isAllowedPayUrl(lastPayUrl.value)) return
  if (!navigatePayWindow(null, lastPayUrl.value)) {
    window.location.href = lastPayUrl.value.trim()
  }
}

async function handleCheckout() {
  if (!isFreeOrder.value && !selectedPaymentId.value) return
  processing.value = true
  const preOpenedWin = !isFreeOrder.value ? openPendingPayWindow() : null
  let winNavigated = false

  try {
    const res = await checkout({
      trade_no: tradeNo.value,
      method: selectedPaymentId.value || ''
    })

    const { payType, payData } = parseCheckoutResult(res)

    if (payType === -1 || payData === true) {
      closePendingPayWindow(preOpenedWin)
      app.showToast('下单成功，正在开通套餐...', 'success')
      await fetchDetail({ silent: true })
      startPolling()
      return
    }

    if (payType === 0 && typeof payData === 'string' && payData.trim()) {
      closePendingPayWindow(preOpenedWin)
      openQrModal(payData.trim())
      return
    }

    if (typeof payData === 'string' && isAllowedPayUrl(payData)) {
      lastPayUrl.value = payData.trim()
      awaitingPayment.value = true
      startPolling()

      if (navigatePayWindow(preOpenedWin, payData)) {
        winNavigated = true
        app.showToast('已在新窗口打开支付页面，付款后本页将自动确认', 'success')
      } else {
        app.showToast('正在跳转支付页面...', 'success')
        isUnloading = true
        window.location.href = payData.trim()
      }
    } else {
      closePendingPayWindow(preOpenedWin)
      awaitingPayment.value = true
      startPolling()
      app.showToast('已发起支付请求，正在等待支付确认', 'success')
    }
  } catch (err) {
    if (!winNavigated) {
      closePendingPayWindow(preOpenedWin)
    }
    app.showToast(err.message || '发起支付失败', 'error')
  } finally {
    processing.value = false
  }
}

async function handleCancel() {
  processing.value = true
  try {
    await cancelOrder({ trade_no: tradeNo.value })
    showCancelConfirm.value = false
    showQrModal.value = false
    awaitingPayment.value = false
    stopPolling()
    app.showToast('订单已取消', 'success')
    await fetchDetail()
  } catch (err) {
    app.showToast(err.message || '取消订单失败', 'error')
  } finally {
    processing.value = false
  }
}

function getStatusText(status) {
  switch (status) {
    case 0: return '待支付'
    case 1: return '开通中'
    case 2: return '已取消'
    case 3: return '已完成'
    case 4: return '已折算'
    default: return '未知'
  }
}

function getStatusClass(status) {
  switch (status) {
    case 0: return 'status--pending'
    case 1: return 'status--processing'
    case 2: return 'status--cancelled'
    case 3: return 'status--completed'
    case 4: return 'status--converted'
    default: return 'status--unknown'
  }
}

function getPeriodName(period) {
  return periodDict[period] || period || '默认'
}

function formatDate(timestamp) {
  if (!timestamp) return '-'
  const date = new Date(timestamp * 1000)
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`
}

watch(
  () => route.params.tradeNo,
  (nextNo, prevNo) => {
    if (nextNo && nextNo !== prevNo) {
      announcedCompletion = false
      showQrModal.value = false
      qrText.value = ''
      qrImage.value = ''
      lastPayUrl.value = ''
      awaitingPayment.value = route.query.awaiting === '1' || hasReturnSuccessSignal.value
      fetchDetail()
    }
  }
)

onMounted(() => {
  const pendingQr = consumePendingQr(tradeNo.value)
  if (route.query.nav === '1') {
    // 移动端同页跳往支付网关前短暂延迟拉取详情，避免触发 499 请求中断
    deferredInitTimer = setTimeout(() => {
      deferredInitTimer = null
      if (!isUnloading) {
        fetchDetail()
      }
    }, 900)
  } else {
    fetchDetail().then(() => {
      if (pendingQr && order.value?.status === 0) {
        openQrModal(pendingQr)
      }
    })
  }
  document.addEventListener('visibilitychange', handleVisibilityChange)
  window.addEventListener('pageshow', handlePageShow)
  window.addEventListener('pagehide', handlePageHide)
})

onUnmounted(() => {
  stopPolling()
  clearDeferredInit()
  document.removeEventListener('visibilitychange', handleVisibilityChange)
  window.removeEventListener('pageshow', handlePageShow)
  window.removeEventListener('pagehide', handlePageHide)
})
</script>

<style scoped>
.order-detail-page { display: flex; flex-direction: column; gap: 20px; padding-bottom: 24px; }

.page-header { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; }
.btn-back {
  display: inline-flex; align-items: center; gap: 6px;
  color: var(--c-text-2); font-size: var(--fs-sm); font-weight: var(--fw-medium);
  background: transparent; border: none; padding: 0; cursor: pointer;
  transition: color var(--t-fast);
}
.btn-back:hover { color: var(--c-primary); }

.order-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
@media (min-width: 900px) {
  .order-grid { grid-template-columns: 3fr 2fr; align-items: start; }
}

/* Order Info */
.order-info .card-header {
  display: flex; justify-content: space-between; align-items: flex-start;
  flex-wrap: wrap; gap: 10px;
  margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px dashed var(--c-border);
}
.order-no-wrap { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
.order-no-label { font-size: var(--fs-xs); color: var(--c-text-3); }
.order-info h3 {
  font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, var(--font);
  font-size: var(--fs-base); font-weight: var(--fw-bold);
  color: var(--c-text-1); margin: 0; word-break: break-all;
}

.order-status {
  font-size: var(--fs-xs); font-weight: var(--fw-semibold);
  padding: 4px 12px; border-radius: var(--r-full); white-space: nowrap;
}
.status--pending { background: rgba(245, 158, 11, 0.12); color: var(--c-warning); border: 1px solid rgba(245, 158, 11, 0.24); }
.status--completed { background: rgba(16, 185, 129, 0.12); color: var(--c-success); border: 1px solid rgba(16, 185, 129, 0.24); }
.status--cancelled { background: var(--c-bg-hover); color: var(--c-text-3); border: 1px solid var(--c-border); }
.status--processing { background: rgba(59, 130, 246, 0.12); color: var(--c-info); border: 1px solid rgba(59, 130, 246, 0.24); }
.status--converted { background: rgba(139, 92, 246, 0.12); color: #8b5cf6; border: 1px solid rgba(139, 92, 246, 0.24); }

.info-list { display: flex; flex-direction: column; gap: 14px; }
.info-row { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
.info-row .label { color: var(--c-text-2); font-size: var(--fs-sm); }
.info-row .value { color: var(--c-text-1); font-weight: var(--fw-semibold); font-size: var(--fs-sm); font-variant-numeric: tabular-nums; text-align: right; }
.info-row .price { color: var(--c-primary); font-weight: 800; font-size: var(--fs-lg); }

/* Checkout Section */
.checkout-section h3 { font-size: var(--fs-lg); font-weight: var(--fw-bold); margin: 0 0 18px; color: var(--c-text-1); }
.form-label { display: block; font-size: var(--fs-sm); color: var(--c-text-2); margin-bottom: 10px; }

.awaiting-banner {
  padding: 16px;
  border-radius: var(--r-md);
  background: var(--c-primary-soft);
  border: 1px solid color-mix(in srgb, var(--c-primary) 35%, var(--c-border));
  margin-bottom: 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.awaiting-banner__head {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: var(--fs-sm);
  color: var(--c-text-1);
}
.poll-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--c-primary);
  box-shadow: 0 0 0 4px var(--c-primary-light);
  flex-shrink: 0;
}
.awaiting-banner__desc {
  margin: 0;
  font-size: var(--fs-xs);
  color: var(--c-text-2);
  line-height: 1.55;
}
.awaiting-banner__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.method-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 20px; }
.method-card {
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
  border: 1.5px solid var(--c-border); border-radius: var(--r-md); padding: 14px 12px;
  cursor: pointer; transition: all var(--t-fast); background: var(--c-bg-elevated);
  color: var(--c-text-1); font-size: var(--fs-sm); font-weight: var(--fw-medium);
}
.method-card:hover { border-color: var(--c-border-light); background: var(--c-bg-hover); }
.method-card--active { border-color: var(--c-primary); background: var(--c-primary-soft); color: var(--c-primary-hover); }
.method-icon { color: inherit; }
.method-name { text-align: center; }

.empty-payment, .free-order-note {
  color: var(--c-text-3); font-size: var(--fs-sm); padding: 18px; text-align: center;
  background: var(--c-bg-elevated); border-radius: var(--r-md); margin-bottom: 20px;
}
.free-order-note { color: var(--c-success); border: 1px solid rgba(16, 185, 129, 0.25); }

.checkout-footer {
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  padding: 20px; border-radius: var(--r-md); margin-top: auto;
}
.checkout-total { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 18px; color: var(--c-text-2); font-size: var(--fs-sm); }
.total-price { font-size: 1.75rem; font-weight: 800; color: var(--c-text-1); font-variant-numeric: tabular-nums; }

/* Result Cards (Success / Processing / Cancelled) */
.result-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 14px;
  padding: 28px 24px;
}
.result-icon {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}
.result-icon--success {
  background: rgba(16, 185, 129, 0.14);
  color: var(--c-success);
}
.result-icon--processing {
  background: rgba(59, 130, 246, 0.14);
  color: var(--c-info);
}
.result-icon--info {
  background: rgba(139, 92, 246, 0.14);
  color: #8b5cf6;
}
.result-icon--cancelled {
  background: var(--c-bg-hover);
  color: var(--c-text-3);
}
.result-title {
  margin: 0;
  font-size: var(--fs-lg);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
}
.result-desc {
  margin: 0;
  font-size: var(--fs-sm);
  color: var(--c-text-2);
  line-height: 1.6;
}
.result-actions {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-top: 6px;
}

.w-full { width: 100%; }
.flex-1 { flex: 1; }
.mt-2 { margin-top: 8px; }
.confirm-modal { max-width: 420px; }
.confirm-text {
  margin: 0;
  font-size: var(--fs-sm);
  color: var(--c-text-2);
  line-height: 1.65;
}

/* QR Payment Modal */
.qr-pay-modal { max-width: 390px; }
.qr-pay-body {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
}
.qr-amount-row {
  width: 100%;
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  padding: 10px 14px;
  border-radius: var(--r-md);
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
}
.qr-amount-label { font-size: var(--fs-sm); color: var(--c-text-2); }
.qr-amount-value {
  font-size: 1.35rem;
  font-weight: 800;
  color: var(--c-primary);
  font-variant-numeric: tabular-nums;
}
.qr-box {
  width: 244px;
  height: 244px;
  border-radius: var(--r-md);
  background: #ffffff;
  border: 1px solid var(--c-border);
  padding: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
}
.qr-image {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}
.qr-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  text-align: center;
  font-size: var(--fs-xs);
  color: #475569;
  padding: 12px;
}
.qr-placeholder--error { color: var(--c-danger); }
.qr-poll-hint {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: var(--fs-xs);
  color: var(--c-text-2);
  line-height: 1.5;
  text-align: left;
  width: 100%;
}
.qr-actions {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.qr-actions-sub {
  width: 100%;
  display: flex;
  gap: 8px;
}
</style>
