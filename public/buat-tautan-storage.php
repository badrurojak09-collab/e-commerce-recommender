<?php

/**
 * Pembuat tautan storage untuk shared hosting tanpa Terminal.
 *
 * Cara pakai:
 *   1. Buka https://domain-anda.com/buat-tautan-storage.php?kunci=sinarjaya
 *   2. Hapus berkas ini setelah muncul pesan berhasil.
 *
 * Tautan yang dibuat: public/storage -> storage/app/public
 * Tanpa tautan ini foto produk tidak bisa dibuka dari browser.
 */

$kunci = 'sinarjaya';

if (($_GET['kunci'] ?? '') !== $kunci) {
    http_response_code(403);
    echo 'Akses ditolak. Tambahkan ?kunci=' . $kunci . ' pada alamat.';
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$target = dirname(__DIR__) . '/storage/app/public';
$tautan = __DIR__ . '/storage';

if (!is_dir($target)) {
    echo "GAGAL: folder tujuan tidak ada: {$target}\n";
    exit;
}

if (is_link($tautan)) {
    echo "SUDAH ADA: {$tautan} -> " . readlink($tautan) . "\n";
    exit;
}

if (file_exists($tautan)) {
    echo "GAGAL: {$tautan} sudah ada dan bukan tautan. Hapus dulu folder itu.\n";
    exit;
}

if (!function_exists('symlink')) {
    echo "GAGAL: fungsi symlink() dimatikan hosting. Minta hosting membuat tautan:\n";
    echo "ln -s {$target} {$tautan}\n";
    exit;
}

if (@symlink($target, $tautan)) {
    echo "BERHASIL: public/storage -> storage/app/public\n";
    echo "Sekarang hapus berkas buat-tautan-storage.php ini.\n";
} else {
    echo "GAGAL membuat tautan. Minta hosting menjalankan:\n";
    echo "ln -s {$target} {$tautan}\n";
}
