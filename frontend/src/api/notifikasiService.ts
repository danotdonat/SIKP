import { http } from './http'
import type { NotifikasiLog, NotifikasiSaya } from './types'

export const notifikasiService = {
  saya: () => http.get<NotifikasiSaya[]>('/notifikasi/saya'),
  logs: () => http.get<NotifikasiLog[]>('/notifikasi/logs'),
}
