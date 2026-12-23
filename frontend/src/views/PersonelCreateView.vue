<script setup lang="ts">
import { ArrowLeft, Copy } from 'lucide-vue-next'
import { computed, onMounted, reactive, ref } from 'vue'
import { masterService } from '@/api/masterService'
import { personelService } from '@/api/personelService'
import type { Pangkat, PersonelBaruResult, SatuanKerja } from '@/api/types'
import { useAsync, zodErrors } from '@/composables/useAsync'
import { useToastStore } from '@/stores/toast'
import { personelSchema } from '@/utils/schemas'

const toast = useToastStore()
const pangkat = ref<Pangkat[]>([])
const satker = ref<SatuanKerja[]>([])
const masterError = ref<string | null>(null)
const save = useAsync(personelService.create)
const created = ref<PersonelBaruResult | null>(null)
const localErrors = ref<Record<string, string>>({})

const kosong = () => ({
  nrp: '', nama_lengkap: '', nama_panggilan: '', tgl_lahir: '', jk: '' as '' | 'L' | 'P',
  satuan_kerja_id: '' as '' | number, jabatan: '', status_dinas: 'AKTIF',
  pangkat_id: '' as '' | number, tmt_pangkat: '', no_sk: '', tgl_sk: '',
  no_wa: '', email: '', alamat: '',
})
const form = reactive(kosong())

const err = (k: string) => localErrors.value[k] || save.fieldErrors.value[k]
const golongan = computed(() => [...new Set(pangkat.value.map((p) => p.golongan))])

async function submit() {
  const parsed = personelSchema.safeParse(form)
  localErrors.value = parsed.success ? {} : zodErrors(parsed.error.issues)
  if (!parsed.success) {
    toast.error('Periksa kembali isian yang ditandai.')
    return
  }
  const v = parsed.data
  const res = await save.run({
    ...v,
    nama_panggilan: v.nama_panggilan || null,
    no_wa: v.no_wa || null,
    email: v.email || null,
    alamat: v.alamat || null,
  })
  if (!res) {
    toast.error(save.error.value ?? 'Personel gagal disimpan.')
    return
  }
  created.value = res.data
  window.scrollTo({ top: 0 })
}

function tambahLagi() {
  Object.assign(form, kosong())
  created.value = null
}

async function salin() {
  if (!created.value) return
  try {
    await navigator.clipboard.writeText(created.value.kata_sandi_awal)
    toast.success('Kata sandi awal disalin.')
  } catch {
    toast.error('Tidak dapat menyalin otomatis. Salin manual dari layar.')
  }
}

onMounted(async () => {
  try {
    const [p, s] = await Promise.all([masterService.pangkat(), masterService.satuanKerja()])
    pangkat.value = p.data
    satker.value = s.data
  } catch (e) {
    masterError.value = (e as Error).message
  }
})
</script>

<template>
  <div class="page">
    <RouterLink to="/personel" class="back-link"><ArrowLeft :size="16" /> Data personel</RouterLink>
    <div class="page-head">
      <div>
        <h1>Tambah personel</h1>
        <p>Data pangkat terakhir dipakai untuk menghitung jadwal kenaikan pangkat. Akun login dibuat otomatis dengan NRP sebagai nama pengguna.</p>
      </div>
    </div>

    <section v-if="created" class="card">
      <h2>Personel berhasil ditambahkan</h2>
      <dl class="kv">
        <dt>Nama</dt><dd>{{ created.nama_lengkap }}</dd>
        <dt>NRP (nama pengguna)</dt><dd class="num">{{ created.nrp }}</dd>
        <dt>Kata sandi awal</dt>
        <dd class="sandi"><code>{{ created.kata_sandi_awal }}</code><button class="btn secondary sm" type="button" @click="salin"><Copy :size="16" /> Salin</button></dd>
      </dl>
      <p class="alert warn" style="margin-top: 1rem">Kata sandi ini hanya ditampilkan sekali. Serahkan langsung kepada personel; sistem mewajibkan penggantian saat login pertama.</p>
      <div class="form-actions">
        <RouterLink :to="`/personel/${created.id}`" class="btn">Lihat detail personel</RouterLink>
        <button class="btn secondary" type="button" @click="tambahLagi">Tambah personel lain</button>
      </div>
    </section>

    <form v-else novalidate @submit.prevent="submit">
      <div v-if="masterError" class="alert error">Master data gagal dimuat: {{ masterError }}</div>
      <div v-if="save.error.value" class="alert error">{{ save.error.value }}</div>

      <section class="card">
        <h2>Identitas dinas</h2>
        <div class="form-grid">
          <div class="field">
            <label for="nrp">NRP</label>
            <input id="nrp" v-model="form.nrp" inputmode="numeric" autocomplete="off" />
            <span v-if="err('nrp')" class="err">{{ err('nrp') }}</span>
          </div>
          <div class="field">
            <label for="nama">Nama lengkap dan gelar</label>
            <input id="nama" v-model="form.nama_lengkap" autocomplete="off" />
            <span v-if="err('nama_lengkap')" class="err">{{ err('nama_lengkap') }}</span>
          </div>
          <div class="field">
            <label for="lahir">Tanggal lahir</label>
            <input id="lahir" v-model="form.tgl_lahir" type="date" />
            <span v-if="err('tgl_lahir')" class="err">{{ err('tgl_lahir') }}</span>
          </div>
          <div class="field">
            <label for="jk">Jenis kelamin</label>
            <select id="jk" v-model="form.jk">
              <option value="" disabled>Pilih jenis kelamin</option>
              <option value="L">Laki-laki</option>
              <option value="P">Perempuan</option>
            </select>
            <span v-if="err('jk')" class="err">{{ err('jk') }}</span>
          </div>
          <div class="field">
            <label for="satker">Satuan kerja</label>
            <select id="satker" v-model="form.satuan_kerja_id">
              <option value="" disabled>Pilih satuan kerja</option>
              <option v-for="s in satker" :key="s.id" :value="s.id">{{ s.nama }}</option>
            </select>
            <span v-if="err('satuan_kerja_id')" class="err">{{ err('satuan_kerja_id') }}</span>
          </div>
          <div class="field">
            <label for="jabatan">Jabatan</label>
            <input id="jabatan" v-model="form.jabatan" autocomplete="off" />
            <span v-if="err('jabatan')" class="err">{{ err('jabatan') }}</span>
          </div>
          <div class="field">
            <label for="status">Status dinas</label>
            <select id="status" v-model="form.status_dinas">
              <option value="AKTIF">Aktif</option>
              <option value="MUTASI">Mutasi</option>
              <option value="PENSIUN">Pensiun</option>
            </select>
            <span v-if="err('status_dinas')" class="err">{{ err('status_dinas') }}</span>
          </div>
        </div>
      </section>

      <section class="card">
        <h2>Pangkat terakhir</h2>
        <div class="form-grid">
          <div class="field">
            <label for="pangkat">Pangkat</label>
            <select id="pangkat" v-model="form.pangkat_id">
              <option value="" disabled>Pilih pangkat</option>
              <optgroup v-for="g in golongan" :key="g" :label="g">
                <option v-for="p in pangkat.filter((x) => x.golongan === g)" :key="p.id" :value="p.id">{{ p.nama }} ({{ p.kode }})</option>
              </optgroup>
            </select>
            <span v-if="err('pangkat_id')" class="err">{{ err('pangkat_id') }}</span>
          </div>
          <div class="field">
            <label for="tmt">TMT pangkat</label>
            <input id="tmt" v-model="form.tmt_pangkat" type="date" />
            <span v-if="err('tmt_pangkat')" class="err">{{ err('tmt_pangkat') }}</span>
          </div>
          <div class="field">
            <label for="sk">Nomor SK</label>
            <input id="sk" v-model="form.no_sk" autocomplete="off" />
            <span v-if="err('no_sk')" class="err">{{ err('no_sk') }}</span>
          </div>
          <div class="field">
            <label for="tglsk">Tanggal SK</label>
            <input id="tglsk" v-model="form.tgl_sk" type="date" />
            <span v-if="err('tgl_sk')" class="err">{{ err('tgl_sk') }}</span>
          </div>
        </div>
      </section>

      <section class="card">
        <h2>Kontak (opsional)</h2>
        <div class="form-grid">
          <div class="field">
            <label for="panggilan">Nama panggilan</label>
            <input id="panggilan" v-model="form.nama_panggilan" autocomplete="off" />
            <span v-if="err('nama_panggilan')" class="err">{{ err('nama_panggilan') }}</span>
          </div>
          <div class="field">
            <label for="wa">Nomor WhatsApp</label>
            <input id="wa" v-model="form.no_wa" inputmode="tel" autocomplete="off" />
            <span class="hint">Tanpa nomor ini, pengingat otomatis tidak dapat dikirim.</span>
            <span v-if="err('no_wa')" class="err">{{ err('no_wa') }}</span>
          </div>
          <div class="field">
            <label for="email">Email</label>
            <input id="email" v-model="form.email" type="email" autocomplete="off" />
            <span v-if="err('email')" class="err">{{ err('email') }}</span>
          </div>
          <div class="field">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" v-model="form.alamat" rows="2" />
            <span v-if="err('alamat')" class="err">{{ err('alamat') }}</span>
          </div>
        </div>
      </section>

      <div class="form-actions">
        <button class="btn" type="submit" :disabled="save.loading.value">{{ save.loading.value ? 'Menyimpan…' : 'Simpan personel' }}</button>
        <RouterLink to="/personel" class="btn secondary">Batal</RouterLink>
      </div>
    </form>
  </div>
</template>

<style scoped>
.form-grid { display: grid; gap: 0 1rem; }
@media (min-width: 768px) { .form-grid { grid-template-columns: 1fr 1fr; } }
.sandi { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; }
.sandi code { font-size: var(--fs-md); }
</style>
