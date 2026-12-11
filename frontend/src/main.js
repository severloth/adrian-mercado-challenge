import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from './App.vue'
import { api, realtime } from './api'
import { i18nPlugin } from './i18n/plugin'
import { setTranslations } from './i18n/translator'
import { router } from './router'
import { startClock } from './shared/clock'
import { useSessionStore } from './stores/session'
import './styles/tokens.css'
import './styles/base.css'
import './styles/ui.css'

async function boot() {
  const app = createApp(App)
  app.use(createPinia())
  app.use(i18nPlugin)

  const session = useSessionStore()
  api.onUnauthorized(() => session.expire())

  const [texts] = await Promise.allSettled([api.getTranslations('es'), session.restore()])
  if (texts.status === 'fulfilled') setTranslations(texts.value)

  startClock()
  realtime.connect()
  app.use(router)
  await router.isReady()
  app.mount('#app')
}

boot()
