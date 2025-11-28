<?php
require "config.php";
require "header.php";

$tgl_mulai = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$tgl_selesai = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');
$kode_akun_kas = '101'; // Default Kas

// --- LOGIKA ARUS KAS (METODE LANGSUNG) ---
$arus_kas = [
    'operasi_masuk' => [], 'operasi_keluar' => [],
    'investasi_masuk' => [], 'investasi_keluar' => [],
    'pendanaan_masuk' => [], 'pendanaan_keluar' => []
];

// Query Jurnal Kas
$q_kas = mysqli_query($conn, "SELECT t.id, jd.debit, jd.kredit 
    FROM jurnal_detail jd JOIN transaksi t ON jd.transaksi_id = t.id 
    WHERE jd.kode_akun = '$kode_akun_kas' AND t.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai'");

while($kas = mysqli_fetch_array($q_kas)){
    $id_trx = $kas['id'];
    $is_debit = ($kas['debit'] > 0);
    $nominal = $is_debit ? $kas['debit'] : $kas['kredit'];

    // Cari Lawan
    $q_lawan = mysqli_query($conn, "SELECT a.nama_akun, a.kategori FROM jurnal_detail jd JOIN akun a ON jd.kode_akun = a.kode_akun WHERE jd.transaksi_id = '$id_trx' AND jd.kode_akun != '$kode_akun_kas' LIMIT 1");
    $lawan = mysqli_fetch_array($q_lawan);
    
    if($lawan){
        $kategori = $lawan['kategori'];
        $nama = $lawan['nama_akun'];

        // Klasifikasi Sederhana
        if($kategori == 'Pendapatan' || $kategori == 'Beban' || strpos($nama, 'Piutang') !== false || strpos($nama, 'Utang Usaha') !== false){
            $key = $is_debit ? 'operasi_masuk' : 'operasi_keluar';
        } elseif($kategori == 'Aset' && (strpos($nama, 'Peralatan') !== false || strpos($nama, 'Gedung') !== false)){
            $key = $is_debit ? 'investasi_masuk' : 'investasi_keluar';
        } else {
            $key = $is_debit ? 'pendanaan_masuk' : 'pendanaan_keluar';
        }

        if(!isset($arus_kas[$key][$nama])) $arus_kas[$key][$nama] = 0;
        $arus_kas[$key][$nama] += $nominal;
    }
}

// Hitung Netto
$net_operasi  = array_sum($arus_kas['operasi_masuk']) - array_sum($arus_kas['operasi_keluar']);
$net_investasi = array_sum($arus_kas['investasi_masuk']) - array_sum($arus_kas['investasi_keluar']);
$net_pendanaan = array_sum($arus_kas['pendanaan_masuk']) - array_sum($arus_kas['pendanaan_keluar']);
$kenaikan_kas = $net_operasi + $net_investasi + $net_pendanaan;

// Saldo Awal & Akhir
$q_awal = mysqli_query($conn, "SELECT SUM(debit - kredit) as saldo FROM jurnal_detail jd JOIN transaksi t ON jd.transaksi_id = t.id WHERE jd.kode_akun='$kode_akun_kas' AND t.tanggal < '$tgl_mulai'");
$saldo_awal = mysqli_fetch_array($q_awal)['saldo'] ?? 0;
$saldo_akhir = $saldo_awal + $kenaikan_kas;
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
            <h2 class="text-lg font-semibold uppercase">Laporan Arus Kas</h2>
            <p class="text-sm text-slate-500 mt-1">Periode: <?= date('d F Y', strtotime($tgl_mulai)) ?> s/d <?= date('d F Y', strtotime($tgl_selesai)) ?></p>
            <div class="border-b-2 border-slate-800 w-full mt-4"></div>
            <div class="border-b border-slate-800 w-full mt-1"></div>
        </div>

        <div class="space-y-6 text-sm">

            <div>
                <h3 class="font-bold uppercase text-slate-800 mb-2 bg-slate-100 p-1 pl-2">Aktivitas Operasi</h3>
                <table class="w-full">
                    <?php foreach($arus_kas['operasi_masuk'] as $n => $v): ?>
                    <tr><td class="py-1 pl-4 w-2/3"><?= $n ?></td><td class="py-1 text-right font-mono"><?= number_format($v) ?></td></tr>
                    <?php endforeach; ?>
                    <?php foreach($arus_kas['operasi_keluar'] as $n => $v): ?>
                    <tr><td class="py-1 pl-4 w-2/3"><?= $n ?></td><td class="py-1 text-right font-mono">(<?= number_format($v) ?>)</td></tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="pt-2 pl-2 font-semibold italic">Arus Kas Bersih dari Aktivitas Operasi</td>
                        <td class="pt-2 text-right">
                            <div class="flex justify-end"><span class="font-semibold font-mono border-t border-slate-800 w-40 block text-right"><?= number_format($net_operasi) ?></span></div>
                        </td>
                    </tr>
                </table>
            </div>

            <div>
                <h3 class="font-bold uppercase text-slate-800 mb-2 bg-slate-100 p-1 pl-2">Aktivitas Investasi</h3>
                <table class="w-full">
                    <?php if($net_investasi == 0): ?>
                        <tr><td class="pl-4 italic text-slate-400">Tidak ada aktivitas investasi.</td></tr>
                    <?php else: ?>
                        <?php foreach($arus_kas['investasi_masuk'] as $n => $v): ?>
                        <tr><td class="py-1 pl-4 w-2/3"><?= $n ?></td><td class="py-1 text-right font-mono"><?= number_format($v) ?></td></tr>
                        <?php endforeach; ?>
                        <?php foreach($arus_kas['investasi_keluar'] as $n => $v): ?>
                        <tr><td class="py-1 pl-4 w-2/3"><?= $n ?></td><td class="py-1 text-right font-mono">(<?= number_format($v) ?>)</td></tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <tr>
                        <td class="pt-2 pl-2 font-semibold italic">Arus Kas Bersih dari Aktivitas Investasi</td>
                        <td class="pt-2 text-right">
                            <div class="flex justify-end"><span class="font-semibold font-mono border-t border-slate-800 w-40 block text-right"><?= number_format($net_investasi) ?></span></div>
                        </td>
                    </tr>
                </table>
            </div>

            <div>
                <h3 class="font-bold uppercase text-slate-800 mb-2 bg-slate-100 p-1 pl-2">Aktivitas Pendanaan</h3>
                <table class="w-full">
                    <?php foreach($arus_kas['pendanaan_masuk'] as $n => $v): ?>
                    <tr><td class="py-1 pl-4 w-2/3"><?= $n ?></td><td class="py-1 text-right font-mono"><?= number_format($v) ?></td></tr>
                    <?php endforeach; ?>
                    <?php foreach($arus_kas['pendanaan_keluar'] as $n => $v): ?>
                    <tr><td class="py-1 pl-4 w-2/3"><?= $n ?></td><td class="py-1 text-right font-mono">(<?= number_format($v) ?>)</td></tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="pt-2 pl-2 font-semibold italic">Arus Kas Bersih dari Aktivitas Pendanaan</td>
                        <td class="pt-2 text-right">
                            <div class="flex justify-end"><span class="font-semibold font-mono border-t border-slate-800 w-40 block text-right"><?= number_format($net_pendanaan) ?></span></div>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="mt-8">
                <table class="w-full">
                    <tr>
                        <td class="py-2 pl-2 font-bold uppercase">Kenaikan (Penurunan) Kas</td>
                        <td class="py-2 text-right font-mono font-bold"><?= number_format($kenaikan_kas) ?></td>
                    </tr>
                    <tr>
                        <td class="py-2 pl-2 font-semibold">Saldo Kas Awal Periode</td>
                        <td class="py-2 text-right font-mono"><?= number_format($saldo_awal) ?></td>
                    </tr>
                    <tr>
                        <td class="pt-4 pl-2 font-bold uppercase text-lg align-bottom">Saldo Kas Akhir Periode</td>
                        <td class="pt-4 text-right">
                            <div class="flex justify-end">
                                <span class="font-bold font-mono border-t border-slate-800 pt-1 border-b-4 double border-double w-40 block text-right text-lg">
                                    <?= number_format($saldo_akhir) ?>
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