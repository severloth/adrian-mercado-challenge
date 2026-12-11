<script setup>
import { translate } from '@/i18n/translator'

defineProps({
  status: { type: String, required: true },
})
</script>

<template>
  <span class="badge" :class="`badge-${status}`">
    <span class="dot" aria-hidden="true" />
    {{ translate(`auction.status.${status}`) }}
  </span>
</template>

<style scoped>
.badge {
  display: inline-flex;
  align-items: center;
  gap: 0.4em;
  padding: 0.2em 0.55em;
  border-radius: var(--radius-sm);
  font-size: var(--text-xs);
  font-weight: 700;
  white-space: nowrap;
}

.dot {
  width: 0.5em;
  height: 0.5em;
  border-radius: 50%;
  background: currentColor;
}

.badge-active {
  background: var(--go-soft);
  color: var(--go);
}

.badge-active .dot {
  animation: pulse 2s ease-in-out infinite;
}

.badge-scheduled {
  background: var(--soon-soft);
  color: var(--soon);
}

.badge-finished {
  background: var(--void-soft);
  color: var(--void);
}

@keyframes pulse {
  50% {
    opacity: 0.35;
  }
}
</style>
