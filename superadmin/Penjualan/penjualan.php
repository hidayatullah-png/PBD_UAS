<?php
session_start();

// Cek Login
if (!isset($_SESSION['iduser'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../../login.php';</script>";
    exit;
}

require_once 'PenjualanRepository.php';
$repo = new PenjualanRepository();

// Ambil data
$dataPenjualan = $repo->getAllPenjualan();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Penjualan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-dark: #1f2937;
            --bg-card: #374151;
            --text-light: #f3f4f6;
            --border-subtle: #4b5563;
            --accent-primary: #FBBF24;
            --accent-primary-hover: #F59E0B;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-blue-hover: #2563eb;
            --bg-navbar: #111827;
            --accent-green: #10b981;
            /* Tambahan untuk status selesai */
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-dark);
            color: var(--text-light);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            line-height: 1.5;
        }

        /* Navbar Styling */
        .navbar {
            width: 100%;
            max-width: 1200px;
            background-color: var(--bg-navbar);
            padding: 15px 30px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-brand {
            font-size: 1.5em;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .back-link {
            color: var(--text-light);
            text-decoration: none;
            font-size: 0.9em;
            opacity: 0.8;
            transition: 0.3s;
        }

        .back-link:hover {
            opacity: 1;
            text-decoration: underline;
        }

        .nav-links {
            display: flex;
            gap: 15px;
        }

        .nav-link {
            color: var(--text-light);
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 0.9em;
            font-weight: 500;
            transition: 0.3s;
        }

        .nav-link:hover {
            background-color: var(--border-subtle);
        }

        .nav-link.active {
            background-color: var(--accent-primary);
            color: var(--bg-navbar);
            font-weight: 700;
        }

        /* Container */
        .container {
            width: 100%;
            max-width: 1200px;
            background-color: var(--bg-card);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.7);
        }

        h2 {
            font-size: 2em;
            color: var(--accent-primary);
            border-bottom: 3px solid var(--accent-primary);
            padding-bottom: 10px;
            margin: 0 0 25px 0;
            font-weight: 700;
        }

        /* Header with Button */
        .header-with-button {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-subtle);
            padding-bottom: 10px;
        }

        .header-with-button h3 {
            font-size: 1.5em;
            color: var(--accent-primary);
            font-weight: 600;
            margin: 0;
        }

        /* Buttons */
        .button {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            display: inline-block;
            font-size: 0.95em;
            text-align: center;
        }

        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.4);
        }

        .button-primary {
            background-color: var(--accent-primary);
            color: var(--bg-navbar);
        }

        .button-primary:hover {
            background-color: var(--accent-primary-hover);
        }

        .edit-btn {
            background-color: var(--accent-blue);
            color: white;
            padding: 6px 12px;
            font-size: 0.85em;
        }

        .edit-btn:hover {
            background-color: var(--accent-blue-hover);
        }

        /* Table */
        .table-wrapper {
            overflow-x: auto;
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-subtle);
            white-space: nowrap;
        }

        th {
            background-color: #2c2f35;
            color: var(--accent-primary);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9em;
            border-bottom: 2px solid var(--accent-primary);
        }

        tr:nth-child(even) {
            background-color: #41454c;
        }

        tr:nth-child(odd) {
            background-color: var(--bg-card);
        }

        tr:hover {
            background-color: #515967;
            transition: 0.2s;
        }

        /* Status Badge */
        .badge-status {
            background-color: var(--accent-green);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .header-with-button {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .header-with-button .button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="nav-left">
            <a href="../superadmin.php" class="back-link">← Kembali</a>
            <div class="nav-brand">Lilyna Corp.</div>
        </div>
        <div class="nav-links">
            <a href="../Pengadaan/Pengadaan.php" class="nav-link">Pengadaan</a>
            <a href="../Penerimaan/Penerimaan.php" class="nav-link">Penerimaan</a>
            <a href="Penjualan.php" class="nav-link active">Penjualan</a>
            <a href="../Stok/kartu_stok.php" class="nav-link">Stok</a>
        </div>
    </nav>

    <div class="container">
        <h2>💸 Data Penjualan</h2>

        <div class="header-with-button">
            <h3>📋 Daftar Riwayat Penjualan</h3>
            <a href="form_penjualan.php" class="button button-primary">+ Tambah Penjualan Baru</a>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Invoice</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th>Margin</th>
                        <th>Status</th>
                        <th style="text-align:right;">Subtotal</th>
                        <th style="text-align:right;">PPN (10%)</th>
                        <th style="text-align:right;">Total Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataPenjualan)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 20px; color: #9ca3af;">
                                Belum ada data transaksi penjualan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1;
                        foreach ($dataPenjualan as $p): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td style="font-weight: bold; color: var(--text-light);">#<?= $p['idpenjualan'] ?></td>
                                <td><?= date('d-m-Y H:i', strtotime($p['created_at'])) ?></td>
                                <td><?= htmlspecialchars($p['nama_kasir']) ?></td>
                                <td><?= $p['margin_persen'] ?>%</td>
                                <td><span class="badge-status">Selesai</span></td>
                                <td style="text-align:right;">Rp <?= number_format($p['subtotal_nilai'], 0, ',', '.') ?></td>
                                <td style="text-align:right;">Rp <?= number_format($p['ppn'], 0, ',', '.') ?></td>
                                <td style="text-align:right; color: var(--accent-primary); font-weight:bold;">
                                    Rp <?= number_format($p['total_nilai'], 0, ',', '.') ?>
                                </td>
                                <td>
                                    <a href="detail_penjualan.php?id=<?= $p['idpenjualan'] ?>" class="button edit-btn">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>

</html>