<?php
require "config.php";
require "header.php";

// Logic Simpan Transaksi
if(isset($_POST['simpan'])) {
    $tgl = $_POST['tanggal'];
    $ket = $_POST['keterangan'];
    
    // --- LOGIC GENERATE NOMOR URUT (AUTO NUMBER) ---
    // 1. Ambil kode transaksi terakhir dari database (yg formatnya TRX-...)
    $q_last = mysqli_query($conn, "SELECT no_ref FROM transaksi WHERE no_ref LIKE 'TRX-%' ORDER BY id DESC LIMIT 1");
    $last_data = mysqli_fetch_array($q_last);

    if($last_data){
        // Jika ada, ambil angkanya saja (Hapus 'TRX-')
        $last_no = substr($last_data['no_ref'], 4); 
        $next_no = intval($last_no) + 1;
    } else {
        // Jika belum ada data sama sekali
        $next_no = 1;
    }

    // Format ulang: TRX + 5 digit angka (misal: TRX-00001)
    $no_ref = "TRX-" . str_pad($next_no, 4, "0", STR_PAD_LEFT);
    // --------------------------------------------------

    // 1. Simpan Header
    $q_head = mysqli_query($conn, "INSERT INTO transaksi (no_ref, tanggal, keterangan) VALUES ('$no_ref', '$tgl', '$ket')");
    
    if($q_head){
        $id_trx = mysqli_insert_id($conn);
        $nominal = $_POST['nominal'];
        
        // 2. Simpan Detail (Debit & Kredit)
        mysqli_query($conn, "INSERT INTO jurnal_detail (transaksi_id, kode_akun, debit, kredit) VALUES ('$id_trx', '{$_POST['akun_debit']}', '$nominal', 0)");
        mysqli_query($conn, "INSERT INTO jurnal_detail (transaksi_id, kode_akun, debit, kredit) VALUES ('$id_trx', '{$_POST['akun_kredit']}', 0, '$nominal')");

        echo "<script>alert('Transaksi Berhasil! No. Ref: $no_ref'); window.location='jurnal.php';</script>";
    }
}
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-800">Input Transaksi Baru</h2>
        <p class="text-slate-500 text-sm">Nomor referensi akan dibuat otomatis berurutan (TRX-XXXXX).</p>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 lg:p-8 border border-slate-100">
        <form method="POST" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Tanggal Transaksi</label>
                    <input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>" class="form-input">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Nominal (Rp)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-2.5 text-slate-400 font-semibold">Rp</span>
                        <input type="number" name="nominal" min="1" placeholder="0" required class="form-input pl-10 font-mono font-medium text-slate-700">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-600 mb-2">Keterangan / Deskripsi</label>
                <input type="text" name="keterangan" placeholder="Contoh: Bayar biaya listrik..." required class="form-input">
            </div>

            <div class="bg-sky-50 rounded-xl p-5 border border-sky-100">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-sky-700 uppercase mb-2">Debit (Masuk/Beban)</label>
                        <select name="akun_debit" required class="form-select bg-white">
                            <option value="">-- Pilih Akun --</option>
                            <?php
                            $sql = mysqli_query($conn, "SELECT * FROM akun ORDER BY kode_akun ASC");
                            while($d = mysqli_fetch_array($sql)){
                                echo "<option value='{$d['kode_akun']}'>{$d['kode_akun']} - {$d['nama_akun']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sky-700 uppercase mb-2">Kredit (Keluar/Pendapatan)</label>
                        <select name="akun_kredit" required class="form-select bg-white">
                            <option value="">-- Pilih Akun --</option>
                            <?php
                            mysqli_data_seek($sql, 0); // Reset pointer
                            while($d = mysqli_fetch_array($sql)){
                                echo "<option value='{$d['kode_akun']}'>{$d['kode_akun']} - {$d['nama_akun']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="pt-4">
                <button type="submit" name="simpan" class="btn btn-primary w-full py-3 text-base shadow-lg shadow-sky-200">
                    <i class="fa-solid fa-save mr-2"></i> Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div>

<?php require "footer.php"; ?>