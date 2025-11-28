<?php
require "config.php";
require "header.php";

// Filter Tanggal (Default: Hari Ini)
$tgl_akhir = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');

// --- LOGIKA DATA ---
// Ambil semua akun
$q_akun = mysqli_query($conn, "SELECT * FROM akun ORDER BY kode_akun ASC");

$data_neraca = [];
$total_debit = 0;
$total_kredit = 0;

while($akun = mysqli_fetch_array($q_akun)){
    // Hitung total mutasi sampai tanggal terpilih
    $q_saldo = mysqli_query($conn, "SELECT SUM(jd.debit) as d, SUM(jd.kredit) as k 
                                    FROM jurnal_detail jd 
                                    JOIN transaksi t ON jd.transaksi_id = t.id 
                                    WHERE jd.kode_akun = '{$akun['kode_akun']}' 
                                    AND t.tanggal <= '$tgl_akhir'");
    $saldo = mysqli_fetch_array($q_saldo);
    
    $mutasi_debit = $saldo['d'] ?? 0;
    $mutasi_kredit = $saldo['k'] ?? 0;

    // Hitung Saldo Akhir Berdasarkan Posisi Normal
    $saldo_akhir = 0;
    $posisi_saldo = ''; // 'Debit' atau 'Kredit'

    if($akun['posisi_normal'] == 'Debit'){
        $netto = $mutasi_debit - $mutasi_kredit;
        if($netto >= 0) { $saldo_akhir = $netto; $posisi_saldo = 'Debit'; }
        else { $saldo_akhir = abs($netto); $posisi_saldo = 'Kredit'; } // Abnormal Balance
    } else {
        $netto = $mutasi_kredit - $mutasi_debit;
        if($netto >= 0) { $saldo_akhir = $netto; $posisi_saldo = 'Kredit'; }
        else { $saldo_akhir = abs($netto); $posisi_saldo = 'Debit'; } // Abnormal Balance
    }

    // Hanya tampilkan jika ada saldo (opsional, tapi biasanya Neraca Saldo menampilkan semua akun aktif)
    if($saldo_akhir != 0 || $mutasi_debit != 0 || $mutasi_kredit != 0){
        $data_neraca[] = [
            'kode' => $akun['kode_akun'],
            'nama' => $akun['nama_akun'],
            'posisi' => $posisi_saldo,
            'nilai' => $saldo_akhir
        ];

        // Tambahkan ke Total Bawah
        if($posisi_saldo == 'Debit') $total_debit += $saldo_akhir;
        else $total_kredit += $saldo_akhir;
    }
}
?>

<div class="max-w-4xl mx-auto mb-12">
    
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 mb-8 flex justify-between items-center print:hidden">
        <form method="GET" class="flex gap-2 items-center">
            <span class="text-sm font-semibold text-slate-600">Per Tanggal:</span>
            <input type="date" name="end" value="<?= $tgl_akhir ?>" class="border border-slate-300 rounded px-2 py-1 text-sm">
            <button type="submit" class="bg-slate-800 text-white px-3 py-1 rounded text-sm hover:bg-slate-700">Lihat</button>
        </form>
        <button onclick="window.print()" class="text-slate-600 hover:text-slate-900 font-medium text-sm">
            <i class="fa-solid fa-print mr-1"></i> Cetak
        </button>
    </div>

    <div class="bg-white p-12 shadow-lg print:shadow-none print:p-0 min-h-[800px] text-slate-900">
        
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold uppercase tracking-wide mb-1"><?= $umkm['nama_usaha'] ?></h1>
            <h2 class="text-lg font-semibold uppercase">Neraca Saldo (Trial Balance)</h2>
            <p class="text-sm text-slate-500 mt-1">Per Tanggal: <?= date('d F Y', strtotime($tgl_akhir)) ?></p>
            <div class="border-b-2 border-slate-800 w-full mt-4"></div>
            <div class="border-b border-slate-800 w-full mt-1"></div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-100 border-y-2 border-slate-300 font-bold text-slate-700 uppercase">
                    <tr>
                        <th class="py-3 pl-4 text-left w-20">Kode</th>
                        <th class="py-3 pl-2 text-left">Nama Akun</th>
                        <th class="py-3 pr-4 text-right w-40">Debit</th>
                        <th class="py-3 pr-4 text-right w-40">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($data_neraca as $row): ?>
                    <tr>
                        <td class="py-2 pl-4 text-slate-500 font-mono"><?= $row['kode'] ?></td>
                        <td class="py-2 pl-2 text-slate-800"><?= $row['nama'] ?></td>
                        
                        <td class="py-2 pr-4 text-right font-mono text-slate-700">
                            <?= ($row['posisi'] == 'Debit') ? number_format($row['nilai']) : '' ?>
                        </td>
                        
                        <td class="py-2 pr-4 text-right font-mono text-slate-700">
                            <?= ($row['posisi'] == 'Kredit') ? number_format($row['nilai']) : '' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                
                <tfoot>
                    <tr>
                        <td colspan="2" class="pt-4 pr-4 text-right font-bold uppercase">Total</td>
                        
                        <td class="pt-4 pr-4 text-right">
                            <div class="flex justify-end">
                                <span class="font-bold font-mono border-t border-slate-800 pt-1 border-b-4 double border-double w-full block text-right">
                                    <?= number_format($total_debit) ?>
                                </span>
                            </div>
                        </td>

                        <td class="pt-4 pr-4 text-right">
                            <div class="flex justify-end">
                                <span class="font-bold font-mono border-t border-slate-800 pt-1 border-b-4 double border-double w-full block text-right">
                                    <?= number_format($total_kredit) ?>
                                </span>
                            </div>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php if($total_debit != $total_kredit): ?>
            <div class="mt-12 p-3 bg-red-50 border border-red-200 text-center text-red-600 font-bold text-sm print:hidden">
                PERINGATAN: NERACA SALDO TIDAK SEIMBANG (Selisih: <?= number_format(abs($total_debit - $total_kredit)) ?>)
                <br><span class="text-xs font-normal">Cek kembali jurnal umum untuk memastikan semua transaksi balance.</span>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require "footer.php"; ?>