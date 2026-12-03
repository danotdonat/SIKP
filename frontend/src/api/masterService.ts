import { http } from './http'
import type { MddpRule, Pangkat, ReductionType, SatuanKerja } from './types'

export const masterService = {
  pangkat: () => http.get<Pangkat[]>('/master/pangkat'),
  mddpRules: () => http.get<MddpRule[]>('/master/mddp-rules'),
  reductionTypes: () => http.get<ReductionType[]>('/master/reduction-types'),
  satuanKerja: () => http.get<SatuanKerja[]>('/master/satuan-kerja'),
}
