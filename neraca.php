<?php
require "config.php";
require "header.php";

$per_tgl = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// --- 1. LOGIKA HITUNG LABA DITAHAN ---
$q_laba = mysqli_query($conn, "SELECT 
    (SELECT COALESCE(SUM(jd.kredit - jd.debit),0) 
     FROM jurnal_detail jd JOIN akun a ON jd.kode_akun=a.kode_akun JOIN transaksi t ON jd.transaksi_id=t.id 
     WHERE a.kategori='Pendapatan' AND t.tanggal <= '$per_tgl') as total_pendapatan,
    
    (SELECT COALESCE(SUM(jd.debit - jd.kredit),0) 
     FROM jurnal_detail jd JOIN akun a ON jd.kode_akun=a.kode_akun JOIN transaksi t ON jd.transaksi_id=t.id 
     WHERE a.kategori='Beban' AND t.tanggal <= '$per_tgl') as total_beban
");
$row_laba = mysqli_fetch_array($q_laba);
$laba_ditahan = $row_laba['total_pendapatan'] - $row_laba['total_beban'];

// --- 2. FUNGSI NERACA ---
function getNeraca($kategori, $conn, $date, $tipe_laporan){
    $data = [];
    $total = 0;
    
    $sql = mysqli_query($conn, "SELECT * FROM akun WHERE kategori='$kategori' ORDER BY kode_akun ASC");
    while($akun = mysqli_fetch_array($sql)){
        $q_sum = mysqli_query($conn, "SELECT SUM(jd.debit) as d, SUM(jd.kredit) as k 
                                      FROM jurnal_detail jd 
                                      JOIN transaksi t ON jd.transaksi_id = t.id 
                                      WHERE jd.kode_akun='{$akun['kode_akun']}' AND t.tanggal <= '$date'");
        $sum = mysqli_fetch_array($q_sum);
        
        // Logika Saldo Normal
        if($tipe_laporan == 'Aset'){
            $saldo = $sum['d'] - $sum['k'];
        } else {
            $saldo = $sum['k'] - $sum['d'];
        }
        
        if($saldo != 0 || stripos($akun['nama_akun'], 'Kas') !== false){
            $data[] = ['nama' => $akun['nama_akun'], 'kode' => $akun['kode_akun'], 'nilai' => $saldo];
            $total += $saldo;
        }
    }
    return ['detail' => $data, 'total' => $total];
}

$aset = getNeraca('Aset', $conn, $per_tgl, 'Aset');
$liabilitas = getNeraca('Liabilitas', $conn, $per_tgl, 'Pasiva');
$ekuitas = getNeraca('Ekuitas', $conn, $per_tgl, 'Pasiva');

$total_ekuitas_bersih = $ekuitas['total'] + $laba_ditahan;
$total_pasiva = $liabilitas['total'] + $total_ekuitas_bersih;
?>

<div class="max-w-3xl mx-auto mb-12">
    
    <div class="bg-white p-4 rounded border border-slate-200 mb-8 flex justify-between items-center print:hidden">
        <form method="GET" class="flex gap-2 items-center">
            <span class="text-sm font-semibold text-slate-600">Per Tanggal:</span>
            <input type="date" name="date" value="<?= $per_tgl ?>" class="border border-slate-300 rounded px-2 py-1 text-sm">
            <button type="submit" class="bg-slate-800 text-white px-3 py-1 rounded text-sm hover:bg-slate-700">Lihat</button>
        </form>
        <button onclick="window.print()" class="text-slate-600 hover:text-slate-900 font-medium text-sm">
            <i class="fa-solid fa-print mr-1"></i> Cetak
        </button>
    </div>

    <div class="bg-white p-12 shadow-lg print:shadow-none print:p-0 min-h-[800px] text-slate-900">
        
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold uppercase tracking-wide mb-1"><?= $umkm['nama_usaha'] ?></h1>
            <h2 class="text-lg font-semibold uppercase">Laporan Posisi Keuangan</h2>
            <p class="text-sm text-slate-500 mt-1">Per <?= date('d F Y', strtotime($per_tgl)) ?></p>
            <div class="border-b-2 border-slate-800 w-full mt-4"></div>
            <div class="border-b border-slate-800 w-full mt-1"></div>
        </div>

        <div class="space-y-8 text-sm">

            <div>
                <h3 class="font-bold uppercase text-slate-800 mb-3 bg-slate-100 p-1 pl-2">ASET</h3>
                <table class="w-full">
                    <?php foreach($aset['detail'] as $d): ?>
                    <tr>
                        <td class="py-1 pl-4 w-2/3"><?= $d['nama'] ?></td>
                        <td class="py-1 text-right font-mono text-slate-700">
                            <?= ($d['nilai'] < 0) ? '('.number_format(abs($d['nilai'])).')' : number_format($d['nilai']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr>
                        <td class="pt-4 font-bold uppercase pl-2 align-bottom">Jumlah Aset</td>
                        <td class="pt-4 text-right">
                            <div class="flex justify-end">
                                <span class="font-bold font-mono border-t border-slate-800 pt-1 border-b-4 double border-double w-40 block text-right">
                                    <?= number_format($aset['total']) ?>
                                </span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <div>
                <h3 class="font-bold uppercase text-slate-800 mb-3 bg-slate-100 p-1 pl-2">KEWAJIBAN DAN EKUITAS</h3>
                
                <div class="mb-6">
                    <h4 class="font-semibold text-slate-700 pl-4 mb-2 underline decoration-slate-400">Kewajiban</h4>
                    <table class="w-full">
                        <?php foreach($liabilitas['detail'] as $d): ?>
                        <tr>
                            <td class="py-1 pl-8 w-2/3"><?= $d['nama'] ?></td>
                            <td class="py-1 text-right font-mono text-slate-700"><?= number_format($d['nilai']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($liabilitas['detail'])): ?>
                            <tr><td colspan="2" class="pl-8 py-1 italic text-slate-400">Tidak ada kewajiban</td></tr>
                        <?php endif; ?>
                        <tr>
                            <td class="py-2 pl-4 font-semibold text-slate-600 align-bottom">Jumlah Kewajiban</td>
                            <td class="py-2 text-right">
                                <div class="flex justify-end">
                                    <span class="font-mono font-semibold border-t border-slate-300 w-40 block text-right">
                                        <?= number_format($liabilitas['total']) ?>
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>

                <div>
                    <h4 class="font-semibold text-slate-700 pl-4 mb-2 underline decoration-slate-400">Ekuitas</h4>
                    <table class="w-full">
                        <?php foreach($ekuitas['detail'] as $d): ?>
                        <tr>
                            <td class="py-1 pl-8 w-2/3"><?= $d['nama'] ?></td>
                            <td class="py-1 text-right font-mono text-slate-700">
                                <?= ($d['nilai'] < 0) ? '('.number_format(abs($d['nilai'])).')' : number_format($d['nilai']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <tr>
                            <td class="py-1 pl-8">Laba Tahun Berjalan</td>
                            <td class="py-1 text-right font-mono text-slate-700">
                                <?= ($laba_ditahan < 0) ? '('.number_format(abs($laba_ditahan)).')' : number_format($laba_ditahan) ?>
                            </td>
                        </tr>

                        <tr>
                            <td class="py-2 pl-4 font-semibold text-slate-600 align-bottom">Jumlah Ekuitas</td>
                            <td class="py-2 text-right">
                                <div class="flex justify-end">
                                    <span class="font-mono font-semibold border-t border-slate-300 w-40 block text-right">
                                        <?= number_format($total_ekuitas_bersih) ?>
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="mt-6">
                    <table class="w-full">
                        <tr>
                            <td class="pt-4 font-bold uppercase pl-2 align-bottom">Jumlah Kewajiban dan Ekuitas</td>
                            <td class="pt-4 text-right">
                                <div class="flex justify-end">
                                    <span class="font-bold font-mono border-t border-slate-800 pt-1 border-b-4 double border-double w-40 block text-right">
                                        <?= number_format($total_pasiva) ?>
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>

        <?php if($aset['total'] != $total_pasiva): ?>
            <div class="mt-12 p-3 bg-red-50 border border-red-200 text-center text-red-600 font-bold text-sm print:hidden">
                PERINGATAN: NERACA TIDAK SEIMBANG (Selisih: <?= number_format($aset['total'] - $total_pasiva) ?>)
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require "footer.php"; ?>