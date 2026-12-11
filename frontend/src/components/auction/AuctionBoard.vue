<script setup>
import { computed } from 'vue'
import BoardFigure from '@/components/board/BoardFigure.vue'
import CountdownFigure from '@/components/board/CountdownFigure.vue'
import WindowRail from '@/components/board/WindowRail.vue'
import { translate } from '@/i18n/translator'
import { formatMoney } from '@/shared/money'
import StatusBadge from './StatusBadge.vue'

const props = defineProps({
  auction: { type: Object, required: true },
  isLeader: { type: Boolean, default: false },
  isWinner: { type: Boolean, default: false },
})

defineEmits(['elapsed'])

const priceLabel = computed(() => {
  if (props.auction.status === 'finished') return translate('auction.card.final_price')
  return props.auction.bids_count > 0 ? translate('auction.card.current_price') : translate('auction.card.base_price')
})

const timeLabel = computed(() =>
  props.auction.status === 'scheduled' ? translate('auction.card.opens_in') : translate('auction.card.closes_in'),
)

const bidsText = computed(() => {
  const count = props.auction.bids_count
  if (count === 0) return translate('auction.card.bids_none')
  return count === 1 ? translate('auction.card.bids_one') : translate('auction.card.bids_many', { count })
})

const standing = computed(() => {
  const { status, highest_bidder: leader, winner, closed_at: closedAt, bids_count: bidsCount } = props.auction

  if (status === 'finished') {
    if (!closedAt && bidsCount > 0) return { text: translate('auction.detail.closing'), tone: 'plain' }
    if (props.isWinner) return { text: translate('auction.detail.winner_you'), tone: 'go' }
    if (winner) return { text: translate('auction.detail.winner', { name: winner.name }), tone: 'plain' }
    return { text: translate('auction.detail.no_winner'), tone: 'plain' }
  }
  if (props.isLeader) return { text: translate('auction.detail.leader_you'), tone: 'go' }
  if (leader) return { text: translate('auction.detail.leader', { name: leader.name }), tone: 'plain' }
  return { text: translate('auction.detail.no_leader'), tone: 'plain' }
})
</script>

<template>
  <section class="board" :aria-label="translate('auction.title')">
    <header class="board-head">
      <StatusBadge :status="auction.status" />
      <span class="bids tabular">{{ bidsText }}</span>
    </header>

    <div class="row">
      <span class="label">{{ priceLabel }}</span>
      <div class="price">
        <span class="currency" aria-hidden="true">$</span>
        <BoardFigure
          :value="formatMoney(auction.current_price)"
          size="lg"
          :tone="auction.status === 'finished' ? 'muted' : 'amber'"
          :label="`$ ${formatMoney(auction.current_price)}`"
        />
      </div>
      <p class="standing" :class="`standing-${standing.tone}`" aria-live="polite">{{ standing.text }}</p>
    </div>

    <div v-if="auction.status !== 'finished'" class="row">
      <span class="label">{{ timeLabel }}</span>
      <CountdownFigure
        :until="auction.status === 'scheduled' ? auction.starts_at : auction.ends_at"
        size="md"
        @elapsed="$emit('elapsed')"
      />
    </div>

    <WindowRail
      :starts-at="auction.starts_at"
      :ends-at="auction.ends_at"
      :start-label="translate('auction.detail.starts_at')"
      :end-label="translate('auction.detail.ends_at')"
    />
  </section>
</template>

<style scoped>
.board {
  display: grid;
  gap: var(--s-5);
  padding: var(--s-5);
  background: var(--board);
  color: var(--ink-on-navy);
  border-radius: var(--radius);
  box-shadow: var(--shadow-board);
}

.board-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--s-3);
}

.bids {
  font-size: var(--text-sm);
  color: var(--ink-on-navy-soft);
}

.row {
  display: grid;
  gap: var(--s-2);
}

.label {
  font-size: var(--text-xs);
  font-weight: 700;
  color: var(--board-label);
}

.price {
  display: flex;
  align-items: center;
  gap: var(--s-2);
}

.currency {
  font-family: var(--font-board);
  font-weight: 700;
  font-size: var(--text-2xl);
  color: var(--board-label);
}

.standing {
  font-size: var(--text-sm);
  font-weight: 700;
  color: var(--ink-on-navy-soft);
}

.standing-go {
  color: #6fdc9a;
}
</style>
