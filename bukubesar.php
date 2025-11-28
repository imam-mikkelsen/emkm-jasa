<?php
require "config.php";
require "header.php";

// Ambil parameter filter
$akun_filter = isset($_GET['akun']) ? $_GET['akun'] : '';
$tgl_mulai = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$tgl_selesai = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');

// Query Akun untuk Dropdown
$q_akun = mysqli_query($conn, "SELECT * FROM akun ORDER BY kode_akun ASC");
$akun_terpilih = null;
if($akun_filter){
    $q_detail_akun = mysqli_query($conn, "SELECT * FROM akun WHERE kode_akun = '$akun_filter'");
    $akun_terpilih = mysqli_fetch_assoc($q_detail_akun);
}
?>

<div class="space-y-6">
    <div class="bg-white rounded-xl shadow-md p-6 border border-slate-100">
        <h2 class="text-xl font-bold text-slate-800 mb-4">Buku Besar (General Ledger)</h2>
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-600 mb-1">Pilih Akun</label>
                <select name="akun" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Pilih Akun --</option>
                    <?php 
                    mysqli_data_seek($q_akun, 0);
                    while($row = mysqli_fetch_array($q_akun)): ?>
                        <option value="<?= $row['kode_akun'] ?>" <?= ($akun_filter == $row['kode_akun']) ? 'selected' : '' ?>>
                            <?= $row['kode_akun'] ?> - <?= $row['nama_akun'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start" value="<?= $tgl_mulai ?>" class="form-input">
            </div>
            <div class="flex gap-2">
                <div class="w-full">
                    <label class="block text-sm font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end" value="<?= $tgl_selesai ?>" class="form-input">
                </div>
                <button type="submit" class="btn btn-primary mb-0.5"><i class="fa-solid fa-filter"></i></button>
            </div>
        </form>
    </div>

    <?php if($akun_filter && $akun_terpilih): ?>
    <div class="bg-white rounded-xl shadow-md p-6 border border-slate-100 min-h-[500px]">
        <div class="flex justify-between items-center mb-6 border-b pb-4">
            <div>
                <h3 class="text-lg font-bold text-sky-700"><?= $akun_terpilih['nama_akun'] ?></h3>
                <p class="text-sm text-slate-500">Kode Akun: <span class="font-mono"><?= $akun_terpilih['kode_akun'] ?></span> | Posisi Normal: <?= $akun_terpilih['posisi_normal'] ?></p>
            </div>
            <div class="text-right">
                <p class="text-sm text-slate-500">Periode</p>
                <p class="font-medium"><?= date('d M Y', strtotime($tgl_mulai)) ?> - <?= date('d M Y', strtotime($tgl_selesai)) ?></p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">No. Ref</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3 text-right">Debit</th>
                        <th class="px-4 py-3 text-right">Kredit</th>
                        <th class="px-4 py-3 text-right bg-slate-100">Saldo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    // 1. Hitung Saldo Awal (sebelum tanggal mulai)
                    $q_saldo_awal = mysqli_query($conn, "SELECT SUM(debit) as d, SUM(kredit) as k FROM jurnal_detail jd 
                                                         JOIN transaksi t ON jd.transaksi_id = t.id 
                                                         WHERE jd.kode_akun = '$akun_filter' AND t.tanggal < '$tgl_mulai'");
                    $awal = mysqli_fetch_array($q_saldo_awal);
                    $saldo = 0;
                    if($akun_terpilih['posisi_normal'] == 'Debit'){
                        $saldo = $awal['d'] - $awal['k'];
                    } else {
                        $saldo = $awal['k'] - $awal['d'];
                    }
                    ?>
                    
                    <tr class="bg-yellow-50 font-semibold text-slate-700">
                        <td colspan="3" class="px-4 py-3 text-center">Saldo Awal</td>
                        <td class="px-4 py-3 text-right">-</td>
                        <td class="px-4 py-3 text-right">-</td>
                        <td class="px-4 py-3 text-right bg-yellow-100 font-mono"><?= rupiah($saldo) ?></td>
                    </tr>

                    <?php
                    // 2. Transaksi Periode Ini
                    $q_mutasi = mysqli_query($conn, "SELECT t.tanggal, t.no_ref, t.keterangan, jd.debit, jd.kredit 
                                                     FROM jurnal_detail jd 
                                                     JOIN transaksi t ON jd.transaksi_id = t.id 
                                                     WHERE jd.kode_akun = '$akun_filter' 
                                                     AND t.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai'
                                                     ORDER BY t.tanggal ASC, t.id ASC");
                    
                    $total_debit = 0; $total_kredit = 0;

                    while($row = mysqli_fetch_array($q_mutasi)){
                        // Update Saldo Running
                        if($akun_terpilih['posisi_normal'] == 'Debit'){
                            $saldo += ($row['debit'] - $row['kredit']);
                        } else {
                            $saldo += ($row['kredit'] - $row['debit']);
                        }

                        $total_debit += $row['debit'];
                        $total_kredit += $row['kredit'];

                        echo "<tr class='hover:bg-sky-50 transition'>
                            <td class='px-4 py-3 text-slate-600'>" . date('d/m/Y', strtotime($row['tanggal'])) . "</td>
                            <td class='px-4 py-3 text-xs font-mono bg-slate-50 text-slate-500 rounded w-fit'>" . $row['no_ref'] . "</td>
                            <td class='px-4 py-3'>" . htmlspecialchars($row['keterangan']) . "</td>
                            <td class='px-4 py-3 text-right font-mono text-slate-700'>" . ($row['debit']>0 ? rupiah($row['debit']) : '-') . "</td>
                            <td class='px-4 py-3 text-right font-mono text-slate-700'>" . ($row['kredit']>0 ? rupiah($row['kredit']) : '-') . "</td>
                            <td class='px-4 py-3 text-right font-mono font-semibold bg-slate-50 text-slate-800'>" . rupiah($saldo) . "</td>
                        </tr>";
                    }
                    ?>
                    
                    <tr class="bg-slate-100 font-bold text-slate-800 border-t-2 border-slate-300">
                        <td colspan="3" class="px-4 py-3 text-right">Total Mutasi</td>
                        <td class="px-4 py-3 text-right text-sky-700"><?= rupiah($total_debit) ?></td>
                        <td class="px-4 py-3 text-right text-sky-700"><?= rupiah($total_kredit) ?></td>
                        <td class="px-4 py-3 text-right bg-slate-200"><?= rupiah($saldo) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require "footer.php"; ?>