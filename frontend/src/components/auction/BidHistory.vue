<script setup>
import { translate } from '@/i18n/translator'
import { clockNow } from '@/shared/clock'
import { formatMoney } from '@/shared/money'
import { formatTime } from '@/shared/time'

defineProps({
  bids: { type: Array, required: true },
  meta: { type: Object, default: null },
  currentUserId: { type: Number, default: null },
  freshIds: { type: Set, default: () => new Set() },
  loadingMore: { type: Boolean, default: false },
  finished: { type: Boolean, default: false },
})

defineEmits(['load-more'])

function when(iso) {
  return clockNow.value - Date.parse(iso) < 60_000 ? translate('auction.history.just_now') : formatTime(iso)
}
</script>

<template>
  <section class="history" aria-labelledby="history-heading">
    <h2 id="history-heading" class="heading">{{ translate('auction.history.heading') }}</h2>

    <p v-if="bids.length === 0" class="empty">{{ translate('auction.history.empty') }}</p>

    <ol v-else class="list">
      <li
        v-for="(bid, index) in bids"
        :key="bid.id"
        class="item"
        :class="{ top: index === 0, fresh: freshIds.has(bid.id), mine: bid.bidder?.id === currentUserId }"
      >
        <span class="amount tabular">$ {{ formatMoney(bid.amount) }}</span>
        <span class="who">
          {{ bid.bidder?.id === currentUserId ? translate('auction.history.you') : bid.bidder?.name }}
        </span>
        <span class="state">
          <template v-if="index === 0">{{
            finished ? translate('auction.history.winning_final') : translate('auction.history.winning')
          }}</template>
          <template v-else>{{ translate('auction.history.superseded') }}</template>
        </span>
        <time class="time tabular" :datetime="bid.created_at">{{ when(bid.created_at) }}</time>
      </li>
    </ol>

    <button
      v-if="meta && meta.current_page < meta.last_page"
      type="button"
      class="btn btn-secondary more"
      :disabled="loadingMore"
      @click="$emit('load-more')"
    >
      {{ translate('auction.history.load_more') }}
    </button>
  </section>
</template>

<style scoped>
.history {
  display: grid;
  gap: var(--s-3);
}

.heading {
  font-size: var(--text-lg);
}

.empty {
  padding: var(--s-4) 0;
  color: var(--ink-muted);
}

.list {
  margin: 0;
  padding: 0;
  list-style: none;
  border-top: 1px solid var(--rule);
}

.item {
  display: grid;
  grid-template-columns: minmax(7rem, auto) 1fr auto auto;
  align-items: baseline;
  gap: var(--s-3);
  padding: var(--s-3) var(--s-2);
  border-bottom: 1px solid var(--rule);
  color: var(--ink-muted);
  transition: background-color 1.2s var(--ease-out);
}

.amount {
  font-family: var(--font-board);
  font-weight: 700;
  font-size: var(--text-lg);
  text-decoration: line-through;
  text-decoration-thickness: 1px;
  text-decoration-color: var(--rule-strong);
}

.who {
  color: var(--ink-soft);
  min-width: 0;
  overflow-wrap: anywhere;
}

.state {
  font-size: var(--text-xs);
  font-weight: 700;
}

.time {
  font-size: var(--text-xs);
  min-width: 4.5rem;
  text-align: right;
}

.top {
  color: var(--ink);
}

.top .amount {
  text-decoration: none;
  font-size: var(--text-xl);
}

.top .who {
  color: var(--ink);
  font-weight: 700;
}

.top .state {
  color: var(--go);
}

.mine .who {
  color: var(--navy-700);
  font-weight: 700;
}

.fresh {
  background: var(--soon-soft);
  transition: none;
}

.more {
  justify-self: start;
}

@media (max-width: 30rem) {
  .item {
    grid-template-columns: 1fr auto;
  }

  .state {
    display: none;
  }
}
</style>
