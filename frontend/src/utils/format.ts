import type { Role, StatusUsulan } from '@/api/types'

const dateFmt = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
const dateTimeFmt = new Intl.DateTimeFormat('id-ID', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

export function formatDate(value?: string | null): string {
  if (!value || value.startsWith('1970')) return '-'
  const d = new Date(value.length === 10 ? `${value}T00:00:00` : value)
  return isNaN(d.getTime()) ? value : dateFmt.format(d)
}

export function formatDateTime(value?: string | null): string {
  if (!value) return '-'
  const d = new Date(value)
  return isNaN(d.getTime()) ? value : dateTimeFmt.format(d)
}

export const ROLE_LABEL: Record<Role, string> = {
  superadmin: 'Superadmin TIK',
  admin_sdm: 'Admin SDM',
  pimpinan: 'Pimpinan',
  personel: 'Personel',
}

export const STATUS_USULAN_LABEL: Record<StatusUsulan, string> = {
  DRAFT: 'Draf',
  DIAJUKAN: 'Diajukan',
  DIPERIKSA_SDM: 'Diperiksa SDM',
  PERLU_PERBAIKAN: 'Perlu Perbaikan',
  DITERUSKAN: 'Diteruskan ke Polda',
  SELESAI: 'Selesai (SK Terbit)',
  DITOLAK: 'Ditolak',
}

/** Urutan tahapan normal usulan untuk bilah pelacak status. */
export const USULAN_STEPS: StatusUsulan[] = ['DRAFT', 'DIAJUKAN', 'DIPERIKSA_SDM', 'DITERUSKAN', 'SELESAI']

/**
 * Transisi status yang diizinkan untuk staf SDM. Harus selaras dengan state machine di
 * UsulanKpController agar tombol yang tampil tidak berujung error 422.
 */
export const SDM_TRANSITIONS: Record<StatusUsulan, StatusUsulan[]> = {
  DRAFT: ['DIAJUKAN'],
  DIAJUKAN: ['DIPERIKSA_SDM', 'PERLU_PERBAIKAN', 'DITOLAK'],
  DIPERIKSA_SDM: ['DITERUSKAN', 'PERLU_PERBAIKAN', 'DITOLAK'],
  PERLU_PERBAIKAN: ['DIAJUKAN', 'DITOLAK'],
  DITERUSKAN: ['SELESAI', 'DITOLAK'],
  SELESAI: [],
  DITOLAK: [],
}

export const KELAYAKAN_LABEL: Record<string, string> = {
  SIAP_DIUSULKAN: 'Siap Diusulkan',
  BELUM_WAKTUNYA: 'Belum Waktunya',
  MENTOK_JENJANG: 'Butuh Dikbang',
}

export function statusTone(status?: string | null): 'ok' | 'warn' | 'bad' | 'info' | 'muted' {
  switch (status) {
    case 'SELESAI':
    case 'DISETUJUI':
    case 'SIAP_DIUSULKAN':
    case 'TERKIRIM':
    case 'AKTIF':
      return 'ok'
    case 'PERLU_PERBAIKAN':
    case 'DIAJUKAN':
    case 'DIPERIKSA_SDM':
    case 'PENDING':
      return 'warn'
    case 'DITOLAK':
    case 'GAGAL':
    case 'MENTOK_JENJANG':
      return 'bad'
    case 'DITERUSKAN':
      return 'info'
    default:
      return 'muted'
  }
}

export function labelStatus(status?: string | null): string {
  if (!status) return '-'
  return (
    (STATUS_USULAN_LABEL as Record<string, string>)[status] ??
    KELAYAKAN_LABEL[status] ??
    status.replace(/_/g, ' ').toLowerCase().replace(/\b\w/g, (c) => c.toUpperCase())
  )
}

export function detailPengurangan(v: string[] | string | null | undefined): string[] {
  if (!v) return []
  if (Array.isArray(v)) return v
  try {
    const parsed = JSON.parse(v)
    return Array.isArray(parsed) ? parsed : [String(parsed)]
  } catch {
    return [v]
  }
}
