<script setup lang="ts">
import { Plus } from 'lucide-vue-next'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usulanService } from '@/api/usulanService'
import { masterService } from '@/api/masterService'
import { personelService } from '@/api/personelService'
import type { ApiMeta } from '@/api/http'
import type { PersonelListItem, SatuanKerja, UsulanKp } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import BaseModal from '@/components/BaseModal.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDateTime, STATUS_USULAN_LABEL } from '@/utils/format'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToastStore()

const rows = ref<UsulanKp[]>([])
const meta = ref<ApiMeta | null>(null)
const satker = ref<SatuanKerja[]>([])
const filters = reactive({ status: (route.query.status as string) ?? '', search: '', satuan_kerja_id: '', page: 1, per_page: 15 })
const list = useAsync(usulanService.list)

const showCreate = ref(false)
const catatan = ref('')
const create = useAsync(usulanService.create)
// FR-75: Admin SDM dapat membuat usulan atas nama personel yang tidak bisa mengakses sistem.
const personelQuery = ref('')
const personelOptions = ref<PersonelListItem[]>([])
const selectedPersonel = ref<PersonelListItem | null>(null)

const hasActive = computed(() => auth.isPersonel && !auth.isStaff && rows.value.some((u) => !['SELESAI', 'DITOLAK'].includes(u.status)))
const canCreate = computed(() => (auth.isPersonel && !auth.isStaff) || auth.isSdm)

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

async function searchPersonel() {
  if (personelQuery.value.trim().length < 2) return
  const res = await personelService.list({ search: personelQuery.value.trim(), per_page: 10 }).catch(() => null)
  personelOptions.value = res?.data ?? []
}

function openCreate() {
  catatan.value = ''
  selectedPersonel.value = null
  personelOptions.value = []
  personelQuery.value = ''
  showCreate.value = true
}

async function submitCreate() {
  if (auth.isSdm && !auth.isPersonel && !selectedPersonel.value) {
    create.error.value = 'Pilih personel yang akan diusulkan.'
    return
  }
  const res = await create.run(catatan.value || undefined, auth.isSdm ? selectedPersonel.value?.id : undefined)
  if (!res) return
  toast.success(`Draf usulan dibuat (tujuan: ${res.data.pangkat_tujuan}). Lengkapi dokumen wajib lalu ajukan.`)
  showCreate.value = false
  router.push(`/usulan/${res.data.usulan_id}`)
}

onMounted(async () => {
  fetch()
  if (auth.isStaff) {
    const s = await masterService.satuanKerja().catch(() => null)
    if (s) satker.value = s.data
  }
})
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Usulan Kenaikan Pangkat</h1>
        <p v-if="auth.isStaff">Proses usulan: Diajukan → Diperiksa SDM → Diteruskan ke Polda → Selesai (SK terbit).</p>
        <p v-else>Buat usulan, unggah dokumen persyaratan, dan pantau statusnya.</p>
      </div>
      <button v-if="canCreate" class="btn" :disabled="hasActive" :title="hasActive ? 'Masih ada usulan aktif' : ''" @click="openCreate"><Plus :size="16" /> Buat usulan</button>
    </div>
    <p v-if="hasActive" class="alert info">Anda masih memiliki usulan aktif. Usulan baru dapat dibuat setelah usulan tersebut selesai atau ditolak.</p>

    <div class="card">
      <div v-if="auth.isStaff" class="filters">
        <div class="field">
          <label for="st">Status</label>
          <select id="st" v-model="filters.status" @change="applyFilters">
            <option value="">Semua status</option>
            <option v-for="(label, key) in STATUS_USULAN_LABEL" :key="key" :value="key">{{ label }}</option>
          </select>
        </div>
        <div class="field">
          <label for="sk">Satuan kerja</label>
          <select id="sk" v-model="filters.satuan_kerja_id" @change="applyFilters">
            <option value="">Semua satuan</option>
            <option v-for="s in satker" :key="s.id" :value="s.id">{{ s.nama }}</option>
          </select>
        </div>
        <div class="field">
          <label for="q">Cari nama / NRP</label>
          <input id="q" v-model="filters.search" type="search" @keyup.enter="applyFilters" @search="applyFilters" />
        </div>
      </div>

      <div v-if="list.error.value" class="alert error">{{ list.error.value }}</div>
      <div v-if="list.loading.value && !rows.length" class="spinner" />
      <div class="table-wrap">
        <table class="responsive">
          <thead>
            <tr><th>Dibuat</th><th v-if="auth.isStaff">Personel</th><th>Usulan</th><th>Dokumen</th><th>Status</th></tr>
          </thead>
          <tbody>
            <tr v-for="u in rows" :key="u.id" class="clickable" @click="router.push(`/usulan/${u.id}`)">
              <td data-label="Dibuat">{{ formatDateTime(u.created_at) }}</td>
              <td v-if="auth.isStaff" data-label="Personel">
                <strong>{{ u.personel?.nama_lengkap }}</strong><br /><small>{{ u.personel?.nrp }} · {{ u.personel?.satuan_kerja?.nama }}</small>
              </td>
              <td data-label="Usulan">
                {{ u.personel?.pangkat_terakhir?.pangkat?.nama ?? '-' }} → {{ u.jadwal_kp?.pangkat_tujuan?.nama ?? '-' }}
                <br /><small>Periode {{ u.jadwal_kp?.periode_jatuh_tempo ?? '-' }}<template v-if="u.nomor_surat_usulan"> · {{ u.nomor_surat_usulan }}</template></small>
              </td>
              <td data-label="Dokumen">{{ u.dokumen?.length ?? 0 }} / 3</td>
              <td data-label="Status"><StatusBadge :status="u.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="!list.loading.value && !rows.length" class="empty">Belum ada usulan.</p>
      <PaginationBar :meta="meta" @change="(p) => { filters.page = p; fetch() }" />
    </div>

    <BaseModal v-if="showCreate" title="Buat usulan kenaikan pangkat" @close="showCreate = false">
      <div v-if="create.error.value" class="alert error">{{ create.error.value }}</div>
      <template v-if="auth.isSdm && !auth.isPersonel">
        <div class="field">
          <label for="ps">Cari personel (nama / NRP)</label>
          <div class="actions nowrap">
            <input id="ps" v-model="personelQuery" @keyup.enter="searchPersonel" />
            <button class="btn secondary" type="button" @click="searchPersonel">Cari</button>
          </div>
        </div>
        <div v-if="personelOptions.length" class="options-list">
          <label v-for="p in personelOptions" :key="p.id" class="option" :class="{ selected: selectedPersonel?.id === p.id }">
            <input v-model="selectedPersonel" type="radio" :value="p" />
            <span><strong>{{ p.nama_lengkap }}</strong> <small class="num">{{ p.nrp }}</small></span>
            <small>{{ p.pangkat }} → {{ p.jadwal_kp_berikutnya?.pangkat_tujuan ?? '-' }}</small>
          </label>
        </div>
      </template>
      <p class="alert info">
        Data pangkat, TMT, dan jadwal diisi otomatis dari profil. Setelah draf dibuat, unggah dokumen wajib: SK pangkat terakhir, SMK, dan SKHP Propam.
      </p>
      <div class="field">
        <label for="cp">Catatan pemohon (opsional)</label>
        <textarea id="cp" v-model="catatan" rows="3" maxlength="500" />
      </div>
      <div class="form-actions">
        <button class="btn" :disabled="create.loading.value" @click="submitCreate">{{ create.loading.value ? 'Membuat…' : 'Buat draf usulan' }}</button>
        <button class="btn secondary" @click="showCreate = false">Batal</button>
      </div>
    </BaseModal>
  </div>
</template>

<style scoped>
.options-list { border: 1px solid var(--border); border-radius: var(--radius); margin: -0.25rem 0 1rem; max-height: 260px; overflow-y: auto; }
.option { display: grid; grid-template-columns: auto 1fr; gap: 0.1rem 0.65rem; align-items: center; padding: 0.6rem 0.75rem; cursor: pointer; font-size: var(--fs-sm); }
.option + .option { border-top: 1px solid var(--border); }
.option > small:last-child { grid-column: 2; font-size: var(--fs-xs); }
.option:hover { background: var(--sunken); }
.option.selected { background: var(--navy-tint); }
</style>
