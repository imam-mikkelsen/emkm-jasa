<?php
require "config.php";
require "header.php";

// LOGIKA UPDATE DATA
if(isset($_POST['update_profil'])){
    $nama   = htmlspecialchars($_POST['nama']);
    $alamat = htmlspecialchars($_POST['alamat']);
    $telp   = htmlspecialchars($_POST['telp']);
    $email  = htmlspecialchars($_POST['email']);

    // Update data di ID 1
    $update = mysqli_query($conn, "UPDATE pengaturan SET 
        nama_usaha='$nama', 
        alamat='$alamat', 
        no_telp='$telp', 
        email='$email' 
        WHERE id=1");

    if($update){
        echo "<script>alert('Profil berhasil diperbarui!'); window.location='profil.php';</script>";
    } else {
        echo "<script>alert('Gagal update!');</script>";
    }
}
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-800">Profil Usaha</h2>
        <p class="text-slate-500 text-sm">Informasi ini akan ditampilkan di Kop Laporan Keuangan.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        
        <div class="md:col-span-1">
            <div class="bg-gradient-to-br from-sky-500 to-blue-600 text-white p-6 rounded-xl shadow-lg">
                <div class="text-center">
                    <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4 backdrop-blur-sm">
                        <i class="fa-solid fa-store text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-lg mb-1"><?= $umkm['nama_usaha'] ?></h3>
                    <p class="text-xs text-sky-100 mb-4"><?= $umkm['email'] ?></p>
                    <div class="text-xs bg-white/10 p-3 rounded text-left">
                        <p class="mb-1"><i class="fa-solid fa-location-dot mr-2 w-4"></i> <?= $umkm['alamat'] ?></p>
                        <p><i class="fa-solid fa-phone mr-2 w-4"></i> <?= $umkm['no_telp'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="md:col-span-2">
            <div class="bg-white rounded-xl shadow-md p-6 border border-slate-100">
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Usaha / UMKM</label>
                        <input type="text" name="nama" value="<?= $umkm['nama_usaha'] ?>" required class="form-input font-bold text-slate-800">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Lengkap</label>
                        <textarea name="alamat" rows="3" required class="form-input"><?= $umkm['alamat'] ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">No. Telepon / WA</label>
                            <input type="text" name="telp" value="<?= $umkm['no_telp'] ?>" class="form-input">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" value="<?= $umkm['email'] ?>" class="form-input">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100">
                        <button type="submit" name="update_profil" class="btn btn-primary w-full shadow-lg shadow-sky-100">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require "footer.php"; ?>