export type Role = 'superadmin' | 'admin_sdm' | 'pimpinan' | 'personel'

export type StatusKelayakan = 'SIAP_DIUSULKAN' | 'BELUM_WAKTUNYA' | 'MENTOK_JENJANG' | string
export type StatusUsulan =
  | 'DRAFT'
  | 'DIAJUKAN'
  | 'DIPERIKSA_SDM'
  | 'PERLU_PERBAIKAN'
  | 'DITERUSKAN'
  | 'SELESAI'
  | 'DITOLAK'
export type StatusPengajuan = 'DIAJUKAN' | 'DISETUJUI' | 'DITOLAK'

export interface LoginPersonel {
  id: number
  nama_lengkap: string
  nama_panggilan: string | null
  pangkat_saat_ini: string
  satuan_kerja: string
  jabatan: string | null
}

export interface AuthUser {
  id: number
  nrp: string
  name: string
  email: string | null
  role: Role
  roles: Role[]
  must_change_password: boolean
  personel: LoginPersonel | null
}

export interface LoginResult {
  token: string
  token_type: string
  expires_at: string
  user: AuthUser
}

export interface MeResult {
  user_id: number
  nrp: string
  name: string
  email: string | null
  role: Role
  roles: Role[]
  permissions: string[]
  personel: Record<string, unknown> | null
}

export interface Pangkat {
  id: number
  kode: string
  nama: string
  golongan: string
  urutan: number
  is_maks_jenjang: boolean
}

export interface MddpRule {
  id: number
  pangkat_asal_id: number
  pangkat_tujuan_id: number
  periode_min: number
  keterangan?: string | null
  sumber_juklak?: string | null
  sumber_regulasi?: string | null
  is_active: boolean
  pangkat_asal: Pangkat
  pangkat_tujuan: Pangkat
}

export interface AturanUnggah {
  maks_kb: number
  format: string[]
}

export interface PersonelBaru {
  nrp: string
  nama_lengkap: string
  nama_panggilan?: string | null
  tgl_lahir: string
  jk: 'L' | 'P'
  satuan_kerja_id: number
  jabatan: string
  status_dinas: string
  no_wa?: string | null
  email?: string | null
  alamat?: string | null
  pangkat_id: number
  tmt_pangkat: string
  no_sk: string
  tgl_sk: string
}

export interface PersonelBaruResult {
  id: number
  nrp: string
  nama_lengkap: string
  kata_sandi_awal: string
}

export interface ReductionType {
  id: number
  kode: string
  nama: string
  periode_dikurangi: number
  is_stackable: boolean
  maks_per_pangkat: number
}

export interface SatuanKerja {
  id: number
  kode: string
  nama: string
}

export interface StaffDashboard {
  role: Role
  ringkasan: {
    total_personel_aktif: number
    personel_siap_diusulkan: number
    usulan_menunggu_verifikasi: number
    pengajuan_data_menunggu: number
  }
  usulan_status_breakdown: Record<string, number>
  jadwal_siap_diusulkan: Array<{
    personel_id: number
    nrp: string
    nama: string
    satuan_kerja: string
    pangkat_saat_ini: string
    pangkat_tujuan: string
    batas_pengajuan: string
    sisa_hari: number
  }>
  aktivitas_terbaru: Array<{ id: number; user_nrp: string; action: string; table_name: string; created_at: string }>
}

export interface PersonelDashboard {
  role: 'personel'
  personel: { id: number; nrp: string; nama: string; pangkat: string; satuan_kerja: string }
  jadwal_kp: {
    pangkat_tujuan: string
    periode_jatuh_tempo: string
    tgl_jatuh_tempo: string | null
    batas_pengajuan: string | null
    sisa_hari_pengajuan: number
    status_kelayakan: StatusKelayakan
  } | null
  usulan_aktif: {
    id: number
    status: StatusUsulan
    nomor_surat: string | null
    tgl_pengajuan: string
    catatan_sdm: string | null
  } | null
  pengajuan_mandiri_menunggu: number
}

export interface JadwalBerikutnya {
  pangkat_tujuan: string
  periode_jatuh_tempo: string
  tgl_jatuh_tempo: string | null
  batas_pengajuan: string | null
  status_kelayakan: StatusKelayakan
}

export interface PersonelListItem {
  id: number
  nrp: string
  nama_lengkap: string
  pangkat: string
  tmt_pangkat: string
  satuan_kerja: string
  jabatan: string | null
  no_wa: string | null
  status_dinas: string
  jadwal_kp_berikutnya: JadwalBerikutnya | null
}

export interface RiwayatPangkat {
  id: number
  pangkat_id: number
  tmt_pangkat: string
  no_sk: string | null
  tgl_sk: string | null
  jenis_kenaikan?: string | null
  pangkat?: Pangkat
}

export interface PendidikanItem {
  id: number
  jenjang: string
  gelar: string
  institusi: string
  tahun_lulus: number
  status: StatusPengajuan
  used_for_reduction_at: string | null
}

export interface KejuruanItem {
  id: number
  nama_kejuruan: string
  penyelenggara: string
  tanggal_lulus: string
  status: StatusPengajuan
  used_for_reduction_at: string | null
}

export interface PersonelDetail {
  id: number
  nrp: string
  nama_lengkap: string
  nama_panggilan: string | null
  tgl_lahir: string | null
  jk: string | null
  satuan_kerja: string | null
  jabatan: string | null
  status_dinas: string
  no_wa: string | null
  email: string | null
  alamat: string | null
  pangkat_terkini: {
    pangkat_id: number
    kode: string
    nama: string
    golongan: string
    tmt_pangkat: string
    no_sk: string | null
    tgl_sk: string | null
  } | null
  kalkulasi_kp: {
    pangkat_tujuan: string
    periode_dasar: string
    periode_jatuh_tempo: string
    tgl_jatuh_tempo: string | null
    batas_pengajuan: string | null
    total_pengurangan_periode: number
    detail_pengurangan: string[] | string | null
    status_kelayakan: StatusKelayakan
  } | null
  akun: { aktif: boolean; terakhir_login: string | null } | null
  usulan_kp: Array<{ id: number; status: StatusUsulan; nomor_surat_usulan: string | null; created_at: string }>
  riwayat_pangkat: RiwayatPangkat[]
  pendidikan: PendidikanItem[]
  kejuruan: KejuruanItem[]
}

export interface BiodataPayload {
  nama_panggilan?: string | null
  no_wa?: string | null
  email?: string | null
  alamat?: string | null
}

export interface ImportPreview {
  total_baris: number
  baris_valid: number
  baris_bermasalah: number
  laporan_error: Array<{ baris: number; nrp: string; nama: string; error: string }>
}

export interface SimulasiPayload {
  pangkat_asal_id: number
  tmt_pangkat: string
  jumlah_dikjur: number
  memiliki_gelar_s1: boolean
}

export interface SimulasiResult {
  success: boolean
  pangkat_asal: string
  pangkat_tujuan: string
  status?: string
  keterangan?: string
  mddp_standar_periode?: number
  mddp_standar_tahun?: number
  total_pengurangan_periode?: number
  periode_dasar?: string
  periode_jatuh_tempo?: string
  tanggal_jatuh_tempo?: string
  batas_pengajuan_berkas?: string
}

export interface JadwalItem {
  personel_id: number
  nrp: string
  nama: string
  satuan_kerja: string | null
  pangkat_saat_ini: string | null
  pangkat_tujuan: string
  tgl_jatuh_tempo: string | null
  batas_pengajuan: string | null
  sisa_hari_pengajuan: number
  status_kelayakan: StatusKelayakan
}

export interface PengajuanItem {
  id: number
  jenis: 'KEJURUAN' | 'PENDIDIKAN'
  personel: { id: number; nrp: string; nama_lengkap: string; satuan_kerja: string }
  judul: string
  institusi_penyelenggara: string
  tanggal_kelulusan: string | null
  has_lampiran: boolean
  lampiran_url: string | null
  status: StatusPengajuan
  catatan_verifikasi: string | null
  verified_by: string | null
  verified_at: string | null
  created_at: string
}

export interface ReviewResult {
  pengajuan_id: number
  status: StatusPengajuan
  catatan: string | null
  jadwal_baru: { periode_jatuh_tempo: string | null; tgl_jatuh_tempo: string | null; total_pengurangan: number } | null
}

export interface UsulanDokumen {
  id: number
  usulan_id: number
  jenis_dokumen_kode: string
  nama_dokumen: string
  original_filename: string | null
  is_verified: boolean
  created_at?: string
}

export interface UsulanStatusLog {
  id: number
  status_sebelumnya: StatusUsulan | null
  status_baru: StatusUsulan
  catatan: string | null
  created_at: string
  user?: { id: number; name: string; nrp: string } | null
}

export interface UsulanKp {
  id: number
  personel_id: number
  jadwal_id: number | null
  status: StatusUsulan
  nomor_surat_usulan: string | null
  catatan_pemohon: string | null
  catatan_sdm: string | null
  created_at: string
  personel?: {
    id: number
    nrp: string
    nama_lengkap: string
    jabatan?: string | null
    satuan_kerja?: SatuanKerja | null
    pangkat_terakhir?: { pangkat?: Pangkat; tmt_pangkat?: string } | null
  }
  jadwal_kp?: {
    id: number
    periode_jatuh_tempo: string
    tgl_jatuh_tempo?: string
    pangkat_tujuan?: Pangkat | null
  } | null
  dokumen?: UsulanDokumen[]
  status_logs?: UsulanStatusLog[]
}

export interface CreateUsulanResult {
  usulan_id: number
  status: StatusUsulan
  pangkat_tujuan: string
  daftar_dokumen_wajib: Array<{ kode: string; nama: string; terunggah: boolean }>
}

export interface NotifikasiSaya {
  id: number | string
  pesan: string
  is_read: boolean
  created_at: string
}

export interface NotifikasiLog {
  id: number | string
  personel_nama: string | null
  no_wa: string | null
  pesan_terkirim: string
  status_kirim: string
  sent_at: string | null
  error_reason: string | null
}

export interface AuditLog {
  id: number
  user_id: number | null
  user_nrp: string | null
  action: string
  table_name: string
  record_id: string | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  ip_address: string | null
  user_agent?: string | null
  created_at: string
}
