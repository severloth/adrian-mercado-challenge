import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { api, realtime } from '@/api'
import { onReconnect } from '@/composables/onReconnect'
import { translate } from '@/i18n/translator'
import { syncWithServer } from '@/shared/clock'
import { formatMoney } from '@/shared/money'
import { useNoticesStore } from '@/stores/notices'
import { useSessionStore } from '@/stores/session'

export function useAuctionLive(idSource) {
  const session = useSessionStore()
  const notices = useNoticesStore()

  const auction = ref(null)
  const bids = ref([])
  const bidsMeta = ref(null)
  const loading = ref(true)
  const error = ref(null)
  const loadingMore = ref(false)
  const freshBidIds = ref(new Set())

  let stopListening = []

  const isMine = computed(() => auction.value?.seller?.id === session.user?.id)
  const isLeader = computed(() => !!session.user && auction.value?.highest_bidder?.id === session.user.id)
  const isWinner = computed(() => !!session.user && auction.value?.winner?.id === session.user.id)

  function applyAuction(fresh) {
    syncWithServer(fresh.server_time)
    auction.value = fresh
  }

  function onBidPlaced({ bid, auction: fresh }) {
    const wasLeader = isLeader.value
    applyAuction(fresh)

    if (!bids.value.some((b) => b.id === bid.id)) {
      bids.value = [bid, ...bids.value]
      freshBidIds.value = new Set([...freshBidIds.value, bid.id])
      setTimeout(() => {
        const next = new Set(freshBidIds.value)
        next.delete(bid.id)
        freshBidIds.value = next
      }, 2400)
    }

    const isMyBid = bid.bidder?.id === session.user?.id
    if (wasLeader && !isMyBid) {
      notices.push(translate('auction.bid.outbid', { name: bid.bidder.name, amount: formatMoney(bid.amount) }), 'warning', 7000)
    }
  }

  function onClosed({ auction: fresh }) {
    applyAuction(fresh)
  }

  async function load(id) {
    stopListening.forEach((stop) => stop())
    loading.value = true
    error.value = null

    try {
      const [lot, page] = await Promise.all([api.getAuction(id), api.listBids(id)])
      applyAuction(lot)
      bids.value = page.data
      bidsMeta.value = page.meta
    } catch (e) {
      error.value = e
      auction.value = null
    } finally {
      loading.value = false
    }

    if (auction.value) {
      stopListening = [
        realtime.listen(`auctions.${id}`, 'bid.placed', onBidPlaced),
        realtime.listen(`auctions.${id}`, 'auction.closed', onClosed),
      ]
    }
  }

  async function refresh() {
    if (!auction.value) return
    try {
      const [lot, page] = await Promise.all([api.getAuction(auction.value.id), api.listBids(auction.value.id)])
      applyAuction(lot)
      const firstPage = new Set(page.data.map((b) => b.id))
      bids.value = [...page.data, ...bids.value.filter((b) => !firstPage.has(b.id))]
      bidsMeta.value = page.meta
    } catch {
    }
  }

  async function loadMoreBids() {
    if (!bidsMeta.value || bidsMeta.value.current_page >= bidsMeta.value.last_page) return
    loadingMore.value = true
    try {
      const page = await api.listBids(auction.value.id, bidsMeta.value.current_page + 1)
      const known = new Set(bids.value.map((b) => b.id))
      bids.value = [...bids.value, ...page.data.filter((b) => !known.has(b.id))]
      bidsMeta.value = page.meta
    } finally {
      loadingMore.value = false
    }
  }

  async function placeBid(amount) {
    try {
      const { bid, auction: fresh } = await api.placeBid(auction.value.id, amount)
      onBidPlaced({ bid, auction: fresh })
      return bid
    } catch (e) {
      if (e.status === 409 || e.status === 422) refresh()
      throw e
    }
  }

  watch(idSource, (id) => id && load(id), { immediate: true })

  onReconnect(refresh)
  onBeforeUnmount(() => stopListening.forEach((stop) => stop()))

  return {
    auction,
    bids,
    bidsMeta,
    loading,
    loadingMore,
    error,
    freshBidIds,
    isMine,
    isLeader,
    isWinner,
    placeBid,
    loadMoreBids,
    reload: () => load(auction.value?.id ?? idSource()),
  }
}
