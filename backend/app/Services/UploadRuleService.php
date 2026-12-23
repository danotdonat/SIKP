<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Satu sumber aturan unggah untuk validasi API dan tampilan frontend.
 */
class UploadRuleService
{
    /** @return array{maks_kb: int, format: array<int, string>} */
    public function untuk(string $jenis): array
    {
        $aturan = config("uploads.{$jenis}");

        // PHP menolak berkas di atas upload_max_filesize sebelum sampai ke Laravel. Batas yang
        // diberitahukan ke pengguna harus yang benar-benar berlaku, bukan sekadar isi .env.
        $batasPhpKb = (int) floor(UploadedFile::getMaxFilesize() / 1024);

        return [
            'maks_kb' => min($aturan['maks_kb'], $batasPhpKb),
            'format' => $aturan['format'],
        ];
    }

    public function labelUkuran(int $kb): string
    {
        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',') . ' MB' : "{$kb} KB";
    }

    public function labelFormat(array $format): string
    {
        return implode(', ', array_map('strtoupper', array_diff($format, ['jpeg'])) ?: ['JPG']);
    }
}
