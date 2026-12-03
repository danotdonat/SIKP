<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import PersonelProfile from '@/components/PersonelProfile.vue'
const auth = useAuthStore()
</script>

<template>
  <div class="page">
    <PersonelProfile v-if="auth.user?.personel" :id="auth.user.personel.id" />
  </div>
</template>
