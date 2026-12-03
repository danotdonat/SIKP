import { http } from './http'
import type { LoginResult, MeResult } from './types'

export const authService = {
  login: (nrp: string, password: string) => http.post<LoginResult>('/auth/login', { nrp, password }),
  me: () => http.get<MeResult>('/auth/me'),
  changePassword: (payload: { current_password: string; new_password: string; new_password_confirmation: string }) =>
    http.post<null>('/auth/change-password', payload),
  logout: () => http.post<null>('/auth/logout'),
}
