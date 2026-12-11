<script setup>
import { Gavel, LogIn } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'
import { translate } from '@/i18n/translator'
import { addAmounts, formatMoney, parseAmountInput, toCents } from '@/shared/money'

const props = defineProps({
  auction: { type: Object, required: true },
  loggedIn: { type: Boolean, default: false },
  isMine: { type: Boolean, default: false },
  isLeader: { type: Boolean, default: false },
  placeBid: { type: Function, required: true },
})

const typed = ref('')
const touched = ref(false)
const sending = ref(false)
const error = ref(null)
const confirmation = ref(null)

const minimum = computed(() => props.auction.minimum_next_bid)
const amount = computed(() => parseAmountInput(typed.value))

const quickAmounts = computed(() => {
  const step = props.auction.min_increment
  const first = minimum.value

  return [first, addAmounts(first, step), addAmounts(addAmounts(first, step), step)]
})

const belowMinimum = computed(() => amount.value !== null && toCents(amount.value) < toCents(minimum.value))

const blocked = computed(() => {
  const { status } = props.auction
  if (status === 'finished') return { text: translate('auction.bid.closed') }
  if (status === 'scheduled') return { text: translate('auction.bid.not_started') }
  if (!props.loggedIn) return { text: translate('auction.bid.login_required'), login: true }
  if (props.isMine) return { text: translate('auction.bid.own_auction') }
  if (props.isLeader) return { text: translate('auction.bid.leading'), tone: 'go' }
  return null
})

watch(
  minimum,
  (value) => {
    if (!touched.value) typed.value = formatMoney(value)
  },
  { immediate: true },
)

function pick(value) {
  typed.value = formatMoney(value)
  touched.value = true
  error.value = null
}

function onInput() {
  touched.value = true
  error.value = null
  confirmation.value = null
}

async function submit(value = amount.value) {
  if (value === null) {
    error.value = translate('auction.errors.bid_too_low', { amount: formatMoney(minimum.value) })
    return
  }

  sending.value = true
  error.value = null
  confirmation.value = null

  try {
    await props.placeBid(value)
    confirmation.value = translate('auction.bid.success', { amount: formatMoney(value) })
    touched.value = false
  } catch (e) {
    error.value = e.message ?? translate('auction.errors.generic')
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <section class="bid panel" aria-labelledby="bid-heading">
    <h2 id="bid-heading" class="heading">{{ translate('auction.bid.heading') }}</h2>

    <div v-if="blocked" class="blocked" :class="{ 'blocked-go': blocked.tone === 'go' }">
      <p>{{ blocked.text }}</p>
      <RouterLink
        v-if="blocked.login"
        class="btn btn-primary btn-block"
        :to="{ name: 'login', query: { redirect: $route.fullPath } }"
      >
        <LogIn :size="18" aria-hidden="true" />
        {{ translate('iam.login') }}
      </RouterLink>
    </div>

    <form v-else class="form" novalidate @submit.prevent="submit()">
      <div class="quick" role="group" :aria-label="translate('auction.bid.heading')">
        <button
          v-for="(value, index) in quickAmounts"
          :key="value"
          type="button"
          class="quick-btn tabular"
          :class="{ 'quick-min': index === 0 }"
          :disabled="sending"
          @click="pick(value)"
        >
          $ {{ formatMoney(value) }}
        </button>
      </div>

      <div class="field">
        <label class="field-label" for="bid-amount">{{ translate('auction.bid.amount') }}</label>
        <div class="input-money">
          <input
            id="bid-amount"
            v-model="typed"
            class="input amount"
            inputmode="decimal"
            autocomplete="off"
            :aria-invalid="!!error || belowMinimum"
            aria-describedby="bid-minimum bid-feedback"
            @input="onInput"
          />
        </div>
        <span id="bid-minimum" class="field-hint minimum" :class="{ warn: belowMinimum }">
          {{ translate('auction.bid.minimum', { amount: formatMoney(minimum) }) }}
        </span>
      </div>

      <button type="submit" class="btn btn-primary btn-block submit" :disabled="sending || amount === null">
        <Gavel :size="18" aria-hidden="true" />
        <span v-if="sending">{{ translate('auction.bid.submitting') }}</span>
        <span v-else class="tabular">
          {{ translate('auction.bid.submit', { amount: formatMoney(amount ?? minimum) }) }}
        </span>
      </button>

      <p id="bid-feedback" class="feedback" role="status" aria-live="polite">
        <span v-if="error" class="field-error">{{ error }}</span>
        <span v-else-if="confirmation" class="ok">{{ confirmation }}</span>
      </p>
    </form>
  </section>
</template>

<style scoped>
.bid {
  display: grid;
  gap: var(--s-4);
  padding: var(--s-5);
}

.heading {
  font-size: var(--text-lg);
}

.blocked {
  display: grid;
  gap: var(--s-4);
  padding: var(--s-4);
  background: var(--surface-sunk);
  border-radius: var(--radius);
  color: var(--ink-soft);
  font-weight: 700;
}

.blocked-go {
  background: var(--go-soft);
  color: var(--go);
}

.form {
  display: grid;
  gap: var(--s-4);
}

.quick {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: var(--s-2);
}

.quick-btn {
  min-height: 2.75rem;
  padding: 0 var(--s-2);
  border: 1px solid var(--rule-strong);
  border-radius: var(--radius);
  background: #fff;
  font-weight: 700;
  font-size: var(--text-sm);
  cursor: pointer;
  transition:
    border-color var(--dur-fast) var(--ease-out),
    background-color var(--dur-fast) var(--ease-out);
}

.quick-btn:hover:not(:disabled) {
  border-color: var(--navy-700);
  background: var(--surface);
}

.quick-min {
  border-color: var(--navy-500);
}

.amount {
  font-size: var(--text-lg);
  font-weight: 700;
}

.minimum.warn {
  color: var(--stop);
  font-weight: 700;
}

.submit {
  min-height: 3.25rem;
  font-size: var(--text-lg);
}

.feedback {
  min-height: 1.5em;
  font-size: var(--text-sm);
}

.ok {
  color: var(--go);
  font-weight: 700;
}
</style>
