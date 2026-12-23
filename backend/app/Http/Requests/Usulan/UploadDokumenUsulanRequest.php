<?php

namespace App\Http\Requests\Usulan;

use App\Http\Requests\BaseApiRequest;
use App\Services\UploadRuleService;

class UploadDokumenUsulanRequest extends BaseApiRequest
{
    public function rules(): array
    {
        $aturan = app(UploadRuleService::class)->untuk('lampiran');

        return [
            'jenis_dokumen_kode' => ['nullable', 'string', 'max:50'],
            'jenis_dokumen_id' => ['nullable', 'string', 'max:50'],
            'nama_dokumen' => ['nullable', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:' . implode(',', $aturan['format']), "max:{$aturan['maks_kb']}"],
        ];
    }

    public function messages(): array
    {
        $rules = app(UploadRuleService::class);
        $aturan = $rules->untuk('lampiran');
        $ukuran = $rules->labelUkuran($aturan['maks_kb']);

        return [
            'file.required' => 'Berkas dokumen wajib diunggah.',
            'file.file' => 'Berkas yang diunggah harus berupa file yang valid.',
            'file.mimes' => 'Format berkas dokumen harus: ' . $rules->labelFormat($aturan['format']) . '.',
            'file.uploaded' => "Berkas gagal diunggah. Ukuran maksimal {$ukuran}.",
            'file.max' => "Ukuran berkas dokumen maksimal {$ukuran}.",
        ];
    }
}
