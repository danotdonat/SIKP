<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { authService } from '@/api/authService'
import type { MeResult } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import ChangePasswordView from '@/views/ChangePasswordView.vue'
import { ROLE_LABEL } from '@/utils/format'

const auth = useAuthStore()
const router = useRouter()
const me = ref<MeResult | null>(null)
const { loading, error, run } = useAsync(authService.me)

async function logout() {
  await auth.logout()
  router.replace({ name: 'login' })
}

onMounted(async () => {
  const res = await run()
  if (res) me.value = res.data
})
</script>

<template>
  <div class="page">
    <div class="page-head"><div><h1>Akun Saya</h1><p>Data akun, peran, dan kata sandi untuk masuk ke SIKP.</p></div></div>
    <div class="grid grid-2">
      <section class="card">
        <h2>Profil akun</h2>
        <div v-if="loading" class="spinner" />
        <div v-else-if="error" class="alert error">{{ error }}</div>
        <dl v-else-if="me" class="kv">
          <dt>Nama</dt><dd>{{ me.name }}</dd>
          <dt>NRP / Username</dt><dd>{{ me.nrp }}</dd>
          <dt>Email</dt><dd>{{ me.email ?? '-' }}</dd>
          <dt>Peran</dt><dd>{{ me.roles.map((r) => ROLE_LABEL[r] ?? r).join(', ') }}</dd>
          <dt>Hak akses</dt><dd class="text-xs">{{ me.permissions.length ? me.permissions.join(', ') : '-' }}</dd>
        </dl>
        <div class="card-foot"><button class="btn secondary block" @click="logout">Keluar dari SIKP</button></div>
      </section>
      <ChangePasswordView embedded />
    </div>
  </div>
</template>
