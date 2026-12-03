import { z } from 'zod'

const tanggal = z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'Format tanggal harus YYYY-MM-DD.')

export const loginSchema = z.object({
  nrp: z.string().trim().min(1, 'NRP atau username wajib diisi.').max(50),
  password: z.string().min(1, 'Kata sandi wajib diisi.'),
})

export const changePasswordSchema = z
  .object({
    current_password: z.string().min(1, 'Kata sandi lama wajib diisi.'),
    // FR-01: minimal 12 karakter
    new_password: z
      .string()
      .min(12, 'Kata sandi baru minimal 12 karakter.')
      .regex(/[A-Z]/, 'Wajib mengandung huruf besar.')
      .regex(/[a-z]/, 'Wajib mengandung huruf kecil.')
      .regex(/[0-9]/, 'Wajib mengandung angka.'),
    new_password_confirmation: z.string(),
  })
  .refine((v) => v.new_password === v.new_password_confirmation, {
    path: ['new_password_confirmation'],
    message: 'Konfirmasi kata sandi tidak sama.',
  })
  .refine((v) => v.new_password !== v.current_password, {
    path: ['new_password'],
    message: 'Kata sandi baru harus berbeda dari yang lama.',
  })

export const biodataSchema = z.object({
  nama_panggilan: z.string().max(50, 'Nama panggilan maksimal 50 karakter.').optional().or(z.literal('')),
  no_wa: z
    .string()
    .regex(/^(\+62|62|0)8[0-9]{7,12}$/, 'Nomor WhatsApp tidak valid (contoh: 081234567890).')
    .optional()
    .or(z.literal('')),
  email: z.string().email('Format email tidak valid.').max(100).optional().or(z.literal('')),
  alamat: z.string().max(500, 'Alamat maksimal 500 karakter.').optional().or(z.literal('')),
})

const MAX_FILE = 5 * 1024 * 1024
const ALLOWED = ['application/pdf', 'image/jpeg', 'image/png']

export const fileSchema = z
  .instanceof(File, { message: 'Berkas wajib dipilih.' })
  .refine((f) => f.size <= MAX_FILE, 'Ukuran berkas maksimal 5 MB.')
  .refine((f) => ALLOWED.includes(f.type), 'Format berkas harus PDF, JPG, atau PNG.')

export const pengajuanSchema = z.object({
  jenis: z.enum(['KEJURUAN', 'GELAR_PENDIDIKAN'], { message: 'Pilih jenis pengajuan.' }),
  nama: z.string().trim().min(3, 'Nama kejuruan/gelar wajib diisi.').max(150),
  penyelenggara_institusi: z.string().trim().min(3, 'Penyelenggara/institusi wajib diisi.').max(150),
  tanggal_lulus: tanggal.refine((v) => new Date(v) <= new Date(), 'Tanggal lulus tidak boleh di masa depan.'),
  jenjang: z.string().optional(),
  lampiran_file: fileSchema,
})

export const simulasiSchema = z.object({
  pangkat_asal_id: z.number({ message: 'Pangkat asal wajib dipilih.' }).int().positive('Pangkat asal wajib dipilih.'),
  tmt_pangkat: tanggal,
  jumlah_dikjur: z.number().int().min(0).max(10),
  memiliki_gelar_s1: z.boolean(),
})
