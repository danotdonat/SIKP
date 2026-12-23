import { http } from './http'
import type { BiodataPayload, ImportPreview, PersonelBaru, PersonelBaruResult, PersonelDetail, PersonelListItem } from './types'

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
  create: (payload: PersonelBaru) => http.post<PersonelBaruResult>('/personel', payload),
  update: (id: number | string, payload: BiodataPayload) => http.put<Record<string, unknown>>(`/personel/${id}`, payload),
  importPreview: (file: File) => {
    const fd = new FormData()
    fd.append('file', file)
    return http.post<ImportPreview>('/personel/import-excel/preview', fd)
  },
}
