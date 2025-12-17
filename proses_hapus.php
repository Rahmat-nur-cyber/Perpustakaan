<?php
include 'includes/db_connect.php'; // Juga memulai sesi
include 'includes/functions.php';

// --- KONTROL AKSES ADMIN ---
// Jika pengguna tidak login atau bukan admin, alihkan ke halaman utama
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['message'] = ['text' => 'Akses ditolak.', 'type' => 'error'];
    redirect('index.php');
}

if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if ($id) {
        // Gunakan prepared statements untuk mendapatkan detail buku
        $sql_select = "SELECT cover, file_pdf FROM books WHERE id = ?";
        $stmt_select = $conn->prepare($sql_select);
        $stmt_select->bind_param("i", $id);
        $stmt_select->execute();
        $result_select = $stmt_select->get_result();

        if ($result_select->num_rows > 0) {
            $row = $result_select->fetch_assoc();
            
            // Tentukan path file
            $cover_file = "assets/images/" . $row['cover'];
            $pdf_file = "uploads/" . $row['file_pdf'];

            // Hapus catatan buku dari database terlebih dahulu
            $sql_delete = "DELETE FROM books WHERE id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("i", $id);

            if ($stmt_delete->execute()) {
                // Jika penghapusan DB berhasil, hapus file-filenya
                if (!empty($row['cover']) && file_exists($cover_file)) {
                    unlink($cover_file);
                }
                if (!empty($row['file_pdf']) && file_exists($pdf_file)) {
                    unlink($pdf_file);
                }
                $_SESSION['message'] = ['text' => 'Buku berhasil dihapus!', 'type' => 'success'];
            } else {
                $_SESSION['message'] = ['text' => 'Error: Gagal menghapus buku.', 'type' => 'error'];
            }
            $stmt_delete->close();
        } else {
            $_SESSION['message'] = ['text' => 'Buku tidak ditemukan.', 'type' => 'error'];
        }
        $stmt_select->close();
    } else {
        $_SESSION['message'] = ['text' => 'ID buku tidak valid.', 'type' => 'error'];
    }
} else {
    $_SESSION['message'] = ['text' => 'ID buku tidak disediakan.', 'type' => 'error'];
}

redirect('index.php');
$conn->close();
?>