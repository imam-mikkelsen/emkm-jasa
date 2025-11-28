<?php
require "config.php";
require "header.php";

$tgl_mulai = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$tgl_selesai = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');

// 1. MODAL AWAL
$q_modal = mysqli_query($conn, "SELECT SUM(jd.kredit - jd.debit) as saldo FROM jurnal_detail jd JOIN transaksi t ON jd.transaksi_id = t.id WHERE jd.kode_akun = '301' AND t.tanggal < '$tgl_mulai'");
$modal_awal = mysqli_fetch_array($q_modal)['saldo'] ?? 0;

// 2. LABA BERSIH
$q_laba = mysqli_query($conn, "SELECT (SELECT COALESCE(SUM(jd.kredit - jd.debit),0) FROM jurnal_detail jd JOIN akun a ON jd.kode_akun=a.kode_akun JOIN transaksi t ON jd.transaksi_id=t.id WHERE a.kategori='Pendapatan' AND t.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai') as pend, (SELECT COALESCE(SUM(jd.debit - jd.kredit),0) FROM jurnal_detail jd JOIN akun a ON jd.kode_akun=a.kode_akun JOIN transaksi t ON jd.transaksi_id=t.id WHERE a.kategori='Beban' AND t.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai') as beb");
$r_laba = mysqli_fetch_array($q_laba);
$laba_bersih = $r_laba['pend'] - $r_laba['beb'];

// 3. PRIVE
$q_prive = mysqli_query($conn, "SELECT SUM(jd.debit - jd.kredit) as saldo FROM jurnal_detail jd JOIN transaksi t ON jd.transaksi_id = t.id WHERE jd.kode_akun = '302' AND t.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai'");
$prive = mysqli_fetch_array($q_prive)['saldo'] ?? 0;

// 4. SETORAN MODAL
$q_setoran = mysqli_query($conn, "SELECT SUM(jd.kredit - jd.debit) as saldo FROM jurnal_detail jd JOIN transaksi t ON jd.transaksi_id = t.id WHERE jd.kode_akun = '301' AND t.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai'");
$setoran_modal = mysqli_fetch_array($q_setoran)['saldo'] ?? 0;

$penambahan_modal = $setoran_modal + $laba_bersih - $prive;
$modal_akhir = $modal_awal + $penambahan_modal;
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
            <h2 class="text-lg font-semibold uppercase">Laporan Perubahan Ekuitas</h2>
            <p class="text-sm text-slate-500 mt-1">Periode: <?= date('d F Y', strtotime($tgl_mulai)) ?> s/d <?= date('d F Y', strtotime($tgl_selesai)) ?></p>
            <div class="border-b-2 border-slate-800 w-full mt-4"></div>
            <div class="border-b border-slate-800 w-full mt-1"></div>
        </div>

        <div class="space-y-6 text-sm">
            
            <table class="w-full">
                <tr>
                    <td class="py-2 pl-2 font-bold text-slate-800 uppercase">Modal Awal</td>
                    <td class="py-2 text-right font-mono font-bold"><?= number_format($modal_awal) ?></td>
                </tr>

                <tr><td colspan="2" class="pt-4 pb-2 pl-2 font-semibold italic text-slate-600">Perubahan Modal Periode Ini:</td></tr>
                
                <?php if($setoran_modal > 0): ?>
                <tr>
                    <td class="py-1 pl-8 w-2/3">Setoran Modal Tambahan</td>
                    <td class="py-1 text-right font-mono"><?= number_format($setoran_modal) ?></td>
                </tr>
                <?php endif; ?>

                <tr>
                    <td class="py-1 pl-8 w-2/3">Laba Bersih Tahun Berjalan</td>
                    <td class="py-1 text-right font-mono"><?= number_format($laba_bersih) ?></td>
                </tr>

                <tr>
                    <td class="py-1 pl-8 w-2/3">Prive (Pengambilan Pribadi)</td>
                    <td class="py-1 text-right font-mono text-slate-700">(<?= number_format($prive) ?>)</td>
                </tr>

                <tr>
                    <td class="py-2 pl-2 font-semibold">Penambahan (Pengurangan) Modal</td>
                    <td class="py-2 text-right">
                        <div class="flex justify-end">
                            <span class="font-mono border-t border-slate-800 w-40 block text-right"><?= number_format($penambahan_modal) ?></span>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="pt-6 pl-2 font-bold uppercase text-lg align-bottom">Modal Akhir</td>
                    <td class="pt-6 text-right">
                        <div class="flex justify-end">
                            <span class="font-bold font-mono border-t border-slate-800 pt-1 border-b-4 double border-double w-40 block text-right text-lg">
                                <?= number_format($modal_akhir) ?>
                            </span>
                        </div>
                    </td>
                </tr>
            </table>

        </div>
    </div>
</div>

<?php require "footer.php"; ?>