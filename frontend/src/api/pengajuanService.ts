import { http, requestBlob } from './http'
import type { PengajuanItem, ReviewResult } from './types'

export interface PengajuanQuery {
  status?: string
  jenis?: string
  search?: string
  page?: number
  per_page?: number
}

export interface PengajuanPayload {
  jenis: 'KEJURUAN' | 'GELAR_PENDIDIKAN'
  nama: string
  penyelenggara_institusi: string
  tanggal_lulus: string
  jenjang?: string
  lampiran_file?: File | null
}

export const pengajuanService = {
  list: (q: PengajuanQuery = {}) => http.get<PengajuanItem[]>('/pengajuan-data', { ...q }),
  create: (p: PengajuanPayload) => {
    const fd = new FormData()
    fd.append('jenis', p.jenis)
    fd.append('nama', p.nama)
    fd.append('penyelenggara_institusi', p.penyelenggara_institusi)
    fd.append('tanggal_lulus', p.tanggal_lulus)
    if (p.jenjang) fd.append('jenjang', p.jenjang)
    if (p.lampiran_file) fd.append('lampiran_file', p.lampiran_file)
    return http.post<{ pengajuan_id: number; jenis: string; status: string; created_at: string }>('/pengajuan-data', fd)
  },
  // `jenis` wajib dikirim karena ID kejuruan dan pendidikan berasal dari dua tabel berbeda
  // dan bisa bernilai sama.
  review: (id: number, jenis: string, action: 'APPROVE' | 'REJECT', catatan?: string) =>
    http.post<ReviewResult>(`/pengajuan-data/${id}/review`, { action, catatan, jenis }),
  lampiran: (id: number, jenis: string) => requestBlob(`/pengajuan-data/${id}/file`, { jenis }),
}
