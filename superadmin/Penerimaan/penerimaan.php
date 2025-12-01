<?php 
session_start();
require_once "../../Koneksi.php";
require_once "PenerimaanRepository.php";

$iduser_login = $_SESSION['iduser'] ?? 1; // Pastikan ada default ID User

$koneksi = new Koneksi();
$conn     = $koneksi->getConnection();
$repo     = new PenerimaanRepository($conn);

$idpengadaan = isset($_GET['idpengadaan']) ? intval($_GET['idpengadaan']) : null;
$penerimaanList = [];
$statusPengadaanSaatIni = '';
$statusPengadaanText = '';
$namaVendorSaatIni = '';
$message = ''; // Variabel untuk pesan sukses/gagal

// =============================
// 1. PROSES FINALISASI SEMUA (DIHAPUS)
// =============================
if (isset($_GET['final_all']) && $idpengadaan) {
    // Logika dihapus
    header("Location: penerimaan.php?idpengadaan=" . $idpengadaan);
    exit;
}

// =============================
// 2. PROSES BUAT PENERIMAAN BARU / TAMBAHAN
// =============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $idpengadaan_post = intval($_POST['idpengadaan']);
    
    // Pengecekan keamanan sederhana
    if ($idpengadaan_post <= 0 || $iduser_login <= 0) {
        $message = "Error: ID Pengadaan atau ID User tidak valid.";
    } else {

        if ($_POST['action'] === 'create_new') {
            // Logika untuk membuat DRAFT penerimaan pertama
            try {
                $insert = $conn->prepare("
                    INSERT INTO penerimaan (idpengadaan, iduser, status, created_at)
                    VALUES (?, ?, 'D', NOW())
                ");
                $insert->bind_param("ii", $idpengadaan_post, $iduser_login);
                $insert->execute();
                $newId = $conn->insert_id;
                $insert->close();
    
                $repo->insertDetailDariPengadaan($newId, $idpengadaan_post);
    
                header("Location: detail_penerimaan.php?id=" . $newId);
                exit;
    
            } catch (Exception $e) {
                $message = "Gagal membuat penerimaan: " . $e->getMessage();
            }
    
        } elseif ($_POST['action'] === 'create_lanjutan') {
            // Logika untuk membuat DRAFT penerimaan lanjutan (hanya sisa barang)
            try {
                // Menggunakan SP buatPenerimaanTambahan(ID Pengadaan, ID User)
                // Ini memperbaiki bug "ID Pengadaan tidak ditemukan untuk penerimaan lama"
                $newId = $repo->buatPenerimaanTambahan($idpengadaan_post, $iduser_login); 
                
                header("Location: detail_penerimaan.php?id=" . $newId);
                exit;
                
            } catch (Exception $e) {
                $message = "Gagal membuat penerimaan lanjutan: " . $e->getMessage();
            }
        }
    }
    // Jika ada error, harus reload halaman dengan parameter idpengadaan
    header("Location: Penerimaan.php?idpengadaan=" . $idpengadaan_post . (isset($message) ? "&msg=" . urlencode($message) : ""));
    exit;
}


// =============================
// 3. AMBIL LIST PENERIMAAN DAN STATUS PENGADAAN
// =============================
if ($idpengadaan) {
    // Ambil status pengadaan dan nama vendor terkait
    $stmtPengadaan = $conn->prepare("
        SELECT status, status_text, nama_vendor 
        FROM view_pengadaan 
        WHERE idpengadaan = ?
    ");
    $stmtPengadaan->bind_param("i", $idpengadaan);
    $stmtPengadaan->execute();
    $dataPengadaan = $stmtPengadaan->get_result()->fetch_assoc();
    $stmtPengadaan->close();

    if ($dataPengadaan) {
        $statusPengadaanSaatIni = $dataPengadaan['status'];
        $statusPengadaanText = $dataPengadaan['status_text'];
        $namaVendorSaatIni = $dataPengadaan['nama_vendor'];
    }

    // Ambil list dokumen penerimaan untuk pengadaan ini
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

// Ambil pesan dari URL (setelah redirect error)
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}


// =============================
// 4. AMBIL LIST PENGADAAN UNTUK DROPDOWN
// =============================
$pengadaan = $conn->query("
    SELECT 
        idpengadaan,
        timestamp AS tanggal,
        nama_vendor,
        status,
        status_text
    FROM view_pengadaan
    WHERE status = 'P'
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
            --accent-green: #10b981;
            /* Tambahkan agar bisa mewarnai status F */
            --accent-blue: #3b82f6;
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

        /* Tambahan Styling untuk Status dan Info Header agar UX lebih jelas */
        .status-badge {
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
            font-size: 0.9em;
        }

        .status-P {
            background: var(--accent-blue);
            color: white;
        }

        /* Proses */
        .status-D {
            background: #6b7280;
            color: white;
        }

        /* Draft */
        .status-F {
            background: var(--accent-green, #10b981);
            color: white;
        }

        /* Selesai */
        .info-pengadaan {
            background-color: #2c3543;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid var(--border-subtle);
            text-align: left;
        }

        .action-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            justify-content: flex-end;
            /* Posisikan tombol ke kanan */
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
        <h2>Daftar Penerimaan</h2>

        <form method="GET" style="margin-bottom:20px;">
            <label>Pilih Pengadaan</label>
            <select name="idpengadaan" required>
                <option value="">-- Pilih Pengadaan --</option>
                <?php
                $pengadaanList = [];
                if ($pengadaan->num_rows > 0) {
                    $pengadaan->data_seek(0);
                    while ($p = $pengadaan->fetch_assoc()) {
                        $pengadaanList[] = $p;
                    }
                }
                foreach ($pengadaanList as $p):
                    ?>
                    <option value="<?= $p['idpengadaan'] ?>" <?= $idpengadaan == $p['idpengadaan'] ? 'selected' : '' ?>>
                        [ID: <?= $p['idpengadaan'] ?>] - <?= $p['nama_vendor'] ?> (<?= $p['status_text'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button button-primary" style="border:none; cursor:pointer;">Lanjut</button>
        </form>

        <?php if ($message): ?>
            <p style="color:var(--accent-red); font-weight:bold;"><?= $message ?></p>
        <?php endif; ?>


        <?php if ($idpengadaan): ?>

            <div class="info-pengadaan">
                <p>Pengadaan ID: <b><?= $idpengadaan ?></b> | Vendor:
                    <b><?= htmlspecialchars($namaVendorSaatIni) ?></b>
                </p>
                <p>Status Pengadaan:
                    <span class="status-badge status-<?= $statusPengadaanSaatIni ?>"><?= $statusPengadaanText ?></span>
                </p>
            </div>

            <div class="action-group">
                <?php
                $canCreateNew = ($statusPengadaanSaatIni !== 'F');
                $hasExistingPenerimaan = !empty($penerimaanList);
                ?>

                <?php if ($hasExistingPenerimaan): ?>

                    <?php if ($canCreateNew): ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="create_lanjutan">
                            <input type="hidden" name="idpengadaan" value="<?= $idpengadaan ?>">
                            <button type="submit" class="button button-primary" style="border:none; cursor:pointer;">
                                + Tambah Penerimaan Lanjutan (Sisa PO)
                            </button>
                        </form>
                    <?php else: ?>
                        <p style="color:var(--accent-primary); font-weight:bold; align-self:center;">
                            Semua barang PO sudah terpenuhi (Pengadaan Selesai).
                        </p>
                    <?php endif; ?>

                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="create_new">
                        <input type="hidden" name="idpengadaan" value="<?= $idpengadaan ?>">
                        <input type="hidden" name="iduser" value="<?= $iduser_login ?>">
                        <button type="submit" class="button button-primary" style="border:none; cursor:pointer;">
                            + Buat Penerimaan Pertama (Draft)
                        </button>
                    </form>
                <?php endif; ?>
            </div>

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
                    <?php if ($penerimaanList): ?>
                        <?php foreach ($penerimaanList as $row): ?>
                            <tr>
                                <td><?= $row['idpenerimaan'] ?></td>
                                <td><?= $row['created_at'] ?></td>
                                <td><span
                                        class="status-badge status-<?= $row['status'] ?>"><?= $row['status_text'] ?></span>
                                </td>
                                <td><?= $row['idpengadaan'] ?></td>
                                <td><?= $row['user_name'] ?></td>
                                <td>
                                    <a href="detail_penerimaan.php?id=<?= $row['idpenerimaan'] ?>"
                                        class="button button-primary">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">Belum ada dokumen penerimaan untuk pengadaan ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php else: ?>
            <p>Silakan pilih dokumen pengadaan dari daftar di atas untuk melihat atau membuat dokumen penerimaan.</p>
        <?php endif; ?>

    </div>
</body>

</html>
