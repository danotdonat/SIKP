import { ref } from 'vue'
import { ApiError } from '@/api/http'

/** Pembungkus status loading/error untuk pemanggilan service API di halaman. */
export function useAsync<T, A extends unknown[]>(fn: (...args: A) => Promise<T>) {
  const loading = ref(false)
  const error = ref<string | null>(null)
  const errorCode = ref<string | null>(null)
  const fieldErrors = ref<Record<string, string>>({})

  async function run(...args: A): Promise<T | undefined> {
    loading.value = true
    error.value = null
    errorCode.value = null
    fieldErrors.value = {}
    try {
      return await fn(...args)
    } catch (e) {
      if (e instanceof ApiError) {
        error.value = e.message
        errorCode.value = e.code
        fieldErrors.value = e.fieldErrors()
      } else {
        error.value = (e as Error)?.message ?? 'Terjadi kesalahan tak terduga.'
      }
      return undefined
    } finally {
      loading.value = false
    }
  }

  return { loading, error, errorCode, fieldErrors, run }
}

/** Ubah hasil validasi Zod menjadi peta pesan per field. */
export function zodErrors(issues: Array<{ path: PropertyKey[]; message: string }>): Record<string, string> {
  const out: Record<string, string> = {}
  for (const i of issues) {
    const key = String(i.path[0] ?? '_')
    if (!out[key]) out[key] = i.message
  }
  return out
}
