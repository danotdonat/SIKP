<script setup lang="ts">
import { Download, Plus, Upload } from 'lucide-vue-next'
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { personelService } from '@/api/personelService'
import { masterService } from '@/api/masterService'
import type { ApiMeta } from '@/api/http'
import type { PersonelListItem, SatuanKerja } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import PaginationBar from '@/components/PaginationBar.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { exportCsv } from '@/utils/file'
import { formatDate } from '@/utils/format'

const router = useRouter()
const auth = useAuthStore()
const toast = useToastStore()
const rows = ref<PersonelListItem[]>([])
const meta = ref<ApiMeta | null>(null)
const satker = ref<SatuanKerja[]>([])
const filters = reactive({ search: '', satuan_kerja_id: '', status_dinas: '', page: 1, per_page: 20 })
const { loading, error, run } = useAsync(personelService.list)
const exporting = ref(false)
let debounce: ReturnType<typeof setTimeout> | undefined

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
function onSearch() {
  clearTimeout(debounce)
  debounce = setTimeout(applyFilters, 350)
}
function go(page: number) {
  filters.page = page
  fetch()
}

// FR-25: ekspor seluruh hasil filter (bukan hanya halaman aktif) ke CSV.
async function exportAll() {
  exporting.value = true
  try {
    const all: PersonelListItem[] = []
    let page = 1
    let pages = 1
    do {
      const res = await personelService.list({ ...filters, page, per_page: 100 })
      all.push(...res.data)
      pages = res.meta?.total_pages ?? 1
      page++
    } while (page <= pages)
    exportCsv(
      `personel_${new Date().toISOString().slice(0, 10)}.csv`,
      ['NRP', 'Nama', 'Pangkat', 'TMT', 'Satuan', 'Jabatan', 'Status Dinas', 'Pangkat Tujuan', 'Periode JT', 'Batas Pengajuan', 'Kelayakan'],
      all.map((p) => [
        p.nrp, p.nama_lengkap, p.pangkat, p.tmt_pangkat, p.satuan_kerja, p.jabatan, p.status_dinas,
        p.jadwal_kp_berikutnya?.pangkat_tujuan, p.jadwal_kp_berikutnya?.periode_jatuh_tempo,
        p.jadwal_kp_berikutnya?.batas_pengajuan, p.jadwal_kp_berikutnya?.status_kelayakan,
      ]),
    )
  } catch (e) {
    toast.error((e as Error).message)
  } finally {
    exporting.value = false
  }
}

onMounted(async () => {
  fetch()
  const s = await masterService.satuanKerja().catch(() => null)
  if (s) satker.value = s.data
})
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Data Personel</h1>
        <p>Cari dan pantau data pokok serta jadwal kenaikan pangkat seluruh personel.</p>
      </div>
      <div class="actions">
        <RouterLink v-if="auth.isSdm" to="/personel/import" class="btn secondary sm"><Upload :size="16" /> Impor Excel</RouterLink>
        <button class="btn secondary sm" :disabled="exporting" @click="exportAll"><Download :size="16" /> {{ exporting ? 'Mengekspor…' : 'Ekspor CSV' }}</button>
        <RouterLink v-if="auth.isSdm" to="/personel/tambah" class="btn sm"><Plus :size="16" /> Tambah personel</RouterLink>
      </div>
    </div>

    <div class="card">
      <div class="filters">
        <div class="field">
          <label for="q">Cari nama / NRP</label>
          <input id="q" v-model="filters.search" type="search" placeholder="Ketik nama atau NRP" @input="onSearch" />
        </div>
        <div class="field">
          <label for="sk">Satuan kerja</label>
          <select id="sk" v-model="filters.satuan_kerja_id" @change="applyFilters">
            <option value="">Semua satuan</option>
            <option v-for="s in satker" :key="s.id" :value="s.id">{{ s.nama }}</option>
          </select>
        </div>
        <div class="field">
          <label for="st">Status dinas</label>
          <select id="st" v-model="filters.status_dinas" @change="applyFilters">
            <option value="">Semua status</option>
            <option value="AKTIF">Aktif</option>
            <option value="MUTASI">Mutasi</option>
            <option value="PENSIUN">Pensiun</option>
          </select>
        </div>
      </div>

      <div v-if="error" class="alert error">{{ error }}</div>
      <div v-if="loading && !rows.length" class="spinner" />
      <div class="table-wrap">
        <table class="responsive">
          <thead>
            <tr><th>NRP</th><th>Nama</th><th>Pangkat</th><th>Satuan</th><th>Jatuh tempo</th><th>Kelayakan</th></tr>
          </thead>
          <tbody>
            <tr v-for="p in rows" :key="p.id" class="clickable" @click="router.push(`/personel/${p.id}`)">
              <td data-label="NRP">{{ p.nrp }}</td>
              <td data-label="Nama"><strong>{{ p.nama_lengkap }}</strong><br /><small>{{ p.jabatan ?? '' }}</small></td>
              <td data-label="Pangkat">{{ p.pangkat }}<br /><small>TMT {{ formatDate(p.tmt_pangkat) }}</small></td>
              <td data-label="Satuan">{{ p.satuan_kerja }}</td>
              <td data-label="Jatuh tempo">
                <template v-if="p.jadwal_kp_berikutnya && p.jadwal_kp_berikutnya.periode_jatuh_tempo !== '-'">
                  {{ p.jadwal_kp_berikutnya.pangkat_tujuan }} · {{ p.jadwal_kp_berikutnya.periode_jatuh_tempo }}
                  <br /><small>Batas {{ formatDate(p.jadwal_kp_berikutnya.batas_pengajuan) }}</small>
                </template>
                <span v-else>-</span>
              </td>
              <td data-label="Kelayakan"><StatusBadge :status="p.jadwal_kp_berikutnya?.status_kelayakan ?? null" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="!loading && !rows.length" class="empty">Tidak ada personel yang cocok dengan filter.</p>
      <PaginationBar :meta="meta" @change="go" />
    </div>
  </div>
</template>
