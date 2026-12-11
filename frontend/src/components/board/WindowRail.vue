<script setup>
import { computed } from 'vue'
import { clockNow } from '@/shared/clock'
import { elapsedShare, formatDateTime } from '@/shared/time'

const props = defineProps({
  startsAt: { type: String, required: true },
  endsAt: { type: String, required: true },
  startLabel: { type: String, required: true },
  endLabel: { type: String, required: true },
})

const share = computed(() => elapsedShare(props.startsAt, props.endsAt, clockNow.value))
</script>

<template>
  <div class="rail-block">
    <div
      class="rail"
      role="progressbar"
      :aria-valuenow="Math.round(share * 100)"
      aria-valuemin="0"
      aria-valuemax="100"
      :aria-label="`${startLabel} – ${endLabel}`"
    >
      <span class="fill" :style="{ transform: `scaleX(${share})` }" />
    </div>
    <div class="ends">
      <span>
        <span class="end-label">{{ startLabel }}</span>
        <span class="end-value">{{ formatDateTime(startsAt) }}</span>
      </span>
      <span class="end-right">
        <span class="end-label">{{ endLabel }}</span>
        <span class="end-value">{{ formatDateTime(endsAt) }}</span>
      </span>
    </div>
  </div>
</template>

<style scoped>
.rail-block {
  display: grid;
  gap: var(--s-2);
}

.rail {
  height: 6px;
  background: var(--board-cell);
  border-radius: 3px;
  overflow: hidden;
}

.fill {
  display: block;
  height: 100%;
  background: var(--amber);
  transform-origin: left center;
  transition: transform 1s linear;
}

.ends {
  display: flex;
  justify-content: space-between;
  gap: var(--s-3);
  font-size: var(--text-xs);
}

.end-right {
  text-align: right;
}

.end-label {
  display: block;
  color: var(--board-label);
}

.end-value {
  color: var(--ink-on-navy);
  font-variant-numeric: tabular-nums;
}
</style>
