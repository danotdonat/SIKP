<script setup lang="ts">
import { computed, ref, watch, type Component } from 'vue'
import {
  Bell, BookOpen, Calculator, CalendarClock, Database, FileInput, FileStack, GraduationCap, House,
  KeyRound, LogOut, Menu, MessageSquareText, ShieldCheck, UserPlus, UserRound, Users, X,
} from 'lucide-vue-next'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import type { Role } from '@/api/types'
import { ROLE_LABEL } from '@/utils/format'

interface NavItem {
  to: string
  label: string
  icon: Component
  roles?: Role[]
  personelOnly?: boolean
  mobile?: boolean
  short?: string
  group: 'utama' | 'proses' | 'master' | 'sistem' | 'akun'
}

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const drawer = ref(false)

const STAFF: Role[] = ['superadmin', 'admin_sdm', 'pimpinan']
const SDM: Role[] = ['superadmin', 'admin_sdm']

const allItems: NavItem[] = [
  { to: '/', label: 'Beranda', icon: House, mobile: true, group: 'utama' },
  { to: '/profil', label: 'Profil Saya', icon: UserRound, personelOnly: true, group: 'utama' },
  { to: '/notifikasi', label: 'Notifikasi', icon: Bell, group: 'utama' },
  { to: '/personel', label: 'Data Personel', short: 'Personel', icon: Users, roles: STAFF, mobile: true, group: 'proses' },
  { to: '/jadwal', label: 'Jatuh Tempo', icon: CalendarClock, mobile: true, group: 'proses' },
  { to: '/usulan', label: 'Usulan KP', icon: FileStack, mobile: true, group: 'proses' },
  { to: '/pengajuan-data', label: 'Dikjur & Gelar', icon: GraduationCap, group: 'proses' },
  { to: '/simulasi', label: 'Simulasi MDDP', icon: Calculator, group: 'proses' },
  { to: '/personel/tambah', label: 'Tambah Personel', icon: UserPlus, roles: SDM, group: 'master' },
  { to: '/personel/import', label: 'Impor Excel', icon: FileInput, roles: SDM, group: 'master' },
  { to: '/master', label: 'Master Data', icon: Database, roles: SDM, group: 'master' },
  // Halaman yang sama untuk peran tanpa hak kelola, isinya hanya aturan yang relevan.
  { to: '/master', label: 'Aturan Pangkat', icon: BookOpen, roles: ['pimpinan', 'personel'], group: 'proses' },
  { to: '/notifikasi/logs', label: 'Log WhatsApp', icon: MessageSquareText, roles: SDM, group: 'sistem' },
  { to: '/audit-logs', label: 'Jejak Audit', icon: ShieldCheck, roles: SDM, group: 'sistem' },
  { to: '/akun', label: 'Akun', icon: KeyRound, group: 'akun' },
]

const items = computed(() =>
  allItems.filter((i) => (!i.roles || auth.hasAnyRole(...i.roles)) && (!i.personelOnly || auth.isPersonel)),
)
// Pengelompokan menu hanya untuk tampilan; hak akses tetap mengikuti filter peran di atas.
const GROUP_LABEL = { utama: '', proses: 'Kenaikan pangkat', master: 'Kelola data', sistem: 'Pemantauan sistem', akun: '' } as const
// Superadmin TIK mengurus sistem, bukan entri data harian, jadi panel sistemnya tampil lebih dulu.
const GROUP_ORDER = computed<NavItem['group'][]>(() =>
  auth.role === 'superadmin' ? ['utama', 'sistem', 'master', 'proses', 'akun'] : ['utama', 'proses', 'master', 'sistem', 'akun'],
)
const groups = computed(() =>
  GROUP_ORDER.value
    .map((g) => ({ key: g, label: GROUP_LABEL[g], items: items.value.filter((i) => i.group === g) }))
    .filter((g) => g.items.length),
)
const displayName = computed(() => auth.user?.personel?.nama_lengkap ?? auth.user?.name ?? '')
const initials = computed(() =>
  displayName.value.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]?.toUpperCase()).join(''),
)

const mobileItems = computed(() => items.value.filter((i) => i.mobile).slice(0, 4))

function isActive(to: string) {
  if (to === '/') return route.path === '/'
  // Hindari "/personel" ikut aktif saat membuka "/personel/import"
  const exact = items.value.some((i) => i.to !== to && i.to.startsWith(to) && route.path.startsWith(i.to))
  return !exact && route.path.startsWith(to)
}

watch(() => route.fullPath, () => (drawer.value = false))

async function logout() {
  await auth.logout()
  router.replace({ name: 'login' })
}
</script>

<template>
  <div class="shell">
    <aside class="sidebar" :class="{ open: drawer }" aria-label="Menu utama">
      <div class="brand">
        <img :src="'/logo-polri.svg'" alt="Logo Polri" width="34" height="34" @error="(e) => ((e.target as HTMLImageElement).src = '/logo.svg')" />
        <div>
          <strong>SIKP Polres</strong>
          <small>Kenaikan pangkat personel</small>
        </div>
        <button class="btn ghost icon close-btn" aria-label="Tutup menu" @click="drawer = false"><X :size="20" /></button>
      </div>
      <nav>
        <div v-for="g in groups" :key="g.key" class="nav-group">
          <p v-if="g.label" class="nav-label">{{ g.label }}</p>
          <RouterLink v-for="i in g.items" :key="i.to" :to="i.to" class="nav-link" :class="{ active: isActive(i.to) }" :aria-current="isActive(i.to) ? 'page' : undefined">
            <component :is="i.icon" :size="18" :stroke-width="1.75" aria-hidden="true" />
            <span>{{ i.label }}</span>
          </RouterLink>
        </div>
      </nav>
      <div class="user-box">
        <span class="avatar" aria-hidden="true">{{ initials }}</span>
        <div class="who">
          <strong>{{ displayName }}</strong>
          <small>{{ auth.role ? ROLE_LABEL[auth.role] : '' }} · {{ auth.user?.nrp }}</small>
        </div>
        <button class="btn ghost icon" aria-label="Keluar" title="Keluar" @click="logout"><LogOut :size="18" :stroke-width="1.75" /></button>
      </div>
    </aside>
    <div v-if="drawer" class="scrim" @click="drawer = false" />

    <div class="main">
      <header class="topbar">
        <button class="btn ghost icon" aria-label="Buka menu" @click="drawer = true"><Menu :size="20" /></button>
        <strong class="title">{{ route.meta.title ?? 'SIKP' }}</strong>
        <RouterLink to="/notifikasi" class="btn ghost icon" aria-label="Notifikasi"><Bell :size="20" /></RouterLink>
      </header>
      <main>
        <RouterView />
      </main>
    </div>

    <nav class="bottom-nav" aria-label="Menu cepat">
      <RouterLink v-for="i in mobileItems" :key="i.to" :to="i.to" :class="{ active: isActive(i.to) }">
        <component :is="i.icon" :size="20" :stroke-width="1.75" aria-hidden="true" />
        <small>{{ i.short ?? i.label }}</small>
      </RouterLink>
      <button type="button" @click="drawer = true">
        <Menu :size="20" :stroke-width="1.75" aria-hidden="true" />
        <small>Menu</small>
      </button>
    </nav>
  </div>
</template>

<style scoped>
.shell { min-height: 100vh; }

.sidebar {
  position: fixed; inset: 0 auto 0 0; width: 264px; background: #fff; border-right: 1px solid var(--border);
  display: flex; flex-direction: column; z-index: 50; transform: translateX(-100%); transition: transform 0.2s ease;
  padding-bottom: env(safe-area-inset-bottom);
}
.sidebar.open { transform: translateX(0); }
.scrim { position: fixed; inset: 0; background: rgba(17, 24, 39, 0.4); z-index: 45; }

/* Garis emas tipis di bawah identitas: satu-satunya aksen emas di kerangka aplikasi. */
.brand { display: flex; gap: 0.7rem; align-items: center; padding: 1rem 1rem 0.95rem 1.25rem; border-bottom: 1px solid var(--border); box-shadow: inset 0 -2px 0 var(--gold); }
.brand img { object-fit: contain; flex-shrink: 0; }
.brand strong { display: block; font-size: 0.975rem; color: var(--navy); letter-spacing: -0.01em; }
.brand small { display: block; color: var(--muted); font-size: var(--fs-xs); }
.brand .close-btn { margin-left: auto; color: var(--muted); }

nav { flex: 1; overflow-y: auto; padding: 0.75rem 0.75rem 1rem; }
.nav-group + .nav-group { margin-top: 1rem; }
.nav-label { font-size: var(--fs-xs); font-weight: 600; color: var(--subtle); padding: 0 0.75rem; margin: 0 0 0.3rem; }
.nav-link {
  position: relative; display: flex; gap: 0.7rem; align-items: center; padding: 0.5rem 0.75rem; min-height: 40px;
  border-radius: var(--radius); color: var(--muted); font-size: var(--fs-sm); font-weight: 500;
}
.nav-link:hover { background: var(--sunken); color: var(--text); text-decoration: none; }
.nav-link.active { background: var(--navy-tint); color: var(--navy); font-weight: 600; }
.nav-link.active::before { content: ''; position: absolute; left: -0.75rem; top: 8px; bottom: 8px; width: 3px; border-radius: 0 2px 2px 0; background: var(--gold); }

.user-box { display: flex; align-items: center; gap: 0.65rem; padding: 0.85rem 0.75rem 0.85rem 1.25rem; border-top: 1px solid var(--border); }
.avatar { width: 36px; height: 36px; border-radius: 50%; display: grid; place-items: center; background: var(--navy); color: #fff; font-size: var(--fs-xs); font-weight: 700; flex-shrink: 0; letter-spacing: 0.02em; }
.who { min-width: 0; flex: 1; line-height: 1.3; }
.who strong { display: block; font-size: var(--fs-sm); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.who small { display: block; font-size: var(--fs-xs); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-box .btn { color: var(--muted); flex-shrink: 0; }
.user-box .btn:hover { color: var(--bad); background: var(--bad-bg); }

.main { padding-bottom: calc(68px + env(safe-area-inset-bottom)); }
.topbar {
  position: sticky; top: 0; z-index: 30; display: grid; grid-template-columns: 40px 1fr 40px; align-items: center; gap: 0.5rem;
  background: rgba(255, 255, 255, 0.96); border-bottom: 1px solid var(--border); padding: 0.4rem 0.5rem; min-height: 54px;
}
.topbar .title { font-size: var(--fs-md); font-weight: 600; text-align: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.bottom-nav {
  position: fixed; left: 0; right: 0; bottom: 0; z-index: 40; display: flex; background: #fff;
  border-top: 1px solid var(--border); padding-bottom: env(safe-area-inset-bottom);
}
.bottom-nav a, .bottom-nav button {
  position: relative; flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.15rem;
  padding: 0.4rem 0.2rem; min-height: 58px; color: var(--subtle); background: none; border: none; font: inherit; cursor: pointer;
}
.bottom-nav a.active { color: var(--navy); }
.bottom-nav a.active::before { content: ''; position: absolute; top: 0; left: 28%; right: 28%; height: 2px; border-radius: 0 0 2px 2px; background: var(--navy); }
.bottom-nav a.active small { font-weight: 600; }
.bottom-nav small { font-size: 0.6875rem; white-space: nowrap; color: inherit; }
.bottom-nav a:hover { text-decoration: none; }

@media (min-width: 1024px) {
  .sidebar { transform: none; }
  .scrim, .bottom-nav, .topbar, .close-btn { display: none; }
  .main { margin-left: 264px; padding-bottom: 0; }
}
</style>
