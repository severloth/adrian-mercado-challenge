<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, realtime } from '@/api'
import { onReconnect } from '@/composables/onReconnect'
import AuctionRow from '@/components/auction/AuctionRow.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import { translate } from '@/i18n/translator'
import { syncWithServer } from '@/shared/clock'

const FILTERS = ['active', 'scheduled', 'finished', 'all']
const DEFAULT_FILTER = 'active'

const route = useRoute()
const router = useRouter()

const auctions = ref([])
const meta = ref(null)
const loading = ref(true)
const failed = ref(false)
const changedIds = ref(new Set())

function currentFilter() {
  return FILTERS.includes(route.query.status) ? route.query.status : DEFAULT_FILTER
}

async function load({ silent = false } = {}) {
  if (!silent) loading.value = true
  failed.value = false
  try {
    const filter = currentFilter()
    const page = await api.listAuctions({
      status: filter === 'all' ? null : filter,
      page: Number(route.query.page) || 1,
    })
    if (page.data[0]) syncWithServer(page.data[0].server_time)
    auctions.value = page.data
    meta.value = page.meta
  } catch {
    if (!silent) failed.value = true
  } finally {
    loading.value = false
  }
}

function setFilter(filter) {
  router.push({ query: filter === DEFAULT_FILTER ? {} : { status: filter } })
}

function goToPage(page) {
  router.push({ query: { ...route.query, page } })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function replace(fresh) {
  const index = auctions.value.findIndex((a) => a.id === fresh.id)
  if (index === -1) return

  auctions.value[index] = fresh
  changedIds.value = new Set([...changedIds.value, fresh.id])
  setTimeout(() => {
    const next = new Set(changedIds.value)
    next.delete(fresh.id)
    changedIds.value = next
  }, 1800)
}

const stops = [
  realtime.listen('auctions', 'bid.placed', ({ auction }) => replace(auction)),
  realtime.listen('auctions', 'auction.closed', ({ auction }) => replace(auction)),
]
onBeforeUnmount(() => stops.forEach((stop) => stop()))
onReconnect(() => load({ silent: true }))

watch(() => route.query, () => load(), { immediate: true })
</script>

<template>
  <main class="page catalog">
    <header class="intro">
      <h1>{{ translate('auction.catalog.heading') }}</h1>
      <p class="lede">{{ translate('auction.catalog.subheading') }}</p>
    </header>

    <div class="filters" role="tablist" :aria-label="translate('auction.attributes.status')">
      <button
        v-for="filter in FILTERS"
        :key="filter"
        type="button"
        role="tab"
        class="filter"
        :aria-selected="currentFilter() === filter"
        @click="setFilter(filter)"
      >
        {{ translate(`auction.catalog.filters.${filter}`) }}
      </button>
    </div>

    <section class="board-list" :aria-busy="loading">
      <div class="columns" aria-hidden="true">
        <span>{{ translate('auction.catalog.col_lot') }}</span>
        <span>{{ translate('auction.catalog.col_title') }}</span>
        <span>{{ translate('auction.catalog.col_price') }}</span>
        <span>{{ translate('auction.catalog.col_bids') }}</span>
        <span>{{ translate('auction.catalog.col_time') }}</span>
        <span class="col-status">{{ translate('auction.catalog.col_status') }}</span>
      </div>

      <div v-if="loading && auctions.length === 0" class="skeleton" aria-hidden="true">
        <span v-for="n in 5" :key="n" class="skeleton-row" />
      </div>

      <div v-else-if="failed" class="message">
        <p>{{ translate('auction.catalog.load_error') }}</p>
        <button type="button" class="btn btn-secondary" @click="load">{{ translate('auction.catalog.retry') }}</button>
      </div>

      <div v-else-if="auctions.length === 0" class="message">
        <p class="message-title">{{ translate('auction.catalog.empty') }}</p>
        <p>{{ translate('auction.catalog.empty_hint') }}</p>
        <RouterLink :to="{ name: 'create' }" class="btn btn-primary">{{ translate('auction.nav.create') }}</RouterLink>
      </div>

      <ol v-else class="rows" :class="{ dimmed: loading }">
        <li v-for="auction in auctions" :key="auction.id">
          <AuctionRow :auction="auction" :highlighted="changedIds.has(auction.id)" />
        </li>
      </ol>
    </section>

    <PaginationBar v-if="meta && !failed" :meta="meta" @go="goToPage" />
  </main>
</template>

<style scoped>
.catalog {
  display: grid;
  gap: var(--s-5);
}

.intro {
  display: grid;
  gap: var(--s-2);
  max-width: 44rem;
}

h1 {
  font-size: var(--text-3xl);
  letter-spacing: -0.02em;
}

.lede {
  color: var(--ink-soft);
  font-size: var(--text-lg);
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: var(--s-1);
  padding: var(--s-1);
  justify-self: start;
  background: var(--surface-sunk);
  border-radius: var(--radius);
}

.filter {
  min-height: 2.5rem;
  padding: 0 var(--s-4);
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--ink-soft);
  font-weight: 700;
  cursor: pointer;
}

.filter:hover {
  color: var(--ink);
}

.filter[aria-selected='true'] {
  background: var(--navy-800);
  color: var(--ink-on-navy);
}

.board-list {
  border: 1px solid var(--rule);
  border-radius: var(--radius);
  overflow: hidden;
  box-shadow: var(--shadow-raised);
  background: var(--surface);
}

.columns {
  display: grid;
  grid-template-columns: 4.5rem minmax(0, 1fr) 11rem 6.5rem 8.5rem 7.5rem;
  gap: var(--s-4);
  padding: var(--s-2) var(--s-4);
  background: var(--navy-800);
  color: var(--ink-on-navy-soft);
  font-size: var(--text-xs);
  font-weight: 700;
}

.col-status {
  text-align: right;
}

.rows {
  margin: 0;
  padding: 0;
  list-style: none;
  transition: opacity var(--dur) var(--ease-out);
}

.rows li:last-child :deep(.row) {
  border-bottom: 0;
}

.dimmed {
  opacity: 0.55;
}

.message {
  display: grid;
  justify-items: start;
  gap: var(--s-3);
  padding: var(--s-7) var(--s-5);
  color: var(--ink-soft);
}

.message-title {
  color: var(--ink);
  font-weight: 700;
  font-size: var(--text-lg);
}

.skeleton {
  display: grid;
}

.skeleton-row {
  height: 4.5rem;
  border-bottom: 1px solid var(--rule);
  background: linear-gradient(90deg, var(--surface) 0%, var(--surface-sunk) 50%, var(--surface) 100%);
  background-size: 200% 100%;
  animation: shimmer 1.4s linear infinite;
}

@keyframes shimmer {
  to {
    background-position: -200% 0;
  }
}

@media (max-width: 62rem) {
  .columns {
    display: none;
  }
}

@media (max-width: 40rem) {
  h1 {
    font-size: var(--text-2xl);
  }

  .lede {
    font-size: var(--text-md);
  }
}
</style>
