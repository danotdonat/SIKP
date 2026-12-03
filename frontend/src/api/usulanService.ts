import { http, requestBlob } from './http'
import type { CreateUsulanResult, StatusUsulan, UsulanKp } from './types'

export interface UsulanQuery {
  page?: number
  per_page?: number
  status?: string
  search?: string
  satuan_kerja_id?: number | string
}

export const usulanService = {
  list: (q: UsulanQuery = {}) => http.get<UsulanKp[]>('/usulan-kp', { ...q }),
  show: (id: number | string) => http.get<UsulanKp>(`/usulan-kp/${id}`),
  create: (catatan_pemohon?: string, personel_id?: number) =>
    http.post<CreateUsulanResult>('/usulan-kp', { catatan_pemohon, personel_id }),
  uploadDokumen: (id: number, jenis_dokumen_kode: string, file: File, nama_dokumen?: string) => {
    const fd = new FormData()
    fd.append('jenis_dokumen_kode', jenis_dokumen_kode)
    if (nama_dokumen) fd.append('nama_dokumen', nama_dokumen)
    fd.append('file', file)
    return http.post<{ dokumen_id: number; jenis_dokumen_kode: string; nama_dokumen: string; original_filename: string }>(
      `/usulan-kp/${id}/dokumen`,
      fd,
    )
  },
  updateStatus: (id: number, payload: { status: StatusUsulan; nomor_surat_usulan?: string; catatan?: string; no_sk?: string; tmt_pangkat?: string }) =>
    http.patch<{ usulan_id: number; status: StatusUsulan; nomor_surat_usulan: string | null; catatan: string | null }>(
      `/usulan-kp/${id}/status`,
      payload,
    ),
  pdf: (id: number) => requestBlob(`/usulan-kp/${id}/pdf`),
  dokumenFile: (dokumenId: number) => requestBlob(`/usulan-kp/dokumen/${dokumenId}/file`),
}
