<?php
require "config.php";
require "header.php";

// Fitur Tambah Akun
if(isset($_POST['tambah_akun'])){
    // Mengamankan input data
    $kode = htmlspecialchars($_POST['kode']);
    $nama = htmlspecialchars($_POST['nama']);
    $kategori = htmlspecialchars($_POST['kategori']);
    $posisi = htmlspecialchars($_POST['posisi']);

    $insert = mysqli_query($conn, "INSERT INTO akun (kode_akun, nama_akun, kategori, posisi_normal) VALUES ('$kode', '$nama', '$kategori', '$posisi')");
    
    if($insert){
        echo "<script>alert('Berhasil menambah akun!'); window.location='akun.php';</script>";
    } else {
        echo "<script>alert('Gagal! Kode akun mungkin sudah ada.');</script>";
    }
}
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-md p-6 border border-slate-100">
            <h3 class="font-bold text-slate-800 mb-4">Tambah Akun Baru</h3>
            <form method="POST" class="space-y-3">
                <input type="text" name="kode" placeholder="Kode (Mis: 101)" required class="form-input">
                <input type="text" name="nama" placeholder="Nama Akun" required class="form-input">
                <select name="kategori" class="form-select bg-white">
                    <option value="Aset">Aset</option>
                    <option value="Liabilitas">Liabilitas</option>
                    <option value="Ekuitas">Ekuitas</option>
                    <option value="Pendapatan">Pendapatan</option>
                    <option value="Beban">Beban</option>
                </select>
                <select name="posisi" class="form-select bg-white">
                    <option value="Debit">Normal Debit</option>
                    <option value="Kredit">Normal Kredit</option>
                </select>
                <button type="submit" name="tambah_akun" class="btn btn-primary w-full mt-2">Simpan Akun</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-md p-6 border border-slate-100">
            <h3 class="font-bold text-slate-800 mb-4">Daftar Akun (Chart of Accounts)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-xs">
                        <tr>
                            <th class="p-3">Kode</th>
                            <th class="p-3">Nama Akun</th>
                            <th class="p-3">Kategori</th>
                            <th class="p-3">Posisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php
                        $q = mysqli_query($conn, "SELECT * FROM akun ORDER BY kode_akun ASC");
                        
                        // Array warna badge untuk kompatibilitas PHP versi lama
                        $colors = [
                            'Aset' => 'bg-emerald-100 text-emerald-700',
                            'Liabilitas' => 'bg-red-100 text-red-700',
                            'Ekuitas' => 'bg-purple-100 text-purple-700',
                            'Pendapatan' => 'bg-sky-100 text-sky-700',
                            'Beban' => 'bg-amber-100 text-amber-700'
                        ];

                        while($r = mysqli_fetch_array($q)){
                            // Ambil warna dari array, jika tidak ada pakai default abu-abu
                            $badge_color = isset($colors[$r['kategori']]) ? $colors[$r['kategori']] : 'bg-gray-100 text-gray-700';

                            echo "<tr class='hover:bg-slate-50'>
                                <td class='p-3 font-mono font-semibold text-slate-600'>{$r['kode_akun']}</td>
                                <td class='p-3 font-medium text-slate-800'>{$r['nama_akun']}</td>
                                <td class='p-3'><span class='$badge_color px-2 py-0.5 rounded text-xs'>{$r['kategori']}</span></td>
                                <td class='p-3 text-slate-500'>{$r['posisi_normal']}</td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require "footer.php"; ?>