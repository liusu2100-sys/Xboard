<template>
  <div v-if="show" class="sub-modal-overlay" @click.self="close">
    <div class="sub-modal" role="dialog" aria-modal="true" aria-label="导入订阅">
      <div class="sub-modal__header">
        <div>
          <h3 class="sub-modal__title">导入订阅</h3>
          <p class="sub-modal__subtitle">选择您的设备平台，一键唤起客户端导入配置</p>
        </div>
        <button class="sub-modal__close" type="button" @click="close" aria-label="关闭">
          <Icon name="x" :size="20" />
        </button>
      </div>

      <div class="sub-modal__body">
        <!-- Top Actions -->
        <div class="sub-modal__actions">
          <button type="button" class="action-btn" @click="copySubscribe">
            <div class="action-btn__icon action-btn__icon--copy">
              <Icon name="copy" :size="20" />
            </div>
            <div class="action-btn__text">
              <div class="action-btn__title">复制订阅地址</div>
              <div class="action-btn__desc">复制通用订阅链接到剪贴板</div>
            </div>
          </button>

          <button type="button" class="action-btn" @click="$emit('open-qr')">
            <div class="action-btn__icon action-btn__icon--qr">
              <Icon name="qr" :size="20" />
            </div>
            <div class="action-btn__text">
              <div class="action-btn__title">扫描二维码订阅</div>
              <div class="action-btn__desc">使用客户端扫描二维码快速导入</div>
            </div>
          </button>
        </div>

        <!-- OS Tabs -->
        <div class="sub-modal__tabs-wrapper">
          <div class="sub-modal__tabs" role="tablist">
            <button
              v-for="tab in modalTabs"
              :key="tab.id"
              type="button"
              role="tab"
              :aria-selected="activeOs === tab.id"
              class="os-tab"
              :class="{ 'os-tab--active': activeOs === tab.id }"
              @click="activeOs = tab.id"
            >
              <ClientIcon :name="tab.id" :size="15" />
              <span>{{ tab.name }}</span>
              <span v-if="detectedOs === tab.id" class="os-tab__dot" title="当前设备"></span>
            </button>
          </div>
        </div>

        <!-- Clients Grid -->
        <div class="sub-modal__clients-section">
          <div class="os-title-row">
            <h4 class="os-title">{{ activeOsName }} 推荐客户端</h4>
            <span class="os-hint">点击一键导入，右上角可复制专属链接</span>
          </div>
          <div class="clients-grid">
            <div
              v-for="client in activeClients"
              :key="client.id"
              class="client-card"
              role="button"
              tabindex="0"
              @click="importConfig(client)"
              @keydown.enter.prevent="importConfig(client)"
              @keydown.space.prevent="importConfig(client)"
            >
              <button
                type="button"
                class="client-copy-btn"
                :title="`复制 ${client.name} 专属订阅链接`"
                @click.stop="copyClientUrl(client)"
              >
                <Icon :name="copiedClientId === client.id ? 'check' : 'copy'" :size="13" />
              </button>
              <div class="client-icon">
                <ClientIcon :name="client.id" :size="28" />
              </div>
              <div class="client-name">{{ client.name }}</div>
              <div class="client-sub">{{ client.subtitle }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import Icon from '@/components/ui/Icon.vue'
import ClientIcon from '@/components/ui/ClientIcon.vue'
import { copyText } from '@/utils/clipboard'
import { useAppStore } from '@/stores/app'
import {
  OS_TABS,
  detectUserOs,
  getClientsForOs,
  isAllowedImportUri,
  normalizeSubscribeUrl
} from '@/utils/subscribeClients'

const props = defineProps({
  show: { type: Boolean, default: false },
  subscribeUrl: { type: String, default: '' },
  subscribeName: { type: String, default: 'Rocket' }
})

const emit = defineEmits(['update:show', 'open-qr'])

const appStore = useAppStore()
const modalTabs = OS_TABS.filter((tab) => tab.id !== 'popular')
const detectedOs = detectUserOs()
const activeOs = ref(detectedOs || 'ios')
const copiedClientId = ref('')

const normalizedUrl = computed(() => normalizeSubscribeUrl(props.subscribeUrl))

const activeOsName = computed(() => {
  return modalTabs.find((t) => t.id === activeOs.value)?.name || 'iOS'
})

const activeClients = computed(() => {
  return getClientsForOs(activeOs.value, normalizedUrl.value, props.subscribeName)
})

function close() {
  emit('update:show', false)
}

async function copySubscribe() {
  if (!normalizedUrl.value) return appStore.showToast('暂无订阅链接', 'warning')
  const ok = await copyText(normalizedUrl.value)
  appStore.showToast(ok ? '已复制订阅地址到剪贴板' : '复制失败，请手动复制', ok ? 'success' : 'error')
}

async function copyClientUrl(client) {
  if (!client.flaggedUrl) return appStore.showToast('暂无可用订阅链接', 'warning')
  const ok = await copyText(client.flaggedUrl)
  if (ok) {
    copiedClientId.value = client.id
    appStore.showToast(`已复制 ${client.name} 专属订阅链接`, 'success')
    setTimeout(() => {
      if (copiedClientId.value === client.id) copiedClientId.value = ''
    }, 1800)
  } else {
    appStore.showToast('复制失败，请手动复制', 'error')
  }
}

function importConfig(client) {
  if (!client?.importLink || !isAllowedImportUri(client.importLink)) {
    return appStore.showToast('暂无可用订阅链接，请先购买订阅套餐', 'warning')
  }
  copyText(client.flaggedUrl || normalizedUrl.value)
  appStore.showToast(`正在唤起 ${client.name} 导入订阅，同时已为您复制专属链接`, 'success')
  window.location.href = client.importLink
}
</script>

<style scoped>
.sub-modal-overlay {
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

.sub-modal {
  width: min(820px, 100%);
  max-height: 88vh;
  background: var(--c-bg-card);
  border-radius: var(--r-xl);
  box-shadow: var(--shadow-lg);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--c-border);
}

.sub-modal__header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  padding: 20px 28px 16px;
  border-bottom: 1px solid var(--c-border);
}

.sub-modal__title {
  font-size: var(--fs-lg);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
  margin: 0;
}

.sub-modal__subtitle {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  margin: 4px 0 0;
}

.sub-modal__close {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: var(--c-text-3);
  cursor: pointer;
  background: transparent;
  border: none;
  border-radius: var(--r-sm);
  transition: all var(--t-fast);
  flex-shrink: 0;
}
.sub-modal__close:hover {
  background: var(--c-bg-hover);
  color: var(--c-text-1);
}

.sub-modal__body {
  padding: 22px 28px 28px;
  display: flex;
  flex-direction: column;
  gap: 20px;
  overflow-y: auto;
}

/* Action Buttons */
.sub-modal__actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 14px;
  width: 100%;
  padding: 14px 18px;
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  border-radius: var(--r-md);
  cursor: pointer;
  transition: all var(--t-fast);
  text-align: left;
}
.action-btn:hover {
  background: var(--c-bg-card);
  border-color: var(--c-primary);
  box-shadow: var(--shadow-md);
  transform: translateY(-1px);
}

.action-btn__icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.action-btn__icon--copy {
  background: rgba(59, 130, 246, 0.14);
  color: var(--c-info);
}
.action-btn__icon--qr {
  background: rgba(16, 185, 129, 0.14);
  color: var(--c-success);
}

.action-btn__text {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

.action-btn__title {
  font-size: var(--fs-sm);
  font-weight: var(--fw-semibold);
  color: var(--c-text-1);
}

.action-btn__desc {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
}

/* OS Tabs */
.sub-modal__tabs-wrapper {
  display: flex;
  justify-content: center;
}

.sub-modal__tabs {
  display: inline-flex;
  flex-wrap: wrap;
  justify-content: center;
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  border-radius: var(--r-full);
  padding: 5px;
  gap: 4px;
}

.os-tab {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 7px 16px;
  border: 1px solid transparent;
  border-radius: var(--r-full);
  background: transparent;
  cursor: pointer;
  color: var(--c-text-2);
  font-size: var(--fs-sm);
  font-weight: var(--fw-medium);
  transition: all var(--t-fast);
}

.os-tab:hover {
  color: var(--c-text-1);
}

.os-tab--active {
  background: var(--c-bg-card);
  color: var(--c-primary-hover);
  border-color: color-mix(in srgb, var(--c-primary) 35%, transparent);
  box-shadow: var(--shadow-sm);
  font-weight: var(--fw-semibold);
}

.os-tab__dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--c-primary);
}

/* Clients Grid */
.sub-modal__clients-section {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.os-title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.os-title {
  font-size: var(--fs-base);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
  margin: 0;
}

.os-hint {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
}

.clients-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(128px, 1fr));
  gap: 12px;
}

.client-card {
  position: relative;
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  border-radius: var(--r-md);
  padding: 18px 10px 14px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  cursor: pointer;
  transition: all var(--t-fast);
}

.client-card:hover {
  transform: translateY(-2px);
  background: var(--c-bg-card);
  box-shadow: var(--shadow-md);
  border-color: var(--c-primary);
}

.client-copy-btn {
  position: absolute;
  top: 7px;
  right: 7px;
  width: 24px;
  height: 24px;
  border-radius: 6px;
  border: 1px solid transparent;
  background: transparent;
  color: var(--c-text-3);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  opacity: 0.7;
  transition: all var(--t-fast);
}

.client-card:hover .client-copy-btn {
  opacity: 1;
}

.client-copy-btn:hover {
  background: var(--c-primary-light);
  color: var(--c-primary-hover);
  border-color: color-mix(in srgb, var(--c-primary) 30%, transparent);
}

.client-icon {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  background: var(--c-bg-card);
  border: 1px solid var(--c-border);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 2px;
}

.client-name {
  font-size: var(--fs-xs);
  font-weight: var(--fw-semibold);
  color: var(--c-text-1);
  text-align: center;
  line-height: 1.3;
}

.client-sub {
  font-size: 11px;
  color: var(--c-text-3);
  text-align: center;
  line-height: 1.2;
}

@media (max-width: 640px) {
  .sub-modal {
    max-height: 90vh;
    border-radius: var(--r-lg);
  }
  .sub-modal__header {
    padding: 18px 20px 14px;
  }
  .sub-modal__body {
    padding: 18px 20px 22px;
  }
  .sub-modal__actions {
    grid-template-columns: 1fr;
  }
  .clients-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
  }
}
</style>
