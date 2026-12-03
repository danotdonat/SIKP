<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { kalkulasiService } from '@/api/kalkulasiService'
import { masterService } from '@/api/masterService'
import type { Pangkat, SimulasiResult } from '@/api/types'
import { useAsync, zodErrors } from '@/composables/useAsync'
import { formatDate } from '@/utils/format'
import { simulasiSchema } from '@/utils/schemas'

const pangkat = ref<Pangkat[]>([])
const form = reactive({ pangkat_asal_id: 0, tmt_pangkat: '', jumlah_dikjur: 0, memiliki_gelar_s1: false })
const errors = ref<Record<string, string>>({})
const result = ref<SimulasiResult | null>(null)
const { loading, error, fieldErrors, run } = useAsync(kalkulasiService.simulasi)

async function submit() {
  const parsed = simulasiSchema.safeParse({ ...form, pangkat_asal_id: Number(form.pangkat_asal_id), jumlah_dikjur: Number(form.jumlah_dikjur) })
  errors.value = parsed.success ? {} : zodErrors(parsed.error.issues)
  if (!parsed.success) return
  const res = await run(parsed.data)
  if (res) result.value = res.data
}

onMounted(async () => {
  const res = await masterService.pangkat().catch(() => null)
  if (res) pangkat.value = res.data
})
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Simulasi Kalkulasi MDDP</h1>
        <p>Hitung jatuh tempo tanpa menyimpan data. Rumus: periode dasar (TMT) + MDDP − pengurangan disetujui.</p>
      </div>
    </div>

    <div class="grid grid-2">
      <form class="card" novalidate @submit.prevent="submit">
        <h2>Data perhitungan</h2>
        <div v-if="error" class="alert error">{{ error }}</div>
        <div class="field">
          <label for="pg">Pangkat saat ini</label>
          <select id="pg" v-model.number="form.pangkat_asal_id">
            <option :value="0" disabled>Pilih pangkat</option>
            <optgroup v-for="g in [...new Set(pangkat.map((p) => p.golongan))]" :key="g" :label="g">
              <option v-for="p in pangkat.filter((x) => x.golongan === g)" :key="p.id" :value="p.id">{{ p.nama }}{{ p.is_maks_jenjang ? ' (maks. jenjang)' : '' }}</option>
            </optgroup>
          </select>
          <span v-if="errors.pangkat_asal_id || fieldErrors.pangkat_asal_id" class="err">{{ errors.pangkat_asal_id || fieldErrors.pangkat_asal_id }}</span>
        </div>
        <div class="field">
          <label for="tmt">TMT pangkat</label>
          <input id="tmt" v-model="form.tmt_pangkat" type="date" />
          <span v-if="errors.tmt_pangkat || fieldErrors.tmt_pangkat" class="err">{{ errors.tmt_pangkat || fieldErrors.tmt_pangkat }}</span>
        </div>
        <div class="field">
          <label for="dj">Jumlah sertifikat Dikjur disetujui</label>
          <input id="dj" v-model.number="form.jumlah_dikjur" type="number" min="0" max="10" />
          <span class="hint">Pengurangan dibatasi sesuai kuota per pangkat di master data.</span>
        </div>
        <label class="check" style="margin: -0.25rem 0 1.25rem"><input v-model="form.memiliki_gelar_s1" type="checkbox" /> Memiliki ijazah S1 terverifikasi</label>
        <button class="btn block" type="submit" :disabled="loading">{{ loading ? 'Menghitung…' : 'Hitung' }}</button>
      </form>

      <section class="card">
        <h2>Hasil</h2>
        <p v-if="!result" class="empty">Isi formulir lalu tekan Hitung untuk melihat periode jatuh tempo.</p>
        <template v-else-if="result.status === 'MENTOK_JENJANG'">
          <p class="alert warn">{{ result.pangkat_asal }}: {{ result.keterangan }} Kenaikan berikutnya memerlukan seleksi Dikbang.</p>
        </template>
        <dl v-else class="kv">
          <dt>Pangkat</dt><dd>{{ result.pangkat_asal }} → {{ result.pangkat_tujuan }}</dd>
          <dt>MDDP standar</dt><dd>{{ result.mddp_standar_periode }} periode ({{ result.mddp_standar_tahun }} tahun)</dd>
          <dt>Pengurangan</dt><dd>{{ result.total_pengurangan_periode }} periode</dd>
          <dt>Periode dasar</dt><dd>{{ result.periode_dasar }}</dd>
          <dt>Periode jatuh tempo</dt><dd><strong>{{ result.periode_jatuh_tempo }}</strong></dd>
          <dt>Tanggal jatuh tempo</dt><dd>{{ formatDate(result.tanggal_jatuh_tempo) }}</dd>
          <dt>Batas berkas</dt><dd>{{ formatDate(result.batas_pengajuan_berkas) }}</dd>
        </dl>
      </section>
    </div>
  </div>
</template>
