/** Membuka blob (PDF/gambar) di tab baru; fallback unduh bila popup diblokir. */
export function openBlob(blob: Blob, filename = 'berkas') {
  const url = URL.createObjectURL(blob)
  const win = window.open(url, '_blank', 'noopener')
  if (!win) downloadBlob(blob, filename)
  setTimeout(() => URL.revokeObjectURL(url), 60_000)
}

export function downloadBlob(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 10_000)
}

/** Ekspor tabel sederhana ke CSV (dibuka Excel) untuk kebutuhan FR-25/FR-61. */
export function exportCsv(filename: string, headers: string[], rows: Array<Array<string | number | null | undefined>>) {
  const esc = (v: string | number | null | undefined) => {
    const s = v === null || v === undefined ? '' : String(v)
    return /[",;\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s
  }
  const content = [headers, ...rows].map((r) => r.map(esc).join(';')).join('\r\n')
  // BOM agar Excel membaca UTF-8 dengan benar
  downloadBlob(new Blob(['﻿' + content], { type: 'text/csv;charset=utf-8' }), filename)
}

export function labelUkuran(kb: number): string {
  return kb >= 1024 ? `${(kb / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB` : `${kb} KB`
}

export function labelFormat(format: string[]): string {
  return format.filter((f) => f !== 'jpeg').map((f) => f.toUpperCase()).join(', ')
}

export const acceptFormat = (format: string[]) => format.map((f) => `.${f}`).join(',')

/** Pesan kesalahan bila berkas melanggar aturan unggah server, atau null bila boleh dikirim. */
export function cekBerkas(file: File | null, aturan: { maks_kb: number; format: string[] }): string | null {
  if (!file) return 'Berkas wajib dipilih.'
  if (file.size > aturan.maks_kb * 1024) return `Ukuran berkas maksimal ${labelUkuran(aturan.maks_kb)}.`
  const ext = file.name.split('.').pop()?.toLowerCase() ?? ''
  if (!aturan.format.includes(ext)) return `Format berkas harus ${labelFormat(aturan.format)}.`
  return null
}
