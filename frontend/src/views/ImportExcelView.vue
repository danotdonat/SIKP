<script setup lang="ts">
import { Download } from 'lucide-vue-next'
import { onMounted, ref } from 'vue'
import { personelService } from '@/api/personelService'
import type { ImportPreview } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useUploadStore } from '@/stores/upload'
import { acceptFormat, cekBerkas, downloadBlob, labelFormat, labelUkuran } from '@/utils/file'

const aturan = useUploadStore()
onMounted(aturan.load)

const file = ref<File | null>(null)
const result = ref<ImportPreview | null>(null)
const localError = ref<string | null>(null)
const { loading, error, run } = useAsync(personelService.importPreview)

const TEMPLATE_HEADERS = ['nrp', 'nama_lengkap', 'tgl_lahir', 'jk', 'kode_pangkat', 'tmt_pangkat', 'kode_satuan_kerja', 'jabatan', 'no_wa']

function pick(e: Event) {
  const f = (e.target as HTMLInputElement).files?.[0] ?? null
  localError.value = null
  result.value = null
  if (f) localError.value = cekBerkas(f, aturan.impor)
  file.value = localError.value ? null : f
}

async function scan() {
  if (!file.value) {
    localError.value = 'Pilih berkas terlebih dahulu.'
    return
  }
  const res = await run(file.value)
  if (res) result.value = res.data
}

function downloadTemplate() {
  const sample = ['95010234', 'Budi Prasetyo', '1995-01-15', 'L', 'BRIPDA', '2021-01-01', 'SAT_RESKRIM', 'Banit Tipidter', '081234567890']
  const csv = [TEMPLATE_HEADERS.join(','), sample.join(',')].join('\r\n')
  downloadBlob(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }), 'template_impor_personel.csv')
}
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Impor Data Personel</h1>
        <p>Unggah berkas Excel/CSV dari SDM untuk dipindai. Sistem menampilkan baris yang bermasalah sebelum data dikomit.</p>
      </div>
      <button class="btn secondary sm" @click="downloadTemplate"><Download :size="16" /> Unduh template CSV</button>
    </div>

    <div class="card">
      <h2>Pindai berkas</h2>
      <div class="field">
        <label for="f">Berkas ({{ labelFormat(aturan.impor.format) }}, maks. {{ labelUkuran(aturan.impor.maks_kb) }})</label>
        <input id="f" type="file" :accept="acceptFormat(aturan.impor.format)" @change="pick" />
        <span class="hint">Kolom: {{ TEMPLATE_HEADERS.join(', ') }}</span>
      </div>
      <div v-if="localError || error" class="alert error">{{ localError || error }}</div>
      <button class="btn" :disabled="loading || !file" @click="scan">{{ loading ? 'Memindai…' : 'Pindai berkas' }}</button>
    </div>

    <template v-if="result">
      <div class="stat-strip three">
        <div class="stat"><div class="label">Total baris</div><div class="value">{{ result.total_baris }}</div></div>
        <div class="stat"><div class="label">Baris valid</div><div class="value ok">{{ result.baris_valid }}</div></div>
        <div class="stat"><div class="label">Bermasalah</div><div class="value bad">{{ result.baris_bermasalah }}</div></div>
      </div>
      <div class="card">
        <h2>Laporan baris bermasalah</h2>
        <p v-if="!result.laporan_error.length" class="alert success">Semua baris valid.</p>
        <div v-else class="table-wrap">
          <table class="responsive">
            <thead><tr><th>Baris</th><th>NRP</th><th>Nama</th><th>Masalah</th></tr></thead>
            <tbody>
              <tr v-for="e in result.laporan_error" :key="`${e.baris}-${e.error}`">
                <td data-label="Baris">{{ e.baris }}</td>
                <td data-label="NRP">{{ e.nrp || '-' }}</td>
                <td data-label="Nama">{{ e.nama || '-' }}</td>
                <td data-label="Masalah" class="text-bad">{{ e.error }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="card-foot">
          Tahap ini hanya pratinjau. Endpoint komit impor belum tersedia di API v1, sehingga data belum disimpan.
          Untuk menambah satu personel, gunakan <RouterLink to="/personel/tambah">formulir tambah personel</RouterLink>.
        </p>
      </div>
    </template>
  </div>
</template>
