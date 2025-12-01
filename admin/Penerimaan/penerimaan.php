<?php 
session_start();
require_once "../../Koneksi.php";
require_once "PenerimaanRepository.php";

$iduser_login = $_SESSION['iduser'] ?? null;

$koneksi = new Koneksi();
$conn    = $koneksi->getConnection();
$repo    = new PenerimaanRepository($conn);

$idpengadaan = isset($_GET['idpengadaan']) ? intval($_GET['idpengadaan']) : null;
$penerimaanList = [];

// =============================
// 1. PROSES FINALISASI SEMUA
// =============================
if (isset($_GET['final_all']) && $idpengadaan) {
    try {
        $repo->finalisasiPengadaan($idpengadaan);
    } catch (Exception $e) {
        echo "<script>alert('Gagal finalisasi: " . addslashes($e->getMessage()) . "');</script>";
    }
    header("Location: Penerimaan.php?idpengadaan=" . $idpengadaan);
    exit;
}

// =============================
// 2. PROSES BUAT PENERIMAAN BARU
// =============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['idpengadaan'])) {
    $idpengadaan_post = intval($_POST['idpengadaan']);
    $iduser_post = intval($_POST['iduser']);

    $insert = $conn->prepare("
        INSERT INTO penerimaan (idpengadaan, iduser, status, created_at)
        VALUES (?, ?, 'D', NOW())
    ");
    $insert->bind_param("ii", $idpengadaan_post, $iduser_post);
    $insert->execute();
    $newId = $conn->insert_id;
    $insert->close();

    $repo->insertDetailDariPengadaan($newId, $idpengadaan_post);

    header("Location: detail_penerimaan.php?id=" . $newId);
    exit;
}

// =============================
// 3. AMBIL LIST PENERIMAAN
// =============================
if ($idpengadaan) {
    $stmt = $conn->prepare("
        SELECT v.*, u.username AS user_name
        FROM v_penerimaan v
        LEFT JOIN user u ON u.iduser = v.iduser
        WHERE v.idpengadaan = ?
        ORDER BY v.created_at DESC
    ");
    $stmt->bind_param("i", $idpengadaan);
    $stmt->execute();
    $penerimaanList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// =============================
// 4. AMBIL LIST PENGADAAN UNTUK DROPDOWN
// =============================
$pengadaan = $conn->query("
    SELECT 
        idpengadaan,
        timestamp AS tanggal,
        nama_vendor,
        status_text
    FROM view_pengadaan
    WHERE status IN ('P','C','F')
    ORDER BY tanggal DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar Penerimaan</title>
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
    table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 20px;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0,0,0,.3);
    }
    th, td {
        padding: 12px 15px;
        border-bottom: 1px solid var(--border-subtle);
        text-align: center;
    }
    th {
        background: #2c2f35;
        color: var(--accent-primary);
        font-weight: 700;
        text-transform: uppercase;
        font-size: .9em;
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
    select {
        padding: 10px;
        background: var(--bg-dark);
        border: 1px solid var(--border-subtle);
        border-radius: 8px;
        color: var(--text-light);
        margin-right: 10px;
    }
</style>
</head>
<body>
<nav class="navbar">
    <div class="nav-left">
        <a href="../admin.php" class="back-link">← Kembali</a>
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
    <h2>Daftar Penerimaan</h2>

    <form method="GET" style="margin-bottom:20px;">
        <label>Pilih Pengadaan</label>
        <select name="idpengadaan" required>
            <option value="">-- Pilih Pengadaan --</option>
            <?php while ($p = $pengadaan->fetch_assoc()): ?>
                <option value="<?= $p['idpengadaan'] ?>" <?= $idpengadaan==$p['idpengadaan']?'selected':'' ?>>
                    <?= $p['idpengadaan'] ?> - <?= $p['nama_vendor'] ?> (<?= $p['status_text'] ?>)
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="button button-primary" style="border:none; cursor:pointer;">Lanjut</button>
    </form>

    <?php if ($idpengadaan && $penerimaanList): ?>

        <?php 
        $adaBelumFinal = false;
        foreach ($penerimaanList as $row) {
            if (($row['status'] ?? '') !== 'F') {
                $adaBelumFinal = true;
                break;
            }
        }
        ?>

        <?php if ($adaBelumFinal): ?>
            <form method="GET" style="margin-bottom:15px;" 
                  onsubmit="return confirm('Yakin ingin memfinalisasi semua penerimaan ini? Stok akan bertambah dan tidak bisa diedit lagi.')">
                <input type="hidden" name="idpengadaan" value="<?= $idpengadaan ?>">
                <input type="hidden" name="final_all" value="1">
                <button type="submit" class="button button-red" style="border:none; cursor:pointer;">Finalisasi Semua Penerimaan</button>
            </form>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>ID Pengadaan</th>
                    <th>User</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($penerimaanList as $row): ?>
                <tr>
                    <td><?= $row['idpenerimaan'] ?></td>
                    <td><?= $row['created_at'] ?></td>
                    <td><?= $row['status_text'] ?></td>
                    <td><?= $row['idpengadaan'] ?></td>
                    <td><?= $row['user_name'] ?></td>
                    <td>
                        <a href="detail_penerimaan.php?id=<?= $row['idpenerimaan'] ?>" class="button button-primary">Detail</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($idpengadaan): ?>
        <p>Belum ada penerimaan untuk pengadaan ini.</p>
        <form method="POST">
            <input type="hidden" name="idpengadaan" value="<?= $idpengadaan ?>">
            <input type="hidden" name="iduser" value="<?= $iduser_login ?>">
            <button type="submit" class="button button-primary" style="border:none; cursor:pointer;">Buat Penerimaan Baru</button>
        </form>
    <?php endif; ?>

</div>
</body>
</html>