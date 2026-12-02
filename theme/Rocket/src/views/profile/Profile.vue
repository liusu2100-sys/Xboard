<template>
  <div class="page profile-page">
    <!-- Page Header -->
    <div class="profile-header anim-fade-up">
      <div class="page-header">
        <h1 class="page-title">账号设置</h1>
        <p class="page-desc">管理钱包余额、订阅导入、登录密码与设备会话</p>
      </div>
      <div class="account-chip">
        <div class="account-chip__avatar">{{ avatarInitial }}</div>
        <div class="account-chip__info">
          <div class="account-chip__name">{{ displayName }}</div>
          <div class="account-chip__email">{{ user.info?.email || '加载中...' }}</div>
        </div>
      </div>
    </div>

    <!-- Row 1: Wallet & Subscription Summary (Equal Height) -->
    <div class="profile-grid profile-grid--equal">
      <!-- 1. 我的钱包 -->
      <div class="card p-0 anim-fade-up wallet-card summary-card">
        <div class="wallet-bg"></div>
        <div class="summary-card__body relative z-10">
          <div class="summary-card__top">
            <div class="summary-card__title-wrap">
              <span class="summary-card__icon summary-card__icon--wallet">
                <Icon name="wallet" :size="18" />
              </span>
              <div>
                <h3 class="summary-card__title">我的钱包</h3>
                <p class="summary-card__sub">可用账户余额与推广佣金汇总</p>
              </div>
            </div>
          </div>

          <div class="wallet-main">
            <div class="wallet-balance">
              <span class="currency">¥</span>
              <span class="amount">{{ totalBalanceText }}</span>
            </div>
            <div class="wallet-stats">
              <div class="wallet-stat-pill">
                <div class="stat-label">账户余额</div>
                <div class="stat-val">¥{{ accountBalanceText }}</div>
              </div>
              <div class="wallet-stat-pill">
                <div class="stat-label">佣金余额</div>
                <div class="stat-val">¥{{ commissionBalanceText }}</div>
              </div>
            </div>
          </div>

          <div class="wallet-actions">
            <button type="button" class="btn btn--primary" @click="showRechargeModal = true">充值</button>
            <button type="button" class="btn btn--outline" @click="openTransferModal">佣金划转</button>
            <button type="button" class="btn btn--outline" @click="openWithdrawModal" :disabled="withdrawClosed">提现</button>
          </div>
        </div>
      </div>

      <!-- 2. 我的订阅 -->
      <div class="card p-0 anim-fade-up sub-card summary-card" style="animation-delay: 0.06s">
        <div class="sub-bg"></div>
        <div class="summary-card__body relative z-10">
          <div class="summary-card__top">
            <div class="summary-card__title-wrap">
              <span class="summary-card__icon summary-card__icon--sub">
                <Icon name="zap" :size="18" />
              </span>
              <div>
                <div class="flex items-center gap-2">
                  <h3 class="summary-card__title">我的订阅</h3>
                  <span class="badge" :class="subscriptionBadgeClass">{{ subscriptionStatusText }}</span>
                </div>
                <p class="summary-card__sub">当前套餐流量与到期状态</p>
              </div>
            </div>
            <router-link to="/shop" class="btn btn--sm" :class="hasSubscription ? 'btn--outline' : 'btn--primary'">
              {{ hasSubscription ? '续费 / 更换' : '立即订阅' }}
            </router-link>
          </div>

          <div class="sub-overview">
            <div class="sub-title">{{ planName }}</div>
            <div class="traffic-meter" v-if="trafficMetrics.total > 0">
              <div class="traffic-meter__labels">
                <span>
                  剩余可用
                  <strong class="text-1">{{ trafficMetrics.level === 'exhausted' ? '已耗尽' : trafficMetrics.remainingText }}</strong>
                  <span class="traffic-pct-tag" :class="`is-${trafficMetrics.level}`">
                    {{ trafficMetrics.overused ? '已超额' : `${trafficMetrics.remainingPercent}%` }}
                  </span>
                </span>
                <span class="text-3">已用 {{ trafficMetrics.usedText }} / {{ trafficMetrics.totalText }}</span>
              </div>
              <div class="traffic-bar">
                <div
                  class="traffic-bar__fill"
                  :class="trafficBarClass"
                  :style="{ width: `${trafficMetrics.remainingPercent}%` }"
                ></div>
              </div>
            </div>
            <p v-else class="text-xs text-3 m-0">当前尚未激活订阅套餐，购买套餐后即可获取全平台节点配置。</p>
          </div>

          <div class="sub-meta-grid">
            <div class="sub-meta-item">
              <span class="sub-meta-item__label">流量重置时间</span>
              <span class="sub-meta-item__value">{{ resetInfo.primary }}</span>
              <span class="sub-meta-item__sub">{{ resetInfo.secondary }}</span>
            </div>
            <div class="sub-meta-item">
              <span class="sub-meta-item__label">套餐到期时间</span>
              <span class="sub-meta-item__value">{{ expireInfo.primary }}</span>
              <span class="sub-meta-item__sub">{{ expireInfo.secondary }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Row 2: Full-width Subscription Center -->
    <div class="card p-0 anim-fade-up sub-center-card" style="animation-delay: 0.1s">
      <div class="card__header border-bottom sub-center-header">
        <div class="sub-center-header__left">
          <Icon name="link" :size="20" class="text-primary" />
          <h3 class="card__title">订阅中心</h3>
          <span class="badge badge--primary">一键导入 · 扫码订阅</span>
        </div>
        <div class="sub-center-header__actions">
          <router-link to="/knowledge" class="btn btn--outline btn--sm">
            <Icon name="book" :size="14" />
            <span>使用教程</span>
          </router-link>
          <button
            type="button"
            class="btn btn--outline btn--sm"
            :disabled="resetting || !subUrl"
            @click="confirmResetSubscription"
          >
            <Icon name="refresh" :size="14" :class="{ 'anim-spin': resetting }" />
            <span>{{ resetting ? '重置中...' : '重置订阅' }}</span>
          </button>
        </div>
      </div>

      <div class="sub-center-layout">
        <!-- Left Main Column: Link Bar + Client Import Grid -->
        <div class="sub-center-main">
          <!-- Subscribe Link Bar -->
          <div class="sub-link-section">
            <div class="section-row-head">
              <span class="section-label">通用订阅链接</span>
              <span class="text-xs text-3">请妥善保管，切勿公开泄露</span>
            </div>
            <div class="subscribe-link-box">
              <input
                type="text"
                readonly
                :value="subUrl || '暂无可用订阅链接'"
                class="sub-input"
                aria-label="通用订阅链接"
                @focus="selectInputText"
              />
              <button
                type="button"
                class="copy-btn"
                :class="{ 'copy-btn--copied': subCopied }"
                :disabled="!subUrl"
                @click="copySubLink"
              >
                <Icon :name="subCopied ? 'check' : 'copy'" :size="15" />
                <span>{{ subCopied ? '已复制' : '复制链接' }}</span>
              </button>
            </div>
          </div>

          <!-- Quick Import to Third-Party Clients -->
          <div class="import-section">
            <div class="import-header">
              <div class="import-header__title">
                <span class="section-label">快速导入到第三方客户端</span>
                <span v-if="detectedOsName" class="detected-os-pill">当前系统：{{ detectedOsName }}</span>
              </div>
              <div class="os-tabs" role="tablist" aria-label="选择客户端平台">
                <button
                  v-for="tab in osTabs"
                  :key="tab.id"
                  type="button"
                  role="tab"
                  :aria-selected="activeOs === tab.id"
                  class="os-tab-btn"
                  :class="{ 'os-tab-btn--active': activeOs === tab.id }"
                  @click="activeOs = tab.id"
                >
                  <ClientIcon :name="tab.id" :size="14" />
                  <span>{{ tab.name }}</span>
                  <span v-if="detectedOs === tab.id" class="os-tab-dot" title="当前设备平台"></span>
                </button>
              </div>
            </div>

            <div class="import-client-grid">
              <div
                v-for="client in visibleClients"
                :key="client.id"
                class="import-client-card"
                :class="{ 'import-client-card--disabled': !subUrl }"
                role="button"
                tabindex="0"
                :aria-disabled="!subUrl"
                @click="handleQuickImport(client)"
                @keydown.enter.prevent="handleQuickImport(client)"
                @keydown.space.prevent="handleQuickImport(client)"
              >
                <div class="import-client-card__icon">
                  <ClientIcon :name="client.id" :size="22" />
                </div>
                <div class="import-client-card__info">
                  <div class="import-client-card__name">{{ client.name }}</div>
                  <div class="import-client-card__meta">{{ client.subtitle }}</div>
                </div>
                <button
                  type="button"
                  class="import-client-card__copy"
                  :title="`复制 ${client.name} 专属订阅链接`"
                  :aria-label="`复制 ${client.name} 专属订阅链接`"
                  :disabled="!subUrl"
                  @click.stop="copyClientSubLink(client)"
                >
                  <Icon :name="copiedClientId === client.id ? 'check' : 'copy'" :size="14" />
                </button>
              </div>
            </div>

            <div class="import-tip">
              <Icon name="info" :size="15" class="import-tip__icon" />
              <span>点击客户端卡片即可自动唤起应用导入订阅；若设备尚未安装对应客户端，可点击卡片右侧图标复制该客户端专属链接手动添加。</span>
            </div>
          </div>
        </div>

        <!-- Right Side Panel: QR Code -->
        <div class="sub-center-qr">
          <div class="qr-panel">
            <div class="qr-panel__top">
              <span class="qr-panel__title">扫码导入</span>
              <div class="qr-select-wrap">
                <select
                  v-model="selectedQrKey"
                  class="qr-select"
                  aria-label="选择二维码对应的客户端"
                  @change="loadQrCode"
                >
                  <option v-for="option in qrTargetOptions" :key="option.key" :value="option.key">
                    {{ option.label }}
                  </option>
                </select>
                <Icon name="chevron-down" :size="14" class="qr-select-arrow" />
              </div>
            </div>

            <button
              type="button"
              class="qr-frame"
              :disabled="!qrUrl"
              title="点击放大二维码"
              @click="openQrModal"
            >
              <div v-if="qrLoading" class="qr-placeholder">生成中...</div>
              <img v-else-if="qrUrl" :src="qrUrl" :alt="`${activeQrOption.label} 订阅二维码`" />
              <div v-else class="qr-placeholder">{{ subUrl ? '二维码加载失败' : '暂无订阅' }}</div>
            </button>

            <p class="qr-caption">使用 <strong>{{ activeQrOption.label }}</strong> 扫描二维码导入</p>

            <div class="qr-actions">
              <button type="button" class="btn btn--outline btn--xs flex-1" :disabled="!qrUrl" @click="openQrModal">
                <Icon name="qr" :size="13" />
                <span>放大</span>
              </button>
              <button type="button" class="btn btn--outline btn--xs flex-1" :disabled="!subUrl" @click="copyCurrentQrLink">
                <Icon :name="qrCopied ? 'check' : 'copy'" :size="13" />
                <span>{{ qrCopied ? '已复制' : '复制链接' }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Row 3: Password Security & Notification / Telegram Settings -->
    <div class="profile-grid">
      <!-- 修改登录密码 -->
      <div class="card p-0 anim-fade-up pwd-card" style="animation-delay: 0.14s">
        <div class="card__header border-bottom">
          <Icon name="lock" :size="20" class="text-primary" />
          <h3 class="card__title">修改登录密码</h3>
        </div>
        <div class="card-body-pad">
          <div class="pwd-hint">
            <Icon name="shield" :size="16" class="text-primary" />
            <span>请使用不少于 8 位的强密码，定期更新有助于保障账号安全。</span>
          </div>

          <form @submit.prevent="handlePasswordChange" class="pwd-form">
            <div class="form-group">
              <label class="form-label" for="pwd-old">原登录密码</label>
              <div class="input-with-icon">
                <input
                  id="pwd-old"
                  :type="showOldPwd ? 'text' : 'password'"
                  v-model="pwdForm.old_password"
                  class="form-input pwd-input"
                  placeholder="请输入当前登录密码"
                  autocomplete="current-password"
                  required
                />
                <button
                  type="button"
                  class="eye-btn"
                  :aria-label="showOldPwd ? '隐藏原密码' : '显示原密码'"
                  @click="showOldPwd = !showOldPwd"
                >
                  <Icon :name="showOldPwd ? 'eye' : 'eye-off'" :size="16" />
                </button>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="pwd-new">新登录密码</label>
              <div class="input-with-icon">
                <input
                  id="pwd-new"
                  :type="showNewPwd ? 'text' : 'password'"
                  v-model="pwdForm.new_password"
                  class="form-input pwd-input"
                  placeholder="请输入至少 8 位新密码"
                  autocomplete="new-password"
                  minlength="8"
                  required
                />
                <button
                  type="button"
                  class="eye-btn"
                  :aria-label="showNewPwd ? '隐藏新密码' : '显示新密码'"
                  @click="showNewPwd = !showNewPwd"
                >
                  <Icon :name="showNewPwd ? 'eye' : 'eye-off'" :size="16" />
                </button>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="pwd-confirm">确认新密码</label>
              <div class="input-with-icon">
                <input
                  id="pwd-confirm"
                  :type="showConfirmPwd ? 'text' : 'password'"
                  v-model="pwdForm.confirm_password"
                  class="form-input pwd-input"
                  placeholder="请再次输入新密码"
                  autocomplete="new-password"
                  minlength="8"
                  required
                />
                <button
                  type="button"
                  class="eye-btn"
                  :aria-label="showConfirmPwd ? '隐藏确认密码' : '显示确认密码'"
                  @click="showConfirmPwd = !showConfirmPwd"
                >
                  <Icon :name="showConfirmPwd ? 'eye' : 'eye-off'" :size="16" />
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn--primary w-full pwd-submit" :disabled="pwdLoading">
              <span v-if="pwdLoading" class="anim-spin">⟳</span>
              <span>{{ pwdLoading ? '保存中...' : '确认修改密码' }}</span>
            </button>
          </form>
        </div>
      </div>

      <!-- 右侧：通知提醒 + Telegram 绑定 -->
      <div class="settings-side-stack">
        <!-- 通知提醒 -->
        <div class="card p-0 anim-fade-up" style="animation-delay: 0.18s">
          <div class="card__header border-bottom">
            <Icon name="bell" :size="20" class="text-primary" />
            <h3 class="card__title">通知提醒</h3>
          </div>
          <div class="card-body-pad notif-list">
            <div class="notif-item">
              <div class="notif-item__text">
                <div class="notif-item__title">服务到期提醒</div>
                <div class="notif-item__desc">套餐到期前将通过邮件或 Telegram 向您发送提醒</div>
              </div>
              <label class="switch">
                <input type="checkbox" v-model="notifForm.remind_expire" @change="updateUserSettings" />
                <span class="slider round"></span>
              </label>
            </div>
            <div class="notif-item">
              <div class="notif-item__text">
                <div class="notif-item__title">流量耗尽提醒</div>
                <div class="notif-item__desc">当剩余可用流量不足时自动触发提醒告警</div>
              </div>
              <label class="switch">
                <input type="checkbox" v-model="notifForm.remind_traffic" @change="updateUserSettings" />
                <span class="slider round"></span>
              </label>
            </div>
          </div>
        </div>

        <!-- Telegram 绑定 -->
        <div class="card p-0 anim-fade-up tg-card" style="animation-delay: 0.22s">
          <div class="card__header border-bottom">
            <Icon name="send" :size="20" class="text-info" />
            <h3 class="card__title">Telegram 绑定</h3>
            <span v-if="user.info?.telegram_id" class="badge badge--success">已绑定</span>
            <span v-else class="badge badge--secondary">未绑定</span>
          </div>
          <div class="card-body-pad tg-card__body">
            <div v-if="user.info?.telegram_id" class="tg-bound-box">
              <Icon name="check-circle" :size="20" class="text-success" />
              <div>
                <div class="text-sm font-bold text-1">已成功绑定 Telegram 账号</div>
                <div class="text-xs text-3 mt-1">Telegram ID: {{ user.info.telegram_id }}</div>
              </div>
            </div>
            <template v-else>
              <p class="tg-desc">绑定 Telegram 机器人后，可在 TG 接收到期与流量提醒、快捷查询订阅状态并同步工单回复。</p>
              <button type="button" class="btn btn--outline w-full" @click="handleBindTelegram" :disabled="bindingTg">
                <Icon name="send" :size="15" />
                <span>{{ bindingTg ? '获取绑定链接中...' : '前往绑定 Telegram' }}</span>
              </button>
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- Row 4: Subscription Devices -->
    <div class="card p-0 anim-fade-up" style="animation-delay: 0.26s">
      <div class="card__header border-bottom">
        <Icon name="activity" :size="20" class="text-primary" />
        <h3 class="card__title">
          订阅设备
          <span class="header-count">{{ subscriptionDevices.length }}</span>
        </h3>
        <button type="button" class="btn btn--outline btn--sm" @click="fetchSubscriptionDevices" :disabled="devicesLoading">
          <Icon name="refresh" :size="14" :class="{ 'anim-spin': devicesLoading }" />
          <span>刷新</span>
        </button>
      </div>
      <div class="table-card-body">
        <div v-if="devicesLoading" class="table-empty">正在加载订阅设备...</div>
        <div v-else-if="subscriptionDevices.length === 0" class="table-empty">暂无订阅设备，客户端首次更新订阅后会显示在这里</div>
        <div v-else class="table-responsive">
          <table class="table device-table">
            <thead>
              <tr>
                <th>设备 / 客户端</th>
                <th>IP / 地区</th>
                <th>连接状态</th>
                <th>本月流量</th>
                <th>首次加入</th>
                <th>最后活动</th>
                <th align="right">操作</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="device in subscriptionDevices" :key="device.id">
                <td>
                  <div class="session-device">
                    <span class="session-device__name">{{ device.name || '未知订阅设备' }}</span>
                    <span v-if="device.identity_source !== 'device_id'" class="session-badge">IP 识别</span>
                  </div>
                  <div class="session-agent">{{ deviceClientLabel(device) }}</div>
                </td>
                <td>
                  <div class="session-ip" :class="{ 'session-ip--empty': !device.ip }">{{ device.ip || '未记录' }}</div>
                  <div class="session-agent">{{ device.region || '地区未知' }}</div>
                </td>
                <td>
                  <span v-if="device.blocked_until" class="device-state device-state--blocked">下线中</span>
                  <span v-else-if="device.is_online" class="device-state device-state--online">在线</span>
                  <span v-else class="device-state">离线</span>
                  <div class="session-agent">{{ deviceNodeLabel(device) }}</div>
                </td>
                <td>
                  <template v-if="device.traffic_supported">
                    <div class="device-traffic">{{ formatBytes((device.traffic?.month_u || 0) + (device.traffic?.month_d || 0)) }}</div>
                    <div class="session-agent">↑ {{ formatBytes(device.traffic?.month_u || 0) }} / ↓ {{ formatBytes(device.traffic?.month_d || 0) }}</div>
                  </template>
                  <span v-else class="text-xs text-3">节点暂未上报</span>
                </td>
                <td class="text-sm">{{ formatDate(device.first_seen_at) }}</td>
                <td class="text-sm">{{ formatDate(device.last_seen_at) }}</td>
                <td align="right">
                  <button
                    v-if="device.is_online && !device.blocked_until"
                    type="button"
                    class="btn btn--outline btn--xs text-danger"
                    :disabled="offliningDeviceId === device.id"
                    @click="confirmOfflineDevice(device)"
                  >{{ offliningDeviceId === device.id ? '下线中...' : '设备下线' }}</button>
                  <span v-else class="text-xs text-3">-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Row 5: Active Sessions -->
    <div class="card p-0 anim-fade-up sessions-card" style="animation-delay: 0.3s">
      <div class="card__header border-bottom sessions-header">
        <div class="sessions-header__left">
          <Icon name="monitor" :size="20" class="text-primary" />
          <h3 class="card__title">
            账号登录会话
            <span class="header-count">{{ sessions.length }}</span>
          </h3>
        </div>
        <div class="sessions-header__actions">
          <button
            v-if="legacySessions.length > 0 && legacySessions.length < otherSessions.length"
            type="button"
            class="btn btn--outline btn--sm"
            :disabled="batchRemoving || sessionsLoading"
            @click="confirmBatchRemove(legacySessions, '清理旧会话')"
          >
            <Icon name="trash" :size="14" />
            <span>{{ batchRemoving ? batchProgressText : `清理旧会话 (${legacySessions.length})` }}</span>
          </button>
          <button
            v-if="otherSessions.length > 0"
            type="button"
            class="btn btn--outline btn--sm text-danger"
            :disabled="batchRemoving || sessionsLoading"
            @click="confirmBatchRemove(otherSessions, allOthersAreLegacy ? '一键清理旧会话' : '下线其他设备')"
          >
            <Icon :name="allOthersAreLegacy ? 'trash' : 'logout'" :size="14" />
            <span>
              {{ batchRemoving ? batchProgressText : (allOthersAreLegacy ? `一键清理旧会话 (${otherSessions.length})` : `下线其他设备 (${otherSessions.length})`) }}
            </span>
          </button>
          <button type="button" class="btn btn--outline btn--sm" @click="fetchSessions" :disabled="sessionsLoading || batchRemoving">
            <Icon name="refresh" :size="14" :class="{ 'anim-spin': sessionsLoading }" />
            <span>刷新</span>
          </button>
        </div>
      </div>

      <div class="sessions-body">
        <div v-if="sessionsLoading && sessions.length === 0" class="table-empty">正在加载登录会话...</div>
        <div v-else-if="sessions.length === 0" class="table-empty">暂无活动会话</div>
        <template v-else>
          <!-- Pinned Current Device Card -->
          <div v-if="currentSession" class="current-session-card" :title="sessionAgent(currentSession)">
            <div class="current-session-card__left">
              <div class="session-icon-box session-icon-box--current">
                <Icon :name="sessionDeviceIcon(currentSession)" :size="20" />
              </div>
              <div class="current-session-card__info">
                <div class="session-device">
                  <span class="session-device__name">{{ sessionDevice(currentSession) }}</span>
                  <span class="session-badge session-badge--current">当前设备</span>
                </div>
                <div class="current-session-meta">
                  <span v-if="hasSessionIp(currentSession)" class="meta-chip">
                    IP <code class="session-ip-code">{{ rawSessionIp(currentSession) }}</code>
                  </span>
                  <span v-if="hasKnownClient(currentSession)" class="meta-chip">{{ sessionClient(currentSession) }}</span>
                  <span class="meta-chip">登录于 {{ sessionLoginDate(currentSession) }}</span>
                  <span class="meta-chip meta-chip--fresh">{{ sessionRelativeActivity(currentSession).text }}</span>
                </div>
              </div>
            </div>
            <div class="current-session-card__status">
              <span class="online-pulse"></span>
              <span>当前在线</span>
            </div>
          </div>

          <!-- Other Sessions Section -->
          <div v-if="otherSessions.length === 0" class="sessions-clean-banner">
            <Icon name="check-circle" :size="18" class="text-success" />
            <span>当前账号仅在本设备保持登录，没有其他活跃或遗留会话。</span>
          </div>

          <template v-else>
            <div class="sessions-toolbar">
              <div class="session-filter-tabs" role="tablist" aria-label="筛选其他登录会话">
                <button
                  type="button"
                  role="tab"
                  :aria-selected="sessionFilter === 'all'"
                  class="session-filter-tab"
                  :class="{ 'session-filter-tab--active': sessionFilter === 'all' }"
                  @click="setSessionFilter('all')"
                >
                  全部其他 <span class="tab-count">{{ otherSessions.length }}</span>
                </button>
                <button
                  v-if="legacySessions.length > 0"
                  type="button"
                  role="tab"
                  :aria-selected="sessionFilter === 'modern'"
                  class="session-filter-tab"
                  :class="{ 'session-filter-tab--active': sessionFilter === 'modern' }"
                  @click="setSessionFilter('modern')"
                >
                  常规会话 <span class="tab-count">{{ modernOtherSessions.length }}</span>
                </button>
                <button
                  v-if="legacySessions.length > 0"
                  type="button"
                  role="tab"
                  :aria-selected="sessionFilter === 'legacy'"
                  class="session-filter-tab"
                  :class="{ 'session-filter-tab--active': sessionFilter === 'legacy' }"
                  @click="setSessionFilter('legacy')"
                >
                  历史旧会话 <span class="tab-count">{{ legacySessions.length }}</span>
                </button>
              </div>
              <div v-if="legacySessions.length > 0" class="sessions-legacy-tip">
                <Icon name="info" :size="14" class="text-primary" />
                <span>历史旧会话为升级前产生，无设备与 IP 记录，建议一键清理</span>
              </div>
            </div>

            <div v-if="filteredOtherSessions.length === 0" class="table-empty">当前筛选条件下暂无会话</div>
            <div v-else class="table-responsive">
              <table class="table session-table">
                <thead>
                  <tr>
                    <th>设备与来源</th>
                    <th>登录时间</th>
                    <th>最后活动</th>
                    <th align="right">操作</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="sess in displayedOtherSessions" :key="sess.id || sess.name">
                    <td>
                      <div class="session-cell" :title="sessionAgent(sess)">
                        <div class="session-icon-box" :class="{ 'session-icon-box--legacy': isLegacySession(sess) }">
                          <Icon :name="sessionDeviceIcon(sess)" :size="16" />
                        </div>
                        <div class="session-cell__info">
                          <div class="session-device">
                            <span class="session-device__name">{{ sessionDevice(sess) }}</span>
                            <span v-if="isLegacySession(sess)" class="session-badge">旧会话</span>
                          </div>
                          <div class="session-submeta">
                            <template v-if="isLegacySession(sess) && !hasSessionIp(sess) && !hasKnownClient(sess)">
                              <span>历史版本登录 · 未记录设备与 IP</span>
                            </template>
                            <template v-else>
                              <span v-if="hasKnownClient(sess)">{{ sessionClient(sess) }}</span>
                              <span v-if="hasKnownClient(sess) && hasSessionIp(sess)" class="meta-sep">·</span>
                              <span v-if="hasSessionIp(sess)">IP <code class="session-ip-code">{{ rawSessionIp(sess) }}</code></span>
                              <span v-if="!hasKnownClient(sess) && !hasSessionIp(sess)">未记录客户端与 IP</span>
                            </template>
                          </div>
                        </div>
                      </div>
                    </td>
                    <td class="text-sm session-time-col">{{ sessionLoginDate(sess) }}</td>
                    <td>
                      <div class="session-activity">
                        <span class="activity-rel" :class="`activity-rel--${sessionRelativeActivity(sess).tone}`">
                          {{ sessionRelativeActivity(sess).text }}
                        </span>
                        <span class="activity-abs">{{ sessionDate(sess) }}</span>
                      </div>
                    </td>
                    <td align="right">
                      <button
                        type="button"
                        class="btn btn--outline btn--xs text-danger"
                        :disabled="removingSessionId === sess.id || batchRemoving"
                        @click="confirmRemoveSession(sess)"
                      >
                        {{ removingSessionId === sess.id ? '下线中...' : '强制下线' }}
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div v-if="filteredOtherSessions.length > DEFAULT_VISIBLE_SESSIONS" class="sessions-footer">
              <span class="text-xs text-3">
                已显示 {{ displayedOtherSessions.length }} / {{ filteredOtherSessions.length }} 条其他会话
              </span>
              <button
                type="button"
                class="btn btn--outline btn--sm"
                @click="showAllSessions = !showAllSessions"
              >
                <Icon name="chevron-down" :size="14" :class="{ 'rotate-180': showAllSessions }" />
                <span>{{ showAllSessions ? '收起列表' : `展开全部 (其余 ${filteredOtherSessions.length - DEFAULT_VISIBLE_SESSIONS} 条)` }}</span>
              </button>
            </div>
          </template>
        </template>
      </div>
    </div>

    <!-- Modals -->
    <Teleport to="body">
      <!-- Transfer Modal -->
      <div v-if="showTransferModal" class="modal-overlay" @click.self="showTransferModal = false">
        <div class="modal-content" role="dialog" aria-modal="true" aria-label="佣金划转">
          <div class="modal-header">
            <h3>佣金划转</h3>
            <button type="button" class="close-btn" @click="showTransferModal = false" aria-label="关闭">
              <Icon name="x" :size="20" />
            </button>
          </div>
          <div class="modal-body">
            <div class="transfer-card">
              <div class="transfer-info">
                <div class="transfer-amount"><span class="currency">¥</span>{{ commissionBalanceText }}</div>
                <div class="transfer-label">佣金余额</div>
              </div>
              <div class="transfer-icon"><Icon name="credit-card" :size="26" /></div>
              <div class="transfer-info right-align">
                <div class="transfer-amount"><span class="currency">¥</span>{{ accountBalanceText }}</div>
                <div class="transfer-label">账户余额</div>
              </div>
            </div>

            <div class="transfer-input-wrap">
              <span class="prefix">划转金额</span>
              <input
                type="number"
                v-model="transferAmount"
                class="transfer-input"
                placeholder="0.00"
                min="0.01"
                :max="commissionBalanceText"
                step="0.01"
              />
              <button
                type="button"
                class="btn-max"
                title="全部划转"
                @click="transferAmount = commissionBalanceText"
              >全部</button>
            </div>

            <button
              type="button"
              class="btn btn--primary btn--block mt-5"
              :disabled="transferring || !transferAmount || Number(transferAmount) <= 0"
              @click="handleTransfer"
            >
              <span v-if="transferring" class="anim-spin">⟳</span>
              <span>立即划转</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Withdraw Modal -->
      <div v-if="showWithdrawModal" class="modal-overlay" @click.self="showWithdrawModal = false">
        <div class="modal-content" role="dialog" aria-modal="true" aria-label="佣金提现">
          <div class="modal-header">
            <h3>佣金提现</h3>
            <button type="button" class="close-btn" @click="showWithdrawModal = false" aria-label="关闭">
              <Icon name="x" :size="20" />
            </button>
          </div>
          <div class="modal-body">
            <div class="withdraw-card">
              <div class="dollar-circle">¥</div>
              <div class="withdraw-amount"><span class="currency">¥</span>{{ commissionBalanceText }}</div>
              <div class="withdraw-hint">提现会清空当前佣金余额，审核通过后将在 1-3 个工作日内到账</div>
            </div>

            <div class="form-group mb-4">
              <label class="form-label">提现方式</label>
              <div class="select-wrapper">
                <select v-model="withdrawForm.method" class="form-input">
                  <option v-for="method in withdrawMethods" :key="method" :value="method">{{ method }}</option>
                </select>
                <Icon name="chevron-down" class="select-icon" :size="16" />
              </div>
            </div>
            <div class="form-group mb-5">
              <label class="form-label">提现账号</label>
              <input type="text" v-model="withdrawForm.account" class="form-input" placeholder="请输入您的收款账号或地址" />
            </div>

            <button
              type="button"
              class="btn btn--primary btn--block"
              :disabled="withdrawing || !withdrawForm.account || (stat[4] || 0) <= 0"
              @click="handleWithdraw"
            >
              <span v-if="withdrawing" class="anim-spin">⟳</span>
              <span>立即提现</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Recharge Modal -->
      <div v-if="showRechargeModal" class="modal-overlay" @click.self="showRechargeModal = false">
        <div class="modal-content recharge-modal" role="dialog" aria-modal="true" aria-label="余额充值">
          <div class="modal-header">
            <h3>余额充值</h3>
            <button type="button" class="close-btn" @click="showRechargeModal = false" aria-label="关闭">
              <Icon name="x" :size="20" />
            </button>
          </div>
          <div class="modal-body">
            <div class="transfer-card">
              <div class="transfer-info">
                <div class="transfer-amount"><span class="currency">¥</span>{{ accountBalanceText }}</div>
                <div class="transfer-label">当前余额</div>
              </div>
              <div class="transfer-icon"><Icon name="credit-card" :size="26" /></div>
              <div class="transfer-info right-align">
                <div class="transfer-amount"><span class="currency">¥</span>{{ (((user.info?.balance || 0) / 100) + Number(rechargeAmount || 0) + currentBonus).toFixed(2) }}</div>
                <div class="transfer-label">充值后余额</div>
              </div>
            </div>

            <div class="transfer-input-wrap mb-4">
              <span class="prefix">充值金额</span>
              <input type="number" v-model="rechargeAmount" class="transfer-input" placeholder="0.00" min="0" step="1" />
            </div>

            <div class="recharge-presets">
              <button
                v-for="preset in presetRecharges"
                :key="preset.amount"
                type="button"
                class="preset-item"
                :class="{ active: Number(rechargeAmount) === preset.amount }"
                @click="rechargeAmount = preset.amount"
              >
                <div class="preset-amount"><span class="currency">¥</span> {{ preset.amount.toFixed(2) }}</div>
                <div v-if="preset.bonus > 0" class="preset-bonus">送{{ preset.bonus }}</div>
              </button>
            </div>

            <button
              type="button"
              class="btn btn--primary btn--block mt-5"
              :disabled="recharging || !rechargeAmount || Number(rechargeAmount) <= 0"
              @click="handleRecharge"
            >
              <span v-if="recharging" class="anim-spin">⟳</span>
              <span>立即充值</span>
            </button>
          </div>
        </div>
      </div>

      <!-- QR Code Zoom Modal -->
      <div v-if="showQrModal" class="modal-overlay" @click.self="showQrModal = false">
        <div class="modal-content qr-zoom-modal" role="dialog" aria-modal="true" aria-label="扫描二维码订阅">
          <div class="modal-header">
            <h3>扫描二维码订阅</h3>
            <button type="button" class="close-btn" @click="showQrModal = false" aria-label="关闭">
              <Icon name="x" :size="20" />
            </button>
          </div>
          <div class="modal-body qr-zoom-body">
            <div class="qr-zoom-frame">
              <div v-if="qrLoading" class="qr-placeholder">二维码生成中...</div>
              <img v-else-if="qrUrl" :src="qrUrl" :alt="`${activeQrOption.label} 订阅二维码`" />
              <div v-else class="qr-placeholder">暂无二维码</div>
            </div>
            <div class="qr-zoom-targets">
              <button
                v-for="option in qrTargetOptions"
                :key="option.key"
                type="button"
                class="qr-target-pill"
                :class="{ 'qr-target-pill--active': selectedQrKey === option.key }"
                @click="selectQrTarget(option.key)"
              >
                {{ option.label }}
              </button>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn--outline" :disabled="!subUrl" @click="copyCurrentQrLink">
              <Icon :name="qrCopied ? 'check' : 'copy'" :size="15" />
              <span>{{ qrCopied ? '已复制' : '复制扫码链接' }}</span>
            </button>
            <button type="button" class="btn btn--primary" @click="showQrModal = false">完成</button>
          </div>
        </div>
      </div>

      <!-- Custom Confirmation Modal -->
      <div v-if="confirmState.open" class="modal-overlay" @click.self="closeConfirmModal">
        <div class="modal-content confirm-modal" role="dialog" aria-modal="true" :aria-label="confirmState.title">
          <div class="modal-header">
            <h3>{{ confirmState.title }}</h3>
            <button type="button" class="close-btn" @click="closeConfirmModal" aria-label="关闭">
              <Icon name="x" :size="20" />
            </button>
          </div>
          <div class="modal-body">
            <p class="confirm-message">{{ confirmState.message }}</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn--outline" :disabled="confirmState.busy" @click="closeConfirmModal">取消</button>
            <button
              type="button"
              class="btn"
              :class="confirmState.danger ? 'btn--danger' : 'btn--primary'"
              :disabled="confirmState.busy"
              @click="executeConfirmAction"
            >
              <span v-if="confirmState.busy" class="anim-spin">⟳</span>
              <span>{{ confirmState.confirmText }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted, watch, computed } from 'vue'
import Icon from '@/components/ui/Icon.vue'
import ClientIcon from '@/components/ui/ClientIcon.vue'
import { useUserStore } from '@/stores/user'
import { useAppStore } from '@/stores/app'
import { listFromPayload, objectFromPayload } from '@/api/normalizers'
import { copyText } from '@/utils/clipboard'
import {
  OS_TABS,
  QR_TARGET_OPTIONS,
  appendSubscribeFlag,
  detectUserOs,
  getClientsForOs,
  isAllowedImportUri,
  normalizeSubscribeUrl
} from '@/utils/subscribeClients'
import {
  formatBytes as formatTrafficBytes,
  formatDateTimeCompact,
  formatRelativeTime,
  getExpireInfo,
  getResetInfo,
  getTrafficMetrics
} from '@/utils/subscriptionFormat'
import {
  changePassword, resetSecurity, getTelegramBotInfo,
  getActiveSession, removeActiveSession, updateUser,
  getStat, transfer, withdrawTicket, getSubscribeQrCode, getSubscribe,
  getSubscriptionDevices, offlineSubscriptionDevice
} from '@/api/user'

const user = useUserStore()
const app = useAppStore()

const pwdLoading = ref(false)
const resetting = ref(false)
const bindingTg = ref(false)
const sessionsLoading = ref(false)
const devicesLoading = ref(false)
const offliningDeviceId = ref(null)

const pwdForm = reactive({
  old_password: '',
  new_password: '',
  confirm_password: ''
})
const showOldPwd = ref(false)
const showNewPwd = ref(false)
const showConfirmPwd = ref(false)

const notifForm = reactive({
  remind_expire: false,
  remind_traffic: false
})

const sessions = ref([])
const subscriptionDevices = ref([])
const DEFAULT_VISIBLE_SESSIONS = 5
const sessionFilter = ref('all')
const showAllSessions = ref(false)
const removingSessionId = ref(null)
const batchRemoving = ref(false)
const batchDoneCount = ref(0)
const batchTotalCount = ref(0)

const currentSession = computed(() => sessions.value.find((sess) => isCurrentSession(sess)) || null)
const otherSessions = computed(() => {
  return sessions.value
    .filter((sess) => !isCurrentSession(sess))
    .slice()
    .sort((a, b) => getSessionActivityMs(b) - getSessionActivityMs(a))
})
const legacySessions = computed(() => otherSessions.value.filter((sess) => isLegacySession(sess)))
const modernOtherSessions = computed(() => otherSessions.value.filter((sess) => !isLegacySession(sess)))
const allOthersAreLegacy = computed(() => otherSessions.value.length > 0 && legacySessions.value.length === otherSessions.value.length)
const filteredOtherSessions = computed(() => {
  if (sessionFilter.value === 'modern') return modernOtherSessions.value
  if (sessionFilter.value === 'legacy') return legacySessions.value
  return otherSessions.value
})
const displayedOtherSessions = computed(() => {
  if (showAllSessions.value) return filteredOtherSessions.value
  return filteredOtherSessions.value.slice(0, DEFAULT_VISIBLE_SESSIONS)
})
const batchProgressText = computed(() => {
  if (!batchTotalCount.value) return '处理中...'
  return `清理中 (${batchDoneCount.value}/${batchTotalCount.value})`
})

function setSessionFilter(filter) {
  sessionFilter.value = filter
  showAllSessions.value = false
}

// Wallet & Modals
const stat = ref([0, 0, 0, 0, 0])
const withdrawClosed = computed(() => !window.settings?.withdraw_methods || window.settings.withdraw_methods.length === 0)
const withdrawMethods = computed(() => window.settings?.withdraw_methods || ['USDT', 'Alipay'])

const accountBalanceText = computed(() => ((user.info?.balance || 0) / 100).toFixed(2))
const commissionBalanceText = computed(() => ((stat.value[4] || 0) / 100).toFixed(2))
const totalBalanceText = computed(() => (((user.info?.balance || 0) + (stat.value[4] || 0)) / 100).toFixed(2))

const showTransferModal = ref(false)
const transferAmount = ref('')
const transferring = ref(false)

const showWithdrawModal = ref(false)
const withdrawForm = reactive({ method: 'USDT', account: '' })
const withdrawing = ref(false)

const showRechargeModal = ref(false)
const rechargeAmount = ref(500)
const recharging = ref(false)

const presetRecharges = [
  { amount: 30, bonus: 0 },
  { amount: 50, bonus: 0 },
  { amount: 100, bonus: 20 },
  { amount: 200, bonus: 50 },
  { amount: 300, bonus: 100 },
  { amount: 500, bonus: 200 }
]

const currentBonus = computed(() => {
  const amount = Number(rechargeAmount.value) || 0
  const preset = presetRecharges.find((p) => p.amount === amount)
  return preset ? preset.bonus : 0
})

// Identity & Subscription Summary
const displayName = computed(() => user.info?.email ? user.info.email.split('@')[0] : 'User')
const avatarInitial = computed(() => {
  const source = displayName.value || user.info?.email || 'U'
  return String(source).trim().charAt(0).toUpperCase()
})
const hasSubscription = computed(() => !!(user.subscription?.plan?.name || user.subscription?.plan_id))
const planName = computed(() => user.subscription?.plan?.name || '暂无有效订阅')
const subscribeName = computed(() => window.settings?.title || 'Rocket')

const subscriptionStatusText = computed(() => {
  if (!hasSubscription.value) return '未订阅'
  if (user.isExpired) return '已过期'
  if (user.subscription?.expired_at && user.daysRemaining <= 7) return `${user.daysRemaining} 天后到期`
  return '使用中'
})

const subscriptionBadgeClass = computed(() => {
  if (!hasSubscription.value) return 'badge--secondary'
  if (user.isExpired) return 'badge--danger'
  if (user.subscription?.expired_at && user.daysRemaining <= 7) return 'badge--warning'
  return 'badge--success'
})

const trafficMetrics = computed(() => getTrafficMetrics(user.subscription))

const trafficBarClass = computed(() => {
  if (trafficMetrics.value.level === 'danger' || trafficMetrics.value.level === 'exhausted') return 'traffic-bar__fill--danger'
  if (trafficMetrics.value.level === 'warning') return 'traffic-bar__fill--warning'
  return ''
})

const resetInfo = computed(() => getResetInfo(user.subscription, {
  hasSubscription: hasSubscription.value,
  isExpired: user.isExpired
}))

const expireInfo = computed(() => getExpireInfo(user.subscription, {
  hasSubscription: hasSubscription.value,
  isExpired: user.isExpired,
  daysRemaining: user.daysRemaining
}))

// Subscription Center & Quick Import
const osTabs = OS_TABS
const detectedOs = detectUserOs()
const detectedOsName = computed(() => osTabs.find((tab) => tab.id === detectedOs)?.name || '')
const activeOs = ref('popular')

const subUrl = ref('')
const subCopied = ref(false)
const copiedClientId = ref('')

const visibleClients = computed(() => {
  return getClientsForOs(activeOs.value, subUrl.value, subscribeName.value)
})

// QR Code State
const qrTargetOptions = QR_TARGET_OPTIONS
const selectedQrKey = ref(detectedOs === 'ios' ? 'shadowrocket' : 'flclash')
const activeQrOption = computed(() => qrTargetOptions.find((o) => o.key === selectedQrKey.value) || qrTargetOptions[0])
const qrUrl = ref('')
const qrContent = ref('')
const qrLoading = ref(false)
const qrCopied = ref(false)
const showQrModal = ref(false)
const qrCache = new Map()

// Custom Confirm Dialog State
const confirmState = reactive({
  open: false,
  title: '',
  message: '',
  confirmText: '确认',
  danger: false,
  busy: false,
  action: null
})

function openConfirmModal({ title, message, confirmText = '确认', danger = false, action }) {
  confirmState.title = title
  confirmState.message = message
  confirmState.confirmText = confirmText
  confirmState.danger = danger
  confirmState.action = action
  confirmState.busy = false
  confirmState.open = true
}

function closeConfirmModal() {
  if (confirmState.busy) return
  confirmState.open = false
  confirmState.action = null
}

async function executeConfirmAction() {
  if (!confirmState.action || confirmState.busy) return
  confirmState.busy = true
  try {
    await confirmState.action()
    confirmState.open = false
    confirmState.action = null
  } finally {
    confirmState.busy = false
  }
}

async function loadSubInfo() {
  try {
    const res = await getSubscribe()
    const data = objectFromPayload(res)
    subUrl.value = normalizeSubscribeUrl(data.subscribe_url || '')
    qrCache.clear()
    if (subUrl.value) {
      await loadQrCode()
    } else {
      qrUrl.value = ''
      qrContent.value = ''
    }
  } catch {
    app.showToast('获取订阅信息失败，请稍后重试', 'error')
  }
}

async function loadQrCode() {
  if (!subUrl.value) {
    qrUrl.value = ''
    qrContent.value = ''
    return
  }
  const option = activeQrOption.value
  const cacheKey = `${option.target}:${subUrl.value}`
  if (qrCache.has(cacheKey)) {
    const cached = qrCache.get(cacheKey)
    qrUrl.value = cached.image
    qrContent.value = cached.content
    return
  }

  qrLoading.value = true
  try {
    const qrRes = await getSubscribeQrCode({
      target: option.target,
      mode: 'subscribe',
      size: 360,
      use_current_host: 1
    })
    const qrData = objectFromPayload(qrRes, null)
    const fallbackUrl = option.flag ? appendSubscribeFlag(subUrl.value, option.flag) : subUrl.value
    const image = qrData?.image || ''
    const content = qrData?.content || qrData?.subscribe_url || fallbackUrl
    qrUrl.value = image
    qrContent.value = content
    if (image) {
      qrCache.set(cacheKey, { image, content })
    }
  } catch {
    qrUrl.value = ''
    qrContent.value = option.flag ? appendSubscribeFlag(subUrl.value, option.flag) : subUrl.value
  } finally {
    qrLoading.value = false
  }
}

function selectQrTarget(key) {
  if (selectedQrKey.value === key) return
  selectedQrKey.value = key
  loadQrCode()
}

function openQrModal() {
  if (!subUrl.value) return app.showToast('暂无可用订阅链接', 'warning')
  showQrModal.value = true
  if (!qrUrl.value) loadQrCode()
}

async function copyCurrentQrLink() {
  const option = activeQrOption.value
  const content = qrContent.value || (option.flag ? appendSubscribeFlag(subUrl.value, option.flag) : subUrl.value)
  if (!content) return app.showToast('暂无可用订阅链接', 'warning')
  const ok = await copyText(content)
  if (ok) {
    qrCopied.value = true
    app.showToast(`已复制 ${option.label} 扫码订阅链接`, 'success')
    setTimeout(() => {
      qrCopied.value = false
    }, 1800)
  } else {
    app.showToast('复制失败，请手动复制', 'error')
  }
}

function selectInputText(event) {
  event?.target?.select?.()
}

async function copySubLink() {
  if (!subUrl.value) return app.showToast('暂无可用订阅链接', 'warning')
  const ok = await copyText(subUrl.value)
  if (ok) {
    subCopied.value = true
    app.showToast('通用订阅链接已复制到剪贴板', 'success')
    setTimeout(() => {
      subCopied.value = false
    }, 1800)
  } else {
    app.showToast('复制失败，请手动复制', 'error')
  }
}

async function copyClientSubLink(client) {
  if (!client?.flaggedUrl) return app.showToast('暂无可用订阅链接，请先购买套餐', 'warning')
  const ok = await copyText(client.flaggedUrl)
  if (ok) {
    copiedClientId.value = client.id
    app.showToast(`已复制 ${client.name} 专属订阅链接`, 'success')
    setTimeout(() => {
      if (copiedClientId.value === client.id) copiedClientId.value = ''
    }, 1800)
  } else {
    app.showToast('复制失败，请手动复制', 'error')
  }
}

async function handleQuickImport(client) {
  if (!subUrl.value) {
    app.showToast('暂无可用订阅链接，请先选购订阅套餐', 'warning')
    return
  }
  if (!client?.importLink || !isAllowedImportUri(client.importLink)) {
    app.showToast('暂不支持该客户端的一键导入协议', 'warning')
    return
  }
  await copyText(client.flaggedUrl || subUrl.value)
  app.showToast(`正在唤起 ${client.name} 导入订阅，同时已为您复制专属链接`, 'success')
  window.location.href = client.importLink
}

function confirmResetSubscription() {
  openConfirmModal({
    title: '重置订阅链接',
    message: '重置后原订阅地址与节点授权将立即失效，您需要在所有客户端重新导入新的订阅链接，确认继续吗？',
    confirmText: '确认重置',
    danger: true,
    action: async () => {
      resetting.value = true
      try {
        await resetSecurity()
        app.showToast('订阅链接已重置，请重新导入客户端', 'success')
        await Promise.all([user.fetchAll(), loadSubInfo()])
      } catch (err) {
        app.showToast(err.message || '重置订阅链接失败', 'error')
      } finally {
        resetting.value = false
      }
    }
  })
}

async function fetchAllStats() {
  try {
    const res = await getStat()
    if (res && res.data) {
      stat.value = res.data
    }
  } catch {
    // Keep default zero stats on transient network failure
  }
}

function openTransferModal() {
  transferAmount.value = ''
  showTransferModal.value = true
}

async function handleTransfer() {
  const numericAmount = Number(transferAmount.value)
  if (!Number.isFinite(numericAmount) || numericAmount <= 0) return
  transferring.value = true
  try {
    const amountInCents = Math.round(numericAmount * 100)
    await transfer({ transfer_amount: amountInCents })
    app.showToast('佣金划转成功', 'success')
    showTransferModal.value = false
    await fetchAllStats()
    user.fetchAll()
  } catch (err) {
    app.showToast(err.message || '划转失败', 'error')
  } finally {
    transferring.value = false
  }
}

function openWithdrawModal() {
  withdrawForm.account = ''
  withdrawForm.method = withdrawMethods.value[0] || ''
  showWithdrawModal.value = true
}

async function handleWithdraw() {
  const maxCents = stat.value[4] || 0
  if (maxCents <= 0 || !withdrawForm.account) return
  withdrawing.value = true
  try {
    await withdrawTicket({
      withdraw_method: withdrawForm.method,
      withdraw_account: withdrawForm.account,
      withdraw_amount: maxCents
    })
    app.showToast('提现申请成功，请前往工单查看进度', 'success')
    showWithdrawModal.value = false
    await fetchAllStats()
    user.fetchAll()
  } catch (err) {
    app.showToast(err.message || '提现申请失败', 'error')
  } finally {
    withdrawing.value = false
  }
}

async function handleRecharge() {
  if (!rechargeAmount.value || Number(rechargeAmount.value) <= 0) return
  recharging.value = true
  try {
    await new Promise((resolve) => setTimeout(resolve, 600))
    app.showToast('当前未绑定在线充值支付网关，请联系管理员配置。', 'warning')
  } catch {
    app.showToast('充值发起失败', 'error')
  } finally {
    recharging.value = false
  }
}

function formatDate(ts) {
  return formatDateTimeCompact(ts)
}

function normalizeDate(value) {
  if (!value) return null
  if (typeof value === 'number') {
    const timestamp = value > 1e12 ? value : value * 1000
    const date = new Date(timestamp)
    return Number.isNaN(date.getTime()) ? null : date
  }
  if (typeof value === 'string') {
    const trimmed = value.trim()
    if (!trimmed) return null
    if (/^\d+$/.test(trimmed)) {
      const numeric = Number(trimmed)
      const timestamp = numeric > 1e12 ? numeric : numeric * 1000
      const date = new Date(timestamp)
      return Number.isNaN(date.getTime()) ? null : date
    }
    const date = new Date(trimmed)
    return Number.isNaN(date.getTime()) ? null : date
  }
  return null
}

function getSessionActivityMs(session) {
  const date = normalizeDate(session.last_activity || session.last_used_at || session.updated_at || session.created_at)
  return date ? date.getTime() : 0
}

function rawSessionIp(session) { return session.ip || session.ip_address || session.client_ip || '' }
function hasSessionIp(session) { return !!rawSessionIp(session) }
function hasKnownClient(session) { return !!(session.browser || session.platform) }

function sessionDevice(session) {
  const device = session.device || session.device_name || ''
  if (device) return device
  const name = session.name || ''
  if (name && !/^[A-Za-z0-9]{20}$/.test(name)) return name.split(' · ')[0] || name
  if (isLegacySession(session)) return session.id ? `历史会话 #${session.id}` : '历史旧会话'
  return session.id ? `登录会话 #${session.id}` : '未知设备'
}

function sessionDeviceIcon(session) {
  if (isLegacySession(session) && !hasKnownClient(session)) return 'clock'
  const hint = `${session.platform || ''} ${session.device || ''} ${session.user_agent || ''}`.toLowerCase()
  if (/iphone|ipad|ios|android|mobile|phone/.test(hint)) return 'smartphone'
  return 'monitor'
}

function sessionClient(session) {
  const parts = [session.browser, session.platform].filter(Boolean)
  return parts.length ? parts.join(' / ') : '未知客户端'
}

function sessionAgent(session) { return session.user_agent || session.agent || '未记录 User-Agent' }
function sessionLoginDate(session) { return formatDateTimeCompact(session.login_at || session.created_at) }
function sessionDate(session) { return formatDateTimeCompact(session.last_activity || session.last_used_at || session.updated_at || session.created_at) }
function sessionRelativeActivity(session) { return formatRelativeTime(session.last_activity || session.last_used_at || session.updated_at || session.created_at) }
function isCurrentSession(session) { return session.is_current === true || session.is_current === 1 || session.is_current === '1' }
function isLegacySession(session) { return session.is_legacy === true || session.is_legacy === 1 || session.is_legacy === '1' }

function formatBytes(bytes) {
  return formatTrafficBytes(bytes)
}

function deviceClientLabel(device) {
  return [device.client_name, device.client_version, device.model || device.platform].filter(Boolean).join(' / ') || '客户端信息待节点上报'
}

function deviceNodeLabel(device) {
  const names = (device.nodes || []).map((node) => node.name).filter(Boolean)
  return names.length ? names.join('、') : (device.last_node || '暂无在线节点')
}

watch(() => user.info, (info) => {
  if (!info) return
  notifForm.remind_expire = !!info.remind_expire
  notifForm.remind_traffic = !!info.remind_traffic
}, { immediate: true })

onMounted(async () => {
  if (!user.info) user.fetchAll()
  fetchSessions()
  fetchSubscriptionDevices()
  fetchAllStats()
  loadSubInfo()
})

async function fetchSubscriptionDevices() {
  devicesLoading.value = true
  try {
    const res = await getSubscriptionDevices()
    subscriptionDevices.value = listFromPayload(res)
  } catch (err) {
    app.showToast(err.message || '获取订阅设备失败', 'error')
  } finally {
    devicesLoading.value = false
  }
}

function confirmOfflineDevice(device) {
  openConfirmModal({
    title: '下线订阅设备',
    message: `确定让“${device.name || '该设备'}”下线吗？该设备将在 10 分钟内无法重新接入节点。`,
    confirmText: '确认下线',
    danger: true,
    action: async () => {
      offliningDeviceId.value = device.id
      try {
        const res = await offlineSubscriptionDevice({ device_id: device.id })
        const data = objectFromPayload(res)
        app.showToast(data.message || '设备下线指令已提交', data.enforcement === 'panel_only' ? 'warning' : 'success')
        await fetchSubscriptionDevices()
      } catch (err) {
        app.showToast(err.message || '设备下线失败', 'error')
      } finally {
        offliningDeviceId.value = null
      }
    }
  })
}

async function fetchSessions() {
  sessionsLoading.value = true
  try {
    const res = await getActiveSession()
    sessions.value = listFromPayload(res)
  } catch (err) {
    app.showToast(err.message || '获取活动会话失败', 'error')
  } finally {
    sessionsLoading.value = false
  }
}

function confirmRemoveSession(session) {
  openConfirmModal({
    title: '强制下线会话',
    message: `确定要强制下线“${sessionDevice(session)}”的登录会话吗？`,
    confirmText: '强制下线',
    danger: true,
    action: async () => {
      removingSessionId.value = session.id
      try {
        await removeActiveSession({ session_id: session.id })
        app.showToast('会话已强制下线', 'success')
        await fetchSessions()
      } catch (err) {
        app.showToast(err.message || '操作失败', 'error')
      } finally {
        removingSessionId.value = null
      }
    }
  })
}

function confirmBatchRemove(targets, title) {
  const removable = (targets || []).filter((sess) => sess && sess.id && !isCurrentSession(sess))
  if (removable.length === 0) return

  openConfirmModal({
    title,
    message: `确定要一次性下线这 ${removable.length} 个登录会话吗？当前正在使用的设备不会受影响。`,
    confirmText: `确认下线 (${removable.length})`,
    danger: true,
    action: async () => {
      batchRemoving.value = true
      batchDoneCount.value = 0
      batchTotalCount.value = removable.length
      let successCount = 0
      let failCount = 0
      const chunkSize = 3
      try {
        for (let i = 0; i < removable.length; i += chunkSize) {
          const chunk = removable.slice(i, i + chunkSize)
          const results = await Promise.allSettled(
            chunk.map((sess) => removeActiveSession({ session_id: sess.id }))
          )
          results.forEach((result) => {
            if (result.status === 'fulfilled') successCount += 1
            else failCount += 1
            batchDoneCount.value += 1
          })
        }
        if (failCount === 0) {
          app.showToast(`已成功清理 ${successCount} 个登录会话`, 'success')
        } else {
          app.showToast(`已清理 ${successCount} 个会话，${failCount} 个操作失败`, 'warning')
        }
        sessionFilter.value = 'all'
        showAllSessions.value = false
        await fetchSessions()
      } finally {
        batchRemoving.value = false
        batchDoneCount.value = 0
        batchTotalCount.value = 0
      }
    }
  })
}

async function handleBindTelegram() {
  bindingTg.value = true
  try {
    const res = await getTelegramBotInfo()
    const botInfo = objectFromPayload(res)
    const botUrl = botInfo.bot_url || (botInfo.username ? `https://t.me/${botInfo.username}` : '')
    if (botUrl && /^https?:\/\//i.test(botUrl)) {
      window.open(botUrl, '_blank', 'noopener,noreferrer')
    } else {
      throw new Error('未获取到有效的 Telegram Bot 链接')
    }
  } catch (err) {
    app.showToast(err.message || '获取 TG 绑定信息失败', 'error')
  } finally {
    bindingTg.value = false
  }
}

async function updateUserSettings() {
  try {
    await updateUser({
      remind_expire: notifForm.remind_expire ? 1 : 0,
      remind_traffic: notifForm.remind_traffic ? 1 : 0
    })
    app.showToast('通知设置已更新', 'success')
    user.fetchAll()
  } catch (err) {
    app.showToast(err.message || '设置更新失败', 'error')
  }
}

async function handlePasswordChange() {
  if (pwdForm.new_password.length < 8) {
    return app.showToast('新密码长度不能少于 8 位', 'warning')
  }
  if (pwdForm.new_password !== pwdForm.confirm_password) {
    return app.showToast('两次输入的新密码不一致', 'warning')
  }

  pwdLoading.value = true
  try {
    await changePassword({
      old_password: pwdForm.old_password,
      new_password: pwdForm.new_password
    })
    app.showToast('密码修改成功，请妥善保管', 'success')
    pwdForm.old_password = ''
    pwdForm.new_password = ''
    pwdForm.confirm_password = ''
  } catch (err) {
    app.showToast(err.message || '密码修改失败', 'error')
  } finally {
    pwdLoading.value = false
  }
}
</script>

<style scoped>
.profile-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

/* Header */
.profile-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.account-chip {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  padding: 8px 14px 8px 10px;
  background: var(--gradient-panel);
  border: 1px solid var(--c-border);
  border-radius: var(--r-full);
  box-shadow: var(--shadow-sm);
  max-width: 100%;
}
.account-chip__avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--gradient-primary);
  color: #fff;
  font-size: var(--fs-sm);
  font-weight: var(--fw-bold);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.account-chip__info {
  min-width: 0;
}
.account-chip__name {
  font-size: var(--fs-sm);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
  line-height: 1.25;
}
.account-chip__email {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  line-height: 1.3;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 220px;
}

/* Shared Grids */
.profile-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
  align-items: stretch;
}
.profile-grid--equal > .card {
  height: 100%;
}

.flex { display: flex; }
.flex-1 { flex: 1; min-width: 0; }
.items-center { align-items: center; }
.gap-2 { gap: 8px; }
.w-full { width: 100%; }
.m-0 { margin: 0; }
.mt-1 { margin-top: 4px; }
.mt-5 { margin-top: 20px; }
.mb-4 { margin-bottom: 16px; }
.mb-5 { margin-bottom: 20px; }
.relative { position: relative; }
.z-10 { z-index: 10; }

/* Row 1: Summary Cards (Wallet & Subscription) */
.summary-card {
  position: relative;
  overflow: hidden;
  border-radius: var(--r-lg);
}
.summary-card__body {
  padding: 24px;
  height: 100%;
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.summary-card__top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}
.summary-card__title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}
.summary-card__icon {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.summary-card__icon--wallet {
  background: var(--c-primary-light);
  color: var(--c-primary-hover);
}
.summary-card__icon--sub {
  background: var(--c-accent-light);
  color: var(--c-accent);
}
.summary-card__title {
  font-size: var(--fs-md);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
  margin: 0;
  line-height: 1.3;
}
.summary-card__sub {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  margin: 3px 0 0;
}

.wallet-bg {
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, color-mix(in srgb, var(--c-primary) 13%, transparent) 0%, transparent 58%);
  pointer-events: none;
}
.sub-bg {
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, color-mix(in srgb, var(--c-accent) 12%, transparent) 0%, transparent 58%);
  pointer-events: none;
}

.wallet-main {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}
.wallet-balance {
  font-size: 2.15rem;
  font-weight: 800;
  color: var(--c-text-1);
  display: flex;
  align-items: baseline;
  gap: 4px;
  font-variant-numeric: tabular-nums;
  line-height: 1.15;
}
.wallet-balance .currency {
  font-size: 1.15rem;
  font-weight: 600;
  color: var(--c-text-2);
}
.wallet-stats {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}
.wallet-stat-pill {
  padding: 10px 14px;
  border-radius: var(--r-md);
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  min-width: 104px;
}
.wallet-stat-pill .stat-label {
  font-size: 11px;
  color: var(--c-text-3);
  margin-bottom: 3px;
}
.wallet-stat-pill .stat-val {
  font-size: var(--fs-sm);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
  font-variant-numeric: tabular-nums;
}
.wallet-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: auto;
}
.wallet-actions .btn {
  padding: 8px 18px;
}

/* Subscription Overview */
.sub-overview {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.sub-title {
  font-size: 1.45rem;
  font-weight: 800;
  color: var(--c-text-1);
  line-height: 1.25;
}
.traffic-meter {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.traffic-meter__labels {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  font-size: var(--fs-xs);
  color: var(--c-text-2);
  font-variant-numeric: tabular-nums;
}
.traffic-bar {
  height: 8px;
  width: 100%;
  border-radius: var(--r-full);
  background: var(--c-bg-hover);
  overflow: hidden;
}
.traffic-bar__fill {
  height: 100%;
  border-radius: var(--r-full);
  background: var(--gradient-primary);
  transition: width 0.35s ease;
}
.traffic-bar__fill--warning {
  background: linear-gradient(90deg, var(--c-warning), #f97316);
}
.traffic-bar__fill--danger {
  background: linear-gradient(90deg, var(--c-danger), #dc2626);
}
.sub-meta-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
  margin-top: auto;
}
.sub-meta-item {
  padding: 10px 14px;
  border-radius: var(--r-md);
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.sub-meta-item__label {
  font-size: 11px;
  color: var(--c-text-3);
}
.traffic-pct-tag {
  display: inline-flex;
  align-items: center;
  margin-left: 6px;
  padding: 1px 7px;
  border-radius: var(--r-full);
  font-size: 11px;
  font-weight: var(--fw-bold);
  background: var(--c-primary-light);
  color: var(--c-primary-hover);
}
.traffic-pct-tag.is-warning {
  background: rgba(245, 158, 11, 0.16);
  color: var(--c-warning);
}
.traffic-pct-tag.is-danger,
.traffic-pct-tag.is-exhausted {
  background: rgba(239, 68, 68, 0.16);
  color: var(--c-danger);
}
.sub-meta-item__value {
  font-size: var(--fs-sm);
  font-weight: var(--fw-semibold);
  color: var(--c-text-1);
  font-variant-numeric: tabular-nums;
}
.sub-meta-item__sub {
  font-size: 11px;
  color: var(--c-text-3);
  line-height: 1.3;
}

/* Row 2: Full-width Subscription Center */
.sub-center-header {
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}
.sub-center-header__left {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.sub-center-header__left .card__title {
  flex: none;
}
.sub-center-header__actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.sub-center-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 252px;
  gap: 24px;
  padding: 24px;
  align-items: start;
}
.sub-center-main {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
}

.section-row-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
  flex-wrap: wrap;
}
.section-label {
  font-size: var(--fs-sm);
  font-weight: var(--fw-semibold);
  color: var(--c-text-1);
}

.subscribe-link-box {
  display: flex;
  align-items: stretch;
  border: 1px solid var(--c-border);
  border-radius: var(--r-md);
  overflow: hidden;
  background: var(--c-bg-input);
  transition: border-color var(--t-fast), box-shadow var(--t-fast);
}
.subscribe-link-box:focus-within {
  border-color: var(--c-primary);
  box-shadow: 0 0 0 3px var(--c-primary-light);
}
.sub-input {
  flex: 1;
  min-width: 0;
  border: none;
  background: transparent;
  padding: 11px 14px;
  font-size: var(--fs-xs);
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  color: var(--c-text-input);
  outline: none;
}
.copy-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 0 16px;
  border: none;
  border-left: 1px solid var(--c-border);
  background: var(--c-bg-elevated);
  color: var(--c-text-1);
  font-size: var(--fs-xs);
  font-weight: var(--fw-semibold);
  cursor: pointer;
  white-space: nowrap;
  transition: background var(--t-fast), color var(--t-fast);
}
.copy-btn:hover:not(:disabled) {
  background: var(--c-primary-light);
  color: var(--c-primary-hover);
}
.copy-btn--copied {
  background: rgba(16, 185, 129, 0.14);
  color: var(--c-success);
}
.copy-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Quick Import Clients */
.import-section {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.import-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.import-header__title {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.detected-os-pill {
  font-size: 11px;
  font-weight: var(--fw-semibold);
  color: var(--c-primary-hover);
  background: var(--c-primary-light);
  padding: 2px 8px;
  border-radius: var(--r-full);
}

.os-tabs {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 4px;
  padding: 4px;
  border-radius: var(--r-full);
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
}
.os-tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 12px;
  border-radius: var(--r-full);
  border: 1px solid transparent;
  background: transparent;
  color: var(--c-text-2);
  font-size: var(--fs-xs);
  font-weight: var(--fw-medium);
  cursor: pointer;
  transition: all var(--t-fast);
}
.os-tab-btn:hover {
  color: var(--c-text-1);
}
.os-tab-btn--active {
  background: var(--c-bg-card);
  color: var(--c-primary-hover);
  border-color: color-mix(in srgb, var(--c-primary) 35%, transparent);
  box-shadow: var(--shadow-sm);
  font-weight: var(--fw-semibold);
}
.os-tab-dot {
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: var(--c-primary);
}

.import-client-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
}
.import-client-card {
  position: relative;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 10px 12px 12px;
  border-radius: var(--r-md);
  border: 1px solid var(--c-border);
  background: var(--c-bg-elevated);
  cursor: pointer;
  transition: transform var(--t-fast), border-color var(--t-fast), background var(--t-fast), box-shadow var(--t-fast);
  min-width: 0;
}
.import-client-card:hover:not(.import-client-card--disabled) {
  transform: translateY(-2px);
  background: var(--c-bg-card);
  border-color: color-mix(in srgb, var(--c-primary) 55%, var(--c-border));
  box-shadow: var(--shadow-md);
}
.import-client-card--disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.import-client-card__icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: var(--c-bg-card);
  border: 1px solid var(--c-border);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.import-client-card__info {
  flex: 1;
  min-width: 0;
}
.import-client-card__name {
  font-size: var(--fs-sm);
  font-weight: var(--fw-semibold);
  color: var(--c-text-1);
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.import-client-card__meta {
  font-size: 11px;
  color: var(--c-text-3);
  margin-top: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.import-client-card__copy {
  width: 28px;
  height: 28px;
  border-radius: var(--r-sm);
  border: 1px solid transparent;
  background: transparent;
  color: var(--c-text-3);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  cursor: pointer;
  transition: background var(--t-fast), color var(--t-fast), border-color var(--t-fast);
}
.import-client-card__copy:hover:not(:disabled) {
  background: var(--c-primary-light);
  color: var(--c-primary-hover);
  border-color: color-mix(in srgb, var(--c-primary) 30%, transparent);
}

.import-tip {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 10px 14px;
  border-radius: var(--r-sm);
  background: var(--c-bg-elevated);
  border: 1px dashed var(--c-border);
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  line-height: 1.5;
}
.import-tip__icon {
  color: var(--c-primary);
  margin-top: 1px;
}

/* QR Side Panel */
.qr-panel {
  padding: 18px;
  border-radius: var(--r-md);
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}
.qr-panel__top {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.qr-panel__title {
  font-size: var(--fs-sm);
  font-weight: var(--fw-bold);
  color: var(--c-text-1);
}
.qr-select-wrap {
  position: relative;
}
.qr-select {
  appearance: none;
  padding: 5px 26px 5px 10px;
  border-radius: var(--r-sm);
  border: 1px solid var(--c-border);
  background: var(--c-bg-card);
  color: var(--c-text-1);
  font-size: var(--fs-xs);
  font-weight: var(--fw-medium);
  cursor: pointer;
  outline: none;
}
.qr-select:focus {
  border-color: var(--c-primary);
}
.qr-select-arrow {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--c-text-3);
  pointer-events: none;
}

.qr-frame {
  width: 168px;
  height: 168px;
  padding: 10px;
  background: #ffffff;
  border: 1px solid var(--c-border);
  border-radius: var(--r-md);
  box-shadow: var(--shadow-sm);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: transform var(--t-fast), box-shadow var(--t-fast);
}
.qr-frame:hover:not(:disabled) {
  transform: scale(1.02);
  box-shadow: var(--shadow-md);
}
.qr-frame:disabled {
  cursor: default;
}
.qr-frame img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}
.qr-placeholder {
  font-size: var(--fs-xs);
  color: #64748b;
  text-align: center;
}
.qr-caption {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  text-align: center;
  margin: 0;
  line-height: 1.45;
}
.qr-caption strong {
  color: var(--c-text-1);
}
.qr-actions {
  width: 100%;
  display: flex;
  gap: 8px;
}

/* Row 3: Password & Side Stack */
.card-body-pad {
  padding: 22px 24px;
}
.pwd-hint {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: var(--r-sm);
  background: var(--c-primary-soft);
  border: 1px solid color-mix(in srgb, var(--c-primary) 22%, transparent);
  font-size: var(--fs-xs);
  color: var(--c-text-2);
  margin-bottom: 18px;
  line-height: 1.45;
}
.pwd-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.input-with-icon {
  position: relative;
  display: flex;
  align-items: center;
}
.pwd-input {
  padding-right: 42px;
}
.eye-btn {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 30px;
  height: 30px;
  border: none;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-text-3);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
.eye-btn:hover {
  background: var(--c-bg-hover);
  color: var(--c-text-1);
}
.pwd-submit {
  margin-top: 6px;
  height: 42px;
}

.settings-side-stack {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}
.notif-list {
  display: flex;
  flex-direction: column;
}
.notif-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 0;
}
.notif-item:first-child {
  padding-top: 0;
}
.notif-item:last-child {
  padding-bottom: 0;
}
.notif-item + .notif-item {
  border-top: 1px solid var(--c-border);
}
.notif-item__title {
  font-size: var(--fs-sm);
  font-weight: var(--fw-semibold);
  color: var(--c-text-1);
}
.notif-item__desc {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  margin-top: 3px;
  line-height: 1.4;
}

.tg-card {
  flex: 1;
  display: flex;
  flex-direction: column;
}
.tg-card__body {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 16px;
}
.tg-desc {
  font-size: var(--fs-sm);
  color: var(--c-text-2);
  line-height: 1.55;
  margin: 0;
}
.tg-bound-box {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 16px;
  border-radius: var(--r-md);
  background: rgba(16, 185, 129, 0.1);
  border: 1px solid rgba(16, 185, 129, 0.25);
}

/* Row 4 & 5: Tables */
.header-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 22px;
  height: 20px;
  padding: 0 7px;
  margin-left: 8px;
  border-radius: var(--r-full);
  background: var(--c-bg-hover);
  color: var(--c-text-2);
  font-size: 11px;
  font-weight: var(--fw-bold);
  vertical-align: middle;
}
.table-card-body {
  padding: 8px 16px 16px;
}
.table-empty {
  text-align: center;
  color: var(--c-text-3);
  font-size: var(--fs-sm);
  padding: 28px 12px;
}
.table { min-width: 720px; }
.device-table { min-width: 960px; }
.session-device {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 3px;
}
.session-device__name {
  font-weight: var(--fw-semibold);
  color: var(--c-text-1);
}
.session-badge {
  display: inline-flex;
  align-items: center;
  padding: 2px 7px;
  border-radius: var(--r-full);
  font-size: 11px;
  font-weight: var(--fw-semibold);
  background: var(--c-bg-hover);
  color: var(--c-text-3);
}
.session-badge--current {
  background: var(--c-primary-light);
  color: var(--c-primary-hover);
}
.session-agent {
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  max-width: 260px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.session-ip {
  font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, var(--font);
  font-size: var(--fs-xs);
  color: var(--c-text-1);
  font-variant-numeric: tabular-nums;
}
.session-ip--empty {
  font-family: var(--font);
  color: var(--c-text-3);
}
.session-ip-code {
  font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
  font-size: var(--fs-xs);
  color: var(--c-text-1);
  background: var(--c-bg-hover);
  padding: 1px 6px;
  border-radius: 5px;
  font-variant-numeric: tabular-nums;
}

/* Active Sessions Revamp */
.sessions-header {
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}
.sessions-header__left {
  display: flex;
  align-items: center;
  gap: 10px;
}
.sessions-header__left .card__title {
  flex: none;
}
.sessions-header__actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.sessions-body {
  padding: 20px 24px 22px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.current-session-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  padding: 16px 18px;
  border-radius: var(--r-md);
  background: var(--c-primary-soft);
  border: 1px solid color-mix(in srgb, var(--c-primary) 30%, var(--c-border));
}
.current-session-card__left {
  display: flex;
  align-items: center;
  gap: 14px;
  min-width: 0;
  flex: 1;
}
.current-session-card__info {
  min-width: 0;
}
.current-session-meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px 14px;
  margin-top: 6px;
  font-size: var(--fs-xs);
  color: var(--c-text-2);
  font-variant-numeric: tabular-nums;
}
.meta-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.meta-chip--fresh {
  color: var(--c-success);
  font-weight: var(--fw-semibold);
}
.current-session-card__status {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 12px;
  border-radius: var(--r-full);
  background: rgba(16, 185, 129, 0.14);
  color: var(--c-success);
  font-size: var(--fs-xs);
  font-weight: var(--fw-bold);
  flex-shrink: 0;
}
.online-pulse {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--c-success);
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.24);
}

.session-icon-box {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  color: var(--c-text-2);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.session-icon-box--current {
  width: 40px;
  height: 40px;
  background: var(--c-bg-card);
  border-color: color-mix(in srgb, var(--c-primary) 35%, transparent);
  color: var(--c-primary-hover);
}
.session-icon-box--legacy {
  color: var(--c-text-3);
  border-style: dashed;
}

.sessions-clean-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  border-radius: var(--r-md);
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  font-size: var(--fs-sm);
  color: var(--c-text-2);
}

.sessions-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.session-filter-tabs {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 4px;
  padding: 4px;
  border-radius: var(--r-full);
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
}
.session-filter-tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 12px;
  border-radius: var(--r-full);
  border: 1px solid transparent;
  background: transparent;
  color: var(--c-text-2);
  font-size: var(--fs-xs);
  font-weight: var(--fw-medium);
  cursor: pointer;
  transition: all var(--t-fast);
}
.session-filter-tab:hover {
  color: var(--c-text-1);
}
.session-filter-tab--active {
  background: var(--c-bg-card);
  color: var(--c-primary-hover);
  border-color: color-mix(in srgb, var(--c-primary) 32%, transparent);
  box-shadow: var(--shadow-sm);
  font-weight: var(--fw-semibold);
}
.tab-count {
  font-size: 11px;
  opacity: 0.78;
  font-variant-numeric: tabular-nums;
}
.sessions-legacy-tip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: var(--fs-xs);
  color: var(--c-text-3);
}

.session-table {
  min-width: 640px;
}
.session-cell {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}
.session-cell__info {
  min-width: 0;
}
.session-submeta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
  font-size: var(--fs-xs);
  color: var(--c-text-3);
  margin-top: 2px;
}
.meta-sep {
  opacity: 0.5;
}
.session-time-col {
  white-space: nowrap;
  color: var(--c-text-2);
}
.session-activity {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.activity-rel {
  font-size: var(--fs-xs);
  font-weight: var(--fw-semibold);
  color: var(--c-text-2);
}
.activity-rel--fresh { color: var(--c-success); }
.activity-rel--recent { color: var(--c-text-1); }
.activity-rel--muted { color: var(--c-text-2); }
.activity-rel--stale { color: var(--c-text-3); }
.activity-abs {
  font-size: 11px;
  color: var(--c-text-3);
  white-space: nowrap;
}

.sessions-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  padding-top: 12px;
  border-top: 1px solid var(--c-border);
}
.rotate-180 {
  transform: rotate(180deg);
  transition: transform var(--t-fast);
}
.device-state {
  display: inline-flex;
  align-items: center;
  font-size: var(--fs-xs);
  font-weight: var(--fw-bold);
  color: var(--c-text-3);
  margin-bottom: 2px;
}
.device-state::before {
  content: '';
  width: 7px;
  height: 7px;
  margin-right: 6px;
  border-radius: 50%;
  background: currentColor;
}
.device-state--online { color: var(--c-success); }
.device-state--blocked { color: var(--c-danger); }
.device-traffic {
  color: var(--c-text-1);
  font-weight: var(--fw-bold);
  font-variant-numeric: tabular-nums;
  margin-bottom: 2px;
}

/* Modals */
.recharge-modal { max-width: 520px; }
.qr-zoom-modal { max-width: 480px; }
.confirm-modal { max-width: 420px; }
.confirm-message {
  font-size: var(--fs-sm);
  color: var(--c-text-2);
  line-height: 1.65;
  margin: 0;
}

.qr-zoom-body {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 18px;
}
.qr-zoom-frame {
  width: 236px;
  height: 236px;
  padding: 12px;
  border-radius: var(--r-md);
  background: #ffffff;
  border: 1px solid var(--c-border);
  box-shadow: var(--shadow-md);
  display: flex;
  align-items: center;
  justify-content: center;
}
.qr-zoom-frame img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.qr-zoom-targets {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 8px;
}
.qr-target-pill {
  padding: 5px 12px;
  border-radius: var(--r-full);
  border: 1px solid var(--c-border);
  background: var(--c-bg-elevated);
  color: var(--c-text-2);
  font-size: var(--fs-xs);
  font-weight: var(--fw-medium);
  cursor: pointer;
  transition: all var(--t-fast);
}
.qr-target-pill:hover {
  border-color: var(--c-primary);
  color: var(--c-text-1);
}
.qr-target-pill--active {
  background: var(--c-primary-light);
  border-color: var(--c-primary);
  color: var(--c-primary-hover);
  font-weight: var(--fw-semibold);
}

.transfer-card {
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  border-radius: var(--r-md);
  padding: 18px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 18px;
}
.transfer-info { display: flex; flex-direction: column; gap: 4px; }
.transfer-info.right-align { align-items: flex-end; }
.transfer-amount { font-size: 1.4rem; font-weight: 800; color: var(--c-text-1); font-variant-numeric: tabular-nums; }
.transfer-amount .currency { font-size: 0.95rem; font-weight: 600; margin-right: 3px; }
.transfer-label { font-size: var(--fs-xs); color: var(--c-text-3); }
.transfer-icon { color: var(--c-primary); }

.transfer-input-wrap {
  display: flex;
  align-items: center;
  background: var(--c-bg-input);
  border: 1px solid var(--c-border);
  border-radius: var(--r-sm);
  overflow: hidden;
}
.transfer-input-wrap:focus-within {
  border-color: var(--c-primary);
  box-shadow: 0 0 0 3px var(--c-primary-light);
}
.transfer-input-wrap .prefix {
  padding: 11px 14px;
  color: var(--c-text-2);
  font-size: var(--fs-sm);
  background: var(--c-bg-elevated);
  border-right: 1px solid var(--c-border);
  white-space: nowrap;
}
.transfer-input {
  flex: 1;
  border: none;
  outline: none;
  box-shadow: none;
  padding: 11px 12px;
  font-size: var(--fs-base);
  color: var(--c-text-input);
  min-width: 0;
  background: transparent;
}
.btn-max {
  background: var(--c-bg-elevated);
  border: none;
  border-left: 1px solid var(--c-border);
  padding: 11px 14px;
  font-size: var(--fs-xs);
  font-weight: var(--fw-semibold);
  color: var(--c-primary-hover);
  cursor: pointer;
}
.btn-max:hover { background: var(--c-primary-light); }

.withdraw-card {
  background: var(--c-bg-elevated);
  border: 1px solid var(--c-border);
  border-radius: var(--r-md);
  padding: 24px 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-bottom: 18px;
  text-align: center;
}
.dollar-circle {
  width: 36px;
  height: 36px;
  background: var(--gradient-primary);
  color: #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 1.05rem;
  margin-bottom: 10px;
}
.withdraw-amount { font-size: 1.85rem; font-weight: 800; color: var(--c-text-1); margin-bottom: 8px; font-variant-numeric: tabular-nums; }
.withdraw-amount .currency { font-size: 1.1rem; font-weight: 600; margin-right: 3px; }
.withdraw-hint { font-size: var(--fs-xs); color: var(--c-text-3); }

.recharge-presets {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}
.preset-item {
  position: relative;
  border: 1.5px solid var(--c-border);
  border-radius: 10px;
  padding: 14px 8px;
  text-align: center;
  cursor: pointer;
  background: var(--c-bg-elevated);
  transition: all var(--t-fast);
}
.preset-item:hover { border-color: var(--c-primary); }
.preset-item.active {
  border-color: var(--c-primary);
  background: var(--c-primary-soft);
}
.preset-amount { font-size: 1.15rem; font-weight: 700; color: var(--c-text-1); font-variant-numeric: tabular-nums; }
.preset-amount .currency { font-size: 0.85rem; font-weight: 500; }
.preset-bonus {
  position: absolute;
  top: -8px;
  right: -6px;
  background: var(--c-danger);
  color: #fff;
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 6px;
  border-radius: 4px;
}

.select-wrapper { position: relative; }
.select-wrapper select { appearance: none; padding-right: 36px; }
.select-icon { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--c-text-3); pointer-events: none; }
.btn--block { width: 100%; height: 44px; font-size: var(--fs-base); border-radius: var(--r-sm); }

/* Responsive Breakpoints */
@media (max-width: 1180px) {
  .import-client-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 960px) {
  .profile-grid {
    grid-template-columns: 1fr;
  }
  .sub-center-layout {
    grid-template-columns: 1fr;
  }
  .qr-panel {
    max-width: 340px;
    width: 100%;
    margin: 0 auto;
  }
}

@media (max-width: 640px) {
  .summary-card__body,
  .sub-center-layout,
  .card-body-pad,
  .sessions-body {
    padding: 18px;
  }
  .wallet-stats {
    width: 100%;
  }
  .import-client-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .account-chip {
    width: 100%;
    border-radius: var(--r-md);
  }
  .account-chip__email {
    max-width: none;
  }
}

@media (max-width: 420px) {
  .import-client-grid {
    grid-template-columns: 1fr;
  }
}
</style>
