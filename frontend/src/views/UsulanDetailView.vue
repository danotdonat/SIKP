<script setup lang="ts">
import { ArrowLeft, CircleCheck, FileDown } from 'lucide-vue-next'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { usulanService } from '@/api/usulanService'
import type { StatusUsulan, UsulanKp } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { useUploadStore } from '@/stores/upload'
import BaseModal from '@/components/BaseModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import StatusTracker from '@/components/StatusTracker.vue'
import { acceptFormat, cekBerkas, downloadBlob, labelFormat, labelUkuran, openBlob } from '@/utils/file'
import { formatDate, formatDateTime, SDM_TRANSITIONS, STATUS_USULAN_LABEL } from '@/utils/format'

// Daftar dokumen wajib mengikuti backend (UsulanKpController::store).
const DOKUMEN_WAJIB = [
  { kode: 'doc-sk-terakhir', nama: 'Salinan SK Pangkat Terakhir' },
  { kode: 'doc-smk', nama: 'Lembar Penilaian Kinerja (SMK) Periode Berjalan' },
  { kode: 'doc-skhp', nama: 'Surat Keterangan Hasil Penelitian (SKHP) Propam' },
]

const route = useRoute()
const auth = useAuthStore()
const toast = useToastStore()
const aturan = useUploadStore()
const id = computed(() => Number(route.params.id))

const usulan = ref<UsulanKp | null>(null)
const load = useAsync(usulanService.show)
const upload = useAsync(usulanService.uploadDokumen)
const status = useAsync(usulanService.updateStatus)
const uploadingKode = ref<string | null>(null)
const pdfLoading = ref(false)

const transition = ref<StatusUsulan | null>(null)
const tForm = reactive({ catatan: '', nomor_surat_usulan: '', no_sk: '', tmt_pangkat: '' })
const tError = ref<string | null>(null)

const isOwner = computed(() => !!usulan.value && auth.user?.personel?.id === usulan.value.personel_id)
const editable = computed(() => !!usulan.value && ['DRAFT', 'PERLU_PERBAIKAN'].includes(usulan.value.status))
const canUpload = computed(() => (isOwner.value && editable.value) || (auth.isSdm && !['SELESAI', 'DITOLAK'].includes(usulan.value?.status ?? '')))
const docs = computed(() =>
  DOKUMEN_WAJIB.map((d) => ({ ...d, file: usulan.value?.dokumen?.find((x) => x.jenis_dokumen_kode === d.kode) ?? null })),
)
const docsComplete = computed(() => docs.value.every((d) => d.file))
const canSubmit = computed(() => editable.value && (isOwner.value || auth.isSdm))
const sdmActions = computed(() => {
  if (!auth.isSdm || !usulan.value) return []
  return SDM_TRANSITIONS[usulan.value.status].filter((s) => s !== 'DIAJUKAN')
})

async function fetch() {
  const res = await load.run(id.value)
  if (res) usulan.value = res.data
}

async function onFile(kode: string, nama: string, e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file || !usulan.value) return
  const salah = cekBerkas(file, aturan.lampiran)
  if (salah) {
    toast.error(salah)
    return
  }
  uploadingKode.value = kode
  const res = await upload.run(usulan.value.id, kode, file, nama)
  uploadingKode.value = null
  if (res) {
    toast.success(`${nama} berhasil diunggah.`)
    fetch()
  } else if (upload.error.value) {
    toast.error(upload.error.value)
  }
}

async function viewDoc(dokumenId: number, name: string) {
  try {
    const { blob, filename } = await usulanService.dokumenFile(dokumenId)
    openBlob(blob, filename ?? name)
  } catch (e) {
    toast.error((e as Error).message)
  }
}

async function downloadPdf() {
  if (!usulan.value) return
  pdfLoading.value = true
  try {
    const { blob, filename } = await usulanService.pdf(usulan.value.id)
    downloadBlob(blob, filename ?? `Surat_Usulan_KP_${usulan.value.personel?.nrp ?? usulan.value.id}.pdf`)
  } catch (e) {
    toast.error((e as Error).message)
  } finally {
    pdfLoading.value = false
  }
}

function openTransition(s: StatusUsulan) {
  transition.value = s
  tForm.catatan = ''
  tForm.nomor_surat_usulan = usulan.value?.nomor_surat_usulan ?? ''
  tForm.no_sk = ''
  tForm.tmt_pangkat = usulan.value?.jadwal_kp?.tgl_jatuh_tempo?.slice(0, 10) ?? ''
  tError.value = null
}

async function confirmTransition() {
  if (!usulan.value || !transition.value) return
  const s = transition.value
  if (['PERLU_PERBAIKAN', 'DITOLAK'].includes(s) && !tForm.catatan.trim()) {
    tError.value = 'Catatan wajib diisi untuk status ini.'
    return
  }
  if (s === 'DITERUSKAN' && !tForm.nomor_surat_usulan.trim()) {
    tError.value = 'Nomor surat usulan wajib diisi saat meneruskan berkas.'
    return
  }
  if (s === 'SELESAI' && !tForm.no_sk.trim()) {
    tError.value = 'Nomor SK kenaikan pangkat wajib diisi.'
    return
  }
  const res = await status.run(usulan.value.id, {
    status: s,
    catatan: tForm.catatan || undefined,
    nomor_surat_usulan: s === 'DITERUSKAN' ? tForm.nomor_surat_usulan || undefined : undefined,
    no_sk: s === 'SELESAI' ? tForm.no_sk : undefined,
    tmt_pangkat: s === 'SELESAI' && tForm.tmt_pangkat ? tForm.tmt_pangkat : undefined,
  })
  if (!res) {
    tError.value = status.error.value
    return
  }
  toast.success(`Status usulan diperbarui menjadi ${STATUS_USULAN_LABEL[s]}.`)
  transition.value = null
  fetch()
}

async function submitUsulan() {
  if (!usulan.value) return
  if (!docsComplete.value) {
    toast.error('Lengkapi seluruh dokumen wajib sebelum mengajukan.')
    return
  }
  const res = await status.run(usulan.value.id, { status: 'DIAJUKAN', catatan: 'Pengajuan berkas usulan oleh personel' })
  if (res) {
    toast.success('Usulan berhasil diajukan ke Bagian SDM.')
    fetch()
  } else if (status.error.value) {
    toast.error(status.error.value)
  }
}

onMounted(() => {
  fetch()
  aturan.load()
})
</script>

<template>
  <div class="page">
    <RouterLink to="/usulan" class="back-link"><ArrowLeft :size="16" /> Daftar usulan</RouterLink>
    <div v-if="load.loading.value && !usulan" class="spinner" />
    <div v-else-if="load.error.value" class="alert error">{{ load.error.value }}</div>

    <template v-if="usulan">
      <div class="page-head">
        <div>
          <h1>{{ usulan.personel?.nama_lengkap }} <span class="id num">#{{ usulan.id }}</span></h1>
          <p>
            {{ usulan.personel?.pangkat_terakhir?.pangkat?.nama ?? '-' }} → {{ usulan.jadwal_kp?.pangkat_tujuan?.nama ?? '-' }}
            · Periode {{ usulan.jadwal_kp?.periode_jatuh_tempo ?? '-' }}
          </p>
        </div>
        <div class="actions">
          <StatusBadge :status="usulan.status" />
          <button class="btn secondary sm" :disabled="pdfLoading" @click="downloadPdf"><FileDown :size="16" /> {{ pdfLoading ? 'Menyiapkan…' : 'Surat usulan PDF' }}</button>
        </div>
      </div>

      <section class="card">
        <div class="card-head"><h2>Tahapan usulan</h2></div>
        <StatusTracker :status="usulan.status" />
        <div v-if="canSubmit || sdmActions.length" class="actions step-actions">
          <button v-if="canSubmit" class="btn" :disabled="status.loading.value || !docsComplete" @click="submitUsulan">
            {{ usulan.status === 'PERLU_PERBAIKAN' ? 'Ajukan ulang' : 'Ajukan ke SDM' }}
          </button>
          <button
            v-for="s in sdmActions"
            :key="s"
            class="btn sm"
            :class="{ danger: s === 'DITOLAK', secondary: s === 'PERLU_PERBAIKAN', success: s === 'SELESAI' }"
            @click="openTransition(s)"
          >
            {{ STATUS_USULAN_LABEL[s] }}
          </button>
        </div>
        <p v-if="canSubmit && !docsComplete" class="note">Tombol ajukan aktif setelah 3 dokumen wajib terunggah.</p>
      </section>

      <div class="grid grid-2">
        <section class="card">
          <h2>Dokumen persyaratan</h2>
          <div v-for="d in docs" :key="d.kode" class="list-row">
            <div>
              <strong>{{ d.nama }}</strong>
              <div v-if="d.file" class="muted file-ok"><CircleCheck :size="14" /> {{ d.file.original_filename }}</div>
              <div v-else class="file-missing">Belum diunggah</div>
            </div>
            <div class="actions nowrap">
              <button v-if="d.file" class="btn secondary sm" @click="viewDoc(d.file.id, d.file.original_filename ?? d.nama)">Lihat</button>
              <label v-if="canUpload" class="btn sm" :class="{ secondary: !!d.file }">
                {{ uploadingKode === d.kode ? '…' : d.file ? 'Ganti' : 'Unggah' }}
                <input type="file" :accept="acceptFormat(aturan.lampiran.format)" hidden :disabled="!!uploadingKode" @change="(e) => onFile(d.kode, d.nama, e)" />
              </label>
            </div>
          </div>
          <p class="card-foot">Format {{ labelFormat(aturan.lampiran.format) }}, maksimal {{ labelUkuran(aturan.lampiran.maks_kb) }} per berkas.</p>
        </section>

        <section class="card">
          <h2>Informasi usulan</h2>
          <dl class="kv">
            <dt>NRP</dt><dd>{{ usulan.personel?.nrp }}</dd>
            <dt>Satuan</dt><dd>{{ usulan.personel?.satuan_kerja?.nama ?? '-' }}</dd>
            <dt>Jabatan</dt><dd>{{ usulan.personel?.jabatan ?? '-' }}</dd>
            <dt>TMT pangkat</dt><dd>{{ formatDate(usulan.personel?.pangkat_terakhir?.tmt_pangkat) }}</dd>
            <dt>Jatuh tempo</dt><dd>{{ formatDate(usulan.jadwal_kp?.tgl_jatuh_tempo) }}</dd>
            <dt>No. surat usulan</dt><dd>{{ usulan.nomor_surat_usulan ?? '-' }}</dd>
            <dt>Catatan pemohon</dt><dd>{{ usulan.catatan_pemohon ?? '-' }}</dd>
            <dt>Catatan SDM</dt><dd>{{ usulan.catatan_sdm ?? '-' }}</dd>
          </dl>
        </section>
      </div>

      <section class="card">
        <h2>Riwayat status</h2>
        <ul class="timeline">
          <li v-for="log in [...(usulan.status_logs ?? [])].reverse()" :key="log.id">
            <strong>{{ STATUS_USULAN_LABEL[log.status_baru] ?? log.status_baru }}</strong>
            <div class="when num">{{ formatDateTime(log.created_at) }}<template v-if="log.user"> · {{ log.user.name }}</template></div>
            <div v-if="log.catatan" class="what">{{ log.catatan }}</div>
          </li>
        </ul>
        <p v-if="!usulan.status_logs?.length" class="empty">Belum ada riwayat.</p>
      </section>
    </template>

    <BaseModal v-if="transition" :title="`Ubah status: ${STATUS_USULAN_LABEL[transition]}`" @close="transition = null">
      <div v-if="tError" class="alert error">{{ tError }}</div>
      <p v-if="transition === 'SELESAI'" class="alert warn">
        Menandai SELESAI akan mencatat pangkat baru, menandai Dikjur/gelar yang dipakai (sekali pakai), dan menghitung ulang jadwal berikutnya. Tindakan ini tidak dapat dibatalkan.
      </p>
      <div v-if="transition === 'DITERUSKAN'" class="field">
        <label for="ns">Nomor surat usulan</label>
        <input id="ns" v-model="tForm.nomor_surat_usulan" placeholder="B/142/VI/HUM.1.1/2026/Bag SDM" />
      </div>
      <template v-if="transition === 'SELESAI'">
        <div class="field">
          <label for="sk">Nomor SK kenaikan pangkat</label>
          <input id="sk" v-model="tForm.no_sk" placeholder="KEP/123/XII/2026" />
        </div>
        <div class="field">
          <label for="tmt">TMT pangkat baru</label>
          <input id="tmt" v-model="tForm.tmt_pangkat" type="date" />
          <span class="hint">Default: tanggal jatuh tempo periode (1 Januari / 1 Juli).</span>
        </div>
      </template>
      <div class="field">
        <label for="ct">Catatan {{ ['PERLU_PERBAIKAN', 'DITOLAK'].includes(transition) ? '(wajib)' : '(opsional)' }}</label>
        <textarea id="ct" v-model="tForm.catatan" rows="3" maxlength="500" />
      </div>
      <div class="form-actions">
        <button class="btn" :class="{ danger: transition === 'DITOLAK' }" :disabled="status.loading.value" @click="confirmTransition">Simpan</button>
        <button class="btn secondary" @click="transition = null">Batal</button>
      </div>
    </BaseModal>
  </div>
</template>

<style scoped>
.id { font-weight: 500; color: var(--subtle); font-size: var(--fs-lg); }
.step-actions { margin: 1.25rem -1.25rem -1.25rem; padding: 0.9rem 1.25rem; border-top: 1px solid var(--border); background: var(--sunken); border-radius: 0 0 var(--radius) var(--radius); }
.step-actions + .note { margin-top: 1.5rem; }
</style>
