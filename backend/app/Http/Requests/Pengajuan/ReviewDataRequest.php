<?php

namespace App\Http\Requests\Pengajuan;

use App\Http\Requests\BaseApiRequest;

class ReviewDataRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'action' => ['required', 'in:APPROVE,REJECT'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Aksi verifikasi wajib ditentukan (APPROVE atau REJECT).',
            'action.in' => 'Aksi hanya boleh APPROVE atau REJECT.',
        ];
    }
}
