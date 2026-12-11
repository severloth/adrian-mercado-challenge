<script setup>
import { X } from 'lucide-vue-next'
import { useNoticesStore } from '@/stores/notices'

const notices = useNoticesStore()
</script>

<template>
  <div class="stack" role="status" aria-live="polite">
    <TransitionGroup name="notice">
      <div v-for="item in notices.items" :key="item.id" class="notice" :class="`notice-${item.tone}`">
        <span>{{ item.text }}</span>
        <button type="button" class="close" aria-label="Cerrar" @click="notices.dismiss(item.id)">
          <X :size="16" aria-hidden="true" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.stack {
  position: fixed;
  right: var(--s-4);
  bottom: var(--s-4);
  z-index: 50;
  display: grid;
  gap: var(--s-2);
  width: min(24rem, 100% - 2 * var(--s-4));
}

.notice {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--s-3);
  padding: var(--s-3) var(--s-4);
  border-radius: var(--radius);
  background: var(--navy-800);
  color: var(--ink-on-navy);
  font-weight: 700;
  font-size: var(--text-sm);
  box-shadow: var(--shadow-raised);
}

.notice-success {
  background: var(--go);
}

.notice-warning {
  background: var(--amber);
  color: var(--amber-ink);
}

.notice-error {
  background: var(--stop);
}

.close {
  display: inline-grid;
  place-items: center;
  flex: none;
  width: 1.75rem;
  height: 1.75rem;
  margin: -0.2rem -0.4rem 0 0;
  border: 0;
  border-radius: var(--radius);
  background: transparent;
  color: inherit;
  cursor: pointer;
}

.close:hover {
  background: rgb(0 0 0 / 0.12);
}

.notice-enter-active,
.notice-leave-active {
  transition:
    opacity var(--dur) var(--ease-out),
    transform var(--dur) var(--ease-out);
}

.notice-enter-from,
.notice-leave-to {
  opacity: 0;
  transform: translateY(8px);
}
</style>
