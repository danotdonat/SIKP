<?php

namespace App\Http\Requests\Usulan;

use App\Http\Requests\BaseApiRequest;

class CreateUsulanRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'catatan_pemohon' => ['nullable', 'string', 'max:500'],
        ];
    }
}
