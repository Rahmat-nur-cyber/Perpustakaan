# 📚 Sistem Informasi Perpustakaan Digital

Proyek web perpustakaan sederhana yang memungkinkan pengguna untuk mengelola katalog buku, membaca buku secara online, dan melakukan simulasi pembelian. Dibangun menggunakan PHP native dan database MySQL melalui XAMPP.

## 🚀 Fitur Utama
* **Katalog Buku:** Menampilkan daftar buku dengan cover dan detail.
* **Baca Buku:** Fitur untuk membuka file PDF buku langsung di browser.
* **Beli Buku:** Simulasi transaksi pembelian buku.
* **Manajemen Data (CRUD):** Tambah, Edit, dan Hapus data buku dari database.
* **Responsive Design:** Tampilan nyaman dibuka di perangkat mobile maupun desktop.

## 🛠️ Teknologi yang Digunakan
* **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
* **Backend:** PHP 8.x
* **Database:** MySQL
* **Server Lokal:** XAMPP (Apache)

## 📁 Struktur Folder
```text
perpustakaan/
├── assets/
│   ├── css/ style.css       # File styling
│   ├── js/ script.js        # Logika interaksi (konfirmasi, dll)
│   └── images/              # Penyimpanan cover buku
├── uploads/                 # Penyimpanan file PDF buku
├── includes/
│   ├── db_connect.php       # Koneksi ke database
│   └── functions.php        # Fungsi-fungsi PHP pendukung
├── index.php                # Halaman utama (Katalog)
├── tambah_buku.php          # Form input buku baru
├── proses_hapus.php         # Script backend hapus buku
└── README.md                # Dokumentasi proyek