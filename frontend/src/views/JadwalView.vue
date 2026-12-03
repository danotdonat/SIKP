<script setup lang="ts">
import { Download } from 'lucide-vue-next'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { kalkulasiService } from '@/api/kalkulasiService'
import type { JadwalItem } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import StatusBadge from '@/components/StatusBadge.vue'
import { exportCsv } from '@/utils/file'
import { formatDate } from '@/utils/format'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const rows = ref<JadwalItem[]>([])
const filters = reactive({
  periode: (route.query.periode as string) ?? '',
  status_kelayakan: (route.query.status_kelayakan as string) ?? '',
  satuan: '',
  pangkat: '',
  urgensi: '',
})
const { loading, error, run } = useAsync(kalkulasiService.jadwal)

// Opsi periode semesteran: 2 tahun ke belakang s.d. 3 tahun ke depan (P1 = 1 Jan, P2 = 1 Jul).
const periodeOptions = computed(() => {
  const y = new Date().getFullYear()
  const out: string[] = []
  for (let i = y - 2; i <= y + 3; i++) out.push(`${i}-P1`, `${i}-P2`)
  return out
})
const satuanOptions = computed(() => [...new Set(rows.value.map((r) => r.satuan_kerja).filter(Boolean))].sort() as string[])
const pangkatOptions = computed(() => [...new Set(rows.value.map((r) => r.pangkat_saat_ini).filter(Boolean))] as string[])

const filtered = computed(() =>
  rows.value.filter((r) => {
    if (filters.satuan && r.satuan_kerja !== filters.satuan) return false
    if (filters.pangkat && r.pangkat_saat_ini !== filters.pangkat) return false
    if (filters.urgensi === 'H90' && !(r.sisa_hari_pengajuan >= 0 && r.sisa_hari_pengajuan <= 90)) return false
    if (filters.urgensi === 'LEWAT' && !(r.sisa_hari_pengajuan < 0 && r.status_kelayakan !== 'MENTOK_JENJANG')) return false
    return true
  }),
)

async function fetch() {
  router.replace({ query: { ...(filters.periode && { periode: filters.periode }), ...(filters.status_kelayakan && { status_kelayakan: filters.status_kelayakan }) } })
  const res = await run({ periode: filters.periode, status_kelayakan: filters.status_kelayakan })
  if (res) rows.value = res.data
}

function sisaLabel(r: JadwalItem) {
  if (r.status_kelayakan === 'MENTOK_JENJANG') return '-'
  return r.sisa_hari_pengajuan < 0 ? `Lewat ${-r.sisa_hari_pengajuan} hari` : `H-${r.sisa_hari_pengajuan}`
}
function sisaTone(r: JadwalItem) {
  if (r.status_kelayakan === 'MENTOK_JENJANG') return 'muted'
  if (r.sisa_hari_pengajuan < 0) return 'bad'
  if (r.sisa_hari_pengajuan <= 30) return 'warn'
  return 'info'
}

function exportData() {
  exportCsv(
    `jadwal_jatuh_tempo_${filters.periode || 'semua'}.csv`,
    ['NRP', 'Nama', 'Satuan', 'Pangkat Saat Ini', 'Pangkat Tujuan', 'Tgl Jatuh Tempo', 'Batas Pengajuan', 'Sisa Hari', 'Kelayakan'],
    filtered.value.map((r) => [r.nrp, r.nama, r.satuan_kerja, r.pangkat_saat_ini, r.pangkat_tujuan, r.tgl_jatuh_tempo, r.batas_pengajuan, r.sisa_hari_pengajuan, r.status_kelayakan]),
  )
}

onMounted(fetch)
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Jadwal Jatuh Tempo</h1>
        <p v-if="auth.isStaff">Daftar personel per periode kenaikan pangkat (P1: 1 Januari, P2: 1 Juli).</p>
        <p v-else>Jadwal kenaikan pangkat Anda berdasarkan perhitungan MDDP.</p>
      </div>
      <button v-if="auth.isStaff" class="btn secondary sm" :disabled="!filtered.length" @click="exportData"><Download :size="16" /> Ekspor CSV</button>
    </div>

    <div class="card">
      <div v-if="auth.isStaff" class="filters">
        <div class="field">
          <label for="p">Periode</label>
          <select id="p" v-model="filters.periode" @change="fetch">
            <option value="">Semua periode</option>
            <option v-for="p in periodeOptions" :key="p" :value="p">{{ p }}</option>
          </select>
        </div>
        <div class="field">
          <label for="k">Kelayakan</label>
          <select id="k" v-model="filters.status_kelayakan" @change="fetch">
            <option value="">Semua</option>
            <option value="SIAP_DIUSULKAN">Siap diusulkan</option>
            <option value="BELUM_WAKTUNYA">Belum waktunya</option>
            <option value="MENTOK_JENJANG">Butuh Dikbang</option>
          </select>
        </div>
        <div class="field">
          <label for="s">Satuan</label>
          <select id="s" v-model="filters.satuan">
            <option value="">Semua satuan</option>
            <option v-for="s in satuanOptions" :key="s" :value="s">{{ s }}</option>
          </select>
        </div>
        <div class="field">
          <label for="pk">Pangkat</label>
          <select id="pk" v-model="filters.pangkat">
            <option value="">Semua pangkat</option>
            <option v-for="s in pangkatOptions" :key="s" :value="s">{{ s }}</option>
          </select>
        </div>
        <div class="field">
          <label for="u">Urgensi</label>
          <select id="u" v-model="filters.urgensi">
            <option value="">Semua</option>
            <option value="H90">Batas ≤ 90 hari lagi</option>
            <option value="LEWAT">Batas sudah lewat</option>
          </select>
        </div>
      </div>

      <div v-if="error" class="alert error">{{ error }}</div>
      <div v-if="loading" class="spinner" />
      <div v-else class="table-wrap">
        <table class="responsive">
          <thead>
            <tr><th>Personel</th><th>Satuan</th><th>Pangkat</th><th>Jatuh tempo</th><th>Batas pengajuan</th><th>Sisa</th><th>Kelayakan</th></tr>
          </thead>
          <tbody>
            <tr v-for="r in filtered" :key="r.personel_id" :class="{ clickable: auth.isStaff }" @click="auth.isStaff && router.push(`/personel/${r.personel_id}`)">
              <td data-label="Personel"><strong>{{ r.nama }}</strong><br /><small>{{ r.nrp }}</small></td>
              <td data-label="Satuan">{{ r.satuan_kerja ?? '-' }}</td>
              <td data-label="Pangkat">{{ r.pangkat_saat_ini }} → {{ r.pangkat_tujuan }}</td>
              <td data-label="Jatuh tempo">{{ formatDate(r.tgl_jatuh_tempo) }}</td>
              <td data-label="Batas pengajuan">{{ formatDate(r.batas_pengajuan) }}</td>
              <td data-label="Sisa"><span class="badge" :class="sisaTone(r)">{{ sisaLabel(r) }}</span></td>
              <td data-label="Kelayakan"><StatusBadge :status="r.status_kelayakan" /></td>
            </tr>
          </tbody>
        </table>
        <p v-if="!filtered.length" class="empty">Tidak ada jadwal untuk filter ini.</p>
        <p v-else class="table-count num">{{ filtered.length }} personel</p>
      </div>
    </div>
  </div>
</template>
