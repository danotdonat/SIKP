<?php

namespace App\Http\Requests\Pengajuan;

use App\Http\Requests\BaseApiRequest;
use App\Services\UploadRuleService;

class SubmitDataRequest extends BaseApiRequest
{
    public function rules(): array
    {
        $aturan = app(UploadRuleService::class)->untuk('lampiran');

        return [
            'jenis' => ['required', 'in:KEJURUAN,GELAR_PENDIDIKAN'],
            'nama' => ['required', 'string', 'max:150'],
            'penyelenggara_institusi' => ['required', 'string', 'max:150'],
            'tanggal_lulus' => ['required', 'date_format:Y-m-d'],
            'lampiran_file' => ['nullable', 'file', 'mimes:' . implode(',', $aturan['format']), "max:{$aturan['maks_kb']}"],
        ];
    }

    public function messages(): array
    {
        $rules = app(UploadRuleService::class);
        $aturan = $rules->untuk('lampiran');
        $ukuran = $rules->labelUkuran($aturan['maks_kb']);

        return [
            'jenis.required' => 'Jenis pengajuan wajib dipilih (KEJURUAN atau GELAR_PENDIDIKAN).',
            'jenis.in' => 'Pilihan jenis tidak valid.',
            'nama.required' => 'Nama kejuruan atau gelar wajib diisi.',
            'penyelenggara_institusi.required' => 'Nama penyelenggara atau institusi pendidikan wajib diisi.',
            'tanggal_lulus.required' => 'Tanggal lulus / terbit sertifikat wajib diisi.',
            'tanggal_lulus.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'lampiran_file.mimes' => 'Format berkas lampiran harus: ' . $rules->labelFormat($aturan['format']) . '.',
            'lampiran_file.uploaded' => "Berkas gagal diunggah. Ukuran maksimal {$ukuran}.",
            'lampiran_file.max' => "Ukuran berkas maksimal {$ukuran}.",
        ];
    }
}
