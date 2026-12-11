<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import FormField from '@/components/ui/FormField.vue'
import { translate } from '@/i18n/translator'
import { useNoticesStore } from '@/stores/notices'
import { useSessionStore } from '@/stores/session'

const props = defineProps({
  mode: { type: String, required: true },
})

const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const notices = useNoticesStore()

const form = reactive({ name: '', email: '', password: '', password_confirmation: '' })
const errors = ref({})
const generalError = ref(null)
const sending = ref(false)

Object.keys(form).forEach((key) => {
  watch(
    () => form[key],
    () => {
      if (errors.value[key]) errors.value = { ...errors.value, [key]: undefined }
      generalError.value = null
    },
  )
})

const isLogin = computed(() => props.mode === 'login')

async function submit() {
  sending.value = true
  errors.value = {}
  generalError.value = null

  try {
    if (isLogin.value) await session.login({ email: form.email, password: form.password })
    else await session.register({ ...form })

    notices.push(translate('iam.session.welcome', { name: session.user.name.split(' ')[0] }), 'success')
    const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') ? route.query.redirect : '/'
    router.replace(redirect)
  } catch (e) {
    if (e.isValidation) errors.value = e.fieldErrors()
    else generalError.value = e.message ?? translate('auction.errors.generic')
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <main class="page auth">
    <div class="card panel">
      <header class="head">
        <h1>{{ isLogin ? translate('iam.form.login_heading') : translate('iam.form.register_heading') }}</h1>
        <p class="lede">{{ isLogin ? translate('iam.form.login_subheading') : translate('iam.form.register_subheading') }}</p>
      </header>

      <form class="form" novalidate @submit.prevent="submit">
        <FormField v-if="!isLogin" id="name" :label="translate('iam.form.name')" :error="errors.name" v-slot="field">
          <input
            :id="field.id"
            v-model="form.name"
            class="input"
            autocomplete="name"
            :aria-describedby="field.describedBy"
            :aria-invalid="field.invalid"
          />
        </FormField>

        <FormField id="email" :label="translate('iam.form.email')" :error="errors.email" v-slot="field">
          <input
            :id="field.id"
            v-model="form.email"
            type="email"
            class="input"
            autocomplete="email"
            :aria-describedby="field.describedBy"
            :aria-invalid="field.invalid"
          />
        </FormField>

        <FormField
          id="password"
          :label="translate('iam.form.password')"
          :hint="isLogin ? null : translate('iam.form.password_hint')"
          :error="errors.password"
          v-slot="field"
        >
          <input
            :id="field.id"
            v-model="form.password"
            type="password"
            class="input"
            :autocomplete="isLogin ? 'current-password' : 'new-password'"
            :aria-describedby="field.describedBy"
            :aria-invalid="field.invalid"
          />
        </FormField>

        <FormField
          v-if="!isLogin"
          id="password_confirmation"
          :label="translate('iam.form.password_confirmation')"
          v-slot="field"
        >
          <input
            :id="field.id"
            v-model="form.password_confirmation"
            type="password"
            class="input"
            autocomplete="new-password"
            :aria-describedby="field.describedBy"
          />
        </FormField>

        <p v-if="generalError" class="field-error" role="alert">{{ generalError }}</p>

        <button type="submit" class="btn btn-primary btn-block" :disabled="sending">
          {{
            sending
              ? translate('iam.form.submitting')
              : isLogin
                ? translate('iam.form.submit_login')
                : translate('iam.form.submit_register')
          }}
        </button>
      </form>

      <p class="switch">
        <template v-if="isLogin">
          {{ translate('iam.form.no_account') }}
          <RouterLink class="link" :to="{ name: 'register', query: route.query }">{{ translate('iam.register') }}</RouterLink>
        </template>
        <template v-else>
          {{ translate('iam.form.has_account') }}
          <RouterLink class="link" :to="{ name: 'login', query: route.query }">{{ translate('iam.login') }}</RouterLink>
        </template>
      </p>

      <p v-if="isLogin" class="demo">{{ translate('iam.form.demo_hint') }}</p>
    </div>
  </main>
</template>

<style scoped>
.auth {
  display: grid;
  justify-items: center;
}

.card {
  display: grid;
  gap: var(--s-5);
  width: min(100%, 26rem);
  padding: var(--s-6);
  box-shadow: var(--shadow-raised);
}

.head {
  display: grid;
  gap: var(--s-1);
}

h1 {
  font-size: var(--text-2xl);
}

.lede {
  color: var(--ink-soft);
}

.form {
  display: grid;
  gap: var(--s-4);
}

.switch {
  font-size: var(--text-sm);
  color: var(--ink-soft);
}

.demo {
  padding: var(--s-3);
  border-radius: var(--radius);
  background: var(--surface-sunk);
  font-size: var(--text-sm);
  color: var(--ink-soft);
}

@media (max-width: 30rem) {
  .card {
    padding: var(--s-5) var(--s-4);
  }
}
</style>
