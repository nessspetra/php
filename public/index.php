<?php
/**
 * public/index.php
 * * Front Controller Sederhana untuk Aplikasi Todo List.
 * Bertanggung jawab untuk inisialisasi, memuat controller yang diperlukan, 
 * routing (mengarahkan permintaan berdasarkan 'action'), dan memanggil 
 * metode controller yang sesuai.
 */

// ==============================================
// 1. INISIALISASI DAN KONFIGURASI
// ==============================================

// Pengaturan Pelaporan Error (Hanya untuk Lingkungan Development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Definisikan konstanta PATH untuk memudahkan pemeliharaan
define('ROOT_PATH', dirname(__DIR__));
define('CONTROLLER_PATH', ROOT_PATH . '/controllers/TodoController.php');

// ==============================================
// 2. PEMUATAN DEPENDENSI
// ==============================================

// Pastikan file controller ada sebelum dimuat
if (!file_exists(CONTROLLER_PATH)) {
    http_response_code(500);
    die('Internal Server Error: TodoController.php tidak ditemukan.');
}

// Memuat Controller Utama
require_once CONTROLLER_PATH;

// Buat instance dari controller
$controller = new TodoController();

// ==============================================
// 3. ROUTING (Penentuan Aksi)
// ==============================================

/**
 * Ambil 'action' dari parameter query string ($_GET['action']).
 * Default action adalah 'index' jika parameter tidak tersedia.
 * * Catatan: Penggunaan $_GET untuk routing sederhana adalah praktik umum di 
 * aplikasi kecil tanpa framework routing yang kompleks.
 */
$action = $_GET['action'] ?? 'index';

// ==============================================
// 4. DISPATCHING (Pemanggilan Metode Controller)
// ==============================================

/**
 * Switch case untuk mengarahkan permintaan ke metode yang sesuai di dalam controller.
 */
switch ($action) {
    case 'create':
        // Handle penambahan Todo baru (biasanya POST request)
        $controller->create();
        break;

    case 'update':
        // Handle pembaruan Todo yang sudah ada (biasanya POST request)
        $controller->update();
        break;

    case 'delete':
        // Handle penghapusan Todo (biasanya GET request dengan konfirmasi)
        $controller->delete();
        break;

    case 'detail':
        // Handle pengambilan detail satu Todo (biasanya AJAX/Fetch request, mengembalikan JSON)
        $controller->detail();
        break;

    case 'reorder':
        // Handle perubahan urutan Todo (biasanya AJAX/Fetch POST request)
        $controller->reorder();
        break;

    case 'index':
    default:
        // Default action: Menampilkan halaman utama Todo List
        $controller->index();
        break;
}

