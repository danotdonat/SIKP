import { http } from './http'
import type { PersonelDashboard, StaffDashboard } from './types'

export const dashboardService = {
  summary: () => http.get<StaffDashboard | PersonelDashboard>('/dashboard/summary'),
}
