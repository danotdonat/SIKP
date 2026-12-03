<script setup lang="ts">
import { ArrowLeft } from 'lucide-vue-next'
import { useRoute } from 'vue-router'
import PersonelProfile from '@/components/PersonelProfile.vue'
const route = useRoute()
</script>

<template>
  <div class="page">
    <RouterLink to="/personel" class="back-link"><ArrowLeft :size="16" /> Data personel</RouterLink>
    <PersonelProfile :id="String(route.params.id)" />
  </div>
</template>
