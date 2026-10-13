<?php

namespace App\Http\Requests\Personel;

use App\Http\Requests\BaseApiRequest;

class UpdateBiodataRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'nama_panggilan' => ['nullable', 'string', 'max:50'],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'Format email tidak valid.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
        ];
    }
}
