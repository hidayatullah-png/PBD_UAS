<?php
require_once "../../Koneksi.php";
require_once "PenerimaanRepository.php";

session_start();
$idpenerimaan = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$idpenerimaan) die("ID penerimaan tidak ditemukan.");

$koneksi = new Koneksi();
$conn = $koneksi->getConnection();
$repo = new PenerimaanRepository($conn);

// Ambil header penerimaan
$header = $repo->getHeader($idpenerimaan);
if (!$header) die("Data penerimaan tidak ditemukan.");

// Ambil detail penerimaan
$detail = $repo->getDetail($idpenerimaan);

// Jika belum ada detail, insert otomatis dari pengadaan
if (empty($detail) && !empty($header['idpengadaan'])) {
    $repo->insertDetailDariPengadaan($idpenerimaan, $header['idpengadaan']);
    $detail = $repo->getDetail($idpenerimaan);
}

// Proses edit jumlah barang (Draft saja)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_detail'])) {
    if (($header['status'] ?? '') !== 'D') {
        echo "<script>alert('Hanya penerimaan Draft yang bisa diedit jumlahnya.');</script>";
    } else {
        $iddetail = intval($_POST['iddetail']);
        $jumlah_baru = max(0, intval($_POST['jumlah_terima']));
        try {
            $repo->updateDetailJumlah($iddetail, $jumlah_baru);
        } catch (Exception $e) {
            echo "<script>alert('Gagal update detail: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
    header("Location: detail_penerimaan.php?id=" . $idpenerimaan);
    exit;
}

// Proses finalisasi
if (isset($_GET['final'])) {
    try {
        $repo->finalisasiPenerimaan($idpenerimaan);
    } catch (Exception $e) {
        echo "<script>alert('Gagal finalisasi: " . addslashes($e->getMessage()) . "');</script>";
    }
    header("Location: detail_penerimaan.php?id=" . $idpenerimaan);
    exit;
}

// Proses buat penerimaan tambahan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_tambahan'])) {
    try {
        $stmt = $conn->prepare("CALL buat_penerimaan_tambahan(?)");
        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();

        // Ambil hasil SELECT dari prosedur (ID penerimaan baru)
        $result = $stmt->get_result();
        if ($result && $row = $result->fetch_assoc()) {
            $newId = $row['id_penerimaan_baru'];
            $stmt->close();
            header("Location: detail_penerimaan.php?id=" . $newId);
            exit;
        } else {
            throw new Exception("ID penerimaan baru tidak dikembalikan dari prosedur.");
        }

    } catch (Exception $e) {
        echo "<script>alert('Gagal membuat penerimaan tambahan: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Detail Penerimaan #<?= htmlspecialchars($header['idpenerimaan']) ?></title>
<link rel="stylesheet" href="style.css">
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
        --accent-blue-hover: #2563eb;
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
        box-shadow: 0 6px 20px rgba(0,0,0,.6);
        border: 1px solid rgba(255,255,255,.1);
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
        box-shadow: 0 10px 40px rgba(0,0,0,.7);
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
        margin-top: 30px;
        margin-bottom: 15px;
        font-size: 1.5em;
    }
    
    /* Grid Info Styles */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
        background: var(--bg-dark);
        padding: 20px;
        border-radius: 10px;
        border: 1px solid var(--border-subtle);
    }
    .info-item {
        display: flex;
        flex-direction: column;
    }
    .info-item strong {
        color: var(--accent-primary);
        margin-bottom: 5px;
        font-size: 0.85em;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .info-item span {
        font-size: 1.1em;
        font-weight: 500;
    }

    /* Table Styles */
    table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 10px;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0,0,0,.3);
    }
    th, td {
        padding: 12px 15px;
        border-bottom: 1px solid var(--border-subtle);
        text-align: center;
        vertical-align: middle;
    }
    th {
        background: #2c2f35;
        color: var(--accent-primary);
        font-weight: 700;
        text-transform: uppercase;
        font-size: .9em;
    }
    tr:nth-child(even) { background: #41454c; }
    tr:nth-child(odd) { background: var(--bg-card); }
    tr:hover { background: #515967; transition: .2s; }

    /* Form Elements */
    input[type="number"] {
        background: var(--bg-dark);
        border: 1px solid var(--border-subtle);
        color: var(--text-light);
        padding: 6px 10px;
        border-radius: 6px;
        width: 80px;
        text-align: center;
    }
    input[type="number"]:focus {
        outline: none;
        border-color: var(--accent-primary);
    }

    /* Buttons */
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
        font-size: 0.9em;
        transition: background-color 0.3s;
    }
    .button-primary {
        background: var(--accent-primary);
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
    .button-blue {
        background: var(--accent-blue);
        color: white;
    }
    .button-blue:hover {
        background: var(--accent-blue-hover);
    }
    .button-gray {
        background: var(--border-subtle);
        color: var(--text-light);
    }
    .button-gray:hover {
        background: #6b7280;
    }

    .action-buttons {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid var(--border-subtle);
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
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
        <a href="Penerimaan.php" class="nav-link active">Penerimaan</a>
        <a href="../Penjualan/Penjualan.php" class="nav-link">Penjualan</a>
        <a href="../Stok/kartu_stok.php" class="nav-link">Stok</a>
    </div>
</nav>

<div class="container">
    <h2>Detail Penerimaan #<?= htmlspecialchars($header['idpenerimaan']) ?></h2>

    <div class="info-grid">
        <div class="info-item"><strong>Tanggal</strong><span><?= htmlspecialchars($header['created_at']) ?></span></div>
        <div class="info-item"><strong>Status</strong><span><?= htmlspecialchars($header['status_text'] ?? $header['status']) ?></span></div>
        <div class="info-item"><strong>ID Pengadaan</strong><span><?= htmlspecialchars($header['idpengadaan']) ?></span></div>
        <div class="info-item"><strong>User</strong><span><?= htmlspecialchars($header['nama_user'] ?? 'Unknown') ?></span></div>
    </div>

    <h3>Detail Barang</h3>
    <table>
        <thead>
        <tr>
            <th>Nama Barang</th>
            <th>Jumlah Terima</th>
            <th>Harga Satuan</th>
            <th>Subtotal</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($detail as $row): ?>
        <tr>
            <td style="text-align:left; padding-left:20px;"><?= htmlspecialchars($row['nama_barang']) ?></td>
            <td>
            <?php if (($header['status'] ?? '') === 'D'): ?>
                <form method="POST" style="display:flex; justify-content:center; align-items:center; gap:10px; margin:0;">
                    <input type="number" name="jumlah_terima" value="<?= intval($row['jumlah_terima'] ?? 0) ?>" min="0">
                    <input type="hidden" name="iddetail" value="<?= intval($row['iddetail_penerimaan']) ?>">
                    <button type="submit" name="edit_detail" class="button button-blue">Simpan</button>
                </form>
            <?php else: ?>
                <?= intval($row['jumlah_terima'] ?? 0) ?>
            <?php endif; ?>
            </td>
            <td>Rp <?= number_format($row['harga_satuan_terima'] ?? 0, 0, ",", ".") ?></td>
            <td>Rp <?= number_format($row['sub_total_terima'] ?? 0, 0, ",", ".") ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="action-buttons">
        <a href="Penerimaan.php?idpengadaan=<?= htmlspecialchars($header['idpengadaan']) ?>" class="button button-gray">Kembali</a>

        <?php if (($header['status'] ?? '') !== 'F'): ?>
            <a href="detail_penerimaan.php?id=<?= $idpenerimaan ?>&final=1" class="button button-red"
               onclick="return confirm('Apakah Anda yakin ingin memfinalisasi penerimaan ini? Stok akan bertambah dan tidak bisa diedit lagi.')">
               Finalisasi Penerimaan
            </a>
        <?php endif; ?>

        <?php if (($header['status'] ?? '') === 'C'): ?>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="buat_tambahan" value="1">
                <button type="submit" class="button button-primary"
                    onclick="return confirm('Buat penerimaan tambahan untuk barang yang tersisa?')">
                    Buat Penerimaan Tambahan
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
