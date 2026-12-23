<script setup lang="ts">
import { Pencil } from 'lucide-vue-next'
import { computed, reactive, ref, watch } from 'vue'
import { personelService } from '@/api/personelService'
import type { PersonelDetail } from '@/api/types'
import { useAsync, zodErrors } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import BaseModal from '@/components/BaseModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { detailPengurangan, formatDate, formatDateTime, labelStatus } from '@/utils/format'
import { biodataSchema } from '@/utils/schemas'

const props = defineProps<{ id: number | string }>()
const auth = useAuthStore()
const toast = useToastStore()

const data = ref<PersonelDetail | null>(null)
const load = useAsync(personelService.show)
const save = useAsync(personelService.update)
const editing = ref(false)
const form = reactive({ nama_panggilan: '', no_wa: '', email: '', alamat: '' })
const errors = ref<Record<string, string>>({})

const isSelf = computed(() => !!data.value && auth.user?.personel?.id === data.value.id)
// Aturan PRD 2.2: biodata umum boleh diubah personel sendiri atau Admin SDM; pimpinan hanya melihat.
const canEdit = computed(() => isSelf.value || auth.isSdm)
const usia = computed(() => {
  if (!data.value?.tgl_lahir) return null
  const [y, m, d] = data.value.tgl_lahir.split('-').map(Number)
  const now = new Date()
  const belumUlangTahun = now.getMonth() + 1 < m || (now.getMonth() + 1 === m && now.getDate() < d)
  return now.getFullYear() - y - (belumUlangTahun ? 1 : 0)
})
const pengurangan = computed(() => detailPengurangan(data.value?.kalkulasi_kp?.detail_pengurangan))

async function fetch() {
  const res = await load.run(props.id)
  if (res) data.value = res.data
}

function openEdit() {
  if (!data.value) return
  Object.assign(form, {
    nama_panggilan: data.value.nama_panggilan ?? '',
    no_wa: data.value.no_wa ?? '',
    email: data.value.email ?? '',
    alamat: data.value.alamat ?? '',
  })
  errors.value = {}
  editing.value = true
}

async function submit() {
  const parsed = biodataSchema.safeParse(form)
  errors.value = parsed.success ? {} : zodErrors(parsed.error.issues)
  if (!parsed.success || !data.value) return
  const payload = {
    nama_panggilan: form.nama_panggilan || null,
    no_wa: form.no_wa || null,
    email: form.email || null,
    alamat: form.alamat || null,
  }
  const res = await save.run(data.value.id, payload)
  if (!res) return
  toast.success('Biodata berhasil diperbarui.')
  editing.value = false
  await fetch()
}

watch(() => props.id, fetch, { immediate: true })
</script>

<template>
  <div v-if="load.loading.value && !data" class="spinner" />
  <div v-else-if="load.error.value" class="alert error">{{ load.error.value }}</div>
  <template v-else-if="data">
    <div class="page-head">
      <div>
        <h1>{{ data.pangkat_terkini?.nama ?? '' }} {{ data.nama_lengkap }}</h1>
        <p>NRP {{ data.nrp }} · {{ data.satuan_kerja ?? '-' }} · {{ data.jabatan ?? '-' }}</p>
      </div>
      <div class="actions">
        <StatusBadge :status="data.status_dinas" />
        <button v-if="canEdit" class="btn secondary sm" @click="openEdit"><Pencil :size="16" /> Ubah biodata</button>
      </div>
    </div>

    <div class="grid grid-2">
      <section class="card">
        <h2>Identitas dinas</h2>
        <dl class="kv">
          <dt>NRP</dt><dd class="num">{{ data.nrp }}</dd>
          <dt>Nama lengkap</dt><dd>{{ data.nama_lengkap }}</dd>
          <dt>Tanggal lahir</dt><dd>{{ formatDate(data.tgl_lahir) }}<template v-if="usia !== null"> ({{ usia }} tahun)</template></dd>
          <dt>Jenis kelamin</dt><dd>{{ data.jk === 'P' ? 'Perempuan' : data.jk === 'L' ? 'Laki-laki' : '-' }}</dd>
          <dt>Satuan kerja</dt><dd>{{ data.satuan_kerja ?? '-' }}</dd>
          <dt>Jabatan</dt><dd>{{ data.jabatan ?? '-' }}</dd>
          <dt>Status dinas</dt><dd><StatusBadge :status="data.status_dinas" /></dd>
        </dl>
      </section>

      <section class="card">
        <h2>Pangkat saat ini</h2>
        <dl v-if="data.pangkat_terkini" class="kv">
          <dt>Pangkat</dt><dd>{{ data.pangkat_terkini.nama }} ({{ data.pangkat_terkini.kode }})</dd>
          <dt>Golongan</dt><dd>{{ data.pangkat_terkini.golongan }}</dd>
          <dt>TMT pangkat</dt><dd>{{ formatDate(data.pangkat_terkini.tmt_pangkat) }}</dd>
          <dt>Nomor SK</dt><dd>{{ data.pangkat_terkini.no_sk ?? '-' }}</dd>
          <dt>Tanggal SK</dt><dd>{{ formatDate(data.pangkat_terkini.tgl_sk) }}</dd>
        </dl>
        <p v-else class="muted">Belum ada data pangkat.</p>
      </section>
    </div>

    <div class="grid grid-2">
      <section class="card">
        <h2>Jadwal kenaikan pangkat</h2>
        <template v-if="data.kalkulasi_kp">
          <dl class="kv">
            <dt>Status</dt><dd><StatusBadge :status="data.kalkulasi_kp.status_kelayakan" /></dd>
            <dt>Pangkat tujuan</dt><dd>{{ data.kalkulasi_kp.pangkat_tujuan }}</dd>
            <dt>Periode dasar (TMT)</dt><dd>{{ data.kalkulasi_kp.periode_dasar }}</dd>
            <dt>Periode jatuh tempo</dt><dd>{{ data.kalkulasi_kp.periode_jatuh_tempo }}</dd>
            <dt>Tanggal jatuh tempo</dt><dd>{{ formatDate(data.kalkulasi_kp.tgl_jatuh_tempo) }}</dd>
            <dt>Batas pengajuan</dt><dd>{{ formatDate(data.kalkulasi_kp.batas_pengajuan) }}</dd>
            <dt>Pengurangan</dt><dd>{{ data.kalkulasi_kp.total_pengurangan_periode }} periode</dd>
          </dl>
          <ul v-if="pengurangan.length" class="reductions">
            <li v-for="p in pengurangan" :key="p">{{ p }}</li>
          </ul>
        </template>
        <p v-else class="muted">Jadwal belum dihitung.</p>
      </section>

      <section class="card">
        <h2>Kontak dan akun</h2>
        <dl class="kv">
          <dt>Nama panggilan</dt><dd>{{ data.nama_panggilan ?? '-' }}</dd>
          <dt>WhatsApp</dt><dd>{{ data.no_wa ?? '-' }}</dd>
          <dt>Email</dt><dd>{{ data.email ?? '-' }}</dd>
          <dt>Alamat</dt><dd>{{ data.alamat ?? '-' }}</dd>
          <dt>Akun SIKP</dt><dd>{{ !data.akun ? 'Belum ada' : data.akun.aktif ? 'Aktif' : 'Nonaktif' }}</dd>
          <dt>Terakhir masuk</dt><dd>{{ data.akun?.terakhir_login ? formatDateTime(data.akun.terakhir_login) : 'Belum pernah' }}</dd>
        </dl>
        <p v-if="!data.no_wa" class="alert warn" style="margin: 1rem 0 0">Nomor WhatsApp kosong: pengingat otomatis tidak dapat dikirim.</p>
      </section>
    </div>

    <section class="card">
      <h2>Riwayat pangkat</h2>
      <div class="table-wrap">
        <table class="responsive">
          <thead><tr><th>Pangkat</th><th>TMT</th><th>No. SK</th><th>Tgl SK</th><th>Jenis</th></tr></thead>
          <tbody>
            <tr v-for="r in data.riwayat_pangkat" :key="r.id">
              <td data-label="Pangkat">{{ r.pangkat?.nama ?? r.pangkat_id }}</td>
              <td data-label="TMT">{{ formatDate(r.tmt_pangkat) }}</td>
              <td data-label="No. SK">{{ r.no_sk ?? '-' }}</td>
              <td data-label="Tgl SK">{{ formatDate(r.tgl_sk) }}</td>
              <td data-label="Jenis">{{ r.jenis_kenaikan ? labelStatus(r.jenis_kenaikan) : '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="!data.riwayat_pangkat.length" class="empty">Belum ada riwayat pangkat.</p>
    </section>

    <div class="grid grid-2">
      <section class="card">
        <h2>Pendidikan umum</h2>
        <div v-for="p in data.pendidikan" :key="p.id" class="list-row">
          <div>
            <strong>{{ p.jenjang }} {{ p.gelar }}</strong>
            <div class="meta">{{ p.institusi }} · {{ p.tahun_lulus }}</div>
            <small v-if="p.used_for_reduction_at" class="meta">Sudah dipakai untuk pengurangan ({{ formatDate(p.used_for_reduction_at) }})</small>
          </div>
          <StatusBadge :status="p.status" />
        </div>
        <p v-if="!data.pendidikan.length" class="empty">Belum ada data pendidikan.</p>
      </section>
      <section class="card">
        <h2>Kejuruan (Dikjur)</h2>
        <div v-for="k in data.kejuruan" :key="k.id" class="list-row">
          <div>
            <strong>{{ k.nama_kejuruan }}</strong>
            <div class="meta">{{ k.penyelenggara }} · {{ formatDate(k.tanggal_lulus) }}</div>
            <small v-if="k.used_for_reduction_at" class="meta">Sudah dipakai untuk pengurangan ({{ formatDate(k.used_for_reduction_at) }})</small>
          </div>
          <StatusBadge :status="k.status" />
        </div>
        <p v-if="!data.kejuruan.length" class="empty">Belum ada data kejuruan.</p>
      </section>
    </div>

    <section class="card">
      <h2>Usulan kenaikan pangkat</h2>
      <RouterLink v-for="u in data.usulan_kp" :key="u.id" :to="`/usulan/${u.id}`" class="list-row">
        <div>
          <strong>{{ u.nomor_surat_usulan ?? 'Belum bernomor surat' }}</strong>
          <div class="meta">Dibuat {{ formatDate(u.created_at) }}</div>
        </div>
        <StatusBadge :status="u.status" />
      </RouterLink>
      <p v-if="!data.usulan_kp.length" class="empty">Belum ada usulan.</p>
    </section>
    <p class="note">
      Data identitas resmi, pangkat, TMT, dan pendidikan hanya dapat diubah oleh Bagian SDM.
      <RouterLink v-if="isSelf" to="/pengajuan-data">Ajukan Dikjur atau gelar baru</RouterLink>
    </p>

    <BaseModal v-if="editing" title="Ubah biodata umum" @close="editing = false">
      <form novalidate @submit.prevent="submit">
        <div v-if="save.error.value" class="alert error">{{ save.error.value }}</div>
        <div class="field">
          <label for="np">Nama panggilan</label>
          <input id="np" v-model="form.nama_panggilan" />
          <span v-if="errors.nama_panggilan || save.fieldErrors.value.nama_panggilan" class="err">{{ errors.nama_panggilan || save.fieldErrors.value.nama_panggilan }}</span>
        </div>
        <div class="field">
          <label for="wa">Nomor WhatsApp</label>
          <input id="wa" v-model="form.no_wa" inputmode="tel" placeholder="081234567890" />
          <span v-if="errors.no_wa || save.fieldErrors.value.no_wa" class="err">{{ errors.no_wa || save.fieldErrors.value.no_wa }}</span>
        </div>
        <div class="field">
          <label for="em">Email</label>
          <input id="em" v-model="form.email" type="email" inputmode="email" />
          <span v-if="errors.email || save.fieldErrors.value.email" class="err">{{ errors.email || save.fieldErrors.value.email }}</span>
        </div>
        <div class="field">
          <label for="al">Alamat</label>
          <textarea id="al" v-model="form.alamat" rows="3" />
          <span v-if="errors.alamat || save.fieldErrors.value.alamat" class="err">{{ errors.alamat || save.fieldErrors.value.alamat }}</span>
        </div>
        <div class="form-actions">
          <button class="btn" type="submit" :disabled="save.loading.value">{{ save.loading.value ? 'Menyimpan…' : 'Simpan' }}</button>
          <button class="btn secondary" type="button" @click="editing = false">Batal</button>
        </div>
      </form>
    </BaseModal>
  </template>
</template>

<style scoped>
.reductions { margin: 0.75rem 0 0; padding: 0.75rem 0.75rem 0.75rem 2rem; font-size: var(--fs-sm); background: var(--sunken); border-radius: var(--radius); }
</style>
