<script setup>
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { translate } from '@/i18n/translator'

defineProps({
  meta: { type: Object, required: true },
})

defineEmits(['go'])
</script>

<template>
  <nav v-if="meta.last_page > 1" class="pagination" :aria-label="translate('auction.catalog.heading')">
    <button
      type="button"
      class="btn btn-secondary"
      :disabled="meta.current_page <= 1"
      @click="$emit('go', meta.current_page - 1)"
    >
      <ChevronLeft :size="18" aria-hidden="true" />
      {{ translate('auction.catalog.previous') }}
    </button>
    <span class="where tabular" aria-live="polite">
      {{ translate('auction.catalog.page', { current: meta.current_page, last: meta.last_page }) }}
    </span>
    <button
      type="button"
      class="btn btn-secondary"
      :disabled="meta.current_page >= meta.last_page"
      @click="$emit('go', meta.current_page + 1)"
    >
      {{ translate('auction.catalog.next') }}
      <ChevronRight :size="18" aria-hidden="true" />
    </button>
  </nav>
</template>

<style scoped>
.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--s-3);
}

.where {
  font-size: var(--text-sm);
  color: var(--ink-muted);
}
</style>
