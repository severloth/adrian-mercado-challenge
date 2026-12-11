<script setup>
import { computed, watch } from 'vue'
import { useCountdown } from '@/composables/useCountdown'
import BoardFigure from './BoardFigure.vue'

const props = defineProps({
  until: { type: String, required: true },
  size: { type: String, default: 'md' },
  baseTone: { type: String, default: 'amber' },
})

const emit = defineEmits(['elapsed'])

const { text, level, remaining } = useCountdown(() => props.until)

const tone = computed(() => ({ critical: props.baseTone === 'plain' ? 'danger' : 'stop', over: 'muted' })[level.value] ?? props.baseTone)

watch(remaining, (now, before) => {
  if (before > 0 && now === 0) emit('elapsed')
})
</script>

<template>
  <BoardFigure :value="text" :size="size" :tone="tone" />
</template>
