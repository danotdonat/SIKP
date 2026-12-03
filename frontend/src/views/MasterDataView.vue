<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { masterService } from '@/api/masterService'
import type { MddpRule, Pangkat, ReductionType, SatuanKerja } from '@/api/types'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const tab = ref<'pangkat' | 'mddp' | 'pengurangan' | 'satker'>('mddp')
const pangkat = ref<Pangkat[]>([])
const mddp = ref<MddpRule[]>([])
const reduction = ref<ReductionType[]>([])
const satker = ref<SatuanKerja[]>([])
const loading = ref(true)

onMounted(async () => {
  try {
    const [p, m, r, s] = await Promise.all([masterService.pangkat(), masterService.mddpRules(), masterService.reductionTypes(), masterService.satuanKerja()])
    pangkat.value = p.data
    mddp.value = m.data
    reduction.value = r.data
    satker.value = s.data
  } catch (e) {
    toast.error((e as Error).message)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Master Data Aturan</h1>
        <p>Angka MDDP dan pengurangan diambil dari basis data, bukan di-hardcode, agar mengikuti perubahan regulasi.</p>
      </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Jenis master data">
      <button role="tab" :aria-selected="tab === 'mddp'" @click="tab = 'mddp'">Aturan MDDP</button>
      <button role="tab" :aria-selected="tab === 'pengurangan'" @click="tab = 'pengurangan'">Pengurangan</button>
      <button role="tab" :aria-selected="tab === 'pangkat'" @click="tab = 'pangkat'">Pangkat</button>
      <button role="tab" :aria-selected="tab === 'satker'" @click="tab = 'satker'">Satuan kerja</button>
    </div>

    <div v-if="loading" class="spinner" />
    <div v-else class="card"><div class="table-wrap">
      <table v-if="tab === 'mddp'" class="responsive">
        <thead><tr><th>Pangkat asal</th><th>Pangkat tujuan</th><th>MDDP</th><th>Sumber</th></tr></thead>
        <tbody>
          <tr v-for="r in mddp" :key="r.id">
            <td data-label="Asal">{{ r.pangkat_asal?.nama }}</td>
            <td data-label="Tujuan">{{ r.pangkat_tujuan?.nama }}</td>
            <td data-label="MDDP">{{ r.periode_min }} periode ({{ r.periode_min / 2 }} tahun)</td>
            <td data-label="Sumber">{{ r.sumber_juklak ?? r.sumber_regulasi ?? r.keterangan ?? '-' }}</td>
          </tr>
        </tbody>
      </table>
      <table v-if="tab === 'pengurangan'" class="responsive">
        <thead><tr><th>Kode</th><th>Nama</th><th>Dikurangi</th><th>Maks per pangkat</th><th>Dapat ditumpuk</th></tr></thead>
        <tbody>
          <tr v-for="r in reduction" :key="r.id">
            <td data-label="Kode">{{ r.kode }}</td>
            <td data-label="Nama">{{ r.nama }}</td>
            <td data-label="Dikurangi">{{ r.periode_dikurangi }} periode</td>
            <td data-label="Maks">{{ r.maks_per_pangkat }}</td>
            <td data-label="Ditumpuk">{{ r.stackable ? 'Ya' : 'Tidak' }}</td>
          </tr>
        </tbody>
      </table>
      <table v-if="tab === 'pangkat'" class="responsive">
        <thead><tr><th>Urutan</th><th>Kode</th><th>Nama</th><th>Golongan</th><th>Maks jenjang</th></tr></thead>
        <tbody>
          <tr v-for="p in pangkat" :key="p.id">
            <td data-label="Urutan">{{ p.urutan }}</td>
            <td data-label="Kode">{{ p.kode }}</td>
            <td data-label="Nama">{{ p.nama }}</td>
            <td data-label="Golongan">{{ p.golongan }}</td>
            <td data-label="Maks">{{ p.is_maks_jenjang ? 'Ya' : '-' }}</td>
          </tr>
        </tbody>
      </table>
      <table v-if="tab === 'satker'" class="responsive">
        <thead><tr><th>Kode</th><th>Nama</th></tr></thead>
        <tbody>
          <tr v-for="s in satker" :key="s.id"><td data-label="Kode">{{ s.kode }}</td><td data-label="Nama">{{ s.nama }}</td></tr>
        </tbody>
      </table>
      </div>
      <p class="card-foot">Pengubahan master data belum tersedia di API v1 (hanya baca).</p>
    </div>
  </div>
</template>
