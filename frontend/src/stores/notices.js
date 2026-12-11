import { defineStore } from 'pinia'
import { ref } from 'vue'

let nextId = 1

export const useNoticesStore = defineStore('notices', () => {
  const items = ref([])

  function dismiss(id) {
    items.value = items.value.filter((item) => item.id !== id)
  }

  function push(text, tone = 'info', ms = 5000) {
    const id = nextId++
    items.value = [...items.value.slice(-2), { id, text, tone }]
    setTimeout(() => dismiss(id), ms)
  }

  return { items, push, dismiss }
})
