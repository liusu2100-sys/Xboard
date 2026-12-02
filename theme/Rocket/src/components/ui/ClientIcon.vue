<template>
  <!-- OS Platform Icons -->
  <svg v-if="name === 'popular'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
  </svg>
  <svg v-else-if="name === 'ios'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <path d="M12 20.94c1.5 0 2.75 1.06 4 1.06 3 0 6-8 6-12.22A4.91 4.91 0 0 0 17 5c-2.22 0-4 1.44-5 2-1-.56-2.78-2-5-2a4.9 4.9 0 0 0-5 4.78C2 14 5 22 8 22c1.25 0 2.5-1.06 4-1.06Z" />
    <path d="M10 2c1 .5 2 2 2 5" />
  </svg>
  <svg v-else-if="name === 'android'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <path d="M5 10h14v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-8Z" />
    <path d="M7 10a5 5 0 0 1 10 0" />
    <path d="m8 5-1.5-2" />
    <path d="m16 5 1.5-2" />
    <path d="M2 11v5" />
    <path d="M22 11v5" />
  </svg>
  <svg v-else-if="name === 'windows'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <rect x="3" y="3" width="7" height="7" rx="1" />
    <rect x="14" y="3" width="7" height="7" rx="1" />
    <rect x="14" y="14" width="7" height="7" rx="1" />
    <rect x="3" y="14" width="7" height="7" rx="1" />
  </svg>
  <svg v-else-if="name === 'macos'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <rect x="2" y="4" width="20" height="14" rx="2" />
    <path d="M12 18v3" />
    <path d="M8 21h8" />
  </svg>

  <!-- Client Brand Icons -->
  <svg v-else-if="name === 'shadowrocket'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z" />
    <path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z" />
    <path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0" />
    <path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5" />
  </svg>
  <svg v-else-if="name === 'surge'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <polyline points="13 17 18 12 13 7" />
    <polyline points="6 17 11 12 6 7" />
  </svg>
  <svg v-else-if="name === 'stash'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <rect x="2" y="2" width="20" height="20" rx="5" fill="#06b6d4" fill-opacity="0.18" />
    <path d="M7 9.5h10M7 14.5h10" stroke="#06b6d4" stroke-width="2.4" stroke-linecap="round" />
    <circle cx="9.5" cy="9.5" r="1.5" fill="#06b6d4" />
    <circle cx="14.5" cy="14.5" r="1.5" fill="#06b6d4" />
  </svg>
  <svg v-else-if="name === 'quantumult-x'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <rect x="2" y="2" width="20" height="20" rx="5" fill="#2563eb" />
    <path d="M7.5 7.5 16.5 16.5M16.5 7.5 7.5 16.5" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" />
  </svg>
  <svg v-else-if="name === 'hiddify'" :width="size" :height="size" viewBox="0 0 24 24" fill="#f59e0b" class="client-svg" aria-hidden="true">
    <rect x="4.5" y="10" width="3.5" height="10" rx="1.75" />
    <rect x="10.25" y="4" width="3.5" height="16" rx="1.75" />
    <rect x="16" y="7.5" width="3.5" height="12.5" rx="1.75" />
  </svg>
  <svg v-else-if="name === 'singbox'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="#0ea5e9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <polygon points="12 2 2 7 12 12 22 7 12 2" fill="#0ea5e9" fill-opacity="0.16" />
    <polyline points="2 12 12 17 22 12" />
    <polyline points="2 17 12 22 22 17" />
  </svg>
  <svg v-else-if="name === 'loon'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <circle cx="12" cy="11" r="8" fill="#a855f7" fill-opacity="0.2" stroke="#a855f7" stroke-width="2" />
    <path d="M12 19v3M9.5 11.5c1 1.5 4 1.5 5 0" stroke="#a855f7" stroke-width="2" stroke-linecap="round" />
  </svg>
  <svg v-else-if="name === 'flclash'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z" fill="#3b82f6" fill-opacity="0.18" stroke="#3b82f6" stroke-width="2" stroke-linejoin="round" />
    <path d="M9.5 11.5h5M9.5 15h3.5" stroke="#3b82f6" stroke-width="2" stroke-linecap="round" />
    <circle cx="12" cy="8.5" r="1.1" fill="#3b82f6" />
  </svg>
  <svg v-else-if="name === 'v2rayng'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <path d="M4 5h4.2l3.8 9.2L15.8 5H20l-6.6 15h-2.8L4 5Z" fill="#14b8a6" />
  </svg>
  <svg v-else-if="name === 'surfboard'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="client-svg" aria-hidden="true">
    <polyline points="13 17 18 12 13 7" />
    <polyline points="6 17 11 12 6 7" />
  </svg>
  <svg v-else-if="name === 'clash-verge'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <circle cx="12" cy="12" r="9.5" fill="#ec4899" fill-opacity="0.16" stroke="#ec4899" stroke-width="2" />
    <circle cx="9.5" cy="14" r="1.4" fill="#ec4899" />
    <circle cx="14.5" cy="14" r="1.4" fill="#ec4899" />
    <circle cx="12" cy="9" r="1.5" fill="#ec4899" />
  </svg>
  <svg v-else-if="name === 'clash-meta' || name === 'clashx-meta'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <polygon points="12 2.5 21 7.5 21 16.5 12 21.5 3 16.5 3 7.5" fill="#0284c7" fill-opacity="0.16" stroke="#0284c7" stroke-width="2" stroke-linejoin="round" />
    <path d="M8.5 15V9l3.5 3.2L15.5 9v6" stroke="#0284c7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
  </svg>
  <svg v-else-if="name === 'nekobox' || name === 'nekoray'" :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <path d="M5 10.5 6.5 4l4 3h3l4-3L19 10.5V17a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3v-6.5Z" :fill="name === 'nekoray' ? '#3b82f6' : '#64748b'" fill-opacity="0.18" :stroke="name === 'nekoray' ? '#3b82f6' : '#64748b'" stroke-width="2" stroke-linejoin="round" />
    <circle cx="9.5" cy="13" r="1.1" :fill="name === 'nekoray' ? '#3b82f6' : '#64748b'" />
    <circle cx="14.5" cy="13" r="1.1" :fill="name === 'nekoray' ? '#3b82f6' : '#64748b'" />
  </svg>
  <svg v-else :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="client-svg" aria-hidden="true">
    <circle cx="12" cy="12" r="9.5" :fill="name === 'clashx' ? '#0ea5e9' : '#64748b'" fill-opacity="0.16" :stroke="name === 'clashx' ? '#0ea5e9' : '#64748b'" stroke-width="2" />
    <circle cx="9.5" cy="14" r="1.4" :fill="name === 'clashx' ? '#0ea5e9' : '#64748b'" />
    <circle cx="14.5" cy="14" r="1.4" :fill="name === 'clashx' ? '#0ea5e9' : '#64748b'" />
    <circle cx="12" cy="9" r="1.5" :fill="name === 'clashx' ? '#0ea5e9' : '#64748b'" />
  </svg>
</template>

<script setup>
defineProps({
  name: { type: String, required: true },
  size: { type: [Number, String], default: 22 }
})
</script>

<style scoped>
.client-svg {
  display: block;
  flex-shrink: 0;
}
</style>

