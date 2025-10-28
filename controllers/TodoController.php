<?php
/**
 * controllers/TodoController.php
 * * Controller utama untuk mengelola logika bisnis aplikasi Todo List (MVC).
 * Bertanggung jawab untuk menerima input, berinteraksi dengan TodoModel,
 * dan mengarahkan pengguna ke View atau mengembalikan respons JSON.
 */

// Memuat Model yang diperlukan
require_once __DIR__ . '/../models/TodoModel.php';

// Pastikan sesi dimulai untuk Flash Messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pengaturan Pelaporan Error (untuk Development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

class TodoController
{
    /**
     * @var TodoModel Instance dari Model untuk interaksi database.
     */
    private TodoModel $model;

    /**
     * Constructor.
     * Menginisialisasi TodoModel.
     */
    public function __construct()
    {
        $this->model = new TodoModel();
    }

//
// --------------------------------------------------------------------------
//

    /**
     * Menampilkan halaman utama Todo List.
     * Mengambil data todo berdasarkan filter dan query pencarian.
     */
    public function index(): void
    {
        // 1. Ambil input filter dan search (menggunakan Null Coalescing Operator untuk kebersihan)
        $filter = $_GET['filter'] ?? 'all';
        $q = trim($_GET['q'] ?? '');

        // 2. Ambil data dari Model
        $todos = $this->model->getTodos($filter, $q);

        // 3. Muat View
        include __DIR__ . '/../views/TodoView.php';
    }

//
// --------------------------------------------------------------------------
//

    /**
     * Menangani pembuatan Todo baru (POST request).
     */
    public function create(): void
    {
        // Hanya proses jika metode request adalah POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectToIndex();
            return;
        }

        // 1. Ambil dan bersihkan data input
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        // 2. Validasi Input: Judul tidak boleh kosong
        if ($title === '') {
            $_SESSION['error'] = "Judul tidak boleh kosong.";
            $this->redirectToIndex();
            return;
        }

        // 3. Validasi Bisnis: Judul harus unik
        if ($this->model->titleExists($title)) {
            $_SESSION['error'] = "Judul sudah ada. Gunakan judul lain.";
            $this->redirectToIndex();
            return;
        }

        // 4. Proses Model (Create)
        if ($this->model->createTodo($title, $description)) {
            $_SESSION['success'] = "Tugas **'{$title}'** berhasil ditambahkan! 🎉";
        } else {
            $_SESSION['error'] = "Gagal menambahkan tugas. Silakan coba lagi.";
        }
        
        // 5. Redirect ke halaman utama
        $this->redirectToIndex();
    }

//
// --------------------------------------------------------------------------
//

    /**
     * Menangani pembaruan Todo yang sudah ada (POST request).
     */
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectToIndex();
            return;
        }

        // 1. Ambil dan bersihkan data input
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        // Checkbox hanya dikirim jika dicentang, jadi kita ubah ke boolean
        $is_finished = isset($_POST['is_finished']);

        // 2. Validasi ID dan Judul
        if ($id <= 0) {
            $_SESSION['error'] = "ID tugas tidak valid.";
            $this->redirectToIndex();
            return;
        }
        if ($title === '') {
            $_SESSION['error'] = "Judul tidak boleh kosong.";
            $this->redirectToIndex();
            return;
        }

        // 3. Validasi Bisnis: Judul unik (kecuali ID saat ini)
        if ($this->model->titleExists($title, $id)) {
            $_SESSION['error'] = "Judul sudah ada. Gunakan judul lain.";
            $this->redirectToIndex();
            return;
        }

        // 4. Proses Model (Update)
        if ($this->model->updateTodo($id, $title, $description, $is_finished)) {
            $_SESSION['success'] = "Tugas **'{$title}'** berhasil diperbarui.";
        } else {
            $_SESSION['error'] = "Gagal memperbarui tugas. ID tidak ditemukan atau terjadi kesalahan database.";
        }
        
        // 5. Redirect ke halaman utama
        $this->redirectToIndex();
    }

//
// --------------------------------------------------------------------------
//

    /**
     * Menangani penghapusan Todo (GET request).
     */
    public function delete(): void
    {
        // 1. Validasi input ID
        $id = (int)($_GET['id'] ?? 0);

        if ($id > 0) {
            // 2. Proses Model (Delete)
            if ($this->model->deleteTodo($id)) {
                $_SESSION['success'] = "Tugas berhasil dihapus.";
            } else {
                $_SESSION['error'] = "Gagal menghapus tugas. ID tidak ditemukan atau terjadi kesalahan database.";
            }
        } else {
            $_SESSION['error'] = "ID tugas tidak valid untuk dihapus.";
        }
        
        // 3. Redirect ke halaman utama
        $this->redirectToIndex();
    }

//
// --------------------------------------------------------------------------
//

    /**
     * Mengembalikan detail satu Todo sebagai JSON (AJAX/Fetch request).
     */
    public function detail(): void
    {
        // 1. Validasi input ID
        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'ID tugas tidak valid.']);
            return;
        }

        // 2. Ambil data dari Model
        $todo = $this->model->getTodoById($id);

        // 3. Kirim respons JSON
        header('Content-Type: application/json');
        
        if ($todo) {
            echo json_encode($todo);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Tugas tidak ditemukan.']);
        }
    }

//
// --------------------------------------------------------------------------
//

    /**
     * Menangani pembaruan urutan posisi Todo (AJAX POST request).
     */
    public function reorder(): void
    {
        // 1. Baca payload JSON dari request body
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);

        // 2. Validasi Payload
        if (!isset($data['order']) || !is_array($data['order'])) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid payload: missing order array.']);
            return;
        }
        
        $order = $data['order'];
        $map = [];
        $pos = 1;

        // 3. Buat map ID => Position
        foreach ($order as $id) {
            // Pastikan ID adalah integer
            $map[(int)$id] = $pos++;
        }

        // 4. Proses Model (Reorder Positions)
        $ok = $this->model->reorderPositions($map);

        // 5. Kirim respons JSON
        header('Content-Type: application/json');
        echo json_encode(['success' => $ok]);
    }
    
//
// --------------------------------------------------------------------------
//

    /**
     * Metode utilitas untuk melakukan redirect ke halaman index dan menghentikan eksekusi.
     */
    private function redirectToIndex(): void
    {
        header('Location: index.php');
        exit;
    }
}