<?php 
require 'config.php';
require 'header.php'; 

// --- 1. LOGIKA DATA (DATABASE) ---

// Filter Tanggal (Default: Bulan Ini)
$tgl_mulai = $_GET['start'] ?? date('Y-m-01');
$tgl_selesai = $_GET['end'] ?? date('Y-m-d');

// Query Data (Urutkan dari yang terbaru)
$query = "SELECT t.id, t.tanggal, t.no_ref, t.keterangan, 
                 jd.kode_akun, jd.debit, jd.kredit, a.nama_akun 
          FROM transaksi t
          JOIN jurnal_detail jd ON t.id = jd.transaksi_id
          JOIN akun a ON jd.kode_akun = a.kode_akun
          WHERE t.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai'
          ORDER BY t.tanggal DESC, t.id DESC, jd.debit DESC"; 

$result = mysqli_query($conn, $query);

// Kelompokkan Data per Transaksi & Hitung Total
$jurnal_data = [];
$total_debit = 0; 
$total_kredit = 0;

while($row = mysqli_fetch_array($result)){
    $id = $row['id'];
    if(!isset($jurnal_data[$id])){
        $jurnal_data[$id] = [
            'info' => $row,
            'detail' => []
        ];
    }
    $jurnal_data[$id]['detail'][] = $row;
    
    $total_debit += $row['debit'];
    $total_kredit += $row['kredit'];
}
?>

<div class="max-w-6xl mx-auto mb-10">

    <div class="flex flex-col md:flex-row justify-between items-end mb-6 gap-6">
        
        <div class="w-full md:w-auto">
            <h1 class="text-2xl font-bold text-sky-900 mb-2 flex items-center gap-2">
                <i class="fa-solid fa-book-open text-sky-500"></i> Jurnal Umum
            </h1>
            <form method="GET" class="flex flex-wrap items-center gap-2 text-sm bg-white p-2 rounded-xl border border-sky-100 shadow-sm w-fit">
                <span class="text-sky-600 font-medium px-2">Periode:</span>
                <input type="date" name="start" value="<?= $tgl_mulai ?>" class="border border-sky-200 rounded px-2 py-1 text-slate-600 outline-none focus:border-sky-500 text-xs">
                <span class="text-sky-300">-</span>
                <input type="date" name="end" value="<?= $tgl_selesai ?>" class="border border-sky-200 rounded px-2 py-1 text-slate-600 outline-none focus:border-sky-500 text-xs">
                <button type="submit" class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-1.5 rounded-lg font-medium transition shadow-sky-200 shadow-sm">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
            </form>
        </div>

        <div class="flex gap-4 w-full md:w-auto">
            <div class="flex-1 bg-gradient-to-br from-sky-500 to-sky-600 text-white p-4 rounded-xl shadow-lg shadow-sky-200 relative overflow-hidden min-w-[160px]">
                <div class="relative z-10">
                    <p class="text-xs font-medium text-sky-100 uppercase tracking-wider mb-1">Total Debit</p>
                    <p class="text-xl font-bold font-mono">Rp <?= number_format($total_debit) ?></p>
                </div>
                <i class="fa-solid fa-arrow-up absolute -bottom-2 -right-2 text-6xl text-white opacity-10"></i>
            </div>
            
            <div class="flex-1 bg-white border border-sky-100 text-sky-700 p-4 rounded-xl shadow-md relative overflow-hidden min-w-[160px]">
                <div class="relative z-10">
                    <p class="text-xs font-bold text-sky-400 uppercase tracking-wider mb-1">Total Kredit</p>
                    <p class="text-xl font-bold font-mono text-sky-700">Rp <?= number_format($total_kredit) ?></p>
                </div>
                <i class="fa-solid fa-arrow-down absolute -bottom-2 -right-2 text-6xl text-sky-500 opacity-5"></i>
            </div>
        </div>
    </div>

    <div class="bg-white shadow-md shadow-sky-100 border border-sky-100 rounded-xl overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-sky-50 text-sky-800 uppercase text-xs font-bold tracking-wider border-b border-sky-200">
                <tr>
                    <th class="py-4 px-6 w-32">Tanggal</th>
                    <th class="py-4 px-6 w-32">No. Ref</th>
                    <th class="py-4 px-6">Uraian / Akun</th>
                    <th class="py-4 px-6 w-24 text-center">Kode</th>
                    <th class="py-4 px-6 w-32 text-right">Debit</th>
                    <th class="py-4 px-6 w-32 text-right">Kredit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sky-50">
                <?php if(empty($jurnal_data)): ?>
                    <tr><td colspan="6" class="py-12 text-center text-sky-400 italic bg-sky-50/30">
                        <i class="fa-regular fa-folder-open text-4xl mb-2 block opacity-50"></i>
                        Tidak ada transaksi pada periode ini.
                    </td></tr>
                <?php endif; ?>

                <?php foreach($jurnal_data as $trx): ?>
                    <tr class="bg-sky-50/80 border-l-4 border-sky-400">
                        <td class="py-3 px-6 align-top font-bold text-sky-800">
                            <?= date('d/m/Y', strtotime($trx['info']['tanggal'])) ?>
                        </td>
                        <td class="py-3 px-6 align-top">
                            <span class="font-mono text-[10px] font-bold bg-white text-sky-600 px-2 py-0.5 rounded border border-sky-200 shadow-sm">
                                <?= $trx['info']['no_ref'] ?>
                            </span>
                        </td>
                        <td class="py-3 px-6 align-top font-bold text-sky-900 italic" colspan="4">
                            <?= htmlspecialchars($trx['info']['keterangan']) ?>
                        </td>
                    </tr>

                    <?php foreach($trx['detail'] as $row): ?>
                    <tr class="hover:bg-sky-50/50 transition-colors group">
                        <td class="border-l-4 border-transparent group-hover:border-sky-100 transition-colors"></td> 
                        <td></td>
                        
                        <td class="py-2 px-6 align-middle">
                            <div class="<?= ($row['kredit'] > 0) ? 'pl-8' : '' ?>">
                                <span class="<?= ($row['kredit'] > 0) ? 'text-slate-500' : 'text-slate-700 font-medium' ?>">
                                    <?= htmlspecialchars($row['nama_akun']) ?>
                                </span>
                            </div>
                        </td>

                        <td class="py-2 px-6 align-middle text-center font-mono text-sky-300 text-xs group-hover:text-sky-500">
                            <?= $row['kode_akun'] ?>
                        </td>

                        <td class="py-2 px-6 align-middle text-right font-mono text-slate-600">
                            <?= ($row['debit'] > 0) ? number_format($row['debit']) : '<span class="text-slate-200">-</span>' ?>
                        </td>

                        <td class="py-2 px-6 align-middle text-right font-mono text-slate-600">
                            <?= ($row['kredit'] > 0) ? number_format($row['kredit']) : '<span class="text-slate-200">-</span>' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr><td colspan="6" class="border-b border-sky-100"></td></tr>
                    
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<?php require 'footer.php'; ?>