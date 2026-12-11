<script setup>
import { LogOut, Plus } from 'lucide-vue-next'
import { useRouter } from 'vue-router'
import { translate } from '@/i18n/translator'
import { useNoticesStore } from '@/stores/notices'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const notices = useNoticesStore()
const router = useRouter()

async function logout() {
  await session.logout()
  notices.push(translate('iam.session.logged_out'))
  router.push({ name: 'catalog' })
}
</script>

<template>
  <header class="header">
    <div class="inner">
      <RouterLink :to="{ name: 'catalog' }" class="brand">
        <svg class="mark" viewBox="0 0 32 32" aria-hidden="true">
          <rect x="2" y="5" width="28" height="22" rx="3" fill="#16181b" />
          <path d="M2 16h28" stroke="#0d1a2c" stroke-width="1.5" />
          <text x="16" y="21.5" text-anchor="middle" font-weight="700" font-size="12" fill="#f2b632">$</text>
        </svg>
        <span>{{ translate('auction.title') }}</span>
      </RouterLink>

      <nav class="nav" aria-label="Principal">
        <RouterLink :to="{ name: 'catalog' }" class="nav-link">{{ translate('auction.nav.catalog') }}</RouterLink>
        <RouterLink :to="{ name: 'create' }" class="nav-link nav-create">
          <Plus :size="16" aria-hidden="true" />
          {{ translate('auction.nav.create') }}
        </RouterLink>
      </nav>

      <div class="session">
        <template v-if="session.isLoggedIn">
          <span class="greeting">{{ translate('iam.session.greeting', { name: session.user.name.split(' ')[0] }) }}</span>
          <button type="button" class="btn btn-ghost logout" @click="logout">
            <LogOut :size="16" aria-hidden="true" />
            {{ translate('iam.logout') }}
          </button>
        </template>
        <template v-else-if="session.ready">
          <RouterLink :to="{ name: 'login' }" class="nav-link">{{ translate('iam.login') }}</RouterLink>
          <RouterLink :to="{ name: 'register' }" class="btn btn-secondary register">
            {{ translate('iam.register') }}
          </RouterLink>
        </template>
      </div>
    </div>
  </header>
</template>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 10;
  background: var(--navy-800);
  color: var(--ink-on-navy);
  border-bottom: 1px solid var(--navy-900);
}

.inner {
  display: flex;
  align-items: center;
  gap: var(--s-5);
  width: min(100% - 2 * var(--s-5), var(--content-width));
  min-height: 3.75rem;
  margin-inline: auto;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: var(--s-2);
  font-family: var(--font-board);
  font-weight: 700;
  font-size: var(--text-xl);
  color: inherit;
  text-decoration: none;
}

.mark {
  width: 1.75rem;
  height: 1.75rem;
}

.nav {
  display: flex;
  gap: var(--s-1);
}

.nav-link {
  display: inline-flex;
  align-items: center;
  gap: var(--s-1);
  padding: var(--s-2) var(--s-3);
  border-radius: var(--radius);
  color: var(--ink-on-navy-soft);
  font-weight: 700;
  text-decoration: none;
}

.nav-link:hover {
  color: var(--ink-on-navy);
  background: rgb(255 255 255 / 0.06);
}

.nav-link.router-link-exact-active {
  color: var(--ink-on-navy);
  background: var(--navy-700);
}

.session {
  display: flex;
  align-items: center;
  gap: var(--s-3);
  margin-left: auto;
}

.greeting {
  font-size: var(--text-sm);
  color: var(--ink-on-navy-soft);
}

.logout {
  min-height: 2.25rem;
  font-size: var(--text-sm);
}

.register {
  min-height: 2.25rem;
  font-size: var(--text-sm);
  background: transparent;
  color: var(--ink-on-navy);
  border-color: var(--navy-500);
}

.register:hover {
  background: var(--navy-700);
}

@media (max-width: 48rem) {
  .inner {
    flex-wrap: wrap;
    gap: var(--s-2) var(--s-3);
    width: min(100% - 2 * var(--s-4), var(--content-width));
    padding-block: var(--s-2);
  }

  .nav {
    order: 3;
    width: 100%;
    overflow-x: auto;
  }

  .greeting {
    display: none;
  }
}
</style>
