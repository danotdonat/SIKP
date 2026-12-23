<?php

namespace App\Http\Requests\Personel;

use App\Http\Requests\BaseApiRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StorePersonelRequest extends BaseApiRequest
{
    /** Memakai hak create_personel yang sudah ada (Admin SDM & Superadmin). */
    public function authorize(): bool
    {
        return $this->user()->can('create_personel');
    }

    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'error' => [
                'code' => 'FORBIDDEN_ACCESS',
                'message' => 'Hanya staf Bagian SDM yang berwenang menambah data personel.',
            ],
        ], 403));
    }

    public function rules(): array
    {
        return [
            // NRP juga menjadi nama login, jadi harus unik di kedua tabel. Format sama dengan impor Excel.
            'nrp' => ['required', 'string', 'regex:/^\d{6,20}$/', 'unique:personel,nrp', 'unique:users,nrp'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nama_panggilan' => ['nullable', 'string', 'max:50'],
            'tgl_lahir' => ['required', 'date_format:Y-m-d', 'before:today'],
            'jk' => ['required', 'in:L,P'],
            'satuan_kerja_id' => ['required', 'integer', 'exists:satuan_kerja,id'],
            'jabatan' => ['required', 'string', 'max:150'],
            'status_dinas' => ['nullable', 'in:AKTIF,MUTASI,PENSIUN'],
            'no_wa' => ['nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email' => ['nullable', 'email', 'max:100', 'unique:users,email'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'pangkat_id' => ['required', 'integer', 'exists:pangkat,id'],
            'tmt_pangkat' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:tgl_lahir'],
            'no_sk' => ['required', 'string', 'max:100'],
            'tgl_sk' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:tgl_lahir'],
        ];
    }

    public function messages(): array
    {
        return [
            'nrp.required' => 'NRP wajib diisi.',
            'nrp.regex' => 'NRP harus berupa angka (6-20 digit).',
            'nrp.unique' => 'NRP sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 150 karakter.',
            'nama_panggilan.max' => 'Nama panggilan maksimal 50 karakter.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.date_format' => 'Format tanggal lahir harus YYYY-MM-DD.',
            'tgl_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'jk.required' => 'Jenis kelamin wajib dipilih.',
            'jk.in' => 'Jenis kelamin harus L atau P.',
            'satuan_kerja_id.required' => 'Satuan kerja wajib dipilih.',
            'satuan_kerja_id.exists' => 'Satuan kerja tidak ditemukan di master data.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'jabatan.max' => 'Jabatan maksimal 150 karakter.',
            'status_dinas.in' => 'Status dinas tidak valid.',
            'no_wa.regex' => 'Nomor WhatsApp tidak valid (contoh: 081234567890).',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'pangkat_id.required' => 'Pangkat wajib dipilih.',
            'pangkat_id.exists' => 'Pangkat tidak ditemukan di master data.',
            'tmt_pangkat.required' => 'TMT pangkat wajib diisi.',
            'tmt_pangkat.date_format' => 'Format TMT pangkat harus YYYY-MM-DD.',
            'tmt_pangkat.before_or_equal' => 'TMT pangkat tidak boleh di masa depan.',
            'tmt_pangkat.after' => 'TMT pangkat harus setelah tanggal lahir.',
            'no_sk.required' => 'Nomor SK pangkat wajib diisi.',
            'no_sk.max' => 'Nomor SK maksimal 100 karakter.',
            'tgl_sk.required' => 'Tanggal SK wajib diisi.',
            'tgl_sk.date_format' => 'Format tanggal SK harus YYYY-MM-DD.',
            'tgl_sk.before_or_equal' => 'Tanggal SK tidak boleh di masa depan.',
            'tgl_sk.after' => 'Tanggal SK harus setelah tanggal lahir.',
        ];
    }
}
