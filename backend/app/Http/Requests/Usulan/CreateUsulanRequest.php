<?php

namespace App\Http\Requests\Usulan;

use App\Http\Requests\BaseApiRequest;

class CreateUsulanRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'catatan_pemohon' => ['nullable', 'string', 'max:500'],
            // FR-75: Admin SDM dapat membuat usulan atas nama personel tertentu.
            'personel_id' => ['nullable', 'integer', 'exists:personel,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_pemohon.max' => 'Catatan pemohon maksimal 500 karakter.',
            'personel_id.exists' => 'Personel yang dipilih tidak terdaftar.',
        ];
    }
}
