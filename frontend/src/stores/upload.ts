import { defineStore } from 'pinia'
import { ref } from 'vue'
import { konfigurasiService } from '@/api/konfigurasiService'
import type { AturanUnggah } from '@/api/types'

/**
 * Batas unggah dari server (.env backend). Nilai awal hanya dipakai bila server belum menjawab;
 * keputusan akhir tetap di validasi server.
 */
export const useUploadStore = defineStore('upload', () => {
  const lampiran = ref<AturanUnggah>({ maks_kb: 5120, format: ['pdf', 'jpg', 'jpeg', 'png'] })
  const impor = ref<AturanUnggah>({ maks_kb: 10240, format: ['xlsx', 'csv'] })
  let loaded = false

  async function load() {
    if (loaded) return
    const res = await konfigurasiService.unggahan().catch(() => null)
    if (!res) return
    lampiran.value = res.data.lampiran
    impor.value = res.data.impor
    loaded = true
  }

  return { lampiran, impor, load }
})
