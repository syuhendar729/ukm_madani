<?php
/**
 * Helper struktur organisasi untuk tentang.php.
 *
 * Data diambil dari tabel organisasi_divisi, organisasi_subdivisi, dan
 * organisasi_pengurus (lihat database/struktur-organisasi.sql), lalu
 * disusun bersarang: divisi -> pengurus kartu + subdivisi -> koordinator/anggota.
 *
 * Bila database tidak bisa diakses, tabel belum dibuat, atau isinya kosong,
 * dipakai data cadangan di organisasi-cadangan.php supaya halaman tentang
 * tidak tampil kosong. Begitu tabel terisi, cadangan tidak dipakai lagi.
 */

/** Escape teks untuk ditampilkan di HTML. */
function orgE($teks)
{
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Inisial avatar: pakai kolom inisial, kalau kosong buat dari nama. */
function orgInisial(array $pengurus)
{
    if (!empty($pengurus['inisial'])) {
        return $pengurus['inisial'];
    }
    $kata = preg_split('/\s+/', trim((string) ($pengurus['nama'] ?? '')));
    $inisial = '';
    foreach ($kata as $bagian) {
        $huruf = preg_replace('/[^A-Za-z]/', '', $bagian);
        if ($huruf !== '') {
            $inisial .= strtoupper($huruf[0]);
        }
        if (strlen($inisial) >= 2) {
            break;
        }
    }
    return $inisial !== '' ? $inisial : '?';
}

/** Class warna avatar mengikuti tingkat, sama seperti tampilan lama. */
function orgKelasAvatar(array $pengurus)
{
    switch ($pengurus['tingkat'] ?? '') {
        case 'ketua':
        case 'wakil':
            return 'presidium';
        case 'kepala':
            return 'kepala';
        case 'inti':
            return 'inti';
        default:
            return 'koordinator';
    }
}

/** Detail di kartu, contoh: Teknik Informatika '22 (versi pendek bila diisi). */
function orgDetailTampil(array $pengurus)
{
    $prodi = $pengurus['program_studi_tampil'] ?? null;
    if ($prodi === null || $prodi === '') {
        $prodi = $pengurus['program_studi'] ?? '';
    }
    $detail = trim((string) $prodi);
    if (!empty($pengurus['angkatan'])) {
        $detail .= ($detail !== '' ? ' ' : '') . "'" . substr((string) $pengurus['angkatan'], -2);
    }
    return $detail;
}

/** Detail di modal, contoh: Teknik Informatika 2022. */
function orgDetailModal(array $pengurus)
{
    $detail = trim((string) ($pengurus['program_studi'] ?? ''));
    if (!empty($pengurus['angkatan'])) {
        $detail .= ($detail !== '' ? ' ' : '') . $pengurus['angkatan'];
    }
    return $detail;
}

/**
 * Jabatan di modal. Di divisi, jabatan kartu "Kepala Divisi"/"Sekretaris"/
 * "Bendahara" ditambah nama divisinya, contoh: Kepala Divisi PSDM.
 */
function orgJabatanModal(array $pengurus, array $divisi)
{
    $jabatan = (string) ($pengurus['jabatan'] ?? '');
    if (($divisi['tipe'] ?? '') !== 'presidium'
        && in_array($pengurus['tingkat'] ?? '', ['kepala', 'inti'], true)) {
        $jabatan .= ' ' . ($divisi['nama'] ?? '');
    }
    return trim($jabatan);
}

/** Ikon subdivisi hanya boleh class Font Awesome, contoh: fa-users. */
function orgIkon($ikon)
{
    $ikon = trim((string) ($ikon ?? ''));
    return preg_match('/^fa-[a-z0-9-]+$/', $ikon) ? $ikon : 'fa-users';
}

/**
 * Ambil struktur organisasi.
 *
 * @param mysqli|null $conn Koneksi dari config/database.php, boleh null.
 * @return array{sumber:string, periode:string, divisi:array}
 *         sumber: 'database' bila dari tabel, 'cadangan' bila dari file cadangan.
 */
function ambilStrukturOrganisasi($conn)
{
    $divisiList = [];

    if ($conn instanceof mysqli) {
        try {
            $divisiList = orgAmbilDariDatabase($conn);
        } catch (Throwable $e) {
            // Tabel belum dibuat / query gagal: jangan buat halaman error,
            // cukup catat lalu pakai cadangan.
            error_log('Struktur organisasi: gagal ambil dari database: ' . $e->getMessage());
            $divisiList = [];
        }
    }

    $sumber = 'database';
    if (empty($divisiList)) {
        $sumber = 'cadangan';
        $fileCadangan = __DIR__ . '/organisasi-cadangan.php';
        if (is_file($fileCadangan)) {
            $cadangan = require $fileCadangan;
            if (is_array($cadangan)) {
                $divisiList = $cadangan;
            }
        }
    }

    $periode = '';
    foreach ($divisiList as $divisi) {
        if (!empty($divisi['periode'])) {
            $periode = $divisi['periode'];
            break;
        }
    }

    return ['sumber' => $sumber, 'periode' => $periode, 'divisi' => $divisiList];
}

/** Tiga query saja (divisi, subdivisi, pengurus), disusun bersarang di PHP. */
function orgAmbilDariDatabase(mysqli $conn)
{
    $divisiList = [];
    $indexDivisi = [];

    $result = $conn->query(
        "SELECT id, nama, deskripsi, tipe, periode
         FROM organisasi_divisi
         WHERE is_aktif = 1
         ORDER BY urutan ASC, id ASC"
    );
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    while ($row = $result->fetch_assoc()) {
        $row['pengurus'] = [];
        $row['subdivisi'] = [];
        $indexDivisi[(int) $row['id']] = count($divisiList);
        $divisiList[] = $row;
    }
    if (empty($divisiList)) {
        return [];
    }

    $indexSubdivisi = []; // id subdivisi => [index divisi, index subdivisi]
    $result = $conn->query(
        "SELECT id, divisi_id, nama, ikon
         FROM organisasi_subdivisi
         WHERE is_aktif = 1
         ORDER BY urutan ASC, id ASC"
    );
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    while ($row = $result->fetch_assoc()) {
        $divisiId = (int) $row['divisi_id'];
        if (!isset($indexDivisi[$divisiId])) {
            continue; // subdivisi dari divisi nonaktif
        }
        $i = $indexDivisi[$divisiId];
        $row['pengurus'] = [];
        $indexSubdivisi[(int) $row['id']] = [$i, count($divisiList[$i]['subdivisi'])];
        $divisiList[$i]['subdivisi'][] = $row;
    }

    $result = $conn->query(
        "SELECT id, divisi_id, subdivisi_id, nama, nama_tampil, jabatan, tingkat,
                program_studi, program_studi_tampil, angkatan, inisial
         FROM organisasi_pengurus
         WHERE is_aktif = 1
         ORDER BY urutan ASC, id ASC"
    );
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    while ($row = $result->fetch_assoc()) {
        if (!empty($row['subdivisi_id'])) {
            $subId = (int) $row['subdivisi_id'];
            if (isset($indexSubdivisi[$subId])) {
                [$i, $j] = $indexSubdivisi[$subId];
                $divisiList[$i]['subdivisi'][$j]['pengurus'][] = $row;
            }
            continue;
        }
        $divisiId = (int) $row['divisi_id'];
        if (isset($indexDivisi[$divisiId])) {
            $divisiList[$indexDivisi[$divisiId]]['pengurus'][] = $row;
        }
    }

    return $divisiList;
}

/** Pengurus kartu pada satu tingkat, contoh semua 'inti' di satu divisi. */
function orgPengurusTingkat(array $divisi, $tingkat)
{
    $hasil = [];
    foreach ($divisi['pengurus'] ?? [] as $pengurus) {
        if (($pengurus['tingkat'] ?? '') === $tingkat) {
            $hasil[] = $pengurus;
        }
    }
    return $hasil;
}

/**
 * Cetak satu kartu pengurus. Markup dan class sama persis dengan kartu
 * hardcode lama, termasuk onclick modal dan animasi AOS.
 */
function orgCetakKartu(array $pengurus, array $divisi, $delay)
{
    $namaTampil = $pengurus['nama_tampil'] ?? null;
    if ($namaTampil === null || $namaTampil === '') {
        $namaTampil = $pengurus['nama'] ?? '';
    }
    // json_encode membuat string JavaScript yang aman (termasuk nama berapostrof),
    // htmlspecialchars mengamankannya di dalam atribut onclick.
    $onclick = 'showPersonModal('
        . htmlspecialchars(json_encode($pengurus['nama'] ?? '', JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . ', '
        . htmlspecialchars(json_encode(orgJabatanModal($pengurus, $divisi), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . ', '
        . htmlspecialchars(json_encode(orgDetailModal($pengurus), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . ', '
        . htmlspecialchars(json_encode(orgInisial($pengurus), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . ')';
    ?>
                        <div class="avatar-card" onclick="<?= $onclick ?>" data-aos="zoom-in" data-aos-delay="<?= (int) $delay ?>">
                            <div class="avatar <?= orgE(orgKelasAvatar($pengurus)) ?>"><?= orgE(orgInisial($pengurus)) ?></div>
                            <div class="person-name"><?= orgE($namaTampil) ?></div>
                            <div class="person-role"><?= orgE($pengurus['jabatan'] ?? '') ?></div>
                            <div class="person-details"><?= orgE(orgDetailTampil($pengurus)) ?></div>
                        </div>
    <?php
}
