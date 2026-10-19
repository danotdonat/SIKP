<?php

namespace App\Http\Requests\Usulan;

use App\Http\Requests\BaseApiRequest;

class UploadDokumenUsulanRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'jenis_dokumen_kode' => ['nullable', 'string', 'max:50'],
            'jenis_dokumen_id' => ['nullable', 'string', 'max:50'],
            'nama_dokumen' => ['nullable', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Berkas dokumen wajib diunggah.',
            'file.file' => 'Berkas yang diunggah harus berupa file yang valid.',
            'file.mimes' => 'Format berkas dokumen harus berupa PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas dokumen maksimal 5 MB.',
        ];
    }
}
