<?php
// Data donasi/infaq yang tampil di beranda (bagian Infaq Madani).
// Sumber utama tabel donasi_metode (dikelola di admin/donasi/);
// kalau tabel belum ada / kosong / database bermasalah, pakai data
// cadangan di bawah ini supaya beranda tidak pernah kosong.

function donasi_cadangan() {
    return [
        'qris' => [],
        'bank' => [
            ['nama' => 'Bank BRI', 'nomor' => '3267 0105 1866 539', 'atas_nama' => 'Dewi Hotimatur Romdoni', 'gambar' => null],
            ['nama' => 'DANA', 'nomor' => '+62 815-3986-0169', 'atas_nama' => 'Dio Rizky Pratama', 'gambar' => null],
        ],
        'narahubung' => [
            ['nama' => 'Ikhwan', 'nomor' => '6281539860169', 'atas_nama' => null, 'gambar' => null],
            ['nama' => 'Akhwat', 'nomor' => '6285269359166', 'atas_nama' => null, 'gambar' => null],
        ],
    ];
}

function donasi_ambil($conn) {
    if (!$conn) {
        return donasi_cadangan();
    }
    try {
        $result = $conn->query(
            "SELECT jenis, nama, nomor, atas_nama, gambar
             FROM donasi_metode
             WHERE aktif = 1
             ORDER BY jenis, urutan, id"
        );
        if (!$result) {
            return donasi_cadangan();
        }
        $data = ['qris' => [], 'bank' => [], 'narahubung' => []];
        while ($row = $result->fetch_assoc()) {
            if (isset($data[$row['jenis']])) {
                $data[$row['jenis']][] = $row;
            }
        }
        if (empty($data['qris']) && empty($data['bank']) && empty($data['narahubung'])) {
            return donasi_cadangan();
        }
        return $data;
    } catch (Throwable $e) {
        return donasi_cadangan();
    }
}

// Nomor WhatsApp -> format tampil +62 8xx-xxxx-xxxx
function donasi_format_wa($nomor) {
    $digits = preg_replace('/\D+/', '', (string) $nomor);
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    }
    if (strpos($digits, '62') === 0) {
        $sisa = substr($digits, 2);
        return '+62 ' . trim(chunk_split($sisa, 4, '-'), '-');
    }
    return $nomor;
}

function donasi_wa_link($nomor) {
    // Narahubung boleh diisi link langsung (cth: https://s.itera.id/InfaqMadani),
    // bukan hanya nomor WhatsApp.
    if (preg_match('#^https?://#', trim((string) $nomor))) {
        return trim((string) $nomor);
    }
    $digits = preg_replace('/\D+/', '', (string) $nomor);
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits
        . '?text=Assalamualaikum%2C%20saya%20ingin%20mengirim%20bukti%20transfer%20infaq%20madani';
}
