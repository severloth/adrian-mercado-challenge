<script setup>
import { ArrowLeft } from 'lucide-vue-next'
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AuctionBoard from '@/components/auction/AuctionBoard.vue'
import BidForm from '@/components/auction/BidForm.vue'
import BidHistory from '@/components/auction/BidHistory.vue'
import { useAuctionLive } from '@/composables/useAuctionLive'
import { translate } from '@/i18n/translator'
import { formatMoney } from '@/shared/money'
import { useSessionStore } from '@/stores/session'

const route = useRoute()
const session = useSessionStore()

const live = useAuctionLive(() => route.params.id)
const { auction, bids, bidsMeta, loading, loadingMore, error, freshBidIds, isMine, isLeader, isWinner } = live

const notFound = computed(() => error.value?.status === 404)

function onElapsed() {
  setTimeout(() => {
    if (auction.value && auction.value.status !== 'finished') live.reload()
  }, 1500)
}
</script>

<template>
  <main class="page">
    <RouterLink :to="{ name: 'catalog' }" class="back">
      <ArrowLeft :size="16" aria-hidden="true" />
      {{ translate('auction.detail.back') }}
    </RouterLink>

    <div v-if="loading && !auction" class="loading" aria-busy="true">
      <span class="skeleton skeleton-title" />
      <span class="skeleton skeleton-board" />
    </div>

    <div v-else-if="notFound" class="missing panel">
      <h1>{{ translate('auction.detail.not_found') }}</h1>
      <RouterLink :to="{ name: 'catalog' }" class="btn btn-primary">{{ translate('auction.detail.back') }}</RouterLink>
    </div>

    <div v-else-if="error" class="missing panel">
      <p>{{ translate('auction.errors.generic') }}</p>
      <button type="button" class="btn btn-secondary" @click="live.reload()">{{ translate('auction.catalog.retry') }}</button>
    </div>

    <div v-else-if="auction" class="layout">
      <article class="lot">
        <header class="lot-head">
          <span class="lot-number tabular">{{ translate('auction.card.lot', { id: auction.id }) }}</span>
          <h1 class="title">{{ auction.title }}</h1>
          <p class="seller">{{ translate('auction.detail.seller', { name: auction.seller?.name }) }}</p>
        </header>

        <dl class="facts">
          <div>
            <dt>{{ translate('auction.detail.base_price') }}</dt>
            <dd class="tabular">$ {{ formatMoney(auction.base_price) }}</dd>
          </div>
          <div>
            <dt>{{ translate('auction.detail.min_increment') }}</dt>
            <dd class="tabular">$ {{ formatMoney(auction.min_increment) }}</dd>
          </div>
        </dl>

        <section class="description" aria-labelledby="description-heading">
          <h2 id="description-heading">{{ translate('auction.detail.description') }}</h2>
          <p v-for="(paragraph, index) in auction.description.split('\n')" :key="index">{{ paragraph }}</p>
        </section>

        <BidHistory
          class="history"
          :bids="bids"
          :meta="bidsMeta"
          :current-user-id="session.user?.id ?? null"
          :fresh-ids="freshBidIds"
          :loading-more="loadingMore"
          :finished="auction.status === 'finished'"
          @load-more="live.loadMoreBids()"
        />
      </article>

      <aside class="side">
        <AuctionBoard :auction="auction" :is-leader="isLeader" :is-winner="isWinner" @elapsed="onElapsed" />
        <BidForm
          :auction="auction"
          :logged-in="session.isLoggedIn"
          :is-mine="isMine"
          :is-leader="isLeader"
          :place-bid="live.placeBid"
        />
      </aside>
    </div>
  </main>
</template>

<style scoped>
.back {
  display: inline-flex;
  align-items: center;
  gap: var(--s-1);
  margin-bottom: var(--s-5);
  color: var(--ink-soft);
  font-weight: 700;
  font-size: var(--text-sm);
  text-decoration: none;
}

.back:hover {
  color: var(--ink);
  text-decoration: underline;
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 24rem;
  gap: var(--s-7);
  align-items: start;
}

.lot {
  display: grid;
  gap: var(--s-6);
}

.lot-head {
  display: grid;
  gap: var(--s-2);
}

.lot-number {
  font-weight: 700;
  font-size: var(--text-sm);
  color: var(--ink-muted);
}

.title {
  font-size: var(--text-3xl);
  letter-spacing: -0.02em;
  max-width: 24ch;
}

.seller {
  color: var(--ink-soft);
}

.facts {
  display: flex;
  flex-wrap: wrap;
  gap: var(--s-6);
  margin: 0;
  padding: var(--s-4) 0;
  border-block: 1px solid var(--rule);
}

.facts dt {
  font-size: var(--text-xs);
  color: var(--ink-muted);
}

.facts dd {
  margin: 0;
  font-weight: 700;
  font-size: var(--text-lg);
}

.description {
  display: grid;
  gap: var(--s-3);
  max-width: 68ch;
}

.description h2 {
  font-size: var(--text-lg);
}

.description p {
  color: var(--ink-soft);
}

.side {
  position: sticky;
  top: calc(3.75rem + var(--s-5));
  display: grid;
  gap: var(--s-4);
}

.missing {
  display: grid;
  justify-items: start;
  gap: var(--s-4);
  padding: var(--s-6);
}

.missing h1 {
  font-size: var(--text-xl);
}

.loading {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 24rem;
  gap: var(--s-7);
}

.skeleton {
  display: block;
  border-radius: var(--radius);
  background: var(--surface-sunk);
}

.skeleton-title {
  height: 7rem;
}

.skeleton-board {
  height: 20rem;
  background: var(--board);
  opacity: 0.85;
}

@media (max-width: 62rem) {
  .layout,
  .loading {
    grid-template-columns: 1fr;
    gap: var(--s-5);
  }

  .side {
    position: static;
    order: -1;
  }

  .layout {
    display: flex;
    flex-direction: column;
    align-items: stretch;
  }

  .lot {
    display: contents;
  }

  .lot-head {
    order: -2;
  }

  .facts,
  .description,
  .history {
    order: 1;
  }

  .title {
    font-size: var(--text-2xl);
  }
}
</style>
