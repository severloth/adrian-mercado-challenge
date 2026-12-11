export function toCents(amount) {
  const [whole, fraction = ''] = String(amount).trim().split('.')
  const sign = whole.startsWith('-') ? -1 : 1
  const cents = Math.abs(parseInt(whole, 10) || 0) * 100 + parseInt((fraction + '00').slice(0, 2), 10)

  return sign * cents
}

export function fromCents(cents) {
  const sign = cents < 0 ? '-' : ''
  const abs = Math.abs(cents)

  return `${sign}${Math.floor(abs / 100)}.${String(abs % 100).padStart(2, '0')}`
}

export function addAmounts(a, b) {
  return fromCents(toCents(a) + toCents(b))
}

const withDecimals = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const whole = new Intl.NumberFormat('es-AR', { maximumFractionDigits: 0 })

export function formatMoney(amount) {
  const cents = toCents(amount)

  return cents % 100 === 0 ? whole.format(cents / 100) : withDecimals.format(cents / 100)
}

export function parseAmountInput(text) {
  const cleaned = String(text).replace(/[$\s]/g, '')

  if (cleaned === '') return null

  const wellFormed = /^(\d{1,3}(\.\d{3})+|\d+)(,\d{1,2})?$/.test(cleaned)
  if (!wellFormed) return null

  const normalized = cleaned.replace(/\./g, '').replace(',', '.')

  return fromCents(toCents(normalized))
}
