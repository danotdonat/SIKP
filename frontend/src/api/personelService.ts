import { http } from './http'
import type { BiodataPayload, ImportPreview, PersonelDetail, PersonelListItem } from './types'

export interface PersonelQuery {
  page?: number
  per_page?: number
  search?: string
  satuan_kerja_id?: number | string
  status_dinas?: string
}

export const personelService = {
  list: (q: PersonelQuery = {}) => http.get<PersonelListItem[]>('/personel', { ...q }),
  show: (id: number | string) => http.get<PersonelDetail>(`/personel/${id}`),
  update: (id: number | string, payload: BiodataPayload) => http.put<Record<string, unknown>>(`/personel/${id}`, payload),
  importPreview: (file: File) => {
    const fd = new FormData()
    fd.append('file', file)
    return http.post<ImportPreview>('/personel/import-excel/preview', fd)
  },
}
