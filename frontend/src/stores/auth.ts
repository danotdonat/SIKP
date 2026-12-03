import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authService } from '@/api/authService'
import { tokenStorage } from '@/api/http'
import type { AuthUser, Role } from '@/api/types'

const USER_KEY = 'sikp_user'

function loadUser(): AuthUser | null {
  const raw = sessionStorage.getItem(USER_KEY) ?? localStorage.getItem(USER_KEY)
  if (!raw) return null
  try {
    return JSON.parse(raw) as AuthUser
  } catch {
    return null
  }
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(tokenStorage.get() ? loadUser() : null)
  const remember = ref(!!localStorage.getItem(USER_KEY))

  const isAuthenticated = computed(() => !!user.value && !!tokenStorage.get())
  const role = computed<Role | null>(() => user.value?.role ?? null)
  const isStaff = computed(() => hasAnyRole('superadmin', 'admin_sdm', 'pimpinan'))
  const isSdm = computed(() => hasAnyRole('superadmin', 'admin_sdm'))
  const isPersonel = computed(() => !!user.value?.personel)

  function hasAnyRole(...roles: Role[]): boolean {
    const owned = user.value?.roles?.length ? user.value.roles : user.value ? [user.value.role] : []
    return owned.some((r) => roles.includes(r))
  }

  function persist() {
    sessionStorage.removeItem(USER_KEY)
    localStorage.removeItem(USER_KEY)
    if (user.value) (remember.value ? localStorage : sessionStorage).setItem(USER_KEY, JSON.stringify(user.value))
  }

  async function login(nrp: string, password: string, rememberMe: boolean) {
    const res = await authService.login(nrp, password)
    remember.value = rememberMe
    tokenStorage.set(res.data.token, rememberMe)
    user.value = res.data.user
    persist()
    return res.data.user
  }

  function markPasswordChanged() {
    if (user.value) {
      user.value = { ...user.value, must_change_password: false }
      persist()
    }
  }

  function clear() {
    tokenStorage.clear()
    user.value = null
    persist()
  }

  async function logout() {
    try {
      await authService.logout()
    } catch {
      // Token mungkin sudah kedaluwarsa; tetap bersihkan sesi lokal.
    }
    clear()
  }

  return { user, role, isAuthenticated, isStaff, isSdm, isPersonel, hasAnyRole, login, logout, clear, markPasswordChanged }
})
