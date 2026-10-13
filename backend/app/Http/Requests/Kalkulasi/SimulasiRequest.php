<?php

namespace App\Http\Requests\Kalkulasi;

use App\Http\Requests\BaseApiRequest;

class SimulasiRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'pangkat_asal_id' => ['required', 'exists:pangkat,id'],
            'tmt_pangkat' => ['required', 'date_format:Y-m-d'],
            'jumlah_dikjur' => ['nullable', 'integer', 'min:0'],
            'memiliki_gelar_s1' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pangkat_asal_id.required' => 'Pangkat asal wajib dipilih.',
            'pangkat_asal_id.exists' => 'Pangkat asal tidak terdaftar.',
            'tmt_pangkat.required' => 'TMT pangkat wajib diisi.',
            'tmt_pangkat.date_format' => 'Format tanggal TMT harus YYYY-MM-DD.',
        ];
    }
}
