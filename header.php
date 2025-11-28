<?php
// header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Akuntansi Jasa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        .form-input,
        .form-select {
            border: 1px solid #cbd5e1;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            border-radius: 0.375rem;
            width: 100%;
            transition: all 0.2s;
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px #bae6fd;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s;
            cursor: pointer;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-primary {
            background-color: #0ea5e9;
            color: white;
        }

        .btn-primary:hover {
            background-color: #0284c7;
        }

        .nav-link {
            display: flex;
            align-items: center;
            width: 100%;
            color: #e0f2fe;
            padding: 10px 12px;
            border-radius: 0.375rem;
            transition: all 0.2s;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .nav-link.active {
            background-color: #0284c7;
            font-weight: 600;
            color: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }

        @media print {

            .no-print,
            .print\:hidden,
            aside,
            header,
            form,
            button {
                display: none !important;
            }

            .print\:w-full {
                width: 100% !important;
            }

            .print\:border-none {
                border: none !important;
            }

            .print\:shadow-none {
                box-shadow: none !important;
            }

            body {
                background-color: white !important;

            }

            .content,
            main,
            .flex-1 {
                margin: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>

<body>
    <div class="flex min-h-screen bg-sky-50">
        <aside class="w-64 bg-gradient-to-br from-sky-500 to-cyan-600 text-white p-4 flex flex-col fixed h-screen shadow-xl z-50">
            <div class="text-center mb-8 mt-2">
                <h1 class="text-2xl font-bold tracking-wide flex items-center justify-center gap-2">
                    <i class="fa-solid fa-chart-pie"></i> EZ Report
                </h1>
                <p class="text-xs text-sky-100 mt-1">Sistem Keuangan</p>
            </div>

            <nav class="flex-grow overflow-y-auto custom-scrollbar">
                <p class="text-xs font-bold text-sky-200 uppercase mb-2 px-2">Menu Utama</p>

                <ul class="space-y-1">
                    <li><a href="profil.php" class="nav-link <?php if ($current_page == 'profil.php') echo 'active'; ?>">
                            <i class="fa-solid fa-gear w-6"></i> Pengaturan Profil
                        </a>
                    </li>
                    <li><a href="index.php" class="nav-link <?php if ($current_page == 'index.php') echo 'active'; ?>"><i class="fa-solid fa-pen-to-square w-6"></i> Input Transaksi</a></li>
                    <li><a href="akun.php" class="nav-link <?php if ($current_page == 'akun.php') echo 'active'; ?>"><i class="fa-solid fa-list w-6"></i> Daftar Akun</a></li>
                    <li><a href="jurnal.php" class="nav-link <?php if ($current_page == 'jurnal.php') echo 'active'; ?>"><i class="fa-solid fa-book w-6"></i> Jurnal Umum</a></li>
                    <li><a href="bukubesar.php" class="nav-link <?php if ($current_page == 'bukubesar.php') echo 'active'; ?>"><i class="fa-solid fa-book-open w-6"></i> Buku Besar</a></li>


                    <p class="text-xs font-bold text-sky-200 uppercase mt-6 mb-2 px-2">Laporan</p>
                     <li>
                        <a href="neraca_saldo.php" class="nav-link <?php if ($current_page == 'neraca_saldo.php') echo 'active'; ?>">
                            <i class="fa-solid fa-scale-balanced w-6"></i> Neraca Saldo
                        </a>
                    </li>
                    <li>
                        <a href="laba_rugi.php" class="nav-link <?php if ($current_page == 'laba_rugi.php') echo 'active'; ?>">
                            <i class="fa-solid fa-file-invoice-dollar w-6"></i> Laba Rugi
                        </a>
                    </li>
                    <li>
                        <a href="perubahan_ekuitas.php" class="nav-link <?php if ($current_page == 'perubahan_ekuitas.php') echo 'active'; ?>">
                            <i class="fa-solid fa-chart-line w-6"></i> Perubahan Ekuitas
                        </a>
                    </li>
                    <li>
                        <a href="neraca.php" class="nav-link <?php if ($current_page == 'neraca.php') echo 'active'; ?>">
                            <i class="fa-solid fa-scale-balanced w-6"></i> Posisi Keuangan
                        </a>
                    </li>
                    <li>
                        <a href="arus_kas.php" class="nav-link <?php if ($current_page == 'arus_kas.php') echo 'active'; ?>">
                            <i class="fa-solid fa-money-bill-transfer w-6"></i> Arus Kas
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="mt-auto pt-4 border-t border-sky-400">
                <p class="text-xs text-center text-sky-100">&copy; 2025 UMKM Jasa</p>
            </div>
        </aside>

        <div class="flex-1 ml-64 p-4 sm:p-6 md:p-8 overflow-y-auto">