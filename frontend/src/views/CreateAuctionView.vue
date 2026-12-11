<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api'
import FormField from '@/components/ui/FormField.vue'
import { translate } from '@/i18n/translator'
import { formatMoney, parseAmountInput } from '@/shared/money'
import { formatDateTime, localInputToIso, toLocalInput } from '@/shared/time'
import { useNoticesStore } from '@/stores/notices'

const router = useRouter()
const notices = useNoticesStore()

const HOUR = 3_600_000
const DURATIONS = [
  { label: '30 min', ms: HOUR / 2 },
  { label: '1 h', ms: HOUR },
  { label: '3 h', ms: 3 * HOUR },
  { label: '24 h', ms: 24 * HOUR },
  { label: '3 días', ms: 72 * HOUR },
]

const form = reactive({
  title: '',
  description: '',
  base_price: '',
  min_increment: '',
  startNow: true,
  starts_at: toLocalInput(Date.now() + HOUR),
  ends_at: toLocalInput(Date.now() + 3 * HOUR),
})

const errors = ref({})
const sending = ref(false)
const generalError = ref(null)

Object.keys(form).forEach((key) => {
  const errorKey = key === 'startNow' ? 'starts_at' : key
  watch(
    () => form[key],
    () => {
      if (errors.value[errorKey]) errors.value = { ...errors.value, [errorKey]: undefined }
    },
  )
})

const startMs = computed(() => (form.startNow ? Date.now() : new Date(form.starts_at).getTime()))

function setDuration(ms) {
  form.ends_at = toLocalInput(startMs.value + ms)
  errors.value = { ...errors.value, ends_at: undefined }
}

const summary = computed(() => {
  const base = parseAmountInput(form.base_price)
  const step = parseAmountInput(form.min_increment)
  const ends = localInputToIso(form.ends_at)

  return {
    base: base ? `$ ${formatMoney(base)}` : '—',
    step: step ? `$ ${formatMoney(step)}` : '—',
    opens: form.startNow ? translate('auction.create.summary_now') : form.starts_at ? formatDateTime(localInputToIso(form.starts_at)) : '—',
    closes: ends ? formatDateTime(ends) : '—',
  }
})

async function submit() {
  sending.value = true
  errors.value = {}
  generalError.value = null

  try {
    const lot = await api.createAuction({
      title: form.title,
      description: form.description,
      base_price: parseAmountInput(form.base_price) ?? form.base_price,
      min_increment: parseAmountInput(form.min_increment) ?? form.min_increment,
      starts_at: form.startNow ? new Date().toISOString() : localInputToIso(form.starts_at),
      ends_at: localInputToIso(form.ends_at),
    })
    notices.push(translate('auction.create.success'), 'success')
    router.push({ name: 'auction', params: { id: lot.id } })
  } catch (e) {
    if (e.isValidation) {
      errors.value = e.fieldErrors()
      document.getElementById(Object.keys(errors.value)[0])?.focus()
    } else {
      generalError.value = e.message ?? translate('auction.errors.generic')
    }
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <main class="page create">
    <header class="intro">
      <h1>{{ translate('auction.create.heading') }}</h1>
      <p class="lede">{{ translate('auction.create.subheading') }}</p>
    </header>

    <form class="layout" novalidate @submit.prevent="submit">
      <div class="fields panel">
        <fieldset class="group">
          <legend>{{ translate('auction.create.group_lot') }}</legend>

          <FormField id="title" :label="translate('auction.create.title')" :error="errors.title" v-slot="field">
            <input
              :id="field.id"
              v-model="form.title"
              class="input"
              maxlength="150"
              :placeholder="translate('auction.create.title_hint')"
              :aria-describedby="field.describedBy"
              :aria-invalid="field.invalid"
            />
          </FormField>

          <FormField
            id="description"
            :label="translate('auction.create.description')"
            :hint="translate('auction.create.description_hint')"
            :error="errors.description"
            v-slot="field"
          >
            <textarea
              :id="field.id"
              v-model="form.description"
              class="input"
              rows="5"
              :aria-describedby="field.describedBy"
              :aria-invalid="field.invalid"
            />
          </FormField>
        </fieldset>

        <fieldset class="group">
          <legend>{{ translate('auction.create.group_price') }}</legend>
          <div class="pair">
            <FormField id="base_price" :label="translate('auction.create.base_price')" :error="errors.base_price" v-slot="field">
              <div class="input-money">
                <input
                  :id="field.id"
                  v-model="form.base_price"
                  class="input"
                  inputmode="decimal"
                  placeholder="150.000"
                  :aria-describedby="field.describedBy"
                  :aria-invalid="field.invalid"
                />
              </div>
            </FormField>

            <FormField
              id="min_increment"
              :label="translate('auction.create.min_increment')"
              :hint="translate('auction.create.min_increment_hint')"
              :error="errors.min_increment"
              v-slot="field"
            >
              <div class="input-money">
                <input
                  :id="field.id"
                  v-model="form.min_increment"
                  class="input"
                  inputmode="decimal"
                  placeholder="5.000"
                  :aria-describedby="field.describedBy"
                  :aria-invalid="field.invalid"
                />
              </div>
            </FormField>
          </div>
        </fieldset>

        <fieldset class="group">
          <legend>{{ translate('auction.create.group_time') }}</legend>

          <label class="check">
            <input v-model="form.startNow" type="checkbox" />
            {{ translate('auction.create.start_now') }}
          </label>

          <FormField
            v-if="!form.startNow"
            id="starts_at"
            :label="translate('auction.create.starts_at')"
            :error="errors.starts_at"
            v-slot="field"
          >
            <input
              :id="field.id"
              v-model="form.starts_at"
              type="datetime-local"
              class="input"
              :aria-describedby="field.describedBy"
              :aria-invalid="field.invalid"
            />
          </FormField>
          <p v-else-if="errors.starts_at" class="field-error">{{ errors.starts_at }}</p>

          <div class="field">
            <span class="field-label" id="duration-label">{{ translate('auction.create.duration') }}</span>
            <div class="durations" role="group" aria-labelledby="duration-label">
              <button v-for="d in DURATIONS" :key="d.label" type="button" class="chip" @click="setDuration(d.ms)">
                {{ d.label }}
              </button>
            </div>
          </div>

          <FormField id="ends_at" :label="translate('auction.create.ends_at')" :error="errors.ends_at" v-slot="field">
            <input
              :id="field.id"
              v-model="form.ends_at"
              type="datetime-local"
              class="input"
              :aria-describedby="field.describedBy"
              :aria-invalid="field.invalid"
            />
          </FormField>
        </fieldset>
      </div>

      <aside class="side">
        <section class="summary" aria-labelledby="summary-heading">
          <h2 id="summary-heading">{{ translate('auction.create.summary') }}</h2>
          <dl>
            <div>
              <dt>{{ translate('auction.create.summary_first_bid') }}</dt>
              <dd class="tabular">{{ summary.base }}</dd>
            </div>
            <div>
              <dt>{{ translate('auction.create.summary_step') }}</dt>
              <dd class="tabular">{{ summary.step }}</dd>
            </div>
            <div>
              <dt>{{ translate('auction.create.starts_at') }}</dt>
              <dd>{{ summary.opens }}</dd>
            </div>
            <div>
              <dt>{{ translate('auction.create.ends_at') }}</dt>
              <dd>{{ summary.closes }}</dd>
            </div>
          </dl>
        </section>

        <p v-if="generalError" class="field-error" role="alert">{{ generalError }}</p>

        <button type="submit" class="btn btn-primary btn-block submit" :disabled="sending">
          {{ sending ? translate('auction.create.submitting') : translate('auction.create.submit') }}
        </button>
      </aside>
    </form>
  </main>
</template>

<style scoped>
.create {
  display: grid;
  gap: var(--s-6);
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
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 20rem;
  gap: var(--s-6);
  align-items: start;
}

.fields {
  display: grid;
  gap: var(--s-6);
  padding: var(--s-6);
}

.group {
  margin: 0;
  padding: 0;
  border: 0;
  min-width: 0;
}

legend {
  float: left;
  width: 100%;
  padding: 0;
  margin-bottom: var(--s-4);
  font-weight: 700;
  font-size: var(--text-lg);
}

.group > :not(legend) {
  clear: both;
}

.group > :not(legend) + :not(legend) {
  margin-top: var(--s-4);
}

.group + .group {
  padding-top: var(--s-6);
  border-top: 1px solid var(--rule);
}

.pair {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--s-4);
}

.check {
  display: inline-flex;
  align-items: center;
  gap: var(--s-2);
  font-weight: 700;
  cursor: pointer;
}

.check input {
  width: 1.15rem;
  height: 1.15rem;
  accent-color: var(--navy-700);
}

.durations {
  display: flex;
  flex-wrap: wrap;
  gap: var(--s-2);
}

.chip {
  min-height: 2.25rem;
  padding: 0 var(--s-3);
  border: 1px solid var(--rule-strong);
  border-radius: var(--radius);
  background: #fff;
  font-weight: 700;
  font-size: var(--text-sm);
  cursor: pointer;
}

.chip:hover {
  border-color: var(--navy-700);
}

.side {
  position: sticky;
  top: calc(3.75rem + var(--s-5));
  display: grid;
  gap: var(--s-4);
}

.summary {
  display: grid;
  gap: var(--s-4);
  padding: var(--s-5);
  background: var(--board);
  color: var(--ink-on-navy);
  border-radius: var(--radius);
  box-shadow: var(--shadow-board);
}

.summary h2 {
  font-size: var(--text-md);
}

.summary dl {
  display: grid;
  gap: var(--s-3);
  margin: 0;
}

.summary dt {
  font-size: var(--text-xs);
  color: var(--board-label);
}

.summary dd {
  margin: 0;
  font-family: var(--font-board);
  font-weight: 700;
  font-size: var(--text-xl);
  color: var(--amber);
}

.submit {
  min-height: 3.25rem;
  font-size: var(--text-lg);
}

@media (max-width: 52rem) {
  .layout {
    grid-template-columns: 1fr;
  }

  .side {
    position: static;
  }

  .fields {
    padding: var(--s-4);
  }

  .pair {
    grid-template-columns: 1fr;
  }

  h1 {
    font-size: var(--text-2xl);
  }
}
</style>
