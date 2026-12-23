<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { masterService } from '@/api/masterService'
import { personelService } from '@/api/personelService'
import type { MddpRule, Pangkat, ReductionType, SatuanKerja } from '@/api/types'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

type Tab = 'mddp' | 'pengurangan' | 'pangkat' | 'satker'

const TAB_LABEL: Record<Tab, string> = {
  mddp: 'Aturan MDDP',
  pengurangan: 'Pengurangan',
  pangkat: 'Pangkat',
  satker: 'Satuan kerja',
}

const toast = useToastStore()
const auth = useAuthStore()

// Isi panel mengikuti peran yang sudah ada. Ini hanya tampilan; hak akses tetap diatur server.
const panel = computed<{ judul: string; keterangan: string; tabs: Tab[] }>(() => {
  if (auth.isSdm) {
    return {
      judul: 'Master data',
      keterangan: 'Aturan MDDP, pengurangan, pangkat, dan satuan kerja yang dipakai sistem untuk menghitung jadwal.',
      tabs: ['mddp', 'pengurangan', 'pangkat', 'satker'],
    }
  }
  if (auth.isStaff) {
    return {
      judul: 'Aturan kenaikan pangkat',
      keterangan: 'Acuan masa dinas dan pengurangan yang dipakai dalam perhitungan jadwal personel.',
      tabs: ['mddp', 'pengurangan', 'satker'],
    }
  }
  return {
    judul: 'Aturan kenaikan pangkat',
    keterangan: 'Masa dinas minimal pada golongan Anda dan hal yang dapat mengurangi masa tunggu.',
    tabs: ['mddp', 'pengurangan'],
  }
})

const tab = ref<Tab>('mddp')
const pangkat = ref<Pangkat[]>([])
const mddp = ref<MddpRule[]>([])
const reduction = ref<ReductionType[]>([])
const satker = ref<SatuanKerja[]>([])
const pangkatSaya = ref<{ pangkat_id: number; golongan: string } | null>(null)
const loading = ref(true)

const mentokJenjang = computed(
  () => !!pangkatSaya.value && !mddp.value.some((r) => r.pangkat_asal_id === pangkatSaya.value?.pangkat_id),
)
const mddpTampil = computed(() =>
  pangkatSaya.value ? mddp.value.filter((r) => r.pangkat_asal?.golongan === pangkatSaya.value?.golongan) : mddp.value,
)

onMounted(async () => {
  const perlu = (t: Tab) => panel.value.tabs.includes(t)
  try {
    const personelId = auth.isStaff ? undefined : auth.user?.personel?.id
    const [m, r, p, s, saya] = await Promise.all([
      masterService.mddpRules(),
      masterService.reductionTypes(),
      perlu('pangkat') ? masterService.pangkat() : null,
      perlu('satker') ? masterService.satuanKerja() : null,
      personelId ? personelService.show(personelId) : null,
    ])
    mddp.value = m.data
    reduction.value = r.data
    pangkat.value = p?.data ?? []
    satker.value = s?.data ?? []
    pangkatSaya.value = saya?.data.pangkat_terkini ?? null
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
        <h1>{{ panel.judul }}</h1>
        <p>{{ panel.keterangan }}</p>
      </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Jenis data">
      <button v-for="t in panel.tabs" :key="t" role="tab" :aria-selected="tab === t" @click="tab = t">{{ TAB_LABEL[t] }}</button>
    </div>

    <div v-if="loading" class="spinner" />
    <div v-else class="card">
      <p v-if="mentokJenjang && tab === 'mddp'" class="alert info">Pangkat Anda sudah batas jenjang. Kenaikan berikutnya memerlukan seleksi Dikbang.</p>
      <div class="table-wrap">
      <table v-if="tab === 'mddp'" class="responsive">
        <thead><tr><th>Pangkat asal</th><th>Pangkat tujuan</th><th>MDDP</th><th>Sumber</th></tr></thead>
        <tbody>
          <tr v-for="r in mddpTampil" :key="r.id">
            <td data-label="Asal">{{ r.pangkat_asal?.nama }} <span v-if="r.pangkat_asal_id === pangkatSaya?.pangkat_id" class="badge info plain">Pangkat Anda</span></td>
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
            <td data-label="Ditumpuk">{{ r.is_stackable ? 'Ya' : 'Tidak' }}</td>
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
      <p v-if="auth.isSdm" class="card-foot">Master data saat ini hanya dapat dilihat. Pengubahan dari aplikasi belum tersedia.</p>
    </div>
  </div>
</template>
