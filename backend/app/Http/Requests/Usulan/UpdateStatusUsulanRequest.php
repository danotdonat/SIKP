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
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status usulan wajib dipilih.',
            'status.in' => 'Status usulan tidak valid.',
        ];
    }
}
