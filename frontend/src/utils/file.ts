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
