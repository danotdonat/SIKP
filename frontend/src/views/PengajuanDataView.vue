<script setup lang="ts">
import { FileText, Paperclip, Plus } from 'lucide-vue-next'
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { pengajuanService } from '@/api/pengajuanService'
import type { ApiMeta } from '@/api/http'
import type { PengajuanItem } from '@/api/types'
import { useAsync, zodErrors } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { useUploadStore } from '@/stores/upload'
import BaseModal from '@/components/BaseModal.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { acceptFormat, cekBerkas, labelFormat, labelUkuran, openBlob } from '@/utils/file'
import { formatDate, formatDateTime } from '@/utils/format'
import { pengajuanSchema } from '@/utils/schemas'

const route = useRoute()
const auth = useAuthStore()
const toast = useToastStore()
const upload = useUploadStore()

const rows = ref<PengajuanItem[]>([])
const meta = ref<ApiMeta | null>(null)
const filters = reactive({ status: (route.query.status as string) ?? '', jenis: '', search: '', page: 1, per_page: 20 })
const list = useAsync(pengajuanService.list)

// --- Form pengajuan baru (personel) ---
const showForm = ref(false)
const form = reactive({
  jenis: 'KEJURUAN' as 'KEJURUAN' | 'GELAR_PENDIDIKAN',
  nama: '',
  penyelenggara_institusi: '',
  tanggal_lulus: '',
  jenjang: 'S1',
  lampiran_file: null as File | null,
})
const formErrors = ref<Record<string, string>>({})
const create = useAsync(pengajuanService.create)

// --- Review SDM ---
const reviewing = ref<PengajuanItem | null>(null)
const catatan = ref('')
const reviewError = ref<string | null>(null)
const review = useAsync(pengajuanService.review)

async function fetch() {
  const res = await list.run({ ...filters })
  if (res) {
    rows.value = res.data
    meta.value = res.meta ?? null
  }
}
function applyFilters() {
  filters.page = 1
  fetch()
}

function openForm() {
  Object.assign(form, { jenis: 'KEJURUAN', nama: '', penyelenggara_institusi: '', tanggal_lulus: '', jenjang: 'S1', lampiran_file: null })
  formErrors.value = {}
  upload.load()
  showForm.value = true
}
function pickFile(e: Event) {
  form.lampiran_file = (e.target as HTMLInputElement).files?.[0] ?? null
}
async function submitForm() {
  const parsed = pengajuanSchema.safeParse(form)
  const errors = parsed.success ? {} : zodErrors(parsed.error.issues)
  const berkas = cekBerkas(form.lampiran_file, upload.lampiran)
  if (berkas) errors.lampiran_file = berkas
  formErrors.value = errors
  if (Object.keys(errors).length) return
  const res = await create.run({ ...form, jenjang: form.jenis === 'GELAR_PENDIDIKAN' ? form.jenjang : undefined })
  if (!res) return
  toast.success('Pengajuan terkirim dan menunggu verifikasi SDM.')
  showForm.value = false
  fetch()
}

async function viewFile(item: PengajuanItem) {
  try {
    const { blob, filename } = await pengajuanService.lampiran(item.id, item.jenis)
    openBlob(blob, filename ?? `lampiran_${item.id}`)
  } catch (e) {
    toast.error((e as Error).message)
  }
}

function openReview(item: PengajuanItem) {
  reviewing.value = item
  catatan.value = ''
  reviewError.value = null
}
async function decide(action: 'APPROVE' | 'REJECT') {
  if (!reviewing.value) return
  // Penolakan wajib beralasan agar personel tahu apa yang harus diperbaiki (FR-31).
  if (action === 'REJECT' && !catatan.value.trim()) {
    reviewError.value = 'Alasan penolakan wajib diisi.'
    return
  }
  const res = await review.run(reviewing.value.id, reviewing.value.jenis, action, catatan.value || undefined)
  if (!res) return
  const jb = res.data.jadwal_baru
  toast.success(
    action === 'APPROVE'
      ? `Pengajuan disetujui.${jb?.periode_jatuh_tempo ? ` Jadwal baru: ${jb.periode_jatuh_tempo}.` : ''}`
      : 'Pengajuan ditolak.',
  )
  reviewing.value = null
  fetch()
}

onMounted(fetch)
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Pengajuan Dikjur & Gelar</h1>
        <p v-if="auth.isStaff">Antrean verifikasi sertifikat kejuruan dan ijazah. Persetujuan memicu hitung ulang jatuh tempo.</p>
        <p v-else>Ajukan sertifikat kejuruan atau ijazah baru untuk mengurangi masa tunggu kenaikan pangkat.</p>
      </div>
      <button v-if="auth.isPersonel" class="btn" @click="openForm"><Plus :size="16" /> Ajukan baru</button>
    </div>

    <div class="card">
      <div class="filters">
        <div class="field">
          <label for="st">Status</label>
          <select id="st" v-model="filters.status" @change="applyFilters">
            <option value="">Semua</option>
            <option value="DIAJUKAN">Diajukan</option>
            <option value="DISETUJUI">Disetujui</option>
            <option value="DITOLAK">Ditolak</option>
          </select>
        </div>
        <div class="field">
          <label for="jn">Jenis</label>
          <select id="jn" v-model="filters.jenis" @change="applyFilters">
            <option value="">Semua</option>
            <option value="KEJURUAN">Kejuruan</option>
            <option value="PENDIDIKAN">Pendidikan</option>
          </select>
        </div>
        <div class="field">
          <label for="q">Cari</label>
          <input id="q" v-model="filters.search" type="search" placeholder="Nama, institusi, NRP" @keyup.enter="applyFilters" @search="applyFilters" />
        </div>
      </div>

      <div v-if="list.error.value" class="alert error">{{ list.error.value }}</div>
      <div v-if="list.loading.value && !rows.length" class="spinner" />
      <div class="table-wrap">
        <table class="responsive">
          <thead>
            <tr><th>Diajukan</th><th v-if="auth.isStaff">Personel</th><th>Jenis</th><th>Judul</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="r in rows" :key="`${r.jenis}-${r.id}`">
              <td data-label="Diajukan">{{ formatDateTime(r.created_at) }}</td>
              <td v-if="auth.isStaff" data-label="Personel">{{ r.personel.nama_lengkap }}<br /><small>{{ r.personel.nrp }} · {{ r.personel.satuan_kerja }}</small></td>
              <td data-label="Jenis">{{ r.jenis === 'KEJURUAN' ? 'Kejuruan' : 'Pendidikan' }}</td>
              <td data-label="Judul">
                <strong>{{ r.judul }}</strong><br /><small>{{ r.institusi_penyelenggara }} · {{ r.jenis === 'KEJURUAN' ? formatDate(r.tanggal_kelulusan) : r.tanggal_kelulusan }}</small>
                <small v-if="r.catatan_verifikasi">Catatan: {{ r.catatan_verifikasi }}</small>
              </td>
              <td data-label="Status"><StatusBadge :status="r.status" /></td>
              <td class="actions-cell">
                <div class="actions end">
                  <button v-if="r.has_lampiran" class="btn secondary sm" @click="viewFile(r)"><Paperclip :size="14" /> Lampiran</button>
                  <button v-if="auth.isSdm && r.status === 'DIAJUKAN'" class="btn sm" @click="openReview(r)">Verifikasi</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="!list.loading.value && !rows.length" class="empty">Belum ada pengajuan.</p>
      <PaginationBar :meta="meta" @change="(p) => { filters.page = p; fetch() }" />
    </div>

    <BaseModal v-if="showForm" title="Ajukan Dikjur / Gelar" @close="showForm = false">
      <form novalidate @submit.prevent="submitForm">
        <div v-if="create.error.value" class="alert error">{{ create.error.value }}</div>
        <div class="field">
          <label for="j">Jenis</label>
          <select id="j" v-model="form.jenis">
            <option value="KEJURUAN">Sertifikat Kejuruan (Dikjur)</option>
            <option value="GELAR_PENDIDIKAN">Gelar Pendidikan (Ijazah)</option>
          </select>
        </div>
        <div v-if="form.jenis === 'GELAR_PENDIDIKAN'" class="field">
          <label for="jj">Jenjang</label>
          <select id="jj" v-model="form.jenjang">
            <option>D3</option><option>S1</option><option>S2</option><option>S3</option>
          </select>
        </div>
        <div class="field">
          <label for="n">{{ form.jenis === 'KEJURUAN' ? 'Nama kejuruan' : 'Gelar (mis. S.H., S.Kom.)' }}</label>
          <input id="n" v-model="form.nama" />
          <span v-if="formErrors.nama || create.fieldErrors.value.nama" class="err">{{ formErrors.nama || create.fieldErrors.value.nama }}</span>
        </div>
        <div class="field">
          <label for="pi">{{ form.jenis === 'KEJURUAN' ? 'Penyelenggara' : 'Institusi pendidikan' }}</label>
          <input id="pi" v-model="form.penyelenggara_institusi" />
          <span v-if="formErrors.penyelenggara_institusi || create.fieldErrors.value.penyelenggara_institusi" class="err">{{ formErrors.penyelenggara_institusi || create.fieldErrors.value.penyelenggara_institusi }}</span>
        </div>
        <div class="field">
          <label for="tl">Tanggal lulus / terbit</label>
          <input id="tl" v-model="form.tanggal_lulus" type="date" />
          <span v-if="formErrors.tanggal_lulus || create.fieldErrors.value.tanggal_lulus" class="err">{{ formErrors.tanggal_lulus || create.fieldErrors.value.tanggal_lulus }}</span>
        </div>
        <div class="field">
          <label for="lf">Lampiran bukti ({{ labelFormat(upload.lampiran.format) }}, maks. {{ labelUkuran(upload.lampiran.maks_kb) }})</label>
          <input id="lf" type="file" :accept="acceptFormat(upload.lampiran.format)" capture="environment" @change="pickFile" />
          <span v-if="form.lampiran_file" class="hint">{{ form.lampiran_file.name }} · {{ (form.lampiran_file.size / 1024).toFixed(0) }} KB</span>
          <span v-if="formErrors.lampiran_file || create.fieldErrors.value.lampiran_file" class="err">{{ formErrors.lampiran_file || create.fieldErrors.value.lampiran_file }}</span>
        </div>
        <div class="form-actions">
          <button class="btn" type="submit" :disabled="create.loading.value">{{ create.loading.value ? 'Mengirim…' : 'Kirim pengajuan' }}</button>
          <button class="btn secondary" type="button" @click="showForm = false">Batal</button>
        </div>
      </form>
    </BaseModal>

    <BaseModal v-if="reviewing" title="Verifikasi pengajuan" @close="reviewing = null">
      <dl class="kv" style="margin-bottom: 1.25rem">
        <dt>Personel</dt><dd>{{ reviewing.personel.nama_lengkap }} ({{ reviewing.personel.nrp }})</dd>
        <dt>Jenis</dt><dd>{{ reviewing.jenis }}</dd>
        <dt>Judul</dt><dd>{{ reviewing.judul }}</dd>
        <dt>Institusi</dt><dd>{{ reviewing.institusi_penyelenggara }}</dd>
        <dt>Lulus</dt><dd>{{ reviewing.tanggal_kelulusan }}</dd>
      </dl>
      <button v-if="reviewing.has_lampiran" class="btn secondary sm" style="margin-bottom: 1rem" @click="viewFile(reviewing)"><FileText :size="16" /> Lihat lampiran</button>
      <p v-else class="alert warn">Pengajuan ini tidak memiliki lampiran bukti.</p>
      <div v-if="reviewError || review.error.value" class="alert error">{{ reviewError || review.error.value }}</div>
      <div class="field">
        <label for="ct">Catatan verifikasi</label>
        <textarea id="ct" v-model="catatan" rows="3" placeholder="Wajib diisi bila menolak" />
      </div>
      <div class="form-actions">
        <button class="btn success" :disabled="review.loading.value" @click="decide('APPROVE')">Setujui</button>
        <button class="btn danger" :disabled="review.loading.value" @click="decide('REJECT')">Tolak</button>
      </div>
    </BaseModal>
  </div>
</template>
