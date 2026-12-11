export function splitDuration(ms) {
  const total = Math.max(0, Math.floor(ms / 1000))

  return {
    days: Math.floor(total / 86_400),
    hours: Math.floor((total % 86_400) / 3600),
    minutes: Math.floor((total % 3600) / 60),
    seconds: total % 60,
  }
}

const pad = (n) => String(n).padStart(2, '0')

export function formatCountdown(ms) {
  const { days, hours, minutes, seconds } = splitDuration(ms)

  if (days > 0) return `${days}d ${pad(hours)}h`
  if (hours > 0) return `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`
  return `${pad(minutes)}:${pad(seconds)}`
}

export function urgency(ms) {
  if (ms <= 0) return 'over'
  if (ms <= 60_000) return 'critical'
  if (ms <= 10 * 60_000) return 'soon'
  return 'calm'
}

const dateTime = new Intl.DateTimeFormat('es-AR', {
  weekday: 'short',
  day: 'numeric',
  month: 'short',
  hour: '2-digit',
  minute: '2-digit',
})

const timeOnly = new Intl.DateTimeFormat('es-AR', { hour: '2-digit', minute: '2-digit', second: '2-digit' })

export function formatDateTime(isoString) {
  return dateTime.format(new Date(isoString))
}

export function formatTime(isoString) {
  return timeOnly.format(new Date(isoString))
}

export function elapsedShare(startIso, endIso, nowMs) {
  const start = Date.parse(startIso)
  const end = Date.parse(endIso)
  if (end <= start) return 1

  return Math.min(1, Math.max(0, (nowMs - start) / (end - start)))
}

export function toLocalInput(ms) {
  const d = new Date(ms)

  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

export function localInputToIso(value) {
  const ms = new Date(value).getTime()

  return Number.isNaN(ms) ? '' : new Date(ms).toISOString()
}
