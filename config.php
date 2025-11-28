<?php
// config.php
$host = "sql113.infinityfree.com";
$user = "if0_40537331";
$pass = "rtB5uAJSD1q9I"; 
$db   = "if0_40537331_db_umkm_jasa";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) { die("Koneksi gagal: " . mysqli_connect_error()); }

function rupiah($angka){
    return "Rp " . number_format($angka, 0, ',', '.');
}

// AMBIL DATA PROFIL UMKM
$q_profil = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id = 1");
$umkm = mysqli_fetch_array($q_profil);

// Jika database kosong, set default (untuk mencegah error)
if(!$umkm){
    $umkm = [
        'nama_usaha' => 'Nama Usaha Belum Diisi',
        'alamat' => 'Alamat Belum Diisi',
        'email' => '-',
        'no_telp' => '-'
    ];
}
?>