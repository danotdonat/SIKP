<script setup lang="ts">
import { MessageSquareText } from 'lucide-vue-next'
import { onMounted, ref } from 'vue'
import { notifikasiService } from '@/api/notifikasiService'
import type { NotifikasiSaya } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/format'

const auth = useAuthStore()
const rows = ref<NotifikasiSaya[]>([])
const { loading, error, run } = useAsync(notifikasiService.saya)

onMounted(async () => {
  const res = await run()
  if (res) rows.value = res.data
})
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Notifikasi Saya</h1>
        <p>Pengingat administrasi kepangkatan di dalam aplikasi.</p>
      </div>
      <RouterLink v-if="auth.isSdm" to="/notifikasi/logs" class="btn secondary sm"><MessageSquareText :size="16" /> Log WhatsApp</RouterLink>
    </div>
    <div v-if="loading" class="spinner" />
    <div v-else-if="error" class="alert error">{{ error }}</div>
    <div v-else class="card">
      <div v-for="n in rows" :key="n.id" class="list-row notif" :class="{ unread: !n.is_read }">
        <div>
          <p class="mb-0">{{ n.pesan }}</p>
          <div class="meta num">{{ formatDateTime(n.created_at) }}</div>
        </div>
        <span v-if="!n.is_read" class="badge info">Baru</span>
      </div>
      <p v-if="!rows.length" class="empty">Tidak ada notifikasi.</p>
    </div>
  </div>
</template>

<style scoped>
.notif { align-items: flex-start; font-size: var(--fs-sm); }
.notif.unread p { font-weight: 600; }
</style>
