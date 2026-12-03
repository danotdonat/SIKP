<script setup lang="ts">
import { Download } from 'lucide-vue-next'
import { onMounted, reactive, ref } from 'vue'
import { auditService } from '@/api/auditService'
import type { ApiMeta } from '@/api/http'
import type { AuditLog } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import PaginationBar from '@/components/PaginationBar.vue'
import { exportCsv } from '@/utils/file'
import { formatDateTime } from '@/utils/format'

const rows = ref<AuditLog[]>([])
const meta = ref<ApiMeta | null>(null)
const expanded = ref<number | null>(null)
const filters = reactive({ action: '', table_name: '', user_id: '', tgl_mulai: '', tgl_selesai: '', page: 1, per_page: 25 })
const { loading, error, run } = useAsync(auditService.list)

const TABLES = ['users', 'personel', 'riwayat_pangkat', 'kejuruan', 'pendidikan', 'usulan_kp', 'usulan_dokumen', 'mddp_rules']
const ACTIONS = ['CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT']

async function fetch() {
  const res = await run({ ...filters })
  if (res) {
    rows.value = res.data
    meta.value = res.meta ?? null
  }
}
function applyFilters() {
  filters.page = 1
  fetch()
}
function exportPage() {
  exportCsv(
    `audit_log_${new Date().toISOString().slice(0, 10)}.csv`,
    ['Waktu', 'User', 'Aksi', 'Tabel', 'Record', 'IP', 'Nilai Lama', 'Nilai Baru'],
    rows.value.map((r) => [r.created_at, r.user_nrp, r.action, r.table_name, r.record_id, r.ip_address, JSON.stringify(r.old_values ?? ''), JSON.stringify(r.new_values ?? '')]),
  )
}

onMounted(fetch)
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Jejak Audit</h1>
        <p>Rekam jejak perubahan data (siapa, kapan, dari IP mana, nilai lama dan baru). Hanya baca.</p>
      </div>
      <button class="btn secondary sm" :disabled="!rows.length" @click="exportPage"><Download :size="16" /> Ekspor halaman ini</button>
    </div>

    <div class="card">
      <div class="filters">
        <div class="field">
          <label for="a">Aksi</label>
          <select id="a" v-model="filters.action" @change="applyFilters">
            <option value="">Semua</option>
            <option v-for="a in ACTIONS" :key="a">{{ a }}</option>
          </select>
        </div>
        <div class="field">
          <label for="t">Tabel</label>
          <select id="t" v-model="filters.table_name" @change="applyFilters">
            <option value="">Semua</option>
            <option v-for="t in TABLES" :key="t">{{ t }}</option>
          </select>
        </div>
        <div class="field">
          <label for="u">ID user</label>
          <input id="u" v-model="filters.user_id" inputmode="numeric" @keyup.enter="applyFilters" />
        </div>
        <div class="field">
          <label for="m">Dari tanggal</label>
          <input id="m" v-model="filters.tgl_mulai" type="date" @change="applyFilters" />
        </div>
        <div class="field">
          <label for="s">Sampai tanggal</label>
          <input id="s" v-model="filters.tgl_selesai" type="date" @change="applyFilters" />
        </div>
      </div>

      <div v-if="error" class="alert error">{{ error }}</div>
      <div v-if="loading && !rows.length" class="spinner" />
      <div class="table-wrap">
        <table class="responsive">
          <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Tabel / Record</th><th>IP</th><th></th></tr></thead>
          <tbody>
            <template v-for="r in rows" :key="r.id">
              <tr>
                <td data-label="Waktu">{{ formatDateTime(r.created_at) }}</td>
                <td data-label="User">{{ r.user_nrp ?? 'sistem' }}</td>
                <td data-label="Aksi"><span class="badge muted plain">{{ r.action }}</span></td>
                <td data-label="Tabel">{{ r.table_name }} #{{ r.record_id ?? '-' }}</td>
                <td data-label="IP">{{ r.ip_address ?? '-' }}</td>
                <td class="actions-cell">
                  <button v-if="r.old_values || r.new_values" class="btn ghost sm" @click="expanded = expanded === r.id ? null : r.id">
                    {{ expanded === r.id ? 'Tutup' : 'Detail' }}
                  </button>
                </td>
              </tr>
              <tr v-if="expanded === r.id">
                <td colspan="6" class="detail-cell">
                  <div class="grid grid-2">
                    <div><small>Nilai lama</small><pre class="json">{{ JSON.stringify(r.old_values, null, 2) }}</pre></div>
                    <div><small>Nilai baru</small><pre class="json">{{ JSON.stringify(r.new_values, null, 2) }}</pre></div>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <p v-if="!loading && !rows.length" class="empty">Tidak ada catatan audit.</p>
      <PaginationBar :meta="meta" @change="(p) => { filters.page = p; fetch() }" />
    </div>
  </div>
</template>

<style scoped>
.detail-cell { background: var(--sunken); }
</style>
