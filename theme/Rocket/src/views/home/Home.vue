<template>
  <div class="nb-home">
    <header class="rocket-nav">
      <router-link class="brand" to="/home" @click="goTop">
        <span class="brand-mark" aria-hidden="true" v-html="brandMark"></span>
        {{ site.brand }}
      </router-link>
      <nav class="links" aria-label="首页导航">
        <a v-for="item in navLinks" :key="item.id" :href="'#' + item.id" @click.prevent="goSection(item.id)">{{ item.label }}</a>
      </nav>
      <div class="actions">
        <template v-if="!auth.isLoggedIn">
          <router-link class="rocket-btn-ghost" to="/login">登录</router-link>
          <router-link v-if="site.registerEnabled" class="rocket-btn-primary" to="/register">免费注册</router-link>
        </template>
        <router-link v-else class="rocket-btn-primary" to="/dashboard">进入用户中心</router-link>
        <details ref="menuEl" class="rocket-menu">
          <summary aria-label="打开菜单"><span></span></summary>
          <div class="rocket-menu__panel" @click="closeMenu">
            <a v-for="item in navLinks" :key="item.id" :href="'#' + item.id" @click.prevent="goSection(item.id)">{{ item.label }}</a>
            <router-link v-if="!auth.isLoggedIn" to="/login">登录</router-link>
            <router-link v-else to="/dashboard">用户中心</router-link>
          </div>
        </details>
      </div>
    </header>

    <main>
      <section class="rocket-hero">
        <div class="rocket-hero-inner">
          <div class="rocket-hero-content">
            <SmartLink v-if="site.announcement && site.announcementUrl" class="rocket-hero-kicker is-announce" :href="site.announcementUrl">
              <b>公告</b>{{ announcementText }}<i aria-hidden="true">→</i>
            </SmartLink>
            <span v-else-if="site.announcement" class="rocket-hero-kicker is-announce"><b>公告</b>{{ announcementText }}</span>
            <span v-else class="rocket-hero-kicker"><i class="live-dot" aria-hidden="true"></i>{{ site.misc.heroKicker }}</span>
            <h1>{{ site.heroTitle }}</h1>
            <p v-if="site.subtitle">{{ site.subtitle }}</p>
            <div class="rocket-hero-actions">
              <template v-if="auth.isLoggedIn">
                <router-link class="rocket-btn-primary" to="/dashboard">进入用户中心</router-link>
                <router-link class="rocket-btn-ghost" to="/shop">购买套餐</router-link>
              </template>
              <template v-else-if="site.registerEnabled">
                <router-link class="rocket-btn-primary" to="/register">免费注册</router-link>
                <router-link class="rocket-btn-ghost" to="/login">登录</router-link>
              </template>
              <template v-else>
                <router-link class="rocket-btn-primary" to="/login">登录用户中心</router-link>
                <router-link class="rocket-btn-ghost" to="/shop">购买套餐</router-link>
              </template>
            </div>
            <dl v-if="site.stats.length" class="rocket-stats" :style="{ '--stat-cols': site.stats.length }">
              <div v-for="(stat, index) in site.stats" :key="index">
                <dt>{{ stat.value }}</dt>
                <dd>{{ stat.label }}</dd>
              </div>
            </dl>
          </div>

          <!-- 动画脚本会直接改这里的节点，v-once 让 Vue 不再重绘 -->
          <div ref="heroEl" v-once class="hero-visual" aria-hidden="true" :data-countries="JSON.stringify(heroList)">
            <canvas class="hv-canvas" :data-nodes="JSON.stringify(site.countries.map((c) => c.code))"></canvas>
            <svg class="hv-globe" viewBox="0 0 520 520" role="presentation" focusable="false">
              <defs>
                <radialGradient id="hv-halo" cx="50%" cy="50%" r="50%">
                  <stop offset="62%" stop-color="#6366f1" stop-opacity=".38" />
                  <stop offset="100%" stop-color="#6366f1" stop-opacity="0" />
                </radialGradient>
                <radialGradient id="hv-sphere" cx="36%" cy="30%" r="75%">
                  <stop offset="0%" stop-color="#4053d6" />
                  <stop offset="45%" stop-color="#1e2a7a" />
                  <stop offset="100%" stop-color="#070b26" />
                </radialGradient>
                <radialGradient id="hv-shade" cx="34%" cy="28%" r="80%">
                  <stop offset="0%" stop-color="#fff" stop-opacity=".16" />
                  <stop offset="45%" stop-color="#fff" stop-opacity="0" />
                  <stop offset="100%" stop-color="#000" stop-opacity=".55" />
                </radialGradient>
                <pattern id="hv-dots" width="12" height="12" patternUnits="userSpaceOnUse">
                  <circle cx="6" cy="6" r="1.1" fill="#a5b4fc" />
                </pattern>
                <clipPath id="hv-clip"><circle :cx="globe.cx" :cy="globe.cy" :r="globe.r" /></clipPath>
              </defs>
              <circle :cx="globe.cx" :cy="globe.cy" r="250" fill="url(#hv-halo)" />
              <g transform="rotate(-16 260 260)">
                <path class="hv-orbit" d="M10 260 A250 62 0 0 1 510 260" />
              </g>
              <circle :cx="globe.cx" :cy="globe.cy" :r="globe.r" fill="url(#hv-sphere)" />
              <g clip-path="url(#hv-clip)">
                <rect x="70" y="70" width="380" height="380" fill="url(#hv-dots)" opacity=".22" />
                <g class="hv-grid hv-lat" v-html="globe.latitudes"></g>
                <g class="hv-grid hv-meridians" v-html="globe.meridians"></g>
                <g class="hv-grid hv-meridians-static" v-html="globe.staticMeridians"></g>
              </g>
              <circle :cx="globe.cx" :cy="globe.cy" :r="globe.r" fill="url(#hv-shade)" />
              <circle class="hv-rim" :cx="globe.cx" :cy="globe.cy" :r="globe.r" />
              <g class="hv-arcs" v-html="globe.arcs"></g>
              <g class="hv-packets" v-html="globe.packets"></g>
              <g v-html="globe.dots"></g>
              <g transform="rotate(-16 260 260)">
                <path class="hv-orbit" d="M510 260 A250 62 0 0 1 10 260" />
                <g class="hv-satellite">
                  <circle r="9" fill="#a78bfa" opacity=".25" />
                  <circle r="4.5" fill="#e9d5ff" />
                  <animateMotion dur="14s" repeatCount="indefinite" path="M10 260 A250 62 0 0 1 510 260 A250 62 0 0 1 10 260" />
                  <animate attributeName="opacity" values=".15;.15;1;1;.15" keyTimes="0;.42;.55;.92;1" dur="14s" repeatCount="indefinite" />
                </g>
              </g>
            </svg>
            <div class="hv-card hv-card--a hv-summary">
              <span class="hv-stack">
                <template v-for="country in heroList.slice(0, 4)" :key="country.code">
                  <img v-if="flagSrc(country.code)" class="node-flag" :src="flagSrc(country.code)" :alt="country.name" width="28" height="20" loading="lazy" decoding="async"><b v-else>{{ flagEmoji(country.code) }}</b>
                </template>
                <em v-if="heroList.length > 4">+{{ heroList.length - 4 }}</em>
              </span>
              <div><strong>{{ site.misc.globeTitle }}</strong><small><i class="hv-online"></i>{{ site.misc.globeStatus }}</small></div>
            </div>
            <div v-for="(country, slot) in heroList.slice(0, 6)" :key="'slot' + slot" class="hv-card hv-country" :class="['hv-slot-' + (slot + 1), { 'is-active': slot === 0 }]" data-hv-slot :data-code="country.code">
              <span class="hv-flag" v-html="country.flag"></span>
              <div><strong>{{ country.name }}</strong><small><i class="hv-online"></i><span>{{ country.status }}</span></small></div>
              <span class="hv-signal" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            </div>
            <div class="hv-ticker">
              <div class="hv-ticker__track">
                <template v-for="copy in 2" :key="'copy' + copy">
                  <span v-for="country in heroList" :key="copy + country.code" class="hv-ticker__item"><img v-if="flagSrc(country.code)" class="node-flag" :src="flagSrc(country.code)" :alt="country.name" width="28" height="20" loading="lazy" decoding="async"><b v-else>{{ flagEmoji(country.code) }}</b>{{ country.name }}<i class="hv-online"></i></span>
                </template>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section v-if="site.countries.length" id="nodes" class="rocket-section">
        <div class="rocket-section-head">
          <span class="rocket-eyebrow">{{ site.sections.nodes.eyebrow }}</span>
          <h2>{{ site.sections.nodes.title }}</h2>
          <p><template v-for="(seg, index) in site.sections.nodes.descParts" :key="index"><strong v-if="seg.accent" class="accent">{{ seg.text }}</strong><template v-else>{{ seg.text }}</template></template></p>
        </div>
        <div class="rocket-nodes">
          <div v-for="(country, index) in site.countries" :key="index" class="node-pill">
            <img v-if="flagSrc(country.code)" class="node-flag" :src="flagSrc(country.code)" :alt="country.name" width="28" height="20" loading="lazy" decoding="async"><b v-else>{{ flagEmoji(country.code) }}</b>
            <strong>{{ country.name }}</strong>
            <span><i aria-hidden="true"></i>{{ country.status || '可用' }}</span>
          </div>
        </div>
      </section>

      <section v-if="site.features.length" id="features" class="rocket-section">
        <div class="rocket-section-head">
          <span class="rocket-eyebrow">{{ site.sections.features.eyebrow }}</span>
          <h2>{{ site.sections.features.title }}</h2>
          <p>{{ site.sections.features.description }}</p>
        </div>
        <div class="rocket-features">
          <article v-for="(feature, index) in site.features" :key="index" class="feature-card">
            <span class="feature-icon" :class="'tone-' + (index % 6)" aria-hidden="true" v-html="icon(FEATURE_ICONS[index % 6])"></span>
            <h3>{{ feature.title }}</h3>
            <p v-if="feature.description">{{ feature.description }}</p>
          </article>
        </div>
      </section>

      <section v-if="site.clients.length" id="clients" class="rocket-section">
        <div class="rocket-section-head">
          <span class="rocket-eyebrow">{{ site.sections.clients.eyebrow }}</span>
          <h2>{{ site.sections.clients.title }}</h2>
          <p>{{ site.sections.clients.description }}</p>
        </div>
        <div class="rocket-bento">
          <article v-for="(client, index) in site.clients" :key="index" class="bento-card" :class="bentoClass(client.platform)">
            <div v-if="bentoClass(client.platform) === 'bento-mac'" class="mock mock-laptop" aria-hidden="true">
              <div class="mock-laptop__screen">
                <div class="mock-laptop__bar"><i></i><i></i><i></i></div>
                <div class="mock-laptop__body"><div class="mock-side"><b></b><b></b><b></b><b></b></div><div class="mock-app" v-html="mockHtml"></div></div>
              </div>
              <div class="mock-laptop__base"></div>
            </div>
            <div v-else-if="bentoClass(client.platform) === 'bento-ios'" class="mock mock-phone" aria-hidden="true">
              <div class="mock-phone__screen"><span class="mock-phone__island"></span><div class="mock-app" v-html="mockHtml"></div></div>
            </div>
            <span v-else class="mock-watermark" aria-hidden="true" v-html="icon(watermarkIcon(bentoClass(client.platform)))"></span>
            <div class="bento-top">
              <span class="bento-icon" v-html="icon(platformIcon(client.platform)) + escapeHtml(platformLabel(client.platform))"></span>
              <span v-if="client.tag" class="bento-tag">{{ client.tag }}</span>
            </div>
            <h3>{{ client.title }}</h3>
            <p v-if="client.description">{{ client.description }}</p>
            <div v-if="client.downloadUrl || client.docUrl" class="bento-links">
              <SmartLink v-if="client.downloadUrl" :href="client.downloadUrl" new-tab>下载客户端<i aria-hidden="true">↗</i></SmartLink>
              <SmartLink v-if="client.docUrl" :href="client.docUrl" new-tab>使用教程</SmartLink>
            </div>
          </article>
        </div>
      </section>

      <section id="steps" class="rocket-section rocket-steps-wrap">
        <div class="rocket-section-head">
          <span class="rocket-eyebrow">{{ site.sections.steps.eyebrow }}</span>
          <h2>{{ site.sections.steps.title }}</h2>
          <p>{{ site.sections.steps.description }}</p>
        </div>
        <ol class="rocket-steps">
          <li>
            <span class="step-no">01</span>
            <h3>{{ site.registerEnabled ? site.steps[0].title : '登录用户中心' }}</h3>
            <p>{{ site.registerEnabled ? site.steps[0].description : '使用账号登录用户中心，所有订阅和订单都在这里统一管理。' }}</p>
            <router-link :to="site.registerEnabled ? '/register' : '/login'">{{ site.registerEnabled ? '立即注册' : '前往登录' }} →</router-link>
          </li>
          <li>
            <span class="step-no">02</span>
            <h3>{{ site.steps[1].title }}</h3>
            <p>{{ site.steps[1].description }}</p>
            <a v-if="plansState !== 'empty'" href="#plans" @click.prevent="goSection('plans')">查看套餐 →</a>
            <router-link v-else to="/shop">查看套餐 →</router-link>
          </li>
          <li>
            <span class="step-no">03</span>
            <h3>{{ site.steps[2].title }}</h3>
            <p>{{ site.steps[2].description }}</p>
            <a v-if="site.clients.length" href="#clients" @click.prevent="goSection('clients')">下载客户端 →</a>
            <router-link v-else to="/dashboard">前往用户中心 →</router-link>
          </li>
        </ol>
      </section>

      <section class="rocket-apps-wall">
        <div class="rocket-apps-content">
          <h3>{{ site.sections.apps.eyebrow }}</h3>
          <h2>{{ site.sections.apps.title }}</h2>
          <p>{{ site.sections.apps.description }}</p>
          <ul v-if="site.apps.length" class="rocket-app-chips">
            <li v-for="app in site.apps" :key="app">{{ app }}</li>
          </ul>
        </div>
      </section>

      <section v-if="plansState !== 'empty'" id="plans" class="rocket-section">
        <div class="rocket-section-head">
          <span class="rocket-eyebrow">{{ site.sections.plans.eyebrow }}</span>
          <h2>{{ site.sections.plans.title }}</h2>
          <p>{{ site.plansNote }}</p>
        </div>
        <div class="rocket-pricing">
          <p v-if="plansState === 'loading'" class="nb-plans-status">正在加载套餐…<router-link to="/shop">直接进入购买页</router-link></p>
          <p v-else-if="plansState === 'error'" class="nb-plans-status">暂时无法加载套餐列表。<router-link to="/shop">进入用户中心查看</router-link></p>
          <div v-for="plan in plans" :key="plan.id" class="pricing-card" :class="{ premium: plan.premium }">
            <span v-if="plan.badge" class="pricing-badge">{{ plan.badge }}</span>
            <h3>{{ plan.name }}</h3>
            <div class="price">{{ plan.price }}<small v-if="plan.unit">{{ ' ' + plan.unit }}</small></div>
            <p v-if="plan.periods" class="nb-plan-periods">{{ plan.periods }}</p>
            <p>{{ plan.description }}</p>
            <ul class="pricing-features">
              <li v-for="(item, index) in plan.items" :key="index" :class="{ 'is-off': !item.on }">{{ item.text }}</li>
            </ul>
            <router-link :class="plan.premium ? 'rocket-btn-primary' : 'rocket-btn-ghost'" :to="{ path: '/shop', query: { plan: String(plan.id) } }">立即订阅</router-link>
          </div>
        </div>
      </section>

      <section id="security" class="rocket-section">
        <div class="rocket-section-head">
          <span class="rocket-eyebrow">{{ site.sections.security.eyebrow }}</span>
          <h2>{{ site.sections.security.title }}</h2>
          <p>{{ site.sections.security.description }}</p>
        </div>
        <div class="rocket-flow">
          <div class="flow-stage">
            <span class="flow-icon" v-html="icon('devices')"></span>
            <strong>{{ site.securityFlow[0].title }}</strong>
            <small>{{ site.securityFlow[0].description }}</small>
          </div>
          <div class="flow-link"><i></i><i></i><i></i><span class="flow-lock" v-html="icon('shield')"></span></div>
          <div class="flow-tunnel">
            <div class="flow-step">
              <span class="flow-icon" v-html="icon('rocket')"></span>
              <strong>{{ site.securityFlow[1].title }}</strong>
              <small>{{ site.securityFlow[1].description }}</small>
            </div>
            <div class="flow-step">
              <span class="flow-icon" v-html="icon('shield')"></span>
              <strong>{{ site.securityFlow[2].title }}</strong>
              <small>{{ site.securityFlow[2].description }}</small>
            </div>
            <div class="flow-step">
              <span class="flow-icon" v-html="icon('globe')"></span>
              <strong>{{ site.securityFlow[3].title }}</strong>
              <small>{{ site.securityFlow[3].description }}</small>
            </div>
          </div>
          <div class="flow-link"><i></i><i></i><i></i></div>
          <div class="flow-stage flow-services">
            <span class="flow-icon" v-html="icon('play')"></span>
            <strong>{{ site.securityFlow[4].title }}</strong>
            <small>{{ site.securityFlow[4].description }}</small>
          </div>
        </div>
      </section>

      <section v-if="site.faqs.length" id="faq" class="rocket-section rocket-faq-wrap">
        <div class="rocket-section-head">
          <span class="rocket-eyebrow">{{ site.sections.faq.eyebrow }}</span>
          <h2>{{ site.sections.faq.title }}</h2>
          <p>{{ site.sections.faq.description }}</p>
        </div>
        <div class="rocket-faq">
          <details v-for="(faq, index) in site.faqs" :key="index" :open="index === 0">
            <summary>{{ faq.question }}</summary>
            <p v-if="faq.answer">{{ faq.answer }}</p>
          </details>
        </div>
      </section>

      <section id="service" class="rocket-section">
        <div class="rocket-cta">
          <div>
            <span class="rocket-eyebrow">{{ site.sections.service.eyebrow }}</span>
            <h2>{{ site.serviceTitle }}</h2>
            <p>{{ site.serviceDescription }}</p>
          </div>
          <div class="rocket-cta-actions">
            <router-link v-if="auth.isLoggedIn" class="rocket-btn-primary" to="/dashboard">进入用户中心</router-link>
            <router-link v-else class="rocket-btn-primary" :to="site.registerEnabled ? '/register' : '/login'">{{ site.registerEnabled ? '免费注册' : '登录用户中心' }}</router-link>
            <SmartLink class="rocket-btn-ghost" :href="site.serviceUrl">{{ site.serviceLabel }}</SmartLink>
          </div>
        </div>
      </section>
    </main>

    <footer class="rocket-footer">
      <div class="rocket-footer-grid">
        <div class="rocket-footer-brand">
          <router-link class="brand" to="/home" @click="goTop"><span class="brand-mark" aria-hidden="true" v-html="brandMark"></span>{{ site.brand }}</router-link>
          <p>{{ site.subtitle }}</p>
        </div>
        <nav aria-label="产品">
          <h4>产品</h4>
          <a v-for="item in navLinks" :key="item.id" :href="'#' + item.id" @click.prevent="goSection(item.id)">{{ item.label }}</a>
        </nav>
        <nav aria-label="账户">
          <h4>账户</h4>
          <router-link to="/dashboard">用户中心</router-link>
          <router-link v-if="site.registerEnabled && !auth.isLoggedIn" to="/register">注册账号</router-link>
          <router-link to="/shop">购买套餐</router-link>
          <router-link to="/knowledge">使用文档</router-link>
        </nav>
      </div>
      <div class="rocket-footer-bottom">
        <span>{{ site.misc.footerCopyright }}</span>
      </div>
    </footer>

    <button
      type="button"
      class="nb-back-top"
      :class="{ 'is-visible': showBackTop }"
      :aria-hidden="!showBackTop"
      :tabindex="showBackTop ? 0 : -1"
      aria-label="返回顶部"
      title="返回顶部"
      @click="goTop"
    >
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 19V5" />
        <path d="M5 12l7-7 7 7" />
      </svg>
    </button>
  </div>
</template>

<script setup>
// 宣传首页：由 Netboard 首页移植，文案和列表来自主题设置，套餐实时读取 Xboard 的公开接口
import { computed, defineComponent, h, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getGuestPlans } from '@/api/user'
import { mountHeroVisual } from './heroGlobe.js'
import {
  FEATURE_ICONS, bentoClass, escapeHtml, flagEmoji, flagSrc, globeGeometry, heroCountries,
  icon, mockScreen, planCards, platformIcon, platformLabel, readHomeSettings, routePath, watermarkIcon,
} from './homeContent.js'
import './home-reset.css'
import './netboard-home.css'
import './home-extra.css'

const auth = useAuthStore()
const site = readHomeSettings()
const globe = globeGeometry()
const heroList = heroCountries(site.countries)
const brandMark = site.logo ? `<img src="${escapeHtml(site.logo)}" alt="">` : icon('rocket')
const mockHtml = mockScreen(site.countries)
const announcementText = [...site.announcement].length > 47 ? [...site.announcement].slice(0, 47).join('') + '…' : site.announcement

const menuEl = ref(null)
const heroEl = ref(null)
const plans = ref([])
const plansState = ref('loading') // loading | ready | empty | error
const showBackTop = ref(false)
let destroyHero = null

function updateBackTop() {
  showBackTop.value = window.scrollY > 360
}

const navLinks = computed(() => {
  const links = []
  if (site.features.length) links.push({ id: 'features', label: '产品优势' })
  if (plansState.value !== 'empty') links.push({ id: 'plans', label: '套餐定价' })
  if (site.clients.length) links.push({ id: 'clients', label: '客户端' })
  if (site.countries.length) links.push({ id: 'nodes', label: '全球节点' })
  if (site.faqs.length) links.push({ id: 'faq', label: '常见问题' })
  links.push({ id: 'service', label: '服务支持' })
  return links
})

function reduceMotion() {
  return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

function closeMenu() {
  menuEl.value?.removeAttribute('open')
}

// 页内跳转：单页应用的地址 # 后面是路由，不能用锚点，改成直接滚动
function goSection(id) {
  closeMenu()
  document.getElementById(id)?.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'start' })
}

function goTop() {
  closeMenu()
  window.scrollTo({ top: 0, behavior: reduceMotion() ? 'auto' : 'smooth' })
}

// 站内页面（/#/ticket）用路由跳转，页内区块（#faq）滚动过去，其他链接正常打开
const SmartLink = defineComponent({
  props: { href: { type: String, required: true }, newTab: Boolean },
  setup(props, { slots }) {
    return () => {
      const path = routePath(props.href)
      if (path) return h(RouterLink, { to: path }, slots)
      if (/^#[^/]/.test(props.href)) {
        return h('a', { href: props.href, onClick: (e) => { e.preventDefault(); goSection(props.href.slice(1)) } }, slots.default?.())
      }
      const external = props.newTab && /^https?:/i.test(props.href)
      return h('a', { href: props.href, ...(external ? { target: '_blank', rel: 'noopener' } : {}) }, slots.default?.())
    }
  },
})

async function loadPlans() {
  try {
    const list = planCards(await getGuestPlans(), site.currency)
    plans.value = list
    plansState.value = list.length ? 'ready' : 'empty'
  } catch {
    plansState.value = 'error'
  }
}

onMounted(() => {
  document.documentElement.classList.add('nb-home-active')
  window.scrollTo(0, 0)
  updateBackTop()
  window.addEventListener('scroll', updateBackTop, { passive: true })
  if (heroEl.value) destroyHero = mountHeroVisual(heroEl.value)
  loadPlans()
})

onBeforeUnmount(() => {
  document.documentElement.classList.remove('nb-home-active')
  window.removeEventListener('scroll', updateBackTop)
  if (destroyHero) destroyHero()
  destroyHero = null
})
</script>
