import { watch } from 'vue'
import { realtime } from '@/api'

export function onReconnect(callback) {
  let wasConnected = realtime.status.value === 'connected'
  let lost = realtime.status.value === 'offline'

  watch(realtime.status, (now) => {
    if (now !== 'connected') {
      if (wasConnected || now === 'offline') lost = true
      return
    }
    wasConnected = true
    if (lost) {
      lost = false
      callback()
    }
  })
}
