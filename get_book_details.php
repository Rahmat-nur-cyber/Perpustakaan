<?php
include 'includes/db_connect.php';
include 'includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Akses ditolak.']);
    exit;
}

$book_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$book_id) {
    echo json_encode(['error' => 'ID buku tidak valid.']);
    exit;
}

$sql = "SELECT judul, penulis, tahun_terbit, cover, file_pdf FROM books WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $book = $result->fetch_assoc();
    echo json_encode($book);
} else {
    echo json_encode(['error' => 'Buku tidak ditemukan.']);
}

$stmt->close();
$conn->close();
?>