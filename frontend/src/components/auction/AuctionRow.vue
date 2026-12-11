<script setup>
import { computed } from 'vue'
import BoardFigure from '@/components/board/BoardFigure.vue'
import CountdownFigure from '@/components/board/CountdownFigure.vue'
import { translate } from '@/i18n/translator'
import { formatMoney } from '@/shared/money'
import { formatDateTime } from '@/shared/time'
import StatusBadge from './StatusBadge.vue'

const props = defineProps({
  auction: { type: Object, required: true },
  highlighted: { type: Boolean, default: false },
})

const priceLabel = computed(() => {
  if (props.auction.status === 'finished') return translate('auction.card.final_price')
  return props.auction.bids_count > 0 ? translate('auction.card.current_price') : translate('auction.card.base_price')
})

const bidsText = computed(() => {
  const count = props.auction.bids_count
  if (count === 0) return translate('auction.card.bids_none')
  return count === 1 ? translate('auction.card.bids_one') : translate('auction.card.bids_many', { count })
})
</script>

<template>
  <RouterLink
    :to="{ name: 'auction', params: { id: auction.id } }"
    class="row"
    :class="[`row-${auction.status}`, { highlighted }]"
  >
    <span class="lot tabular">{{ translate('auction.card.lot', { id: auction.id }) }}</span>

    <span class="title-cell">
      <span class="title">{{ auction.title }}</span>
      <span class="seller">{{ translate('auction.detail.seller', { name: auction.seller?.name }) }}</span>
    </span>

    <span class="price-cell">
      <span class="cell-label">{{ priceLabel }}</span>
      <BoardFigure :value="`$ ${formatMoney(auction.current_price)}`" size="sm" tone="plain" />
    </span>

    <span class="bids tabular">{{ bidsText }}</span>

    <span class="time-cell">
      <template v-if="auction.status === 'finished'">
        <span class="cell-label">{{ translate('auction.card.closed') }}</span>
        <span class="closed-at tabular">{{ formatDateTime(auction.ends_at) }}</span>
      </template>
      <template v-else>
        <span class="cell-label">
          {{ auction.status === 'scheduled' ? translate('auction.card.opens_in') : translate('auction.card.closes_in') }}
        </span>
        <CountdownFigure
          :until="auction.status === 'scheduled' ? auction.starts_at : auction.ends_at"
          size="sm"
          base-tone="plain"
        />
      </template>
    </span>

    <span class="status-cell"><StatusBadge :status="auction.status" /></span>
  </RouterLink>
</template>

<style scoped>
.row {
  display: grid;
  grid-template-columns: 4.5rem minmax(0, 1fr) 11rem 6.5rem 8.5rem 7.5rem;
  align-items: center;
  gap: var(--s-4);
  padding: var(--s-3) var(--s-4);
  color: var(--ink);
  text-decoration: none;
  background: var(--surface);
  border-bottom: 1px solid var(--rule);
  transition: background-color var(--dur) var(--ease-out);
}

.row:hover {
  background: #fff;
}

.row:hover .title {
  text-decoration: underline;
}

.row:focus-visible {
  position: relative;
  z-index: 1;
  border-radius: 0;
}

.highlighted {
  background: var(--soon-soft);
}

.lot {
  font-size: var(--text-sm);
  font-weight: 700;
  color: var(--ink-muted);
}

.title-cell {
  display: grid;
  gap: 2px;
  min-width: 0;
}

.title {
  font-weight: 700;
  font-size: var(--text-md);
  line-height: 1.3;
  text-underline-offset: 0.2em;
  overflow-wrap: anywhere;
}

.seller {
  font-size: var(--text-xs);
  color: var(--ink-muted);
}

.price-cell,
.time-cell {
  display: grid;
  gap: 2px;
  justify-items: start;
}

.cell-label {
  font-size: var(--text-xs);
  color: var(--ink-muted);
}

.bids {
  font-size: var(--text-sm);
  color: var(--ink-soft);
}

.closed-at {
  font-size: var(--text-sm);
  color: var(--ink-soft);
}

.status-cell {
  justify-self: end;
}

.row-finished .title {
  color: var(--ink-soft);
}

@media (max-width: 62rem) {
  .row {
    grid-template-columns: 4rem minmax(0, 1fr) auto;
    grid-template-areas:
      'lot title status'
      'lot price time';
    row-gap: var(--s-3);
  }

  .lot {
    grid-area: lot;
    align-self: start;
  }

  .title-cell {
    grid-area: title;
  }

  .status-cell {
    grid-area: status;
    align-self: start;
  }

  .price-cell {
    grid-area: price;
  }

  .time-cell {
    grid-area: time;
    justify-items: end;
  }

  .bids {
    display: none;
  }
}

@media (max-width: 30rem) {
  .row {
    grid-template-columns: minmax(0, 1fr) auto;
    grid-template-areas:
      'title status'
      'price time';
    padding-inline: var(--s-3);
  }

  .lot {
    display: none;
  }
}
</style>
