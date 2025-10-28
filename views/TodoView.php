<?php
/**
 * views/TodoView.php
 * * Tampilan utama (View) untuk Aplikasi Todo List.
 * Bertanggung jawab untuk menyajikan data ($todos) dan antarmuka pengguna
 * (UI/HTML) serta menginisialisasi modal dan fungsionalitas drag-and-drop.
 */

// Pastikan sesi dimulai (diperlukan untuk Flash Messages)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Variabel $todos diasumsikan disediakan oleh Controller.
// Misalnya: $todos = TodoController::index();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Todo List — Aplikasi</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        /* Definisi Skema Warna Kustom (Indigo sebagai Primary) */
        :root {
            --bs-primary: #6610f2; /* Indigo */
            --bs-primary-rgb: 102, 16, 242;
            --bs-success: #198754;
            --bs-success-rgb: 25, 135, 84;
            --bs-danger: #dc3545;
            --bs-danger-rgb: 220, 53, 69;
            --bs-info: #0dcaf0;
            --bs-warning: #ffc107;
        }
        
        /* Latar Belakang dan Header */
        body { background: #e9ecef; } /* Abu-abu sangat muda */
        .header-bg { background-color: #ffffff; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05); }
        
        /* Gaya Card Todo */
        .todo-card { 
            cursor: grab; 
            user-select: none; 
            transition: transform 0.2s, box-shadow 0.2s; 
            border: 1px solid rgba(0, 0, 0, 0.125); 
        }
        .todo-card:active { cursor: grabbing; }
        .todo-card:hover {
            transform: translateY(-3px); /* Efek angkat saat hover */
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15) !important;
        }

        /* Batas Kiri untuk Status (Aksen Warna Status) */
        .todo-card.border-success { 
            border-left: 5px solid var(--bs-success) !important; 
            /* Menghapus border-color Bootstrap default dari sisi lain */
            border-top: 1px solid rgba(0, 0, 0, 0.125); 
            border-right: 1px solid rgba(0, 0, 0, 0.125); 
            border-bottom: 1px solid rgba(0, 0, 0, 0.125); 
        }
        .todo-card.border-warning { 
            border-left: 5px solid var(--bs-warning) !important; 
            border-top: 1px solid rgba(0, 0, 0, 0.125); 
            border-right: 1px solid rgba(0, 0, 0, 0.125); 
            border-bottom: 1px solid rgba(0, 0, 0, 0.125); 
        }
        
        /* Utilitas Lainnya */
        .truncate-2 { 
            display: -webkit-box; 
            -webkit-line-clamp: 2; 
            -webkit-box-orient: vertical; 
            overflow: hidden; 
        }
        .card-badge { font-size: .75rem; padding: .35rem .5rem; font-weight: 600; }
        .btn-group-filter .btn { border-radius: 0; }
        .btn-group-filter .btn:first-child { border-top-left-radius: .375rem; border-bottom-left-radius: .375rem; }
        .btn-group-filter .btn:last-child { border-top-right-radius: .375rem; border-bottom-right-radius: .375rem; }
    </style>
</head>
<body>

<header class="header-bg sticky-top">
    <div class="container py-3">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="fw-bold text-primary mb-0">Todo List</h1>
                <small class="text-muted">Kelola tugas harianmu — drag & drop untuk mengurutkan.</small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='index.php'">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
                    <i class="bi bi-plus-lg"></i> Tambah Todo
                </button>
            </div>
        </div>
    </div>
</header>

<div class="container py-5 pt-4">

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php
        $currentFilter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    ?>
    <form class="row g-3 align-items-center mb-5 p-3 bg-white rounded-3 shadow-sm" method="GET" action="index.php">
        <input type="hidden" name="action" value="index">
        
        <div class="col-lg-auto">
            <label class="form-label mb-0 fw-semibold text-muted d-none d-lg-block">Filter Status:</label>
            <div class="btn-group btn-group-filter w-100" role="group" aria-label="filter">
                <a class="btn <?= $currentFilter==='all' ? 'btn-primary' : 'btn-outline-primary' ?>" href="index.php?filter=all<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">Semua</a>
                <a class="btn <?= $currentFilter==='finished' ? 'btn-success' : 'btn-outline-success' ?>" href="index.php?filter=finished<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">Selesai</a>
                <a class="btn <?= $currentFilter==='unfinished' ? 'btn-danger' : 'btn-outline-danger' ?>" href="index.php?filter=unfinished<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">Belum Selesai</a>
            </div>
        </div>

        <div class="col-lg">
            <label for="searchQuery" class="form-label mb-0 fw-semibold text-muted d-none d-lg-block">Cari Tugas:</label>
            <input type="search" name="q" id="searchQuery" class="form-control" placeholder="Cari judul atau deskripsi..." value="<?= htmlspecialchars($q) ?>">
        </div>

        <div class="col-lg-auto d-flex gap-2">
            <button class="btn btn-primary w-100" type="submit">Cari</button>
            <a class="btn btn-outline-secondary w-100" href="index.php">Reset</a>
        </div>
    </form>

    <?php if (!empty($todos)): ?>
        <div id="todoGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($todos as $todo):
                // Logic penentuan status
                $finished = ($todo['is_finished'] === 't' || $todo['is_finished'] === '1' || $todo['is_finished'] === true || $todo['is_finished'] == 1);
                $safeTitle = htmlspecialchars($todo['title']);
                $safeDesc = htmlspecialchars($todo['description']);
                
                // Penentuan kelas CSS untuk Card dan Badge
                $cardClass = $finished ? 'border-success' : 'border-warning'; 
                $badgeClass = $finished ? 'bg-success' : 'bg-danger';
            ?>
                <div class="col todo-item" data-id="<?= (int)$todo['id'] ?>">
                    <div class="card todo-card shadow-sm h-100 <?= $cardClass ?>">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0 text-truncate me-2 fw-bold"><?= $safeTitle ?></h5>
                                <span class="badge <?= $badgeClass ?> card-badge flex-shrink-0"><?= $finished ? 'Selesai' : 'Belum' ?></span>
                            </div>

                            <p class="card-text text-muted truncate-2 mb-3 small"><?= nl2br($safeDesc ?: '<em class="text-secondary">Tidak ada deskripsi.</em>') ?></p>

                            <div class="small text-secondary mt-auto mb-3 border-top pt-2">
                                Dibuat: <span class="fw-medium"><?= date('d M Y H:i', strtotime($todo['created_at'])) ?></span><br>
                                Diubah: <span class="fw-medium"><?= date('d M Y H:i', strtotime($todo['updated_at'])) ?></span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-id="<?= (int)$todo['id'] ?>" data-action="detail">Detail</button>
                                    
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-warning"
                                        data-action="edit"
                                        data-id="<?= (int)$todo['id'] ?>"
                                        data-title="<?= htmlspecialchars($todo['title'], ENT_QUOTES) ?>"
                                        data-description="<?= htmlspecialchars($todo['description'], ENT_QUOTES) ?>"
                                        data-finished="<?= $finished ? '1' : '0' ?>">
                                        Ubah
                                    </button>
                                </div>
                                <a href="index.php?action=delete&id=<?= (int)$todo['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus todo ini secara permanen?')">Hapus</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center p-4 shadow-sm">
            <i class="bi bi-info-circle-fill me-2"></i>
            <h4 class="alert-heading">Tidak ada tugas!</h4>
            Belum ada todo yang cocok dengan kriteria filter/pencarian Anda. Coba tambahkan yang baru!
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="modalAdd" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" action="index.php?action=create" method="POST" id="formAdd">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Tambah Todo Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <div class="mb-3">
              <label for="addTitle" class="form-label fw-semibold">Judul Tugas <span class="text-danger">*</span></label>
              <input type="text" name="title" id="addTitle" class="form-control" required>
          </div>
          <div class="mb-3">
              <label for="addDescription" class="form-label fw-semibold">Deskripsi</label>
              <textarea name="description" id="addDescription" class="form-control" rows="4"></textarea>
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Tugas</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" action="index.php?action=update" method="POST" id="formEdit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-header bg-warning">
        <h5 class="modal-title">Ubah Todo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <div class="mb-3">
              <label for="editTitle" class="form-label fw-semibold">Judul</label>
              <input type="text" name="title" id="editTitle" class="form-control" required>
          </div>
          <div class="mb-3">
              <label for="editDescription" class="form-label fw-semibold">Deskripsi</label>
              <textarea name="description" id="editDescription" class="form-control" rows="4"></textarea>
          </div>
          <div class="form-check pt-2 border-top">
              <input type="checkbox" name="is_finished" id="editIsFinished" class="form-check-input" value="1">
              <label for="editIsFinished" class="form-check-label fw-semibold">Tandai sebagai selesai</label>
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-warning text-dark fw-bold">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="detailTitle">Detail Tugas</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="lead fw-semibold mb-3" id="detailDescription"></p>
        
        <div class="small border-top pt-3">
            <strong class="d-block mb-1">Informasi Status:</strong>
            <div id="detailStatus" class="mb-2"></div>
            <strong class="d-block mb-1">Waktu:</strong>
            <div id="detailCreated"></div>
            <div id="detailUpdated"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /**
     * Penanganan Klik Delegated (Edit/Detail)
     * Menggunakan delegasi event pada 'document.body' untuk menangani klik
     * pada tombol yang mungkin dimuat secara dinamis.
     */
    document.body.addEventListener('click', function (e) {
        const btn = e.target.closest('button');
        if (!btn) return;

        const action = btn.getAttribute('data-action');
        if (!action) return;

        // --- Logika Tombol EDIT ---
        if (action === 'edit') {
            e.preventDefault();
            // Ambil data dari data-attributes (Data sudah di-HTML-escaped di PHP)
            const id = btn.getAttribute('data-id');
            const title = btn.getAttribute('data-title') || '';
            const description = btn.getAttribute('data-description') || '';
            const finished = btn.getAttribute('data-finished') === '1';

            // Isi formulir edit
            document.getElementById('editId').value = id;
            document.getElementById('editTitle').value = title;
            // Decode deskripsi untuk ditampilkan dengan benar di textarea
            document.getElementById('editDescription').value = description.replace(/&#039;/g, "'").replace(/&quot;/g, '"').replace(/&amp;/g, '&');
            document.getElementById('editIsFinished').checked = finished;

            // Tampilkan modal Edit
            const modal = new bootstrap.Modal(document.getElementById('modalEdit'));
            modal.show();
        }

        // --- Logika Tombol DETAIL ---
        if (action === 'detail') {
            e.preventDefault();
            const id = btn.getAttribute('data-id');

            // Lakukan permintaan Fetch API untuk mendapatkan detail lengkap
            fetch('index.php?action=detail&id=' + encodeURIComponent(id))
                .then(r => {
                    if (!r.ok) throw new Error('Network response was not ok');
                    return r.json();
                })
                .then(todo => {
                    // Update konten modal Detail
                    document.getElementById('detailTitle').innerText = todo.title || '(Tanpa judul)';
                    // Ganti newline (\n) menjadi <br> untuk format deskripsi
                    document.getElementById('detailDescription').innerHTML = (todo.description ? todo.description.replace(/\n/g, '<br>') : '<em class="text-secondary">Tidak ada deskripsi.</em>');
                    
                    // Format status menggunakan badge
                    const statusText = todo.is_finished ? 
                        '<span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Selesai</span>' : 
                        '<span class="badge bg-danger"><i class="bi bi-x-circle-fill"></i> Belum selesai</span>';
                    document.getElementById('detailStatus').innerHTML = 'Status: ' + statusText;
                    
                    // Format waktu
                    document.getElementById('detailCreated').innerText = 'Dibuat: ' + new Date(todo.created_at).toLocaleString();
                    document.getElementById('detailUpdated').innerText = 'Terakhir diupdate: ' + new Date(todo.updated_at).toLocaleString();
                    
                    // Tampilkan modal Detail
                    new bootstrap.Modal(document.getElementById('modalDetail')).show();
                })
                .catch(() => alert('Gagal memuat detail. Pastikan endpoint "detail" berfungsi.'));
        }
    });

    /**
     * Setup Sortable.js (Drag & Drop)
     */
    const grid = document.getElementById('todoGrid');
    if (grid) {
        new Sortable(grid, {
            draggable: '.todo-item',
            handle: '.todo-card', // Area yang bisa di-drag
            animation: 150,
            ghostClass: 'bg-light',
            onEnd: function () {
                // Jangan kirim request jika list kosong/hanya ada notifikasi
                if (grid.children.length === 0 || grid.querySelector('.alert')) return;

                // Ambil ID dalam urutan baru
                const ids = Array.from(grid.querySelectorAll('.todo-item')).map(el => el.getAttribute('data-id'));
                
                // Kirim urutan baru ke server
                fetch('index.php?action=reorder', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order: ids })
                })
                .then(r => {
                    if (!r.ok) throw new Error('Server response not ok');
                    return r.json();
                })
                .then(resp => {
                    if (!resp.success) {
                        // User akan tetap melihat urutan yang baru di-drag, tapi notifikasi kegagalan muncul
                        alert('Gagal menyimpan urutan. Silakan refresh dan coba lagi.');
                    }
                })
                .catch(error => {
                    console.error('Error saat menyimpan urutan:', error);
                    alert('Error saat menyimpan urutan. Mungkin ada masalah koneksi atau server.');
                });
            }
        });
    }

    /**
     * Validasi Sederhana Form Tambah (Client-side)
     */
    document.getElementById('formAdd')?.addEventListener('submit', function (e) {
        const title = this.querySelector('[name=title]').value.trim();
        if (!title) {
            e.preventDefault();
            alert('Judul tidak boleh kosong.');
            // Fokuskan input untuk pengalaman pengguna yang lebih baik
            this.querySelector('[name=title]').focus(); 
        }
    });
});
</script>
</body>
</html>