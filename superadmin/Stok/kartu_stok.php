<?php
// KartuStok.php

require_once "../../Koneksi.php";
require_once "KartuStokRepository.php"; // Panggil Repository baru

$koneksi = new Koneksi();
$conn = $koneksi->getConnection();
$repo = new KartuStokRepository($conn); // Inisialisasi Repository

$idbarang = isset($_GET['idbarang']) ? intval($_GET['idbarang']) : 0;
$jenisTransaksiFilter = isset($_GET['jenis_transaksi']) ? htmlspecialchars($_GET['jenis_transaksi']) : ''; 

$namaBarangTerpilih = "Semua Barang";

// 1. Ambil daftar semua barang menggunakan Repository
$listBarang = $repo->getAllBarang();

// 2. Ambil data Kartu Stok menggunakan Repository
if ($idbarang > 0) {
    // Jika barang dipilih, tampilkan transaksi barang tersebut
    $kartuStokData = $repo->getKartuStokByBarang($idbarang, $jenisTransaksiFilter);
    
    // Ambil nama barang terpilih untuk header
    $dataBarang = $repo->getNamaBarangById($idbarang);
    if ($dataBarang) {
        $namaBarangTerpilih = htmlspecialchars($dataBarang['nama']) . " (" . htmlspecialchars($dataBarang['jenis']) . ")";
    }
} else {
    // Default: tampilkan semua transaksi dari semua barang
    $kartuStokData = $repo->getAllKartuStok($jenisTransaksiFilter);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Stok Barang</title>
    <style>
        :root {
            --bg-dark: #1f2937;
            --bg-card: #374151;
            --text-light: #f3f4f6;
            --border-subtle: #4b5563;
            --accent-primary: #FBBF24;
            --accent-primary-hover: #F59E0B;
            --accent-red: #ef4444;
            --accent-red-hover: #dc2626;
            --accent-blue: #3b82f6;
            --accent-green: #10b981;
            --bg-navbar: #111827;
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
            box-sizing: border-box;
            line-height: 1.5;
        }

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
            box-shadow: 0 6px 20px rgba(0, 0, 0, .6);
            border: 1px solid rgba(255, 255, 255, .1);
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-brand {
            font-size: 1.5em;
            font-weight: 700;
            color: var(--text-light);
            letter-spacing: 1px;
        }

        .back-link {
            color: var(--text-light);
            text-decoration: none;
            font-size: .9em;
            opacity: .8;
            transition: opacity .3s;
        }

        .back-link:hover {
            opacity: 1;
            text-decoration: underline;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .nav-link {
            color: var(--text-light);
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: .9em;
            font-weight: 500;
            transition: background-color .3s, color .3s;
        }

        .nav-link:hover {
            background-color: var(--border-subtle);
        }

        .nav-link.active {
            background-color: var(--accent-primary);
            color: var(--bg-navbar);
            font-weight: 700;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            background-color: var(--bg-card);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, .7);
        }

        h2 {
            font-size: 2em;
            color: var(--accent-primary);
            border-bottom: 3px solid var(--accent-primary);
            padding-bottom: 10px;
            margin-top: 0;
            margin-bottom: 25px;
        }

        h3 {
            color: var(--text-light);
            margin-top: 20px;
            margin-bottom: 15px;
            font-size: 1.5em;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 20px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .3);
        }

        th,
        td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-subtle);
            text-align: center;
            font-size: 0.9em;
        }

        th {
            background: #2c2f35;
            color: var(--accent-primary);
            font-weight: 700;
            text-transform: uppercase;
        }

        tr:nth-child(even) {
            background: #41454c;
        }

        tr:nth-child(odd) {
            background: var(--bg-card);
        }

        tr:hover {
            background: #515967;
            transition: .2s;
        }

        .button {
            padding: 8px 14px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            color: #1f2937;
            margin-right: 5px;
            border: none;
            cursor: pointer;
            display: inline-block;
        }

        .button-primary {
            background: var(--accent-primary);
            color: var(--bg-dark);
        }

        .button-primary:hover {
            background: var(--accent-primary-hover);
        }

        .button-red {
            background: var(--accent-red);
            color: white;
        }

        .button-red:hover {
            background: var(--accent-red-hover);
        }

        select {
            padding: 10px;
            background: var(--bg-dark);
            border: 1px solid var(--border-subtle);
            border-radius: 8px;
            color: var(--text-light);
            margin-right: 10px;
            font-size: 1em;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding: 15px;
            background: #2c3543;
            border-radius: 8px;
            border: 1px solid var(--border-subtle);
        }

        .stok-masuk {
            color: var(--accent-green);
            font-weight: bold;
        }

        .stok-keluar {
            color: var(--accent-red);
            font-weight: bold;
        }

        .stok-saldo {
            color: var(--accent-primary);
            font-weight: bold;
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
            <a href="../Penjualan/Penjualan.php" class="nav-link">Penjualan</a>
            <a href="../Retur/Retur.php" class="nav-link active">Retur</a>
        </div>
    </nav>

    <div class="container">
        <h2>Kartu Stok: <?= $namaBarangTerpilih ?></h2>

        <form method="GET" class="filter-group">
            <label for="idbarang">Pilih Barang:</label>
            <select name="idbarang" id="idbarang" required>
                <option value="0">-- Pilih Barang --</option>
                <?php foreach ($listBarang as $b): ?>
                    <option value="<?= $b['idbarang'] ?>" <?= $idbarang === $b['idbarang'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['nama']) ?> (<?= htmlspecialchars($b['jenis']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="jenis_transaksi">Filter Transaksi:</label>
            <select name="jenis_transaksi" id="jenis_transaksi">
                <option value="" <?= $jenisTransaksiFilter === '' ? 'selected' : '' ?>>Semua</option>
                <option value="M" <?= $jenisTransaksiFilter === 'M' ? 'selected' : '' ?>>Masuk (Penerimaan)</option>
                <option value="K" <?= $jenisTransaksiFilter === 'K' ? 'selected' : '' ?>>Keluar (Terjual)</option>
            </select>

            <button type="submit" class="button button-primary">Tampilkan</button>
        </form>

        <?php if (!empty($kartuStokData)): ?>
            <?php if ($idbarang > 0): ?>
                <h3>Riwayat Transaksi</h3>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 15%;">Tanggal & Waktu</th>
                            <th style="width: 25%;">Jenis Transaksi</th>
                            <th style="width: 10%;">ID Transaksi</th>
                            <th style="width: 10%;">Masuk</th>
                            <th style="width: 10%;">Keluar</th>
                            <th style="width: 15%;">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($kartuStokData as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                                <td style="text-align: center;">
                                    <?php 
                                        $jenis = htmlspecialchars($row['jenis_transaksi']);
                                        if (strpos($jenis, 'Masuk') !== false) {
                                            echo '<span style="color: var(--accent-green);">' . $jenis . '</span>';
                                        } elseif (strpos($jenis, 'Keluar') !== false) {
                                            echo '<span style="color: var(--accent-red);">' . $jenis . '</span>';
                                        } else {
                                            echo $jenis;
                                        }
                                    ?>
                                </td>
                                <td><?= htmlspecialchars($row['idtransaksi']) ?></td>
                                <td class="stok-masuk">
                                    <?= intval($row['masuk']) > 0 ? '+' . number_format($row['masuk']) : '-' ?>
                                </td>
                                <td class="stok-keluar">
                                    <?= intval($row['keluar']) > 0 ? '-' . number_format($row['keluar']) : '-' ?>
                                </td>
                                <td class="stok-saldo"><?= number_format($row['stok']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <h3>Riwayat Transaksi Semua Barang</h3>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 15%;">Barang</th>
                            <th style="width: 15%;">Tanggal & Waktu</th>
                            <th style="width: 20%;">Jenis Transaksi</th>
                            <th style="width: 10%;">ID Transaksi</th>
                            <th style="width: 10%;">Masuk</th>
                            <th style="width: 10%;">Keluar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($kartuStokData as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['nama'] ?? '-') ?></td>
                                <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                                <td style="text-align: center;">
                                    <?php 
                                        $jenis = htmlspecialchars($row['jenis_transaksi']);
                                        if (strpos($jenis, 'Masuk') !== false) {
                                            echo '<span style="color: var(--accent-green);">' . $jenis . '</span>';
                                        } elseif (strpos($jenis, 'Keluar') !== false) {
                                            echo '<span style="color: var(--accent-red);">' . $jenis . '</span>';
                                        } else {
                                            echo $jenis;
                                        }
                                    ?>
                                </td>
                                <td><?= htmlspecialchars($row['idtransaksi']) ?></td>
                                <td class="stok-masuk">
                                    <?= intval($row['masuk']) > 0 ? '+' . number_format($row['masuk']) : '-' ?>
                                </td>
                                <td class="stok-keluar">
                                    <?= intval($row['keluar']) > 0 ? '-' . number_format($row['keluar']) : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php else: ?>
            <p style="text-align: center; opacity: 0.8; margin-top: 30px;">Belum ada data transaksi untuk kriteria ini.</p>
        <?php endif; ?>

    </div>
</body>

</html>