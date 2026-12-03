<script setup lang="ts">
import ToastHost from '@/components/ToastHost.vue'
import PwaPrompt from '@/components/PwaPrompt.vue'
</script>

<template>
  <RouterView />
  <PwaPrompt />
  <ToastHost />
</template>
