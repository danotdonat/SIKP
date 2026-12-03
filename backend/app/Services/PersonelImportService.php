<?php

namespace App\Services;

use App\Models\Pangkat;
use App\Models\SatuanKerja;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

/**
 * Memindai berkas impor awal data personel (CSV / XLSX) dan melaporkan baris bermasalah
 * sebelum SDM memutuskan untuk mengomit data (FR-24).
 *
 * Sengaja tidak memakai library spreadsheet pihak ketiga: XLSX dibaca langsung dari
 * arsip ZIP (sharedStrings + sheet pertama) agar tidak menambah dependensi berat.
 */
class PersonelImportService
{
    /** Kolom wajib pada template impor. */
    public const KOLOM_WAJIB = ['nrp', 'nama_lengkap', 'kode_pangkat', 'tmt_pangkat'];

    /** Alias judul kolom yang umum dipakai di Excel SDM. */
    protected const ALIAS = [
        'pangkat' => 'kode_pangkat',
        'tmt' => 'tmt_pangkat',
        'nama' => 'nama_lengkap',
        'satuan_kerja' => 'kode_satuan_kerja',
        'satker' => 'kode_satuan_kerja',
        'tanggal_lahir' => 'tgl_lahir',
        'jenis_kelamin' => 'jk',
        'no_hp' => 'no_wa',
        'whatsapp' => 'no_wa',
    ];

    protected const KOLOM_TANGGAL = ['tmt_pangkat', 'tgl_lahir'];

    public function preview(UploadedFile $file): array
    {
        $rows = $this->readRows($file);

        if (count($rows) < 1) {
            throw new RuntimeException('Berkas kosong atau tidak memiliki baris judul kolom.');
        }

        $header = array_map(fn ($h) => $this->normalizeHeader((string) $h), array_shift($rows));
        $kurang = array_diff(self::KOLOM_WAJIB, $header);
        if ($kurang) {
            throw new RuntimeException('Kolom wajib tidak ditemukan: ' . implode(', ', $kurang) . '.');
        }

        $kodePangkat = Pangkat::pluck('kode')->map(fn ($k) => strtoupper($k))->flip();
        $kodeSatker = SatuanKerja::pluck('kode')->map(fn ($k) => strtoupper($k))->flip();

        $laporan = [];
        $total = 0;
        $valid = 0;
        $nrpTerpakai = [];

        foreach ($rows as $i => $cells) {
            // Baris 1 adalah judul, jadi data dimulai dari baris 2 (sesuai tampilan Excel).
            $nomorBaris = $i + 2;
            if (!array_filter($cells, fn ($c) => trim((string) $c) !== '')) {
                continue;
            }
            $total++;

            $row = [];
            foreach ($header as $idx => $kolom) {
                $nilai = trim((string) ($cells[$idx] ?? ''));
                if (in_array($kolom, self::KOLOM_TANGGAL, true)) {
                    $nilai = $this->normalizeDate($nilai);
                }
                $row[$kolom] = $nilai;
            }

            $errors = $this->validateRow($row, $kodePangkat->all(), $kodeSatker->all(), $nrpTerpakai);
            if ($row['nrp'] !== '') {
                $nrpTerpakai[$row['nrp']] = true;
            }

            if ($errors) {
                foreach ($errors as $error) {
                    $laporan[] = [
                        'baris' => $nomorBaris,
                        'nrp' => $row['nrp'] ?? '',
                        'nama' => $row['nama_lengkap'] ?? '',
                        'error' => $error,
                    ];
                }
            } else {
                $valid++;
            }
        }

        return [
            'total_baris' => $total,
            'baris_valid' => $valid,
            'baris_bermasalah' => $total - $valid,
            'laporan_error' => $laporan,
        ];
    }

    protected function validateRow(array $row, array $kodePangkat, array $kodeSatker, array $nrpTerpakai): array
    {
        $errors = [];

        if ($row['nrp'] === '') {
            $errors[] = 'Kolom NRP kosong';
        } elseif (!preg_match('/^\d{6,20}$/', $row['nrp'])) {
            $errors[] = "NRP '{$row['nrp']}' harus berupa angka (6-20 digit)";
        } elseif (isset($nrpTerpakai[$row['nrp']])) {
            $errors[] = "NRP '{$row['nrp']}' ganda di dalam berkas";
        }

        if ($row['nama_lengkap'] === '') {
            $errors[] = 'Kolom nama lengkap kosong';
        }

        if ($row['kode_pangkat'] === '') {
            $errors[] = 'Kolom kode pangkat kosong';
        } elseif (!isset($kodePangkat[strtoupper($row['kode_pangkat'])])) {
            $errors[] = "Kode pangkat '{$row['kode_pangkat']}' tidak dikenali di master data";
        }

        if ($row['tmt_pangkat'] === '') {
            $errors[] = 'Kolom TMT pangkat kosong';
        } elseif (!$this->isValidDate($row['tmt_pangkat'])) {
            $errors[] = "Format TMT pangkat '{$row['tmt_pangkat']}' tidak valid (gunakan YYYY-MM-DD)";
        } elseif (Carbon::parse($row['tmt_pangkat'])->isFuture()) {
            $errors[] = 'TMT pangkat tidak boleh di masa depan';
        }

        if (($row['tgl_lahir'] ?? '') !== '' && !$this->isValidDate($row['tgl_lahir'])) {
            $errors[] = "Format tanggal lahir '{$row['tgl_lahir']}' tidak valid (gunakan YYYY-MM-DD)";
        }

        if (($row['jk'] ?? '') !== '' && !in_array(strtoupper($row['jk']), ['L', 'P'], true)) {
            $errors[] = "Jenis kelamin '{$row['jk']}' harus L atau P";
        }

        if (($row['kode_satuan_kerja'] ?? '') !== '' && !isset($kodeSatker[strtoupper($row['kode_satuan_kerja'])])) {
            $errors[] = "Kode satuan kerja '{$row['kode_satuan_kerja']}' tidak dikenali di master data";
        }

        return $errors;
    }

    protected function readRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        return match ($ext) {
            'csv', 'txt' => $this->readCsv($file->getRealPath()),
            'xlsx' => $this->readXlsx($file->getRealPath()),
            default => throw new RuntimeException('Format berkas harus .xlsx atau .csv.'),
        };
    }

    protected function readCsv(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // buang BOM UTF-8
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        while (($data = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $rows[] = $data;
        }
        fclose($handle);

        return $rows;
    }

    protected function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas Excel tidak dapat dibaca. Pastikan formatnya .xlsx yang valid.');
        }

        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sst = simplexml_load_string($xml);
            foreach ($sst->si as $si) {
                // Teks bisa berupa <t> langsung atau rich text <r><t>
                $text = isset($si->t) ? (string) $si->t : '';
                foreach ($si->r as $r) {
                    $text .= (string) $r->t;
                }
                $shared[] = $text;
            }
        }

        $sheetName = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name) && ($sheetName === null || strnatcmp($name, $sheetName) < 0)) {
                $sheetName = $name;
            }
        }
        $sheetXml = $sheetName ? $zip->getFromName($sheetName) : false;
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Lembar kerja pertama pada berkas Excel tidak ditemukan.');
        }

        $sheet = simplexml_load_string($sheetXml);
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = preg_replace('/\d+/', '', (string) $c['r']);
                $col = $this->columnIndex($ref);
                $type = (string) $c['t'];
                $value = match ($type) {
                    's' => $shared[(int) $c->v] ?? '',
                    'inlineStr' => (string) $c->is->t,
                    default => (string) $c->v,
                };
                $cells[$col] = $value;
            }
            if ($cells) {
                $max = max(array_keys($cells));
                $rows[] = array_replace(array_fill(0, $max + 1, ''), $cells);
            } else {
                $rows[] = [];
            }
        }

        return $rows;
    }

    protected function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $index = $index * 26 + (ord($ch) - 64);
        }

        return $index - 1;
    }

    protected function normalizeHeader(string $header): string
    {
        $key = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $header)));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key);
        $key = trim($key, '_');

        return self::ALIAS[$key] ?? $key;
    }

    /** Excel menyimpan tanggal sebagai nomor seri; ubah ke YYYY-MM-DD. Format dd/mm/yyyy juga diterima. */
    protected function normalizeDate(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (is_numeric($value) && (float) $value > 59 && (float) $value < 2958465) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $value))->format('Y-m-d');
        }
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $value, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $value;
    }

    protected function isValidDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $value));

        return checkdate($m, $d, $y);
    }
}
