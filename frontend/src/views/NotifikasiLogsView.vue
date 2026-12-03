<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { notifikasiService } from '@/api/notifikasiService'
import type { NotifikasiLog } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDateTime } from '@/utils/format'

const rows = ref<NotifikasiLog[]>([])
const filter = ref('')
const { loading, error, run } = useAsync(notifikasiService.logs)
const filtered = computed(() => (filter.value ? rows.value.filter((r) => r.status_kirim === filter.value) : rows.value))
const gagal = computed(() => rows.value.filter((r) => r.status_kirim === 'GAGAL').length)

onMounted(async () => {
  const res = await run()
  if (res) rows.value = res.data
})
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Log Notifikasi WhatsApp</h1>
        <p>Riwayat pengiriman pengingat via n8n. Pesan sengaja tidak memuat NRP, pangkat, atau data sensitif lain.</p>
      </div>
    </div>
    <p v-if="gagal" class="alert warn">{{ gagal }} pesan gagal terkirim. Periksa nomor WhatsApp personel terkait.</p>
    <div class="card">
      <div class="filters">
        <div class="field">
          <label for="st">Status kirim</label>
          <select id="st" v-model="filter">
            <option value="">Semua</option>
            <option value="TERKIRIM">Terkirim</option>
            <option value="GAGAL">Gagal</option>
            <option value="PENDING">Pending</option>
          </select>
        </div>
      </div>
      <div v-if="loading" class="spinner" />
      <div v-else-if="error" class="alert error">{{ error }}</div>
      <div v-else class="table-wrap">
        <table class="responsive">
          <thead><tr><th>Waktu</th><th>Penerima</th><th>Pesan</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="r in filtered" :key="r.id">
              <td data-label="Waktu">{{ formatDateTime(r.sent_at) }}</td>
              <td data-label="Penerima">{{ r.personel_nama ?? '-' }}<br /><small>{{ r.no_wa ?? '-' }}</small></td>
              <td data-label="Pesan" style="max-width: 420px">{{ r.pesan_terkirim }}<small v-if="r.error_reason" class="text-bad">{{ r.error_reason }}</small></td>
              <td data-label="Status"><StatusBadge :status="r.status_kirim" /></td>
            </tr>
          </tbody>
        </table>
        <p v-if="!filtered.length" class="empty">Belum ada log pengiriman WhatsApp.</p>
      </div>
    </div>
  </div>
</template>
