<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

// Helper: proses upload cover
function uploadCover($fileInput, $oldCover = null) {
    if (!isset($fileInput) || $fileInput['error'] === UPLOAD_ERR_NO_FILE) {
        return $oldCover; // tidak ada file baru, kembalikan yang lama
    }
    if ($fileInput['error'] !== UPLOAD_ERR_OK) {
        return $oldCover;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $mime    = mime_content_type($fileInput['tmp_name']);
    if (!in_array($mime, $allowed)) return $oldCover;

    $ext      = pathinfo($fileInput['name'], PATHINFO_EXTENSION);
    $filename = 'cover_' . uniqid() . '.' . strtolower($ext);
    $uploadDir = __DIR__ . '/../assets/covers/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    if (move_uploaded_file($fileInput['tmp_name'], $uploadDir . $filename)) {
        // Hapus cover lama jika ada
        if ($oldCover && file_exists($uploadDir . $oldCover)) {
            unlink($uploadDir . $oldCover);
        }
        return $filename;
    }
    return $oldCover;
}

// TAMBAH BUKU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $judul    = trim($_POST['judul'] ?? '');
    $penulis  = trim($_POST['penulis'] ?? '');
    $kategori = trim($_POST['kategori'] ?? 'fiksi');
    $stok     = (int)($_POST['stok'] ?? 0);
    $status   = $_POST['status'] ?? 'aktif';
    $cover    = uploadCover($_FILES['cover'] ?? null);

    if ($judul && $penulis) {
        $stmt = $conn->prepare("INSERT INTO buku (judul,penulis,kategori,stok,status,cover) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("sssiss", $judul, $penulis, $kategori, $stok, $status, $cover);
        $stmt->execute();
        setFlash('success', 'Buku berhasil ditambahkan!');
    }
    redirect('buku.php');
}

// EDIT BUKU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id       = (int)$_POST['id'];
    $judul    = trim($_POST['judul'] ?? '');
    $penulis  = trim($_POST['penulis'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $stok     = (int)($_POST['stok'] ?? 0);
    $status   = $_POST['status'] ?? 'aktif';
    $oldCover = $_POST['old_cover'] ?? null;
    $cover    = uploadCover($_FILES['cover'] ?? null, $oldCover);

    $stmt = $conn->prepare("UPDATE buku SET judul=?,penulis=?,kategori=?,stok=?,status=?,cover=? WHERE id=?");
    $stmt->bind_param("sssissi", $judul, $penulis, $kategori, $stok, $status, $cover, $id);
    $stmt->execute();
    setFlash('success', 'Buku berhasil diupdate!');
    redirect('buku.php');
}

// HAPUS BUKU
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Hapus file cover jika ada
    $b = $conn->query("SELECT cover FROM buku WHERE id=$id")->fetch_assoc();
    if ($b && $b['cover']) {
        $coverPath = __DIR__ . '/../assets/covers/' . $b['cover'];
        if (file_exists($coverPath)) unlink($coverPath);
    }
    $conn->query("DELETE FROM buku WHERE id=$id");
    setFlash('success', 'Buku berhasil dihapus!');
    redirect('buku.php');
}

$daftarBuku = $conn->query("SELECT * FROM buku ORDER BY created_at DESC");
$flash = getFlash();
$modalTambah = isset($_GET['modal']) && $_GET['modal'] === 'tambah';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Buku - Si Perpus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Upload cover styles */
        .cover-upload-area {
            border: 2px dashed var(--border);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: border-color .2s, background .2s;
            background: rgba(255,255,255,0.02);
            position: relative;
        }
        .cover-upload-area:hover {
            border-color: var(--gold);
            background: rgba(201,168,76,0.05);
        }
        .cover-upload-area input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .cover-preview-wrap {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .cover-preview-img {
            width: 70px;
            height: 95px;
            border-radius: 6px;
            object-fit: cover;
            border: 2px solid var(--border);
            background: var(--bg-table);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            overflow: hidden;
            flex-shrink: 0;
        }
        .cover-preview-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .cover-upload-hint {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 6px;
        }
        .cover-upload-label {
            font-size: 13px;
            color: var(--gold-light);
            font-weight: 600;
        }
        .book-cover-cell {
            width: 44px;
            height: 60px;
            border-radius: 4px;
            overflow: hidden;
            background: var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }
        .book-cover-cell img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body>
<div class="layout">
    <?php require_once '../includes/sidebar_admin.php'; ?>

    <div class="main-content">
        <div class="top-bar">
            <h1>Manajemen Buku</h1>
            <div class="user-info">
                <span>hello Admin!</span>
                <div class="avatar">👤</div>
            </div>
        </div>

        <div class="page-body">
            <?php if ($flash): ?>
            <div class="flash flash-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2>Manajemen Buku</h2>
                        <div class="subtitle">Kelola koleksi buku perpustakaan</div>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('modalTambah')">
                        <?= icon('plus', 14) ?> Tambah buku
                    </button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Cover</th>
                                <th>Judul</th>
                                <th>Penulis</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($b = $daftarBuku->fetch_assoc()):
                            $coverSrc = $b['cover'] ? '../assets/covers/' . htmlspecialchars($b['cover']) : null;
                        ?>
                        <tr>
                            <td>
                                <div class="book-cover-cell">
                                    <?php if ($coverSrc): ?>
                                        <img src="<?= $coverSrc ?>" alt="Cover">
                                    <?php else: ?>
                                        📚
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="font-weight:600;"><?= htmlspecialchars($b['judul']) ?></td>
                            <td><?= htmlspecialchars($b['penulis']) ?></td>
                            <td><span class="badge badge-<?= $b['kategori'] === 'fiksi' ? 'fiksi' : 'nonfiksi' ?>"><?= ucfirst($b['kategori']) ?></span></td>
                            <td><?= $b['stok'] ?></td>
                            <td><span class="badge badge-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
                            <td style="white-space:nowrap;">
                                <button class="btn-icon" title="Edit"
                                    onclick="openEdit(
                                        <?= $b['id'] ?>,
                                        '<?= addslashes($b['judul']) ?>',
                                        '<?= addslashes($b['penulis']) ?>',
                                        '<?= $b['kategori'] ?>',
                                        <?= $b['stok'] ?>,
                                        '<?= $b['status'] ?>',
                                        '<?= addslashes($b['cover'] ?? '') ?>'
                                    )">
                                    ✏️
                                </button>
                                <a href="?delete=<?= $b['id'] ?>" class="btn-icon delete" title="Hapus"
                                   onclick="return confirm('Yakin hapus buku ini?')">🗑️</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay <?= $modalTambah ? 'active' : '' ?>" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Buku</h3>
            <button class="modal-close" onclick="closeModal('modalTambah')">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">

                <!-- Cover Upload -->
                <div class="form-group">
                    <label>Cover Buku</label>
                    <div class="cover-preview-wrap">
                        <div class="cover-preview-img" id="previewTambah">📚</div>
                        <div style="flex:1;">
                            <div class="cover-upload-area" onclick="document.getElementById('fileTambah').click()">
                                <input type="file" name="cover" id="fileTambah" accept="image/*"
                                    onchange="previewImage(this, 'previewTambah')">
                                <div class="cover-upload-label">📷 Pilih dari galeri</div>
                                <div class="cover-upload-hint">JPG, PNG, WEBP — maks 2MB</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Judul Buku</label>
                    <input type="text" name="judul" class="form-control" required placeholder="Judul buku">
                </div>
                <div class="form-group">
                    <label>Penulis</label>
                    <input type="text" name="penulis" class="form-control" required placeholder="Nama penulis">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori" class="form-control">
                            <option value="fiksi">Fiksi</option>
                            <option value="nonfiksi">Non-Fiksi</option>
                            <option value="sains">Sains</option>
                            <option value="sejarah">Sejarah</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" class="form-control" min="0" value="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalTambah')"
                    style="background:rgba(255,255,255,0.08);color:#fff;">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Buku</h3>
            <button class="modal-close" onclick="closeModal('modalEdit')">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <input type="hidden" name="old_cover" id="editOldCover">
            <div class="modal-body">

                <!-- Cover Upload Edit -->
                <div class="form-group">
                    <label>Cover Buku</label>
                    <div class="cover-preview-wrap">
                        <div class="cover-preview-img" id="previewEdit">📚</div>
                        <div style="flex:1;">
                            <div class="cover-upload-area" onclick="document.getElementById('fileEdit').click()">
                                <input type="file" name="cover" id="fileEdit" accept="image/*"
                                    onchange="previewImage(this, 'previewEdit')">
                                <div class="cover-upload-label">📷 Ganti foto cover</div>
                                <div class="cover-upload-hint">Biarkan kosong jika tidak ingin mengubah cover</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Judul Buku</label>
                    <input type="text" name="judul" id="editJudul" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Penulis</label>
                    <input type="text" name="penulis" id="editPenulis" class="form-control" required>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori" id="editKategori" class="form-control">
                            <option value="fiksi">Fiksi</option>
                            <option value="nonfiksi">Non-Fiksi</option>
                            <option value="sains">Sains</option>
                            <option value="sejarah">Sejarah</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" id="editStok" class="form-control" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="editStatus" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalEdit')"
                    style="background:rgba(255,255,255,0.08);color:#fff;">Batal</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
    // Reset preview tambah
    if (id === 'modalTambah') {
        document.getElementById('previewTambah').innerHTML = '📚';
        document.getElementById('fileTambah').value = '';
    }
}

function openEdit(id, judul, penulis, kategori, stok, status, cover) {
    document.getElementById('editId').value      = id;
    document.getElementById('editJudul').value   = judul;
    document.getElementById('editPenulis').value = penulis;
    document.getElementById('editKategori').value= kategori;
    document.getElementById('editStok').value    = stok;
    document.getElementById('editStatus').value  = status;
    document.getElementById('editOldCover').value= cover;
    document.getElementById('fileEdit').value    = '';

    // Tampilkan cover saat ini di preview edit
    const prev = document.getElementById('previewEdit');
    if (cover) {
        prev.innerHTML = '<img src="../assets/covers/' + cover + '" alt="Cover" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
    } else {
        prev.innerHTML = '📚';
    }
    openModal('modalEdit');
}

function previewImage(input, previewId) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const prev = document.getElementById(previewId);
        prev.innerHTML = '<img src="' + e.target.result + '" alt="Preview" style="width:100%;height:100%;object-fit:cover;border-radius:4px;">';
    };
    reader.readAsDataURL(file);
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
});
</script>
</body>
</html>