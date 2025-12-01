<?php
session_start();

// Cek Login
if (!isset($_SESSION['iduser'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../../login.php';</script>";
    exit;
}

require_once 'PenjualanRepository.php';

// Validasi ID
if (!isset($_GET['id'])) {
    header("Location: index_penjualan.php"); // Redirect jika tidak ada ID
    exit;
}

$idPenjualan = $_GET['id'];
$repo = new PenjualanRepository();

// Ambil Data Detail Item
$detailItems = $repo->getDetailPenjualan($idPenjualan);

// Ambil Data Header (Info Transaksi) - Opsional, biar detail header-nya lengkap
// Kita bisa ambil dari list semua penjualan dan filter 1 (cara cepat)
$allPenjualan = $repo->getAllPenjualan();
$headerInfo = null;
foreach($allPenjualan as $p) {
    if ($p['idpenjualan'] == $idPenjualan) {
        $headerInfo = $p;
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan #<?= $idPenjualan ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #1f2937; --bg-card: #374151; --text-light: #f3f4f6; --border-subtle: #4b5563;
            --accent-primary: #FBBF24; --accent-primary-hover: #F59E0B; --accent-blue: #3b82f6; --bg-navbar: #111827;
        }
        body { font-family: 'Inter', sans-serif; background: var(--bg-dark); color: var(--text-light); padding: 20px; display: flex; flex-direction: column; align-items: center; }
        
        /* Navbar */
        .navbar { width: 100%; max-width: 1200px; background-color: var(--bg-navbar); padding: 15px 30px; border-radius: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; border: 1px solid rgba(255, 255, 255, 0.1); }
        .nav-left { display: flex; align-items: center; gap: 20px; }
        .nav-brand { font-size: 1.5em; font-weight: 700; letter-spacing: 1px; }
        .back-link { color: var(--text-light); text-decoration: none; font-size: 0.9em; opacity: 0.8; transition: 0.3s; }
        .back-link:hover { opacity: 1; text-decoration: underline; }
        
        .container { width: 100%; max-width: 1200px; background-color: var(--bg-card); border-radius: 12px; padding: 30px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.7); }
        h2 { color: var(--accent-primary); border-bottom: 3px solid var(--accent-primary); padding-bottom: 10px; margin-bottom: 25px; }
        
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; padding: 20px; background-color: #2c3543; border-radius: 8px; }
        .info-item label { display: block; font-size: 0.85em; color: #9ca3af; margin-bottom: 5px; }
        .info-item span { font-size: 1.1em; font-weight: 600; }

        /* Table */
        .table-wrapper { overflow-x: auto; width: 100%; border-radius: 10px; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        th { background-color: #2c2f35; color: var(--accent-primary); padding: 15px; text-align: left; }
        td { padding: 12px 15px; border-bottom: 1px solid var(--border-subtle); }
        tr:nth-child(even) { background-color: #41454c; }
        
        .total-row td { font-weight: bold; font-size: 1.1em; color: var(--accent-primary); border-top: 2px solid var(--accent-primary); }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="nav-left">
            <a href="Penjualan.php" class="back-link">← Kembali ke Daftar</a> 
            <div class="nav-brand">Lilyna Corp.</div>
        </div>
    </nav>

    <div class="container">
        <h2>📄 Detail Transaksi #<?= $idPenjualan ?></h2>

        <?php if ($headerInfo): ?>
        <div class="info-grid">
            <div class="info-item">
                <label>Tanggal Transaksi</label>
                <span><?= date('d F Y, H:i', strtotime($headerInfo['created_at'])) ?></span>
            </div>
            <div class="info-item">
                <label>Kasir</label>
                <span><?= htmlspecialchars($headerInfo['nama_kasir']) ?></span>
            </div>
            <div class="info-item">
                <label>Margin</label>
                <span><?= $headerInfo['margin_persen'] ?>%</span>
            </div>
            <div class="info-item">
                <label>Total Nilai</label>
                <span style="color: var(--accent-primary);">Rp <?= number_format($headerInfo['total_nilai'], 0, ',', '.') ?></span>
            </div>
        </div>
        <?php endif; ?>

        <h3 style="margin-bottom: 15px;">📦 Barang Terjual</h3>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Harga Satuan (Inc. Margin)</th>
                        <th>Jumlah</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1; 
                    $grandTotalItem = 0;
                    foreach ($detailItems as $item): 
                        $grandTotalItem += $item['subtotal'];
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                        <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
                        <td><?= $item['jumlah'] ?></td>
                        <td style="text-align:right;">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr class="total-row">
                        <td colspan="4" style="text-align:right;">Subtotal Barang:</td>
                        <td style="text-align:right;">Rp <?= number_format($grandTotalItem, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align:right; font-weight:bold;">PPN (10%):</td>
                        <td style="text-align:right;">Rp <?= number_format($grandTotalItem * 0.10, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align:right; font-weight:bold; color:var(--accent-primary);">TOTAL BAYAR:</td>
                        <td style="text-align:right; font-weight:bold; color:var(--accent-primary);">Rp <?= number_format($grandTotalItem * 1.10, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>