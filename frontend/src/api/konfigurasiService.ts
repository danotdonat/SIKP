import { http } from './http'
import type { AturanUnggah } from './types'

export const konfigurasiService = {
  unggahan: () => http.get<{ lampiran: AturanUnggah; impor: AturanUnggah }>('/konfigurasi/unggahan'),
}
