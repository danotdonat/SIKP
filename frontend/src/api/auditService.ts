import { http } from './http'
import type { AuditLog } from './types'

export interface AuditQuery {
  page?: number
  per_page?: number
  action?: string
  table_name?: string
  user_id?: string
  tgl_mulai?: string
  tgl_selesai?: string
}

export const auditService = {
  list: (q: AuditQuery = {}) => http.get<AuditLog[]>('/audit-logs', { ...q }),
}
