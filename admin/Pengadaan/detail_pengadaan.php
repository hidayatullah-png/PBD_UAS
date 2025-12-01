<?php
session_start();
require_once __DIR__ . '/../../koneksi.php';
require_once __DIR__ . '/PengadaanRepository.php';

$db = new Koneksi();
$conn = $db->getConnection();
$repo = new PengadaanRepository($conn);

// ✅ Pastikan user sudah login
if (!isset($_SESSION['iduser'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../../login.php';</script>";
    exit;
}

$idpengadaan = $_GET['id'] ?? 0;
$username = $_SESSION['username'] ?? 'User'; 

// (LOGIKA HAPUS DIHAPUS KARENA TOMBOLNYA HILANG)

// ambil detail pengadaan & data barangnya
$detailList = $repo->getDetailByPengadaanId($idpengadaan);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengadaan #<?= htmlspecialchars($idpengadaan) ?></title>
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
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 20;
        }

        .nav-left { display: flex; align-items: center; gap: 20px; }
        .nav-brand { font-size: 1.5em; font-weight: 700; letter-spacing: 1px; }
        .back-link { color: var(--text-light); text-decoration: none; font-size: 0.9em; opacity: 0.8; transition: 0.3s; }
        .back-link:hover { opacity: 1; text-decoration: underline; }
        .nav-links { display: flex; gap: 15px; }
        .nav-link { color: var(--text-light); text-decoration: none; padding: 10px 15px; border-radius: 8px; font-size: 0.9em; font-weight: 500; transition: 0.3s; }
        .nav-link:hover { background-color: var(--border-subtle); }
        .nav-link.active { background-color: var(--accent-primary); color: var(--bg-navbar); font-weight: 700; }

        .container {
            width: 100%;
            max-width: 1200px;
            background-color: var(--bg-card);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.7);
            box-sizing: border-box;
        }

        h2 {
            font-size: 2em;
            color: var(--accent-primary);
            border-bottom: 3px solid var(--accent-primary);
            padding-bottom: 10px;
            margin: 0 0 25px 0;
            font-weight: 700;
        }

        .back-link-top {
            color: var(--accent-primary);
            text-decoration: none;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 20px;
            font-size: 0.9em;
        }
        .back-link-top:hover { text-decoration: underline; color: var(--accent-primary-hover); }

        .message-box { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3); }
        .message-box.error { background-color: var(--accent-red); color: white; }

        .table-wrapper { overflow-x: auto; width: 100%; border-radius: 10px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3); margin-top: 20px; }
        
        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border-subtle); white-space: nowrap; }
        
        th {
            background-color: #2c2f35;
            color: var(--accent-primary);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9em;
            border-bottom: 2px solid var(--accent-primary);
        }

        tr:nth-child(even) { background-color: #41454c; }
        tr:nth-child(odd) { background-color: var(--bg-card); }
        tr:hover { background-color: #515967; transition: 0.2s; }
        
        @media (max-width: 768px) {
            .navbar { flex-direction: column; padding: 15px; gap: 15px; }
            .nav-links { flex-wrap: wrap; justify-content: center; }
            .container { padding: 20px; }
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
            <a href="pengadaan.php" class="nav-link">Pengadaan</a>
            <a href="detail_pengadaan.php" class="nav-link active">Detail Pengadaan</a>
            <a href="../Penerimaan/detail_penerimaan.php" class="nav-link">Detail Penerimaan</a>
            <a href="../Penjualan/detail_penjualan.php" class="nav-link">Detail Penjualan</a>
            <a href="../Stok/kartu_stok.php" class="nav-link">Stok</a>
        </div>
    </nav>

    <div class="container">
        <a href="pengadaan.php" class="back-link-top">&laquo; Kembali ke Daftar Pengadaan</a>
        
        <h2>🧾 Detail Pengadaan #<?= htmlspecialchars($idpengadaan) ?></h2>
        
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                        </tr>
                </thead>
                <tbody>
                    <?php if (empty($detailList)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center;">Belum ada detail barang</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($detailList as $index => $d): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($d['nama_barang']) ?></td>
                                <td><?= $d['jumlah'] ?></td>
                                <td>Rp<?= number_format($d['harga_satuan'], 0, ',', '.') ?></td>
                                <td>Rp<?= number_format($d['sub_total'], 0, ',', '.') ?></td>
                                </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>