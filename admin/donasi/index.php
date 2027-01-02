<?php
// admin/donasi/index.php
// Kelola metode donasi/infaq yang tampil di beranda: foto QRIS,
// rekening bank/e-wallet, dan narahubung konfirmasi (tabel donasi_metode).
// Tiap ganti kepengurusan cukup edit di sini, tidak perlu ubah kode.
session_start();
require_once '../../config/database.php';
require_once '../../config/imagekit.php';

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

function e($teks) {
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

// Buat tabel + isi data awal (sama dengan yang selama ini hardcode
// di beranda) sekali saja, saat pertama halaman ini dibuka.
$conn->query("CREATE TABLE IF NOT EXISTS donasi_metode (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis ENUM('qris','bank','narahubung') NOT NULL,
    nama VARCHAR(100) NOT NULL,
    nomor VARCHAR(50) NULL,
    atas_nama VARCHAR(100) NULL,
    gambar VARCHAR(255) NULL,
    gambar_file_id VARCHAR(255) NULL,
    urutan INT NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$jumlah = $conn->query("SELECT COUNT(*) AS total FROM donasi_metode")->fetch_assoc()['total'];
if ((int) $jumlah === 0) {
    $seed = $conn->prepare(
        "INSERT INTO donasi_metode (jenis, nama, nomor, atas_nama, urutan) VALUES (?, ?, ?, ?, ?)"
    );
    $awal = [
        ['bank', 'Bank BRI', '3267 0105 1866 539', 'Dewi Hotimatur Romdoni', 1],
        ['bank', 'DANA', '+62 815-3986-0169', 'Dio Rizky Pratama', 2],
        ['narahubung', 'Ikhwan', '6281539860169', null, 1],
        ['narahubung', 'Akhwat', '6285269359166', null, 2],
    ];
    foreach ($awal as $baris) {
        $seed->bind_param('ssssi', $baris[0], $baris[1], $baris[2], $baris[3], $baris[4]);
        $seed->execute();
    }
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = 'Token form tidak valid, coba lagi.';
        header('Location: index.php');
        exit;
    }

    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            $id = (int) ($_POST['id'] ?? 0);
            $jenis = in_array($_POST['jenis'] ?? '', ['qris', 'bank', 'narahubung'], true)
                ? $_POST['jenis'] : 'bank';
            $nama = trim($_POST['nama'] ?? '');
            $nomor = trim($_POST['nomor'] ?? '') ?: null;
            $atas_nama = trim($_POST['atas_nama'] ?? '') ?: null;
            $urutan = (int) ($_POST['urutan'] ?? 0);
            $aktif = isset($_POST['aktif']) ? 1 : 0;
            if ($nama === '') {
                throw new Exception('Nama wajib diisi.');
            }
            if ($jenis !== 'qris' && $nomor === null) {
                throw new Exception('Nomor wajib diisi untuk bank/e-wallet dan narahubung.');
            }

            // Data lama (untuk gambar QRIS yang sudah ada)
            $lama = null;
            if ($id > 0) {
                $stmt = $conn->prepare("SELECT * FROM donasi_metode WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $lama = $stmt->get_result()->fetch_assoc();
            }
            $gambar = $lama['gambar'] ?? null;
            $gambar_file_id = $lama['gambar_file_id'] ?? null;
            $file_id_baru = null;

            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                $extension = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new Exception('Foto QRIS harus JPG, PNG, atau WEBP.');
                }
                if ($_FILES['gambar']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('Foto QRIS maksimal 5MB.');
                }
                // QRIS tidak di-resize/kompres supaya tetap tajam saat di-scan.
                $hasil = imagekit_upload(
                    $_FILES['gambar']['tmp_name'],
                    'qris_' . date('Y-m-d_H-i-s_') . uniqid() . '.' . $extension,
                    '/madani/donasi'
                );
                $gambar = $hasil['filePath'];
                $file_id_baru = $hasil['fileId'];
                $gambar_file_id = $file_id_baru;
            }
            if ($jenis === 'qris' && empty($gambar)) {
                throw new Exception('Metode QRIS wajib ada foto QRIS-nya.');
            }

            if ($id > 0) {
                $stmt = $conn->prepare(
                    "UPDATE donasi_metode SET jenis = ?, nama = ?, nomor = ?, atas_nama = ?,
                     gambar = ?, gambar_file_id = ?, urutan = ?, aktif = ? WHERE id = ?"
                );
                $stmt->bind_param('ssssssiii', $jenis, $nama, $nomor, $atas_nama,
                    $gambar, $gambar_file_id, $urutan, $aktif, $id);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO donasi_metode (jenis, nama, nomor, atas_nama, gambar, gambar_file_id, urutan, aktif)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('ssssssii', $jenis, $nama, $nomor, $atas_nama,
                    $gambar, $gambar_file_id, $urutan, $aktif);
            }
            if (!$stmt->execute()) {
                if ($file_id_baru) {
                    imagekit_delete($file_id_baru);
                }
                throw new Exception('Gagal menyimpan: ' . $stmt->error);
            }
            // Gambar lama dihapus setelah simpan berhasil.
            if ($file_id_baru && !empty($lama['gambar_file_id'])) {
                imagekit_delete($lama['gambar_file_id']);
            }
            $_SESSION['success_message'] = 'Metode donasi berhasil disimpan.';
        } elseif ($aksi === 'hapus') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $conn->prepare("SELECT gambar_file_id FROM donasi_metode WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt = $conn->prepare("DELETE FROM donasi_metode WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if (!empty($row['gambar_file_id'])) {
                imagekit_delete($row['gambar_file_id']);
            }
            $_SESSION['success_message'] = 'Metode donasi dihapus.';
        } elseif ($aksi === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $conn->prepare("UPDATE donasi_metode SET aktif = 1 - aktif WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Status metode donasi diubah.';
        }
    } catch (Throwable $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
    header('Location: index.php');
    exit;
}

$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM donasi_metode WHERE id = ?");
    $stmt->bind_param('i', $_GET['edit']);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

$daftar = ['qris' => [], 'bank' => [], 'narahubung' => []];
$result = $conn->query("SELECT * FROM donasi_metode ORDER BY jenis, urutan, id");
while ($row = $result->fetch_assoc()) {
    $daftar[$row['jenis']][] = $row;
}
$label_jenis = ['qris' => 'QRIS', 'bank' => 'Bank / E-Wallet', 'narahubung' => 'Narahubung Konfirmasi'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Donasi / Infaq - UKM Madani Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
    * { box-sizing: border-box; font-family: 'Poppins', sans-serif; }
    body { margin: 0; background: #f4f6f5; color: #1f2937; }
    .wrap { max-width: 960px; margin: 0 auto; padding: 24px 16px 48px; }
    h1 { font-size: 1.4rem; color: #1a5f3f; margin: 0 0 4px; }
    .sub { color: #6b7280; font-size: .9rem; margin-bottom: 20px; }
    .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 20px; margin-bottom: 20px; }
    .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: .9rem; }
    .alert-sukses { background: #dcfce7; color: #166534; }
    .alert-gagal { background: #fee2e2; color: #991b1b; }
    label { display: block; font-size: .85rem; font-weight: 600; margin: 12px 0 4px; }
    input[type=text], input[type=number], select { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
    @media (max-width: 640px) { .grid { grid-template-columns: 1fr; } }
    .btn { display: inline-block; padding: 9px 18px; border: 0; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: .9rem; text-decoration: none; }
    .btn-utama { background: #1a5f3f; color: #fff; margin-top: 16px; }
    .btn-kecil { padding: 6px 12px; font-size: .8rem; background: #eef2f0; color: #1a5f3f; }
    .btn-hapus { background: #fee2e2; color: #991b1b; }
    table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #eef2f0; vertical-align: middle; }
    .nonaktif { opacity: .45; }
    .qris-thumb { width: 56px; height: 56px; object-fit: contain; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; }
    .aksi { display: flex; gap: 6px; flex-wrap: wrap; }
    .aksi form { margin: 0; }
</style>
</head>
<body>
<div class="wrap">
    <h1><i class="fas fa-hand-holding-heart"></i> Donasi / Infaq</h1>
    <p class="sub">Data ini tampil di bagian Infaq Madani beranda. Tiap ganti kepengurusan, cukup edit di sini.
       <a href="../dashboard.php">← Dashboard</a></p>

    <?php if ($success_message): ?><div class="alert alert-sukses"><?= e($success_message) ?></div><?php endif; ?>
    <?php if ($error_message): ?><div class="alert alert-gagal"><?= e($error_message) ?></div><?php endif; ?>

    <div class="card">
        <strong><?= $edit ? 'Edit metode' : 'Tambah metode' ?></strong>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">
            <div class="grid">
                <div>
                    <label>Jenis</label>
                    <select name="jenis" id="jenis">
                        <?php foreach ($label_jenis as $nilai => $label): ?>
                            <option value="<?= e($nilai) ?>" <?= ($edit['jenis'] ?? '') === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Nama (bank/e-wallet, atau label narahubung)</label>
                    <input type="text" name="nama" required value="<?= e($edit['nama'] ?? '') ?>" placeholder="cth: Bank BRI / DANA / Ikhwan">
                </div>
                <div>
                    <label>Nomor rekening / nomor WhatsApp</label>
                    <input type="text" name="nomor" value="<?= e($edit['nomor'] ?? '') ?>" placeholder="cth: 3267 0105 1866 539 atau 62812xxxxxxx">
                </div>
                <div>
                    <label>Atas nama (untuk rekening)</label>
                    <input type="text" name="atas_nama" value="<?= e($edit['atas_nama'] ?? '') ?>" placeholder="cth: Dewi Hotimatur Romdoni">
                </div>
                <div>
                    <label>Foto QRIS (khusus jenis QRIS)</label>
                    <input type="file" name="gambar" accept="image/*">
                    <?php if (!empty($edit['gambar'])): ?>
                        <div style="margin-top:8px"><img class="qris-thumb" src="<?= e(imagekit_url($edit['gambar'], 'donasi', '../../')) ?>" alt="QRIS saat ini"></div>
                    <?php endif; ?>
                </div>
                <div>
                    <label>Urutan tampil</label>
                    <input type="number" name="urutan" value="<?= e($edit['urutan'] ?? 0) ?>">
                    <label style="font-weight:400"><input type="checkbox" name="aktif" <?= !isset($edit) || $edit['aktif'] ? 'checked' : '' ?>> Aktif (tampil di beranda)</label>
                </div>
            </div>
            <button class="btn btn-utama" type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah' ?></button>
            <?php if ($edit): ?><a class="btn btn-kecil" href="index.php">Batal edit</a><?php endif; ?>
        </form>
    </div>

    <?php foreach ($label_jenis as $jenis => $label): ?>
    <div class="card">
        <strong><?= e($label) ?></strong>
        <?php if (empty($daftar[$jenis])): ?>
            <p class="sub" style="margin:8px 0 0">Belum ada data.</p>
        <?php else: ?>
        <table>
            <tr><th>Nama</th><th>Nomor</th><th>Atas nama</th><th>QRIS</th><th>Urutan</th><th>Aksi</th></tr>
            <?php foreach ($daftar[$jenis] as $row): ?>
            <tr class="<?= $row['aktif'] ? '' : 'nonaktif' ?>">
                <td><?= e($row['nama']) ?><?= $row['aktif'] ? '' : ' (nonaktif)' ?></td>
                <td><?= e($row['nomor']) ?></td>
                <td><?= e($row['atas_nama']) ?></td>
                <td><?php if (!empty($row['gambar'])): ?><img class="qris-thumb" src="<?= e(imagekit_url($row['gambar'], 'donasi', '../../')) ?>" alt="QRIS <?= e($row['nama']) ?>"><?php endif; ?></td>
                <td><?= e($row['urutan']) ?></td>
                <td><div class="aksi">
                    <a class="btn btn-kecil" href="index.php?edit=<?= e($row['id']) ?>">Edit</a>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="aksi" value="toggle">
                        <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                        <button class="btn btn-kecil" type="submit"><?= $row['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('Hapus metode ini?')">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                        <button class="btn btn-kecil btn-hapus" type="submit">Hapus</button>
                    </form>
                </div></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
</body>
</html>
