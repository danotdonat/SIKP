<script setup lang="ts">
import { GraduationCap, UserRound } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { dashboardService } from '@/api/dashboardService'
import type { PersonelDashboard, StaffDashboard } from '@/api/types'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import StatusBadge from '@/components/StatusBadge.vue'
import StatusTracker from '@/components/StatusTracker.vue'
import { formatDate, formatDateTime, STATUS_USULAN_LABEL } from '@/utils/format'

const auth = useAuthStore()
const data = ref<StaffDashboard | PersonelDashboard | null>(null)
const { loading, error, run } = useAsync(dashboardService.summary)

const staff = computed(() => (data.value && data.value.role !== 'personel' ? (data.value as StaffDashboard) : null))
const personel = computed(() => (data.value && data.value.role === 'personel' ? (data.value as PersonelDashboard) : null))

const breakdown = computed(() => {
  if (!staff.value) return []
  const b = staff.value.usulan_status_breakdown
  const max = Math.max(1, ...Object.values(b))
  return Object.entries(b).map(([k, v]) => ({
    key: k,
    label: (STATUS_USULAN_LABEL as Record<string, string>)[k.toUpperCase()] ?? k,
    value: v,
    pct: Math.round((v / max) * 100),
  }))
})

// Personel dengan batas pengajuan yang sudah lewat tetap perlu ditindaklanjuti (Zero Missed Promotion).
const jadwalPesan = computed(() => {
  const j = personel.value?.jadwal_kp
  if (!j) return null
  if (j.status_kelayakan === 'MENTOK_JENJANG') return 'Pangkat Anda sudah batas jenjang. Kenaikan berikutnya memerlukan seleksi Dikbang.'
  if (j.sisa_hari_pengajuan < 0) return 'Batas pengajuan sudah terlewati. Segera hubungi Bagian SDM untuk diusulkan pada periode terdekat.'
  if (j.status_kelayakan === 'SIAP_DIUSULKAN') return 'Anda sudah masuk jendela pengajuan. Siapkan berkas dan buat usulan sekarang.'
  return 'Siapkan berkas lebih awal. Sistem akan mengingatkan Anda lewat WhatsApp menjelang batas pengajuan.'
})

// Pita semester (P1 = 1 Januari, P2 = 1 Juli) hanya untuk tampilan; nilainya dibaca dari periode hasil kalkulasi server.
const semester = computed(() => {
  const m = /P([12])\D*(\d{4})/.exec(personel.value?.jadwal_kp?.periode_jatuh_tempo ?? '')
  if (!m) return null
  return { year: m[2], due: Number(m[1]) }
})
const sisaTone = computed(() => {
  const n = personel.value?.jadwal_kp?.sisa_hari_pengajuan ?? 0
  return n < 0 ? 'bad' : n <= 14 ? 'warn' : ''
})

onMounted(async () => {
  const res = await run()
  if (res) data.value = res.data
})
</script>

<template>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>Halo, {{ auth.user?.personel?.nama_panggilan || auth.user?.personel?.nama_lengkap || auth.user?.name }}</h1>
        <p v-if="staff">Ringkasan kenaikan pangkat personel Polres.</p>
        <p v-else>Pantau jadwal dan status kenaikan pangkat Anda.</p>
      </div>
    </div>

    <div v-if="loading" class="spinner" />
    <div v-else-if="error" class="alert error">{{ error }}</div>

    <!-- ============ DASHBOARD STAF SDM / PIMPINAN ============ -->
    <template v-if="staff">
      <div class="stat-strip">
        <RouterLink to="/personel" class="stat"><div class="label">Personel aktif</div><div class="value">{{ staff.ringkasan.total_personel_aktif }}</div></RouterLink>
        <RouterLink to="/jadwal?status_kelayakan=SIAP_DIUSULKAN" class="stat"><div class="label">Siap diusulkan</div><div class="value">{{ staff.ringkasan.personel_siap_diusulkan }}</div></RouterLink>
        <RouterLink to="/usulan?status=DIAJUKAN" class="stat"><div class="label">Usulan menunggu verifikasi</div><div class="value">{{ staff.ringkasan.usulan_menunggu_verifikasi }}</div></RouterLink>
        <RouterLink to="/pengajuan-data?status=DIAJUKAN" class="stat"><div class="label">Pengajuan data menunggu</div><div class="value">{{ staff.ringkasan.pengajuan_data_menunggu }}</div></RouterLink>
      </div>

      <div class="grid grid-2 grid-main">
        <section class="card">
          <div class="card-head">
            <h2>Jatuh tempo terdekat</h2>
            <RouterLink to="/jadwal" class="btn ghost sm">Lihat semua</RouterLink>
          </div>
          <p v-if="!staff.jadwal_siap_diusulkan.length" class="empty">Belum ada personel di jendela pengajuan.</p>
          <RouterLink v-for="j in staff.jadwal_siap_diusulkan" :key="j.personel_id" :to="`/personel/${j.personel_id}`" class="list-row">
            <div>
              <strong>{{ j.nama }}</strong>
              <div class="meta">{{ j.pangkat_saat_ini }} → {{ j.pangkat_tujuan }} · {{ j.satuan_kerja }}</div>
            </div>
            <span class="badge" :class="j.sisa_hari < 0 ? 'bad' : j.sisa_hari <= 14 ? 'warn' : 'info'">
              {{ j.sisa_hari < 0 ? `Lewat ${-j.sisa_hari} hr` : `H-${j.sisa_hari}` }}
            </span>
          </RouterLink>
        </section>

        <section class="card">
          <div class="card-head"><h2>Status usulan kenaikan pangkat</h2></div>
          <div v-for="b in breakdown" :key="b.key" class="bar-row">
            <span>{{ b.label }}</span>
            <div class="bar-track"><div class="bar-fill" :style="{ width: b.pct + '%' }" /></div>
            <strong class="num">{{ b.value }}</strong>
          </div>
        </section>
      </div>

      <section v-if="staff.aktivitas_terbaru.length" class="card">
        <div class="card-head">
          <h2>Aktivitas terbaru</h2>
          <RouterLink v-if="auth.isSdm" to="/audit-logs" class="btn ghost sm">Jejak audit</RouterLink>
        </div>
        <div v-for="a in staff.aktivitas_terbaru" :key="a.id" class="list-row">
          <div><strong>{{ a.user_nrp ?? 'sistem' }}</strong> <span class="muted text-sm">{{ a.action }} · {{ a.table_name }}</span></div>
          <small class="num">{{ formatDateTime(a.created_at) }}</small>
        </div>
      </section>
    </template>

    <!-- ============ PORTAL PERSONEL (MOBILE FIRST) ============ -->
    <template v-if="personel">
      <div class="grid grid-2 grid-main">
        <section class="card schedule">
          <header class="schedule-head">
            <small>{{ personel.personel.nrp }} · {{ personel.personel.satuan_kerja }}</small>
            <h2>{{ personel.personel.pangkat }} {{ personel.personel.nama }}</h2>
          </header>
          <template v-if="personel.jadwal_kp">
            <div v-if="personel.jadwal_kp.status_kelayakan !== 'MENTOK_JENJANG'" class="schedule-body">
              <div class="countdown" :class="sisaTone">
                <span class="big">{{ Math.abs(personel.jadwal_kp.sisa_hari_pengajuan) }}</span>
                <span class="unit">{{ personel.jadwal_kp.sisa_hari_pengajuan < 0 ? 'hari lewat batas pengajuan' : 'hari menuju batas pengajuan' }}</span>
              </div>
              <dl class="kv compact">
                <dt>Pangkat tujuan</dt><dd>{{ personel.jadwal_kp.pangkat_tujuan }}</dd>
                <dt>Batas berkas</dt><dd>{{ formatDate(personel.jadwal_kp.batas_pengajuan) }}</dd>
                <dt>Jatuh tempo</dt><dd>{{ formatDate(personel.jadwal_kp.tgl_jatuh_tempo) }}</dd>
              </dl>
            </div>
            <div v-if="semester && personel.jadwal_kp.status_kelayakan !== 'MENTOK_JENJANG'" class="semester" aria-label="Periode jatuh tempo">
              <div :class="{ due: semester.due === 1 }"><span>Periode 1</span><strong>1 Januari {{ semester.year }}</strong></div>
              <div :class="{ due: semester.due === 2 }"><span>Periode 2</span><strong>1 Juli {{ semester.year }}</strong></div>
            </div>
            <p v-else-if="personel.jadwal_kp.status_kelayakan !== 'MENTOK_JENJANG'" class="schedule-note muted">Periode {{ personel.jadwal_kp.periode_jatuh_tempo }}</p>
            <p class="schedule-note">{{ jadwalPesan }}</p>
          </template>
          <p v-else class="schedule-note">Jadwal kenaikan pangkat Anda belum dihitung. Hubungi Bagian SDM.</p>
        </section>

        <section class="card">
          <div class="card-head">
            <h2>Usulan kenaikan pangkat</h2>
            <StatusBadge v-if="personel.usulan_aktif" :status="personel.usulan_aktif.status" />
          </div>
          <template v-if="personel.usulan_aktif">
            <StatusTracker :status="personel.usulan_aktif.status" />
            <p class="muted text-sm" style="margin: 1rem 0 0.75rem">Dibuat {{ formatDate(personel.usulan_aktif.tgl_pengajuan) }}</p>
            <p v-if="personel.usulan_aktif.catatan_sdm" class="alert info"><strong>Catatan SDM:</strong> {{ personel.usulan_aktif.catatan_sdm }}</p>
            <RouterLink :to="`/usulan/${personel.usulan_aktif.id}`" class="btn block">Buka usulan</RouterLink>
          </template>
          <template v-else>
            <p class="muted">Anda belum memiliki usulan kenaikan pangkat.</p>
            <RouterLink to="/usulan" class="btn block">Buat usulan</RouterLink>
          </template>
        </section>
      </div>

      <div class="grid grid-2">
        <RouterLink to="/pengajuan-data" class="card shortcut">
          <GraduationCap :size="20" :stroke-width="1.75" aria-hidden="true" />
          <div>
            <h3>Dikjur & Gelar</h3>
            <p class="muted text-sm mb-0">
              {{ personel.pengajuan_mandiri_menunggu }} pengajuan menunggu verifikasi SDM. Ajukan sertifikat atau ijazah baru untuk mengurangi masa tunggu.
            </p>
          </div>
        </RouterLink>
        <RouterLink to="/profil" class="card shortcut">
          <UserRound :size="20" :stroke-width="1.75" aria-hidden="true" />
          <div>
            <h3>Profil & Biodata</h3>
            <p class="muted text-sm mb-0">Perbarui nomor WhatsApp agar pengingat kenaikan pangkat sampai ke ponsel Anda.</p>
          </div>
        </RouterLink>
      </div>
    </template>
  </div>
</template>

<style scoped>
.bar-row { display: grid; grid-template-columns: minmax(110px, 38%) 1fr 2.25rem; gap: 0.75rem; align-items: center; font-size: var(--fs-sm); padding: 0.4rem 0; }
.bar-row span { color: var(--muted); }
.bar-row strong { text-align: right; }
.bar-track { height: 8px; background: #edf0f4; border-radius: 2px; overflow: hidden; }
.bar-fill { height: 100%; background: var(--navy); border-radius: 2px; min-width: 2px; }

/* Kartu jadwal personel: elemen utama portal personel. */
.schedule { padding: 0; overflow: hidden; }
.schedule-head { background: var(--navy-ink); color: #fff; padding: 1rem 1.25rem; border-bottom: 2px solid var(--gold); }
.schedule-head small { color: #c3cfe0; font-size: var(--fs-xs); }
.schedule-head h2 { color: #fff; margin: 0.15rem 0 0; font-size: var(--fs-lg); }
.schedule-body { display: grid; gap: 1rem; padding: 1.25rem; }
@media (min-width: 560px) { .schedule-body { grid-template-columns: auto 1fr; align-items: center; gap: 1.5rem; } }
.countdown { display: flex; flex-direction: column; color: var(--navy); }
.countdown .big { font-size: 3.5rem; font-weight: 700; line-height: 1; letter-spacing: -0.03em; font-variant-numeric: tabular-nums; }
.countdown .unit { font-size: var(--fs-sm); color: var(--muted); margin-top: 0.35rem; max-width: 16ch; }
.countdown.warn { color: var(--warn); }
.countdown.bad { color: var(--bad); }
.schedule-body dl { align-self: center; }
@media (min-width: 560px) { .schedule-body dl { padding-left: 1.5rem; border-left: 1px solid var(--border); } }

.semester { display: grid; grid-template-columns: 1fr 1fr; border-top: 1px solid var(--border); }
.semester div { padding: 0.75rem 1.25rem; display: flex; flex-direction: column; color: var(--subtle); }
.semester div + div { border-left: 1px solid var(--border); }
.semester span { font-size: var(--fs-xs); }
.semester strong { font-size: var(--fs-sm); }
.semester .due { background: var(--navy-tint); color: var(--navy); box-shadow: inset 0 3px 0 var(--navy); }
.schedule-note { margin: 0; padding: 0.9rem 1.25rem; border-top: 1px solid var(--border); font-size: var(--fs-sm); }

.shortcut { display: flex; gap: 0.9rem; align-items: flex-start; }
.shortcut > svg { color: var(--navy); flex-shrink: 0; margin-top: 0.1rem; }
.shortcut h3 { margin-bottom: 0.25rem; }
.shortcut:hover h3 { text-decoration: underline; }
</style>
