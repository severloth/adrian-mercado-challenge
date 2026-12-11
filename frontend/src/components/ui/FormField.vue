<script setup>
import { computed } from 'vue'

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  hint: { type: String, default: null },
  error: { type: String, default: null },
})

const describedBy = computed(
  () => [props.hint && `${props.id}-hint`, props.error && `${props.id}-error`].filter(Boolean).join(' ') || null,
)
</script>

<template>
  <div class="field">
    <label class="field-label" :for="id">{{ label }}</label>
    <slot :id="id" :describedBy="describedBy" :invalid="!!error" />
    <span v-if="hint" :id="`${id}-hint`" class="field-hint">{{ hint }}</span>
    <span v-if="error" :id="`${id}-error`" class="field-error">{{ error }}</span>
  </div>
</template>
