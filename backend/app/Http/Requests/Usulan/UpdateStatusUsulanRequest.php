<?php

namespace App\Http\Requests\Usulan;

use App\Http\Requests\BaseApiRequest;

class UpdateStatusUsulanRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:DRAFT,DIAJUKAN,DIPERIKSA_SDM,PERLU_PERBAIKAN,DITERUSKAN,SELESAI,DITOLAK'],
            'nomor_surat_usulan' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:500'],
            // Dipakai saat status SELESAI: nomor SK & TMT pangkat baru dicatat ke riwayat pangkat.
            'no_sk' => ['nullable', 'string', 'max:150'],
            'tmt_pangkat' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status usulan wajib dipilih.',
            'status.in' => 'Status usulan tidak valid.',
            'tmt_pangkat.date_format' => 'Format TMT pangkat harus YYYY-MM-DD.',
        ];
    }
}
