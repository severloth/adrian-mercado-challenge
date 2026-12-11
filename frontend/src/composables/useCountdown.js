import { computed, toValue } from 'vue'
import { clockNow } from '@/shared/clock'
import { formatCountdown, urgency } from '@/shared/time'

export function useCountdown(target) {
  const remaining = computed(() => {
    const iso = toValue(target)
    return iso ? Math.max(0, Date.parse(iso) - clockNow.value) : 0
  })

  return {
    remaining,
    text: computed(() => formatCountdown(remaining.value)),
    level: computed(() => urgency(remaining.value)),
  }
}
