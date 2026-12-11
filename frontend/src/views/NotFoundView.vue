<script setup>
import BoardFigure from '@/components/board/BoardFigure.vue'
import { translate } from '@/i18n/translator'
</script>

<template>
  <main class="page missing">
    <BoardFigure value="404" size="lg" tone="plain" />
    <h1>{{ translate('auction.not_found_page.heading') }}</h1>
    <RouterLink :to="{ name: 'catalog' }" class="btn btn-primary">{{ translate('auction.detail.back') }}</RouterLink>
  </main>
</template>

<style scoped>
.missing {
  display: grid;
  justify-items: start;
  gap: var(--s-5);
}

h1 {
  font-size: var(--text-2xl);
}
</style>
