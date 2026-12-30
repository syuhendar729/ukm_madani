<?php
// admin/struktur/index.php
// Kelola struktur organisasi yang tampil di tentang.php:
// divisi, subdivisi, dan pengurus (tabel organisasi_*).
session_start();
require_once '../../config/database.php';

// Check admin authentication (sama seperti halaman admin lain)
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 7200) {
    session_destroy();
    header('Location: ../login.php?message=session_expired');
    exit;
}
$_SESSION['last_activity'] = time();
$admin_name = $_SESSION['admin_nama'] ?? $_SESSION['admin_username'] ?? 'Admin';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($teks)
{
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Teks kosong dari form disimpan sebagai NULL. */
function teksAtauNull($teks)
{
    $teks = trim((string) ($teks ?? ''));
    return $teks === '' ? null : $teks;
}

function catatAktivitas($conn, $adminName, $aksi, $deskripsi)
{
    // activity_log dipakai halaman admin lain; kalau tabelnya tidak ada,
    // CRUD struktur tetap harus jalan.
    try {
        $stmt = $conn->prepare(
            "INSERT INTO activity_log (user_id, user_name, action, description, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        if ($stmt) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $stmt->bind_param('issss', $_SESSION['admin_id'], $adminName, $aksi, $deskripsi, $ip);
            $stmt->execute();
        }
    } catch (Throwable $e) {
        error_log('activity_log struktur: ' . $e->getMessage());
    }
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$tingkatPilihan = [
    'ketua' => 'Ketua Umum (baris teratas presidium)',
    'wakil' => 'Wakil Ketua Umum',
    'kepala' => 'Kepala Divisi',
    'inti' => 'Sekretaris / Bendahara',
    'koordinator' => 'Koordinator subdivisi',
    'anggota' => 'Anggota subdivisi',
];

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Token form tidak valid, silakan coba lagi.');
        }
        $action = $_POST['action'] ?? '';

        if ($action === 'divisi_simpan') {
            $id = (int) ($_POST['id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $deskripsi = teksAtauNull($_POST['deskripsi'] ?? '');
            $tipe = in_array($_POST['tipe'] ?? '', ['presidium', 'divisi'], true) ? $_POST['tipe'] : 'divisi';
            $periode = trim($_POST['periode'] ?? '') ?: '2025/2026';
            $urutan = (int) ($_POST['urutan'] ?? 0);
            $isAktif = isset($_POST['is_aktif']) ? 1 : 0;
            if ($nama === '') {
                throw new Exception('Nama divisi wajib diisi.');
            }
            if ($id > 0) {
                $stmt = $conn->prepare(
                    'UPDATE organisasi_divisi SET nama = ?, deskripsi = ?, tipe = ?, periode = ?, urutan = ?, is_aktif = ? WHERE id = ?'
                );
                $stmt->bind_param('ssssiii', $nama, $deskripsi, $tipe, $periode, $urutan, $isAktif, $id);
                $pesan = "Divisi '$nama' berhasil diupdate.";
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO organisasi_divisi (nama, deskripsi, tipe, periode, urutan, is_aktif) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('ssssii', $nama, $deskripsi, $tipe, $periode, $urutan, $isAktif);
                $pesan = "Divisi '$nama' berhasil ditambahkan.";
            }
            if (!$stmt->execute()) {
                throw new Exception('Gagal menyimpan divisi: ' . $stmt->error);
            }
            catatAktivitas($conn, $admin_name, $id > 0 ? 'update' : 'create', $pesan);
            $_SESSION['success_message'] = $pesan;
            header('Location: index.php#divisi');
            exit;
        }

        if ($action === 'divisi_hapus') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $conn->prepare('DELETE FROM organisasi_divisi WHERE id = ?');
            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                throw new Exception('Gagal menghapus divisi: ' . $stmt->error);
            }
            catatAktivitas($conn, $admin_name, 'delete', 'Menghapus divisi struktur organisasi #' . $id);
            $_SESSION['success_message'] = 'Divisi beserta subdivisi dan pengurusnya berhasil dihapus.';
            header('Location: index.php#divisi');
            exit;
        }

        if ($action === 'subdivisi_simpan') {
            $id = (int) ($_POST['id'] ?? 0);
            $divisiId = (int) ($_POST['divisi_id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $ikon = teksAtauNull($_POST['ikon'] ?? '');
            $urutan = (int) ($_POST['urutan'] ?? 0);
            $isAktif = isset($_POST['is_aktif']) ? 1 : 0;
            if ($divisiId <= 0 || $nama === '') {
                throw new Exception('Divisi dan nama subdivisi wajib diisi.');
            }
            if ($ikon !== null && !preg_match('/^fa-[a-z0-9-]+$/', $ikon)) {
                throw new Exception('Ikon harus class Font Awesome, contoh: fa-users.');
            }
            if ($id > 0) {
                $stmt = $conn->prepare(
                    'UPDATE organisasi_subdivisi SET divisi_id = ?, nama = ?, ikon = ?, urutan = ?, is_aktif = ? WHERE id = ?'
                );
                $stmt->bind_param('issiii', $divisiId, $nama, $ikon, $urutan, $isAktif, $id);
                $pesan = "Subdivisi '$nama' berhasil diupdate.";
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO organisasi_subdivisi (divisi_id, nama, ikon, urutan, is_aktif) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('issii', $divisiId, $nama, $ikon, $urutan, $isAktif);
                $pesan = "Subdivisi '$nama' berhasil ditambahkan.";
            }
            if (!$stmt->execute()) {
                throw new Exception('Gagal menyimpan subdivisi: ' . $stmt->error);
            }
            catatAktivitas($conn, $admin_name, $id > 0 ? 'update' : 'create', $pesan);
            $_SESSION['success_message'] = $pesan;
            header('Location: index.php#subdivisi');
            exit;
        }

        if ($action === 'subdivisi_hapus') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $conn->prepare('DELETE FROM organisasi_subdivisi WHERE id = ?');
            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                throw new Exception('Gagal menghapus subdivisi: ' . $stmt->error);
            }
            catatAktivitas($conn, $admin_name, 'delete', 'Menghapus subdivisi struktur organisasi #' . $id);
            $_SESSION['success_message'] = 'Subdivisi beserta koordinator dan anggotanya berhasil dihapus.';
            header('Location: index.php#subdivisi');
            exit;
        }

        if ($action === 'pengurus_simpan') {
            $id = (int) ($_POST['id'] ?? 0);
            $divisiId = (int) ($_POST['divisi_id'] ?? 0);
            $subdivisiId = (int) ($_POST['subdivisi_id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $namaTampil = teksAtauNull($_POST['nama_tampil'] ?? '');
            $jabatan = trim($_POST['jabatan'] ?? '');
            $tingkat = $_POST['tingkat'] ?? '';
            $prodi = teksAtauNull($_POST['program_studi'] ?? '');
            $prodiTampil = teksAtauNull($_POST['program_studi_tampil'] ?? '');
            $angkatanRaw = trim($_POST['angkatan'] ?? '');
            $angkatan = $angkatanRaw === '' ? null : (int) $angkatanRaw;
            $inisial = teksAtauNull($_POST['inisial'] ?? '');
            if ($inisial !== null) {
                $inisial = strtoupper(substr($inisial, 0, 4));
            }
            $urutan = (int) ($_POST['urutan'] ?? 0);
            $isAktif = isset($_POST['is_aktif']) ? 1 : 0;

            if ($nama === '' || $jabatan === '' || $divisiId <= 0) {
                throw new Exception('Nama, jabatan, dan divisi wajib diisi.');
            }
            if (!isset($tingkatPilihan[$tingkat])) {
                throw new Exception('Tingkat pengurus tidak valid.');
            }
            if ($angkatan !== null && ($angkatan < 1900 || $angkatan > 2100)) {
                throw new Exception('Angkatan harus tahun 4 digit, contoh: 2022.');
            }
            if (in_array($tingkat, ['koordinator', 'anggota'], true)) {
                if ($subdivisiId <= 0) {
                    throw new Exception('Koordinator dan anggota wajib memilih subdivisi.');
                }
                // Subdivisi harus benar-benar milik divisi yang dipilih.
                $cek = $conn->prepare('SELECT id FROM organisasi_subdivisi WHERE id = ? AND divisi_id = ?');
                $cek->bind_param('ii', $subdivisiId, $divisiId);
                $cek->execute();
                if ($cek->get_result()->num_rows === 0) {
                    throw new Exception('Subdivisi yang dipilih bukan bagian dari divisi tersebut.');
                }
            } else {
                $subdivisiId = null; // kartu presidium/kepala/admin tidak pakai subdivisi
            }

            if ($id > 0) {
                $stmt = $conn->prepare(
                    'UPDATE organisasi_pengurus
                     SET divisi_id = ?, subdivisi_id = ?, nama = ?, nama_tampil = ?, jabatan = ?, tingkat = ?,
                         program_studi = ?, program_studi_tampil = ?, angkatan = ?, inisial = ?, urutan = ?, is_aktif = ?
                     WHERE id = ?'
                );
                $stmt->bind_param(
                    'isssssssssiii',
                    $divisiId, $subdivisiId, $nama, $namaTampil, $jabatan, $tingkat,
                    $prodi, $prodiTampil, $angkatan, $inisial, $urutan, $isAktif, $id
                );
                $pesan = "Pengurus '$nama' berhasil diupdate.";
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO organisasi_pengurus
                        (divisi_id, subdivisi_id, nama, nama_tampil, jabatan, tingkat,
                         program_studi, program_studi_tampil, angkatan, inisial, urutan, is_aktif)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'isssssssssii',
                    $divisiId, $subdivisiId, $nama, $namaTampil, $jabatan, $tingkat,
                    $prodi, $prodiTampil, $angkatan, $inisial, $urutan, $isAktif
                );
                $pesan = "Pengurus '$nama' berhasil ditambahkan.";
            }
            if (!$stmt->execute()) {
                throw new Exception('Gagal menyimpan pengurus: ' . $stmt->error);
            }
            catatAktivitas($conn, $admin_name, $id > 0 ? 'update' : 'create', $pesan);
            $_SESSION['success_message'] = $pesan;
            header('Location: index.php?divisi_id=' . $divisiId . '#pengurus');
            exit;
        }

        if ($action === 'pengurus_hapus') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $conn->prepare('DELETE FROM organisasi_pengurus WHERE id = ?');
            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                throw new Exception('Gagal menghapus pengurus: ' . $stmt->error);
            }
            catatAktivitas($conn, $admin_name, 'delete', 'Menghapus pengurus struktur organisasi #' . $id);
            $_SESSION['success_message'] = 'Pengurus berhasil dihapus.';
            header('Location: index.php#pengurus');
            exit;
        }

        throw new Exception('Aksi tidak dikenal.');
    } catch (Throwable $e) {
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

// ---------- Ambil data ----------
$tabelSiap = true;
$divisiList = [];
$subdivisiList = [];
$pengurusList = [];
try {
    $result = $conn->query('SELECT * FROM organisasi_divisi ORDER BY urutan ASC, id ASC');
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    while ($row = $result->fetch_assoc()) {
        $divisiList[] = $row;
    }
    $result = $conn->query(
        'SELECT s.*, d.nama AS nama_divisi
         FROM organisasi_subdivisi s
         JOIN organisasi_divisi d ON d.id = s.divisi_id
         ORDER BY d.urutan ASC, s.urutan ASC, s.id ASC'
    );
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    while ($row = $result->fetch_assoc()) {
        $subdivisiList[] = $row;
    }
    $result = $conn->query(
        'SELECT p.*, d.nama AS nama_divisi, s.nama AS nama_subdivisi
         FROM organisasi_pengurus p
         JOIN organisasi_divisi d ON d.id = p.divisi_id
         LEFT JOIN organisasi_subdivisi s ON s.id = p.subdivisi_id
         ORDER BY d.urutan ASC, COALESCE(s.urutan, 0) ASC, p.urutan ASC, p.id ASC'
    );
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    while ($row = $result->fetch_assoc()) {
        $pengurusList[] = $row;
    }
} catch (Throwable $e) {
    $tabelSiap = false;
    error_log('admin struktur: ' . $e->getMessage());
}

$filterDivisi = (int) ($_GET['divisi_id'] ?? 0);

// Baris yang sedang diedit (form diisi dari data lama)
function cariBaris($list, $id)
{
    foreach ($list as $row) {
        if ((int) $row['id'] === (int) $id) {
            return $row;
        }
    }
    return null;
}
$editDivisi = cariBaris($divisiList, $_GET['edit_divisi'] ?? 0);
$editSubdivisi = cariBaris($subdivisiList, $_GET['edit_subdivisi'] ?? 0);
$editPengurus = cariBaris($pengurusList, $_GET['edit_pengurus'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struktur Organisasi - Admin UKM Madani</title>
    <link rel="icon" type="image/png" href="../../assets/images/logo-madani.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a5f3f;
            --secondary-color: #d4af37;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --border-color: #dee2e6;
            --text-dark: #495057;
            --text-muted: #6c757d;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --gradient: linear-gradient(135deg, #1a5f3f 0%, #2d8659 100%);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--light-color); color: var(--text-dark); line-height: 1.6; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px 0; box-shadow: var(--shadow); margin-bottom: 30px; border-radius: 15px; }
        .header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1400px; margin: 0 auto; padding: 0 30px; flex-wrap: wrap; gap: 15px; }
        .page-title { color: var(--primary-color); font-size: 1.8rem; font-weight: 700; display: flex; align-items: center; gap: 15px; }
        .page-title i { color: var(--secondary-color); font-size: 2rem; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 0.9rem; margin-top: 5px; }
        .breadcrumb a { color: var(--primary-color); text-decoration: none; }
        .header-actions { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .btn { padding: 10px 20px; border-radius: 25px; font-weight: 600; font-size: 0.9rem; border: none; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; white-space: nowrap; }
        .btn-primary { background: var(--gradient); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: var(--shadow); }
        .btn-outline { background: white; color: var(--primary-color); border: 2px solid var(--primary-color); }
        .btn-warning { background: #ffc107; color: #343a40; }
        .btn-danger { background: var(--danger-color); color: white; }
        .btn-sm { padding: 6px 14px; font-size: 0.8rem; }
        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .stats-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: var(--shadow); border-left: 4px solid var(--primary-color); }
        .stat-number { font-size: 2.5rem; font-weight: 800; color: var(--primary-color); margin-bottom: 5px; }
        .stat-label { color: var(--text-muted); font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .section-card { background: white; border-radius: 15px; box-shadow: var(--shadow); padding: 25px; margin-bottom: 30px; }
        .section-card h2 { color: var(--primary-color); font-size: 1.3rem; margin-bottom: 5px; display: flex; align-items: center; gap: 10px; }
        .section-card h2 i { color: var(--secondary-color); }
        .section-note { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 20px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 6px; }
        .form-group input, .form-group select { width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-family: inherit; font-size: 0.9rem; }
        .form-group small { color: var(--text-muted); display: block; margin-top: 4px; }
        .form-check { display: flex; align-items: center; gap: 8px; padding-top: 28px; font-weight: 600; font-size: 0.9rem; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 10px 12px; border-bottom: 1px solid var(--border-color); text-align: left; vertical-align: top; }
        th { color: var(--primary-color); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; background: #e6f2ec; color: var(--primary-color); }
        .badge-off { background: #f1f1f1; color: var(--text-muted); }
        .action-buttons { display: flex; gap: 8px; }
        .action-buttons form { display: inline; }
        .filter-row { display: flex; gap: 12px; align-items: end; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-row select { padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-family: inherit; }
        code { background: var(--light-color); padding: 2px 6px; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div>
                <h1 class="page-title"><i class="fas fa-sitemap"></i> Struktur Organisasi</h1>
                <div class="breadcrumb">
                    <a href="../dashboard.php">Dashboard</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Struktur Organisasi</span>
                </div>
            </div>
            <div class="header-actions">
                <a href="#pengurus" class="btn btn-outline"><i class="fas fa-users"></i> Pengurus</a>
                <a href="#divisi" class="btn btn-outline"><i class="fas fa-layer-group"></i> Divisi</a>
                <a href="#subdivisi" class="btn btn-outline"><i class="fas fa-project-diagram"></i> Subdivisi</a>
                <a href="../../tentang.php#organigram" target="_blank" class="btn btn-primary"><i class="fas fa-eye"></i> Lihat di Tentang</a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($success_message): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($success_message) ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($error_message) ?></div>
        <?php endif; ?>

        <?php if (!$tabelSiap): ?>
            <div class="alert alert-danger">
                <i class="fas fa-database"></i>
                <span>Tabel struktur organisasi belum ada. Jalankan dulu <code>database/struktur-organisasi.sql</code>
                di database yang sama dengan tabel berita/artikel, lalu muat ulang halaman ini.
                Selama tabel belum dibuat, tentang.php tetap menampilkan data cadangan.</span>
            </div>
        <?php else: ?>

        <div class="stats-container">
            <div class="stat-card"><div class="stat-number"><?= count($divisiList) ?></div><div class="stat-label">Divisi</div></div>
            <div class="stat-card"><div class="stat-number"><?= count($subdivisiList) ?></div><div class="stat-label">Subdivisi</div></div>
            <div class="stat-card"><div class="stat-number"><?= count($pengurusList) ?></div><div class="stat-label">Pengurus</div></div>
        </div>

        <!-- ================= PENGURUS ================= -->
        <div class="section-card" id="pengurus">
            <h2><i class="fas fa-users"></i> <?= $editPengurus ? 'Edit Pengurus' : 'Tambah Pengurus' ?></h2>
            <p class="section-note">
                Tingkat menentukan posisi tampil di tentang.php: ketua/wakil/kepala/admin tampil sebagai kartu,
                koordinator dan anggota tampil di dalam kartu subdivisi.
                Nama tampil, program studi tampil, dan inisial boleh dikosongkan.
            </p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="pengurus_simpan">
                <input type="hidden" name="id" value="<?= e($editPengurus['id'] ?? 0) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama lengkap *</label>
                        <input type="text" name="nama" required value="<?= e($editPengurus['nama'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Nama tampil di kartu</label>
                        <input type="text" name="nama_tampil" value="<?= e($editPengurus['nama_tampil'] ?? '') ?>" placeholder="Kosong = nama lengkap">
                    </div>
                    <div class="form-group">
                        <label>Jabatan *</label>
                        <input type="text" name="jabatan" required value="<?= e($editPengurus['jabatan'] ?? '') ?>" placeholder="Contoh: Kepala Divisi">
                    </div>
                    <div class="form-group">
                        <label>Tingkat *</label>
                        <select name="tingkat" id="tingkatPengurus" required>
                            <?php foreach ($tingkatPilihan as $nilai => $label): ?>
                                <option value="<?= e($nilai) ?>" <?= ($editPengurus['tingkat'] ?? '') === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Divisi *</label>
                        <select name="divisi_id" id="divisiPengurus" required>
                            <option value="">— Pilih divisi —</option>
                            <?php foreach ($divisiList as $divisi): ?>
                                <option value="<?= e($divisi['id']) ?>" <?= (int) ($editPengurus['divisi_id'] ?? $filterDivisi) === (int) $divisi['id'] ? 'selected' : '' ?>><?= e($divisi['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Subdivisi</label>
                        <select name="subdivisi_id" id="subdivisiPengurus">
                            <option value="">— Tanpa subdivisi —</option>
                            <?php foreach ($subdivisiList as $subdivisi): ?>
                                <option value="<?= e($subdivisi['id']) ?>" data-divisi="<?= e($subdivisi['divisi_id']) ?>"
                                    <?= (int) ($editPengurus['subdivisi_id'] ?? 0) === (int) $subdivisi['id'] ? 'selected' : '' ?>>
                                    <?= e($subdivisi['nama_divisi'] . ' — ' . $subdivisi['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Wajib untuk koordinator dan anggota.</small>
                    </div>
                    <div class="form-group">
                        <label>Program studi</label>
                        <input type="text" name="program_studi" value="<?= e($editPengurus['program_studi'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Program studi tampil</label>
                        <input type="text" name="program_studi_tampil" value="<?= e($editPengurus['program_studi_tampil'] ?? '') ?>" placeholder="Contoh: PWK">
                    </div>
                    <div class="form-group">
                        <label>Angkatan</label>
                        <input type="number" name="angkatan" min="1900" max="2100" value="<?= e($editPengurus['angkatan'] ?? '') ?>" placeholder="2022">
                    </div>
                    <div class="form-group">
                        <label>Inisial avatar</label>
                        <input type="text" name="inisial" maxlength="4" value="<?= e($editPengurus['inisial'] ?? '') ?>" placeholder="Kosong = dari nama">
                    </div>
                    <div class="form-group">
                        <label>Urutan</label>
                        <input type="number" name="urutan" value="<?= e($editPengurus['urutan'] ?? 0) ?>">
                        <small>Kecil tampil lebih dulu.</small>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_aktif" id="pengurusAktif" <?= !isset($editPengurus) || $editPengurus['is_aktif'] ? 'checked' : '' ?>>
                        <label for="pengurusAktif">Aktif (tampil di tentang.php)</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $editPengurus ? 'Simpan Perubahan' : 'Tambah Pengurus' ?></button>
                <?php if ($editPengurus): ?>
                    <a href="index.php#pengurus" class="btn btn-outline">Batal edit</a>
                <?php endif; ?>
            </form>

            <form method="get" class="filter-row" style="margin-top: 30px;">
                <div>
                    <label style="font-weight:600; font-size:0.85rem; display:block; margin-bottom:6px;">Filter divisi</label>
                    <select name="divisi_id">
                        <option value="0">Semua divisi</option>
                        <?php foreach ($divisiList as $divisi): ?>
                            <option value="<?= e($divisi['id']) ?>" <?= $filterDivisi === (int) $divisi['id'] ? 'selected' : '' ?>><?= e($divisi['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
            </form>

            <div class="table-container">
                <table>
                    <thead><tr><th>Nama</th><th>Jabatan</th><th>Tingkat</th><th>Divisi / Subdivisi</th><th>Prodi</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($pengurusList as $pengurus): ?>
                        <?php if ($filterDivisi > 0 && (int) $pengurus['divisi_id'] !== $filterDivisi) continue; ?>
                        <tr>
                            <td><strong><?= e($pengurus['nama']) ?></strong></td>
                            <td><?= e($pengurus['jabatan']) ?></td>
                            <td><span class="badge"><?= e($pengurus['tingkat']) ?></span></td>
                            <td><?= e($pengurus['nama_divisi']) ?><?= $pengurus['nama_subdivisi'] ? ' — ' . e($pengurus['nama_subdivisi']) : '' ?></td>
                            <td><?= e(trim(($pengurus['program_studi'] ?? '') . ' ' . ($pengurus['angkatan'] ?? ''))) ?></td>
                            <td><?= e($pengurus['urutan']) ?></td>
                            <td><?= $pengurus['is_aktif'] ? '<span class="badge">Aktif</span>' : '<span class="badge badge-off">Nonaktif</span>' ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="btn btn-warning btn-sm" href="index.php?edit_pengurus=<?= e($pengurus['id']) ?>#pengurus"><i class="fas fa-edit"></i></a>
                                    <form method="post" onsubmit="return confirm('Hapus pengurus <?= e(addslashes($pengurus['nama'])) ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="pengurus_hapus">
                                        <input type="hidden" name="id" value="<?= e($pengurus['id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================= DIVISI ================= -->
        <div class="section-card" id="divisi">
            <h2><i class="fas fa-layer-group"></i> <?= $editDivisi ? 'Edit Divisi' : 'Tambah Divisi' ?></h2>
            <p class="section-note">
                Tipe presidium memakai layout Badan Pengurus Harian (ketua, wakil, lalu sekretaris/bendahara).
                Ganti periode cukup ubah di sini; subtitle tentang.php mengikuti divisi aktif pertama.
                Untuk kepengurusan baru, buat divisi periode baru lalu nonaktifkan yang lama.
            </p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="divisi_simpan">
                <input type="hidden" name="id" value="<?= e($editDivisi['id'] ?? 0) ?>">
                <div class="form-grid">
                    <div class="form-group"><label>Nama *</label><input type="text" name="nama" required value="<?= e($editDivisi['nama'] ?? '') ?>" placeholder="Contoh: PSDM"></div>
                    <div class="form-group"><label>Deskripsi</label><input type="text" name="deskripsi" value="<?= e($editDivisi['deskripsi'] ?? '') ?>" placeholder="Kepanjangan divisi"></div>
                    <div class="form-group">
                        <label>Tipe</label>
                        <select name="tipe">
                            <option value="divisi" <?= ($editDivisi['tipe'] ?? '') === 'divisi' ? 'selected' : '' ?>>Divisi biasa</option>
                            <option value="presidium" <?= ($editDivisi['tipe'] ?? '') === 'presidium' ? 'selected' : '' ?>>Presidium / BPH</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Periode</label><input type="text" name="periode" value="<?= e($editDivisi['periode'] ?? '2025/2026') ?>"></div>
                    <div class="form-group"><label>Urutan</label><input type="number" name="urutan" value="<?= e($editDivisi['urutan'] ?? 0) ?>"></div>
                    <div class="form-check">
                        <input type="checkbox" name="is_aktif" id="divisiAktif" <?= !isset($editDivisi) || $editDivisi['is_aktif'] ? 'checked' : '' ?>>
                        <label for="divisiAktif">Aktif</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $editDivisi ? 'Simpan Perubahan' : 'Tambah Divisi' ?></button>
                <?php if ($editDivisi): ?><a href="index.php#divisi" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </form>

            <div class="table-container" style="margin-top: 25px;">
                <table>
                    <thead><tr><th>Nama</th><th>Deskripsi</th><th>Tipe</th><th>Periode</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($divisiList as $divisi): ?>
                        <tr>
                            <td><strong><?= e($divisi['nama']) ?></strong></td>
                            <td><?= e($divisi['deskripsi']) ?></td>
                            <td><span class="badge"><?= e($divisi['tipe']) ?></span></td>
                            <td><?= e($divisi['periode']) ?></td>
                            <td><?= e($divisi['urutan']) ?></td>
                            <td><?= $divisi['is_aktif'] ? '<span class="badge">Aktif</span>' : '<span class="badge badge-off">Nonaktif</span>' ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="btn btn-warning btn-sm" href="index.php?edit_divisi=<?= e($divisi['id']) ?>#divisi"><i class="fas fa-edit"></i></a>
                                    <form method="post" onsubmit="return confirm('Hapus divisi <?= e(addslashes($divisi['nama'])) ?> beserta subdivisi dan semua pengurusnya?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="divisi_hapus">
                                        <input type="hidden" name="id" value="<?= e($divisi['id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================= SUBDIVISI ================= -->
        <div class="section-card" id="subdivisi">
            <h2><i class="fas fa-project-diagram"></i> <?= $editSubdivisi ? 'Edit Subdivisi' : 'Tambah Subdivisi' ?></h2>
            <p class="section-note">Subdivisi tampil sebagai kartu berisi koordinator dan daftar anggota di dalam divisinya. Ikon memakai class Font Awesome.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="subdivisi_simpan">
                <input type="hidden" name="id" value="<?= e($editSubdivisi['id'] ?? 0) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Divisi *</label>
                        <select name="divisi_id" required>
                            <option value="">— Pilih divisi —</option>
                            <?php foreach ($divisiList as $divisi): ?>
                                <option value="<?= e($divisi['id']) ?>" <?= (int) ($editSubdivisi['divisi_id'] ?? 0) === (int) $divisi['id'] ? 'selected' : '' ?>><?= e($divisi['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Nama *</label><input type="text" name="nama" required value="<?= e($editSubdivisi['nama'] ?? '') ?>" placeholder="Contoh: KADERISASI"></div>
                    <div class="form-group"><label>Ikon</label><input type="text" name="ikon" value="<?= e($editSubdivisi['ikon'] ?? '') ?>" placeholder="fa-users"><small>Lihat fontawesome.com/icons</small></div>
                    <div class="form-group"><label>Urutan</label><input type="number" name="urutan" value="<?= e($editSubdivisi['urutan'] ?? 0) ?>"></div>
                    <div class="form-check">
                        <input type="checkbox" name="is_aktif" id="subdivisiAktif" <?= !isset($editSubdivisi) || $editSubdivisi['is_aktif'] ? 'checked' : '' ?>>
                        <label for="subdivisiAktif">Aktif</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $editSubdivisi ? 'Simpan Perubahan' : 'Tambah Subdivisi' ?></button>
                <?php if ($editSubdivisi): ?><a href="index.php#subdivisi" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </form>

            <div class="table-container" style="margin-top: 25px;">
                <table>
                    <thead><tr><th>Nama</th><th>Divisi</th><th>Ikon</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($subdivisiList as $subdivisi): ?>
                        <tr>
                            <td><strong><i class="fas <?= e(preg_match('/^fa-[a-z0-9-]+$/', $subdivisi['ikon'] ?? '') ? $subdivisi['ikon'] : 'fa-users') ?>"></i> <?= e($subdivisi['nama']) ?></strong></td>
                            <td><?= e($subdivisi['nama_divisi']) ?></td>
                            <td><code><?= e($subdivisi['ikon']) ?></code></td>
                            <td><?= e($subdivisi['urutan']) ?></td>
                            <td><?= $subdivisi['is_aktif'] ? '<span class="badge">Aktif</span>' : '<span class="badge badge-off">Nonaktif</span>' ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="btn btn-warning btn-sm" href="index.php?edit_subdivisi=<?= e($subdivisi['id']) ?>#subdivisi"><i class="fas fa-edit"></i></a>
                                    <form method="post" onsubmit="return confirm('Hapus subdivisi <?= e(addslashes($subdivisi['nama'])) ?> beserta koordinator dan anggotanya?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="subdivisi_hapus">
                                        <input type="hidden" name="id" value="<?= e($subdivisi['id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php endif; ?>
    </div>

    <script>
        // Subdivisi hanya relevan untuk koordinator/anggota dan harus
        // milik divisi yang dipilih; pilihan lain disembunyikan.
        (function () {
            var tingkat = document.getElementById('tingkatPengurus');
            var divisi = document.getElementById('divisiPengurus');
            var subdivisi = document.getElementById('subdivisiPengurus');
            if (!tingkat || !divisi || !subdivisi) return;
            function sesuaikan() {
                var perluSub = tingkat.value === 'koordinator' || tingkat.value === 'anggota';
                subdivisi.disabled = !perluSub;
                subdivisi.required = perluSub;
                Array.prototype.forEach.call(subdivisi.options, function (opsi) {
                    if (!opsi.value) return;
                    opsi.hidden = opsi.getAttribute('data-divisi') !== divisi.value;
                });
                if (subdivisi.selectedOptions.length && subdivisi.selectedOptions[0].hidden) {
                    subdivisi.value = '';
                }
            }
            tingkat.addEventListener('change', sesuaikan);
            divisi.addEventListener('change', sesuaikan);
            sesuaikan();
        })();
    </script>
</body>
</html>
