<script setup>
import AppHeader from '@/components/layout/AppHeader.vue'
import NoticeStack from '@/components/layout/NoticeStack.vue'
</script>

<template>
  <AppHeader />
  <RouterView />
  <NoticeStack />
</template>
