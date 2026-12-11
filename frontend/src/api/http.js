import { translate } from '@/i18n/translator'
import { ApiError } from './ApiError'
import { config } from './config'

let token = null
let onUnauthorized = () => {}

async function request(method, path, { body, query } = {}) {
  const url = new URL(config.apiUrl + path)
  Object.entries(query ?? {}).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== '') url.searchParams.set(key, value)
  })

  const headers = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (token) headers.Authorization = `Bearer ${token}`

  let response
  try {
    response = await fetch(url, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) })
  } catch {
    throw new ApiError(0, translate('auction.errors.generic'))
  }

  if (response.status === 204) return null

  const data = await response.json().catch(() => null)

  if (response.ok) return data

  if (response.status === 401 && token) onUnauthorized()

  const message =
    response.status === 429
      ? translate('auction.errors.too_many_requests')
      : (data?.message ?? translate('auction.errors.generic'))

  throw new ApiError(response.status, message, {
    code: data?.code ?? null,
    context: data?.context ?? null,
    errors: data?.errors ?? null,
  })
}

export const httpApi = {
  setToken(value) {
    token = value
  },

  onUnauthorized(callback) {
    onUnauthorized = callback
  },

  getTranslations: (locale) => request('GET', `/translations/${locale}`),

  register: (data) => request('POST', '/auth/register', { body: data }),
  login: (credentials) => request('POST', '/auth/login', { body: credentials }),
  logout: () => request('POST', '/auth/logout'),
  me: () => request('GET', '/auth/me'),

  listAuctions: ({ status = null, page = 1 } = {}) => request('GET', '/auctions', { query: { status, page } }),
  getAuction: (id) => request('GET', `/auctions/${id}`),
  createAuction: (data) => request('POST', '/auctions', { body: data }),
  listBids: (id, page = 1) => request('GET', `/auctions/${id}/bids`, { query: { page } }),
  placeBid: (id, amount) => request('POST', `/auctions/${id}/bids`, { body: { amount } }),
}
