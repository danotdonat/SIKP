import { z } from 'zod'

const tanggal = z.string().min(1, 'Tanggal wajib diisi.').regex(/^\d{4}-\d{2}-\d{2}$/, 'Format tanggal harus YYYY-MM-DD.')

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

const sudahLewat = (v: string) => new Date(v) <= new Date()

/** Harus selaras dengan StorePersonelRequest di backend. */
export const personelSchema = biodataSchema
  .extend({
    nrp: z.string().trim().regex(/^\d{6,20}$/, 'NRP harus berupa angka (6-20 digit).'),
    nama_lengkap: z.string().trim().min(1, 'Nama lengkap wajib diisi.').max(150, 'Nama lengkap maksimal 150 karakter.'),
    tgl_lahir: tanggal.refine(sudahLewat, 'Tanggal lahir harus sebelum hari ini.'),
    jk: z.enum(['L', 'P'], { message: 'Jenis kelamin wajib dipilih.' }),
    satuan_kerja_id: z.number({ message: 'Satuan kerja wajib dipilih.' }),
    jabatan: z.string().trim().min(1, 'Jabatan wajib diisi.').max(150, 'Jabatan maksimal 150 karakter.'),
    status_dinas: z.enum(['AKTIF', 'MUTASI', 'PENSIUN']),
    pangkat_id: z.number({ message: 'Pangkat wajib dipilih.' }),
    tmt_pangkat: tanggal.refine(sudahLewat, 'TMT pangkat tidak boleh di masa depan.'),
    no_sk: z.string().trim().min(1, 'Nomor SK pangkat wajib diisi.').max(100, 'Nomor SK maksimal 100 karakter.'),
    tgl_sk: tanggal.refine(sudahLewat, 'Tanggal SK tidak boleh di masa depan.'),
  })
  .refine((v) => v.tmt_pangkat > v.tgl_lahir, { path: ['tmt_pangkat'], message: 'TMT pangkat harus setelah tanggal lahir.' })
  .refine((v) => v.tgl_sk > v.tgl_lahir, { path: ['tgl_sk'], message: 'Tanggal SK harus setelah tanggal lahir.' })

export const pengajuanSchema = z.object({
  jenis: z.enum(['KEJURUAN', 'GELAR_PENDIDIKAN'], { message: 'Pilih jenis pengajuan.' }),
  nama: z.string().trim().min(3, 'Nama kejuruan/gelar wajib diisi.').max(150),
  penyelenggara_institusi: z.string().trim().min(3, 'Penyelenggara/institusi wajib diisi.').max(150),
  tanggal_lulus: tanggal.refine((v) => new Date(v) <= new Date(), 'Tanggal lulus tidak boleh di masa depan.'),
  jenjang: z.string().optional(),
})

export const simulasiSchema = z.object({
  pangkat_asal_id: z.number({ message: 'Pangkat asal wajib dipilih.' }).int().positive('Pangkat asal wajib dipilih.'),
  tmt_pangkat: tanggal,
  jumlah_dikjur: z.number().int().min(0).max(10),
  memiliki_gelar_s1: z.boolean(),
})
