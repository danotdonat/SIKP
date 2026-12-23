<?php

/*
|--------------------------------------------------------------------------
| Aturan Unggah Berkas SIKP
|--------------------------------------------------------------------------
| Semua batas unggah diatur dari .env agar TIK dapat menyesuaikannya per server
| tanpa mengubah kode. Lokasi penyimpanannya: UPLOAD_ROOT di config/filesystems.php.
*/

// Berkas ditampilkan inline di browser, jadi format yang dapat memuat skrip (html, svg, php)
// tidak pernah boleh lolos walaupun .env salah diisi.
$formatAman = ['pdf', 'jpg', 'jpeg', 'png'];

$format = array_values(array_intersect(
    array_map(fn ($f) => strtolower(trim($f)), explode(',', (string) env('UPLOAD_ALLOWED_TYPES', 'pdf,jpg,jpeg,png'))),
    $formatAman
));

return [
    'lampiran' => [
        'maks_kb' => (int) env('UPLOAD_MAX_KB') ?: 5120,
        'format' => $format ?: $formatAman,
    ],
    'impor' => [
        'maks_kb' => (int) env('UPLOAD_IMPORT_MAX_KB') ?: 10240,
        'format' => ['xlsx', 'csv'],
    ],
];
