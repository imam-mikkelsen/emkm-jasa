<?php
require "config.php";
require "header.php";

// Filter Tanggal
$tgl_mulai = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$tgl_selesai = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');

// --- LOGIKA HITUNG SALDO PERIODE BERJALAN ---
function getSaldoPeriode($kategori, $conn, $start, $end){
    $data = []; $total = 0;
    
    // Ambil akun
    $sql = mysqli_query($conn, "SELECT * FROM akun WHERE kategori='$kategori' ORDER BY kode_akun ASC");
    while($akun = mysqli_fetch_array($sql)){
        // Hitung mutasi jurnal (Debit/Kredit) pada periode ini
        $q_sum = mysqli_query($conn, "SELECT SUM(jd.debit) as d, SUM(jd.kredit) as k 
                                      FROM jurnal_detail jd 
                                      JOIN transaksi t ON jd.transaksi_id = t.id 
                                      WHERE jd.kode_akun='{$akun['kode_akun']}' 
                                      AND t.tanggal BETWEEN '$start' AND '$end'");
        $sum = mysqli_fetch_array($q_sum);
        
        // Rumus Saldo Normal:
        // Pendapatan (Kredit) -> K - D
        // Beban (Debit) -> D - K
        if($akun['posisi_normal'] == 'Debit') $saldo = $sum['d'] - $sum['k']; 
        else $saldo = $sum['k'] - $sum['d'];

        if($saldo != 0){
            $data[] = ['nama' => $akun['nama_akun'], 'kode' => $akun['kode_akun'], 'nilai' => $saldo];
            $total += $saldo;
        }
    }
    return ['detail' => $data, 'total' => $total];
}

$pendapatan = getSaldoPeriode('Pendapatan', $conn, $tgl_mulai, $tgl_selesai);
$beban = getSaldoPeriode('Beban', $conn, $tgl_mulai, $tgl_selesai);
$laba_bersih = $pendapatan['total'] - $beban['total'];
?>

<div class="max-w-3xl mx-auto mb-12">
    
    <div class="bg-white p-4 rounded border border-slate-200 mb-8 flex justify-between items-center print:hidden">
        <form method="GET" class="flex gap-2 items-center">
            <span class="text-sm font-semibold text-slate-600">Periode:</span>
            <input type="date" name="start" value="<?= $tgl_mulai ?>" class="border border-slate-300 rounded px-2 py-1 text-sm">
            <span class="text-slate-400">-</span>
            <input type="date" name="end" value="<?= $tgl_selesai ?>" class="border border-slate-300 rounded px-2 py-1 text-sm">
            <button type="submit" class="bg-slate-800 text-white px-3 py-1 rounded text-sm hover:bg-slate-700">Lihat</button>
        </form>
        <button onclick="window.print()" class="text-slate-600 hover:text-slate-900 font-medium text-sm">
            <i class="fa-solid fa-print mr-1"></i> Cetak
        </button>
    </div>

    <div class="bg-white p-12 shadow-lg print:shadow-none print:p-0 min-h-[800px] text-slate-900">
        
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold uppercase tracking-wide mb-1"><?= $umkm['nama_usaha'] ?></h1>
            <h2 class="text-lg font-semibold uppercase">Laporan Laba Rugi</h2>
            <p class="text-sm text-slate-500 mt-1">Periode: <?= date('d F Y', strtotime($tgl_mulai)) ?> s/d <?= date('d F Y', strtotime($tgl_selesai)) ?></p>
            <div class="border-b-2 border-slate-800 w-full mt-4"></div>
            <div class="border-b border-slate-800 w-full mt-1"></div>
        </div>

        <div class="space-y-8 text-sm">
            
            <div>
                <h3 class="font-bold uppercase text-slate-800 mb-3 bg-slate-100 p-1 pl-2">PENDAPATAN</h3>
                <table class="w-full">
                    <?php foreach($pendapatan['detail'] as $d): ?>
                    <tr>
                        <td class="py-1 pl-4 w-2/3"><?= $d['nama'] ?></td>
                        <td class="py-1 text-right font-mono text-slate-700">
                            <?= number_format($d['nilai']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($pendapatan['detail'])): ?>
                        <tr><td colspan="2" class="pl-4 py-1 italic text-slate-400">Tidak ada pendapatan periode ini.</td></tr>
                    <?php endif; ?>
                    
                    <tr>
                        <td class="pt-4 font-bold uppercase pl-2 align-bottom">Total Pendapatan</td>
                        <td class="pt-4 text-right">
                            <div class="flex justify-end">
                                <span class="font-bold font-mono border-t border-slate-800 w-40 block text-right">
                                    <?= number_format($pendapatan['total']) ?>
                                </span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <div>
                <h3 class="font-bold uppercase text-slate-800 mb-3 bg-slate-100 p-1 pl-2">BEBAN OPERASIONAL</h3>
                <table class="w-full">
                    <?php foreach($beban['detail'] as $d): ?>
                    <tr>
                        <td class="py-1 pl-4 w-2/3"><?= $d['nama'] ?></td>
                        <td class="py-1 text-right font-mono text-slate-700">
                            (<?= number_format($d['nilai']) ?>)
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($beban['detail'])): ?>
                        <tr><td colspan="2" class="pl-4 py-1 italic text-slate-400">Tidak ada beban periode ini.</td></tr>
                    <?php endif; ?>
                    
                    <tr>
                        <td class="pt-4 font-bold uppercase pl-2 align-bottom">Total Beban</td>
                        <td class="pt-4 text-right">
                            <div class="flex justify-end">
                                <span class="font-bold font-mono border-t border-slate-800 w-40 block text-right text-red-600">
                                    (<?= number_format($beban['total']) ?>)
                                </span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="mt-8">
                <table class="w-full">
                    <tr>
                        <td class="pt-4 font-bold uppercase pl-2 align-bottom">Laba (Rugi) Bersih</td>
                        <td class="pt-4 text-right">
                            <div class="flex justify-end">
                                <span class="font-bold font-mono border-t border-slate-800 pt-1 border-b-4 double border-double w-40 block text-right <?= $laba_bersih >= 0 ? 'text-slate-900' : 'text-red-600' ?>">
                                    <?= ($laba_bersih < 0) ? '('.number_format(abs($laba_bersih)).')' : number_format($laba_bersih) ?>
                                </span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

        </div>
    </div>
</div>

<?php require "footer.php"; ?>