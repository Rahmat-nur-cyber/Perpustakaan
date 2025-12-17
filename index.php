<?php
include 'includes/db_connect.php'; // Juga memulai sesi
include 'includes/functions.php';

// --- PEMERIKSAAN SESI ---
// Jika pengguna tidak login, alihkan ke halaman login
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

// Ambil pesan flash dari sesi
$flash_message = null;
if (isset($_SESSION['message'])) {
    $flash_message = $_SESSION['message'];
    unset($_SESSION['message']); // Hapus pesan setelah ditampilkan
}

// Dapatkan peran pengguna dari sesi
$is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// --- Logika Penomoran & Penyortiran ---
$search_term = isset($_GET['search']) ? sanitize_input($conn, $_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'judul';
$sort_order = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'DESC' : 'ASC';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$books_per_page = 6;
$offset = ($page - 1) * $books_per_page;

// Whitelist untuk kolom yang bisa diurutkan
$sortable_columns = ['judul', 'penulis', 'tahun_terbit'];
if (!in_array($sort_by, $sortable_columns)) {
    $sort_by = 'judul'; // Default jika kolom tidak valid
}

// --- Query untuk mengambil total buku (untuk penomoran) ---
$sql_count = "SELECT COUNT(*) as total FROM books";
if (!empty($search_term)) {
    $sql_count .= " WHERE judul LIKE ?";
}
$stmt_count = $conn->prepare($sql_count);
if (!empty($search_term)) {
    $search_param = "%" . $search_term . "%";
    $stmt_count->bind_param("s", $search_param);
}
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$total_books = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_books / $books_per_page);
$stmt_count->close();


// --- Query untuk mengambil buku untuk halaman saat ini ---
$sql_books = "SELECT * FROM books";
if (!empty($search_term)) {
    $sql_books .= " WHERE judul LIKE ?";
}
$sql_books .= " ORDER BY $sort_by $sort_order LIMIT ? OFFSET ?";

$stmt_books = $conn->prepare($sql_books);
if (!empty($search_term)) {
    $search_param = "%" . $search_term . "%";
    $stmt_books->bind_param("sii", $search_param, $books_per_page, $offset);
} else {
    $stmt_books->bind_param("ii", $books_per_page, $offset);
}

$stmt_books->execute();
$result = $stmt_books->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Buku - Perpustakaan Digital</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="logo">
            <a href="index.php"><h1>Perpustakaan Digital</h1></a>
        </div>
        <nav class="main-nav">
            <ul>
                <li class="active"><a href="index.php">Katalog</a></li>
                <?php if ($is_admin): ?>
                    <li><a href="tambah_buku.php">Tambah Buku</a></li>
                <?php endif; ?>
                <li class="user-menu">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout" onclick="return confirm('Anda yakin ingin keluar?')">Logout</a>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="container">
            <?php if ($flash_message): ?>
                <div class="flash-message flash-<?php echo htmlspecialchars($flash_message['type']); ?>">
                    <?php echo htmlspecialchars($flash_message['text']); ?>
                </div>
            <?php endif; ?>
            <div class="main-content">
                <div class="toolbar">
                    <form action="index.php" method="GET" class="search-form">
                        <input type="text" name="search" placeholder="Cari buku berdasarkan judul..." value="<?php echo htmlspecialchars($search_term); ?>">
                        <button type="submit">Cari</button>
                    </form>
                    <div class="sort-options">
                        <span>Urutkan berdasarkan:</span>
                        <a href="?sort=judul&order=<?php echo ($sort_by === 'judul' && $sort_order === 'ASC') ? 'desc' : 'asc'; ?>">Judul</a>
                        <a href="?sort=penulis&order=<?php echo ($sort_by === 'penulis' && $sort_order === 'ASC') ? 'desc' : 'asc'; ?>">Penulis</a>
                        <a href="?sort=tahun_terbit&order=<?php echo ($sort_by === 'tahun_terbit' && $sort_order === 'ASC') ? 'desc' : 'asc'; ?>">Tahun</a>
                    </div>
                </div>

                <h2>Daftar Buku</h2>
                <div class="book-grid">
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <div class="book-card">
                                <div class="book-cover">
                                    <img src="assets/images/<?php echo !empty($row['cover']) ? htmlspecialchars($row['cover']) : 'default-cover.jpg'; ?>" alt="<?php echo htmlspecialchars($row['judul']); ?>">
                                </div>
                                <div class="book-info">
                                    <h3><?php echo htmlspecialchars($row['judul']); ?></h3>
                                    <p>oleh <?php echo htmlspecialchars($row['penulis']); ?> (<?php echo htmlspecialchars($row['tahun_terbit']); ?>)</p>
                                    <div class="book-actions">
                                        <button class="btn btn-info" data-id="<?php echo $row['id']; ?>">Detail</button>
                                        <a href="uploads/<?php echo htmlspecialchars($row['file_pdf']); ?>" target="_blank" class="btn btn-primary">Baca Buku</a>
                                        <?php if ($is_admin): ?>
                                            <a href="edit_buku.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary">Edit</a>
                                            <a href="proses_hapus.php?id=<?php echo $row['id']; ?>" class="btn btn-danger" onclick="return confirm('Anda yakin ingin menghapus buku ini?')">Hapus</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-books">
                            <p>Tidak ada buku yang cocok dengan pencarian Anda atau belum ada buku dalam katalog.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="pagination">
                    <?php if ($total_pages > 1): ?>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search_term); ?>&sort=<?php echo $sort_by; ?>&order=<?php echo $sort_order; ?>" class="<?php echo ($i === $page) ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </main>

    <div id="book-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <div id="modal-body"></div>
        </div>
    </div>

    <footer class="main-footer">
        <p>&copy; <?php echo date("Y"); ?> Perpustakaan Digital. Dibuat dengan ❤️</p>
    </footer>

    <script src="assets/js/script.js"></script>
    <button id="back-to-top" title="Kembali ke atas">&uarr;</button>
</body>
</html>
<?php
$stmt_books->close();
$conn->close();
?>
