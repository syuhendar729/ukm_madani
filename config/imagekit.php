<?php
// Helper upload gambar ke ImageKit (server-side, tanpa SDK).
// Kunci dibaca dari config/imagekit.local.php (tidak ikut Git)
// atau environment variable IMAGEKIT_PRIVATE_KEY + IMAGEKIT_URL_ENDPOINT.

function imagekit_config() {
    $local = __DIR__ . '/imagekit.local.php';
    if (file_exists($local)) {
        $config = require $local;
    } else {
        $config = [
            'private_key' => getenv('IMAGEKIT_PRIVATE_KEY') ?: '',
            'url_endpoint' => getenv('IMAGEKIT_URL_ENDPOINT') ?: '',
        ];
    }

    if (empty($config['private_key']) || empty($config['url_endpoint'])) {
        throw new Exception('Konfigurasi ImageKit belum diisi (config/imagekit.local.php).');
    }

    $config['url_endpoint'] = rtrim($config['url_endpoint'], '/');
    return $config;
}

// Upload satu file dari path temp PHP ($_FILES['gambar']['tmp_name']).
// $folder contoh: '/madani/berita'
// Return array respons ImageKit: url, filePath, fileId, name, dll.
function imagekit_upload($tmp_path, $file_name, $folder) {
    $config = imagekit_config();

    $ch = curl_init('https://upload.imagekit.io/api/v1/files/upload');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_USERPWD => $config['private_key'] . ':',
        CURLOPT_POSTFIELDS => [
            'file' => new CURLFile($tmp_path, mime_content_type($tmp_path), $file_name),
            'fileName' => $file_name,
            'folder' => $folder,
            'useUniqueFileName' => 'true',
        ],
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new Exception('Gagal menghubungi ImageKit: ' . $curl_error);
    }

    $data = json_decode($response, true);
    if ($http_code !== 200 || empty($data['url'])) {
        $message = $data['message'] ?? 'respons tidak dikenal';
        throw new Exception('Upload ImageKit gagal (HTTP ' . $http_code . '): ' . $message);
    }

    return $data;
}

// Ubah nilai kolom gambar di database jadi URL siap tampil.
// - URL penuh (http...)        -> dipakai apa adanya
// - filePath ImageKit (/...)   -> ditempel ke URL endpoint
// - nama file lama             -> path lokal assets/uploads/<folder>/
function imagekit_url($stored, $legacy_folder = '', $prefix = '') {
    if (empty($stored)) {
        return '';
    }
    if (preg_match('#^https?://#', $stored)) {
        return $stored;
    }
    if ($stored[0] === '/') {
        return imagekit_config()['url_endpoint'] . $stored;
    }
    return $prefix . 'assets/uploads/' . $legacy_folder . '/' . $stored;
}

// Pastikan kolom penyimpan fileId ada (dibuat sekali, sesudah itu tidak berubah).
function imagekit_ensure_file_id_column($conn, $table, $column, $after) {
    try {
        $check = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
        if ($check && $check->num_rows == 0) {
            $conn->query("ALTER TABLE $table ADD COLUMN $column VARCHAR(255) NULL AFTER $after");
        }
    } catch (Exception $e) {
        // Ignore errors
    }
}

// Kecilkan gambar jpg/png di file temp sebelum upload (maks 1200x800)
// supaya storage ImageKit hemat. Format lain dibiarkan apa adanya.
function imagekit_resize_temp($tmp_path, $extension) {
    if (!function_exists('imagecreatefromjpeg') || !in_array($extension, ['jpg', 'jpeg', 'png'])) {
        return;
    }
    $info = getimagesize($tmp_path);
    if (!$info) {
        return;
    }
    [$width, $height] = $info;
    if ($width <= 1200 && $height <= 800) {
        return;
    }
    $ratio = min(1200 / $width, 800 / $height);
    $new_width = (int)($width * $ratio);
    $new_height = (int)($height * $ratio);
    $source = ($extension === 'png') ? imagecreatefrompng($tmp_path) : imagecreatefromjpeg($tmp_path);
    if (!$source) {
        return;
    }
    $resized = imagecreatetruecolor($new_width, $new_height);
    if ($extension === 'png') {
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
    }
    imagecopyresampled($resized, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    if ($extension === 'png') {
        imagepng($resized, $tmp_path, 6);
    } else {
        imagejpeg($resized, $tmp_path, 85);
    }
    imagedestroy($source);
    imagedestroy($resized);
}

// Hapus file di ImageKit berdasarkan fileId dari respons upload.
function imagekit_delete($file_id) {
    $config = imagekit_config();

    $ch = curl_init('https://api.imagekit.io/v1/files/' . urlencode($file_id));
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'DELETE',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERPWD => $config['private_key'] . ':',
    ]);

    curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $http_code === 200 || $http_code === 204;
}