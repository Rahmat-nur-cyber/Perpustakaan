<?php
include 'includes/db_connect.php'; // Juga memulai sesi
include 'includes/functions.php';

// --- KONTROL AKSES ADMIN ---
// Jika pengguna tidak login atau bukan admin, alihkan ke halaman utama
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    redirect('index.php');
}

$is_admin = true; // Pengguna dikonfirmasi sebagai admin
$message = '';
$book = null;
$book_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$book_id) {
    $_SESSION['message'] = ['text' => 'ID buku tidak valid.', 'type' => 'error'];
    redirect('index.php');
}

// Ambil data buku yang akan diedit
$sql = "SELECT * FROM books WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $book = $result->fetch_assoc();
} else {
    $_SESSION['message'] = ['text' => 'Buku tidak ditemukan.', 'type' => 'error'];
    redirect('index.php');
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Bersihkan dan validasi input
    $judul = sanitize_input($conn, $_POST['judul']);
    $penulis = sanitize_input($conn, $_POST['penulis']);
    $tahun_terbit = filter_input(INPUT_POST, 'tahun_terbit', FILTER_VALIDATE_INT);
    
    // Validasi dasar
    if ($judul && $penulis && $tahun_terbit) {
        $cover = $book['cover']; // Gunakan cover yang ada secara default
        if (!empty($_FILES['cover']['name'])) {
            $cover = $_FILES['cover']['name'];
            // Tangani unggahan file dengan aman
            $target_dir_cover = "assets/images/";
            $target_file_cover = $target_dir_cover . basename($cover);
            move_uploaded_file($_FILES['cover']['tmp_name'], $target_file_cover);
        }

        $file_pdf = $book['file_pdf']; // Gunakan file PDF yang ada secara default
        if (!empty($_FILES['file_pdf']['name'])) {
            $file_pdf = $_FILES['file_pdf']['name'];
            $target_dir_pdf = "uploads/";
            $target_file_pdf = $target_dir_pdf . basename($file_pdf);
            move_uploaded_file($_FILES['file_pdf']['tmp_name'], $target_file_pdf);
        }

        // Gunakan prepared statements untuk mencegah injeksi SQL
        $sql = "UPDATE books SET judul = ?, penulis = ?, tahun_terbit = ?, cover = ?, file_pdf = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssissi", $judul, $penulis, $tahun_terbit, $cover, $file_pdf, $book_id);

        if ($stmt->execute()) {
            $_SESSION['message'] = ['text' => 'Buku berhasil diperbarui!', 'type' => 'success'];
            redirect('index.php');
        } else {
            $message = ['text' => 'Error: Gagal memperbarui buku.', 'type' => 'error'];
        }
        $stmt->close();
    } else {
        $message = ['text' => 'Semua field harus diisi.', 'type' => 'error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku - Perpustakaan Digital</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="logo">
            <a href="index.php"><h1>Perpustakaan Digital</h1></a>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Katalog</a></li>
                <?php if ($is_admin): ?>
                    <li class="active"><a href="tambah_buku.php">Tambah Buku</a></li>
                <?php endif; ?>
                <li class="user-menu">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php">Logout</a>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="container">
            <form action="edit_buku.php?id=<?php echo $book_id; ?>" method="POST" enctype="multipart/form-data" class="form-styled">
                <h2>Edit Buku</h2>
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $message['type']; ?>"><?php echo $message['text']; ?></div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="judul">Judul Buku</label>
                    <input type="text" id="judul" name="judul" value="<?php echo htmlspecialchars($book['judul']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="penulis">Penulis</label>
                    <input type="text" id="penulis" name="penulis" value="<?php echo htmlspecialchars($book['penulis']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="tahun_terbit">Tahun Terbit</label>
                    <input type="number" id="tahun_terbit" name="tahun_terbit" min="1000" max="<?php echo date('Y'); ?>" value="<?php echo htmlspecialchars($book['tahun_terbit']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="cover">Cover Buku (Gambar)</label>
                    <input type="file" id="cover" name="cover" accept="image/*">
                    <p>Cover saat ini: <?php echo htmlspecialchars($book['cover']); ?></p>
                </div>
                <div class="form-group">
                    <label for="file_pdf">File Buku (PDF)</label>
                    <input type="file" id="file_pdf" name="file_pdf" accept=".pdf">
                    <p>File PDF saat ini: <?php echo htmlspecialchars($book['file_pdf']); ?></p>
                </div>
                <button type="submit" class="btn btn-primary">Perbarui Buku</button>
            </form>
        </div>
    </main>

    <footer class="main-footer">
        <p>&copy; <?php echo date("Y"); ?> Perpustakaan Digital</p>
    </footer>

</body>
</html>
<?php
$conn->close();
?>