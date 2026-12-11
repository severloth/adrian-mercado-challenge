import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { api } from '@/api'

const TOKEN_KEY = 'subastas.token'

export const useSessionStore = defineStore('session', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem(TOKEN_KEY))
  const ready = ref(false)

  const isLoggedIn = computed(() => user.value !== null)

  function remember(newToken, newUser) {
    token.value = newToken
    user.value = newUser
    api.setToken(newToken)

    if (newToken) localStorage.setItem(TOKEN_KEY, newToken)
    else localStorage.removeItem(TOKEN_KEY)
  }

  async function restore() {
    if (token.value) {
      api.setToken(token.value)
      try {
        user.value = await api.me()
      } catch {
        remember(null, null)
      }
    }
    ready.value = true
  }

  async function login(credentials) {
    const { user: loggedUser, token: newToken } = await api.login(credentials)
    remember(newToken, loggedUser)
  }

  async function register(data) {
    const { user: newUser, token: newToken } = await api.register(data)
    remember(newToken, newUser)
  }

  async function logout() {
    try {
      await api.logout()
    } finally {
      remember(null, null)
    }
  }

  function expire() {
    remember(null, null)
  }

  return { user, ready, isLoggedIn, restore, login, register, logout, expire }
})
