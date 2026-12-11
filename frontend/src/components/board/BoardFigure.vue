<script setup>
defineProps({
  value: { type: String, required: true },
  size: { type: String, default: 'md' },
  tone: { type: String, default: 'amber' },
  label: { type: String, default: null },
})
</script>

<template>
  <strong class="figure" :class="[`figure-${size}`, `tone-${tone}`]" :aria-label="label ?? undefined">{{ value }}</strong>
</template>

<style scoped>
.figure {
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1.1;
  color: var(--amber);
  white-space: nowrap;
}

.figure-sm {
  font-size: var(--text-lg);
}

.figure-md {
  font-size: var(--text-2xl);
}

.figure-lg {
  font-size: var(--text-3xl);
}

.tone-go {
  color: #6fdc9a;
}

.tone-stop {
  color: #ff8a73;
}

.tone-plain {
  color: var(--ink);
}

.tone-danger {
  color: var(--stop);
}

.tone-muted {
  color: var(--board-label);
}
</style>
