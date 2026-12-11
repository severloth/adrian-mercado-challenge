import { ref } from 'vue'

const dictionary = ref({})
const missing = new Set()

export function setTranslations(texts) {
  dictionary.value = { ...texts }
}

export function translate(key, params = {}) {
  const text = dictionary.value[key]

  if (text === undefined) {
    if (import.meta.env.DEV && !missing.has(key)) {
      missing.add(key)
      console.warn(`[i18n] Falta la traducción "${key}"`)
    }
    return key
  }

  return Object.keys(params)
    .sort((a, b) => b.length - a.length)
    .reduce((result, name) => result.replaceAll(`:${name}`, String(params[name])), text)
}
