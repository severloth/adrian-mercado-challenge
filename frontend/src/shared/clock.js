import { readonly, ref } from 'vue'

const offset = ref(0)
const now = ref(Date.now())
let timer = null

export function syncWithServer(serverTime) {
  const server = Date.parse(serverTime)
  if (!Number.isNaN(server)) offset.value = server - Date.now()
}

function tick() {
  now.value = Date.now() + offset.value
}

export function startClock() {
  if (timer) return
  tick()
  timer = setInterval(tick, 1000)
}

export function serverNow() {
  return Date.now() + offset.value
}

export const clockNow = readonly(now)
