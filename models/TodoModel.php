<?php
/**
 * models/TodoModel.php
 * * * Model untuk mengelola semua interaksi database (CRUD) dengan tabel 'db_todo'.
 * Menggunakan ekstensi PDO dengan driver PostgreSQL untuk komunikasi yang aman.
 */

// Memuat file konfigurasi database yang mendefinisikan konstanta koneksi.
require_once __DIR__ . '/../config.php';

class TodoModel
{
    /**
     * @var PDO Objek koneksi database PDO.
     */
    private PDO $db;

    /**
     * Constructor.
     * Menginisialisasi koneksi database.
     */
    public function __construct()
    {
        $host = DB_HOST;
        $port = DB_PORT;
        $dbname = DB_NAME;
        $user = DB_USER;
        $password = DB_PASSWORD;

        try {
            $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
            $this->db = new PDO($dsn, $user, $password);
            
            // Konfigurasi PDO: Selalu lempar pengecualian (exceptions) pada error SQL.
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
        } catch (PDOException $e) {
            // Hentikan eksekusi jika koneksi gagal.
            // *Catatan: Dalam lingkungan produksi, ini harus dicatat (logged)
            // dan tidak die() untuk alasan keamanan.
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    //
    // --------------------------------------------------------------------------
    //

    /**
     * Mengambil daftar todo, mendukung filter status dan pencarian judul/deskripsi.
     *
     * @param string $filter 'all', 'finished', atau 'unfinished'.
     * @param string $q String pencarian (case-insensitive).
     * @return array<int, array<string, mixed>> Daftar todo sebagai array asosiatif. Mengembalikan array kosong jika gagal.
     */
    public function getTodos(string $filter = 'all', string $q = ''): array
    {
        $sql = "SELECT * FROM db_todo";
        $where = [];
        $params = [];

        // 1. Filter Status
        if ($filter === 'finished') {
            $where[] = "is_finished = TRUE";
        } elseif ($filter === 'unfinished') {
            $where[] = "is_finished = FALSE";
        }

        // 2. Filter Pencarian
        if ($q !== '') {
            // Menggunakan placeholder yang berbeda (:q_title, :q_desc) 
            // untuk menghindari masalah binding dengan PDO, meskipun nilainya sama.
            $where[] = "(LOWER(title) LIKE :q_title OR LOWER(description) LIKE :q_desc)";
            $search_term = '%' . strtolower($q) . '%';
            $params[':q_title'] = $search_term;
            $params[':q_desc'] = $search_term;
        }

        // 3. Gabungkan klausa WHERE
        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        // 4. Pengurutan (Position Ascending, Created At Descending)
        $sql .= " ORDER BY position ASC, created_at DESC";

        try {
            $stmt = $this->db->prepare($sql);
            
            // Binding parameters
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error saat mengambil data Todo: " . $e->getMessage());
            // Dalam model, kembalikan data yang mudah diproses (array kosong) pada kegagalan.
            return []; 
        }
    }

    //
    // --------------------------------------------------------------------------
    //

    /**
     * Mengambil satu todo berdasarkan ID.
     *
     * @param int $id ID dari todo yang dicari.
     * @return array|false Todo sebagai array asosiatif, atau false jika tidak ditemukan/gagal.
     */
    public function getTodoById(int $id): array|false
    {
        try {
            $sql = "SELECT * FROM db_todo WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error saat mengambil todo by ID: " . $e->getMessage());
            return false;
        }
    }

    //
    // --------------------------------------------------------------------------
    //

    /**
     * Memeriksa apakah judul todo sudah ada (case-insensitive).
     *
     * @param string $title Judul yang akan diperiksa.
     * @param int|null $excludeId ID Todo yang harus dikecualikan (untuk operasi update).
     * @return bool True jika judul sudah ada, False jika tidak.
     */
    public function titleExists(string $title, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM db_todo WHERE LOWER(title) = LOWER(:title)";
        
        if ($excludeId !== null) {
            $sql .= " AND id != :excludeId";
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':title', $title);
            
            if ($excludeId !== null) {
                $stmt->bindParam(':excludeId', $excludeId, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return (int) $stmt->fetchColumn() > 0;
            
        } catch (PDOException $e) {
            error_log("Error saat memeriksa judul: " . $e->getMessage());
            // Lebih aman mengembalikan true pada kegagalan database
            return true; 
        }
    }

    //
    // --------------------------------------------------------------------------
    //

    /**
     * Membuat todo baru dan secara otomatis menetapkan posisi berikutnya.
     *
     * @param string $title Judul todo.
     * @param string $description Deskripsi todo (default string kosong).
     * @return bool True jika berhasil, False jika gagal.
     */
    public function createTodo(string $title, string $description = ''): bool
    {
        try {
            // 1. Mendapatkan posisi urutan maksimum + 1 (COALESCE menangani tabel kosong)
            $stmt = $this->db->query("SELECT COALESCE(MAX(position), 0) + 1 FROM db_todo");
            $nextPos = (int) $stmt->fetchColumn();

            // 2. Query INSERT dengan timestamp otomatis
            $query = 'INSERT INTO db_todo (title, description, is_finished, position, created_at, updated_at)
                      VALUES (:title, :description, FALSE, :position, NOW(), NOW())';
                      
            $stmt = $this->db->prepare($query);
            
            // 3. Binding dan Eksekusi
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':position', $nextPos, PDO::PARAM_INT);
            
            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Error saat menambah data: " . $e->getMessage());
            return false;
        }
    }

    //
    // --------------------------------------------------------------------------
    //

    /**
     * Memperbarui todo berdasarkan ID.
     *
     * @param int $id ID dari todo yang akan diupdate.
     * @param string $title Judul baru.
     * @param string $description Deskripsi baru.
     * @param bool $is_finished Status selesai baru.
     * @return bool True jika berhasil, False jika gagal.
     */
    public function updateTodo(int $id, string $title, string $description, bool $is_finished): bool
    {
        try {
            $query = 'UPDATE db_todo
                      SET title = :title,
                          description = :description,
                          is_finished = :is_finished,
                          updated_at = NOW()
                      WHERE id = :id';
                      
            $stmt = $this->db->prepare($query);
            
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            // Binding boolean secara eksplisit untuk kompatibilitas database
            $stmt->bindParam(':is_finished', $is_finished, PDO::PARAM_BOOL); 
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error saat mengupdate data: " . $e->getMessage());
            return false;
        }
    }

    //
    // --------------------------------------------------------------------------
    //

    /**
     * Menghapus todo berdasarkan ID.
     *
     * @param int $id ID dari todo yang akan dihapus.
     * @return bool True jika berhasil dihapus, False jika gagal.
     */
    public function deleteTodo(int $id): bool
    {
        try {
            $query = 'DELETE FROM db_todo WHERE id = :id';
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error saat menghapus data: " . $e->getMessage());
            return false;
        }
    }

    //
    // --------------------------------------------------------------------------
    //

    /**
     * Memperbarui posisi urutan todo secara massal (digunakan oleh drag & drop).
     * Menggunakan Transaksi Database untuk memastikan semua pembaruan berhasil atau tidak sama sekali.
     *
     * @param array<int, int> $orderMap Array asosiatif: [ID Todo => Posisi Baru].
     * @return bool True jika transaksi berhasil (commit), False jika gagal (rollback).
     */
    public function reorderPositions(array $orderMap): bool
    {
        if (empty($orderMap)) {
            return true; // Tidak ada yang diurutkan
        }
        
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("UPDATE db_todo SET position = :position WHERE id = :id");
            
            foreach ($orderMap as $id => $position) {
                $stmt->bindValue(':position', (int)$position, PDO::PARAM_INT);
                $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
                $stmt->execute();
            }
            
            $this->db->commit();
            return true;
            
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log("Error saat reorder posisi (Rollback): " . $e->getMessage());
            return false;
        }
    }
}