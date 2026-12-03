import { http } from './http'
import type { JadwalItem, SimulasiPayload, SimulasiResult } from './types'

export const kalkulasiService = {
  simulasi: (payload: SimulasiPayload) => http.post<SimulasiResult>('/kalkulasi/simulasi', payload),
  jadwal: (q: { periode?: string; status_kelayakan?: string } = {}) => http.get<JadwalItem[]>('/kalkulasi/jadwal', q),
}
