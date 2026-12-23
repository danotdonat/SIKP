import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import type { Role } from '@/api/types'

declare module 'vue-router' {
  interface RouteMeta {
    public?: boolean
    roles?: Role[]
    requiresPersonel?: boolean
    title?: string
  }
}

const STAFF: Role[] = ['superadmin', 'admin_sdm', 'pimpinan']
const SDM: Role[] = ['superadmin', 'admin_sdm']

const routes: RouteRecordRaw[] = [
  { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { public: true, title: 'Masuk' } },
  { path: '/ganti-password', name: 'change-password', component: () => import('@/views/ChangePasswordView.vue'), meta: { title: 'Ganti Kata Sandi' } },
  {
    path: '/',
    component: () => import('@/components/AppLayout.vue'),
    children: [
      { path: '', name: 'dashboard', component: () => import('@/views/DashboardView.vue'), meta: { title: 'Beranda' } },
      { path: 'profil', name: 'profil', component: () => import('@/views/ProfilView.vue'), meta: { title: 'Profil Saya', requiresPersonel: true } },
      { path: 'personel', name: 'personel', component: () => import('@/views/PersonelListView.vue'), meta: { title: 'Data Personel', roles: STAFF } },
      { path: 'personel/import', name: 'personel-import', component: () => import('@/views/ImportExcelView.vue'), meta: { title: 'Impor Excel', roles: SDM } },
      { path: 'personel/tambah', name: 'personel-tambah', component: () => import('@/views/PersonelCreateView.vue'), meta: { title: 'Tambah Personel', roles: SDM } },
      { path: 'personel/:id', name: 'personel-detail', component: () => import('@/views/PersonelDetailView.vue'), meta: { title: 'Detail Personel' } },
      { path: 'jadwal', name: 'jadwal', component: () => import('@/views/JadwalView.vue'), meta: { title: 'Jadwal Jatuh Tempo' } },
      { path: 'simulasi', name: 'simulasi', component: () => import('@/views/SimulasiView.vue'), meta: { title: 'Simulasi MDDP' } },
      { path: 'pengajuan-data', name: 'pengajuan', component: () => import('@/views/PengajuanDataView.vue'), meta: { title: 'Pengajuan Dikjur & Gelar' } },
      { path: 'usulan', name: 'usulan', component: () => import('@/views/UsulanListView.vue'), meta: { title: 'Usulan Kenaikan Pangkat' } },
      { path: 'usulan/:id', name: 'usulan-detail', component: () => import('@/views/UsulanDetailView.vue'), meta: { title: 'Detail Usulan' } },
      { path: 'notifikasi', name: 'notifikasi', component: () => import('@/views/NotifikasiView.vue'), meta: { title: 'Notifikasi' } },
      { path: 'notifikasi/logs', name: 'notifikasi-logs', component: () => import('@/views/NotifikasiLogsView.vue'), meta: { title: 'Log WhatsApp', roles: SDM } },
      { path: 'audit-logs', name: 'audit', component: () => import('@/views/AuditLogView.vue'), meta: { title: 'Jejak Audit', roles: SDM } },
      { path: 'master', name: 'master', component: () => import('@/views/MasterDataView.vue'), meta: { title: 'Master & Aturan' } },
      { path: 'akun', name: 'akun', component: () => import('@/views/AkunView.vue'), meta: { title: 'Akun' } },
      { path: 'terlarang', name: 'forbidden', component: () => import('@/views/ForbiddenView.vue'), meta: { title: 'Akses Ditolak' } },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.public) {
    return auth.isAuthenticated && to.name === 'login' ? { name: 'dashboard' } : true
  }
  if (!auth.isAuthenticated) {
    return { name: 'login', query: to.fullPath !== '/' ? { redirect: to.fullPath } : undefined }
  }
  // FR-04: akun dengan password awal wajib ganti kata sandi sebelum memakai fitur lain.
  if (auth.user?.must_change_password && to.name !== 'change-password') {
    return { name: 'change-password' }
  }
  // Pembatasan di frontend hanya untuk kenyamanan navigasi; otorisasi sebenarnya tetap di server (NFR-04).
  if (to.meta.roles && !auth.hasAnyRole(...to.meta.roles)) {
    return { name: 'forbidden' }
  }
  if (to.meta.requiresPersonel && !auth.isPersonel) {
    return { name: 'dashboard' }
  }
  return true
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · SIKP Polres` : 'SIKP Polres'
})

export default router
