<?php
require_once "../../koneksi.php";
require_once "CRUD_Barang.php";

// buat koneksi
$db = new Koneksi();
$conn = $db->getConnection();
$barang = new Barang($conn);

// Array referensi jenis
$jenisBarang = [
    'T' => 'Fresh',
    'B' => 'Artificial',
    'P' => 'Pot',
    'A' => 'Accessories'
];

function getJenisName($kode)
{
    switch ($kode) {
        case 'T':
            return 'Fresh';
        case 'B':
            return 'Artificial';
        case 'P':
            return 'Pot';
        case 'A':
            return 'Accessories';
        default:
            return 'Tidak Diketahui';
    }
}

function getSatuanList($conn): array
{
    $defaultSatuan = [
        ['idsatuan' => 1, 'nama_satuan' => 'pcs'],
        ['idsatuan' => 2, 'nama_satuan' => 'ikat'],
    ];
    try {
        $sql = "SELECT idsatuan, nama_satuan FROM satuan WHERE status = 1 ORDER BY nama_satuan ASC";
        $result = $conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : $defaultSatuan;
    } catch (\Throwable $th) {
        return $defaultSatuan;
    }
}

// --- LOGIC CRUD ---

if (isset($_POST['create'])) {
    $stmt = $conn->prepare("CALL createBarang(?, ?, ?, ?, ?)");

    // 1. Simpan ke variabel dulu
    $nama_barang = trim($_POST['nama_barang']);

    // 2. Masukkan variabelnya ke bind_param
    $stmt->bind_param(
        "issii",
        $_POST['idsatuan'],
        $_POST['jenis'],
        $nama_barang, // <-- Pakai variabel ini
        $_POST['status'],
        $_POST['harga']
    );
    $stmt->execute();
    $stmt->close();
    header("Location: Barang.php?msg=" . urlencode("Barang baru berhasil ditambahkan."));
    exit();
}

if (isset($_POST['update_final'])) {
    $stmt = $conn->prepare("CALL updateBarang(?, ?, ?, ?, ?, ?)");

    // 1. Simpan ke variabel dulu (SOLUSI ERROR)
    $nama_barang = trim($_POST['nama_barang']);

    // 2. Masukkan variabelnya ke bind_param
    $stmt->bind_param(
        "iissii",
        $_POST['idbarang'],
        $_POST['idsatuan'],
        $_POST['jenis'],
        $nama_barang, // <-- Ganti trim(...) dengan variabel $nama_barang
        $_POST['status'],
        $_POST['harga']
    );
    $stmt->execute();
    $stmt->close();
    header("Location: Barang.php?msg=" . urlencode("Data Barang berhasil diperbarui."));
    exit();
}

if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("CALL deleteBarang(?)");
    $stmt->bind_param("i", $_GET['delete']);
    $stmt->execute();
    $stmt->close();
    header("Location: Barang.php?msg=" . urlencode("Barang berhasil dihapus."));
    exit();
}

// --- LOGIC READ DATA & FILTER BARU ---

// Cek apakah user minta filter SEMUA (kebalikan dari permintaan sebelumnya)
$isFilterSemua = isset($_GET['filter']) && $_GET['filter'] === 'semua';

$dataBarang = [];
try {
    if ($isFilterSemua) {
        // Jika filter "semua" diminta: Ambil semua, aktif muncul duluan
        $sql = "SELECT * FROM view_barang ORDER BY status DESC, idbarang ASC";
    } else {
        // Default: Hanya tampilkan yang Aktif (status = 1)
        $sql = "SELECT * FROM view_barang WHERE status = 1 ORDER BY idbarang ASC";
    }

    $result = $conn->query($sql);
    $dataBarang = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (\Throwable $th) {
    $dataBarang = [];
}

$satuanList = getSatuanList($conn);
$message = isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data Barang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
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
            --accent-green: #10b981;
            /* Warna Hijau untuk tombol Aktif */
            --accent-green-hover: #059669;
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

        .message-box {
            padding: 15px;
            background-color: #1d4ed8;
            color: white;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        /* Table Styles */
        .table-wrapper {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            margin-top: 10px;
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

        /* Buttons */
        button,
        .button {
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            color: #1f2937;
            text-align: center;
            white-space: nowrap;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
            display: inline-block;
            font-size: 0.9em;
        }

        button:hover,
        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.4);
        }

        .button-lg {
            padding: 12px 25px;
            font-size: 1em;
            margin-top: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
        }

        .action-buttons>* {
            padding: 6px 10px;
            font-size: 0.75em;
            margin-top: 0;
        }

        .edit-btn {
            background-color: var(--accent-blue);
            color: white;
        }

        .edit-btn:hover {
            background-color: var(--accent-blue-hover);
        }

        .delete-btn {
            background-color: var(--accent-red);
            color: white;
        }

        .delete-btn:hover {
            background-color: var(--accent-red-hover);
        }

        #toggle-add-form-btn,
        button[name="create"] {
            background-color: var(--accent-primary);
        }

        button[name="update_final"] {
            background-color: var(--accent-blue);
            color: white;
        }

        /* Filter Button Style */
        .filter-btn-active {
            background-color: var(--accent-green);
            color: white;
        }

        .filter-btn-active:hover {
            background-color: var(--accent-green-hover);
        }

        .filter-btn-reset {
            background-color: #4b5563;
            color: white;
        }

        /* Abu-abu */
        .filter-btn-reset:hover {
            background-color: #374151;
        }

        /* Forms */
        .hidden-form {
            display: none;
            background-color: #2c3543;
            padding: 20px;
            border-radius: 8px;
            margin-top: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            border: 1px solid var(--border-subtle);
            flex-direction: column;
            gap: 15px;
        }

        .form-title {
            margin: 0 0 15px 0;
            color: var(--accent-primary);
            font-size: 1.2em;
            border-bottom: 1px solid var(--border-subtle);
            padding-bottom: 10px;
        }

        .form-input-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .form-input-group>* {
            flex-grow: 1;
            min-width: 150px;
        }

        input,
        select {
            padding: 10px;
            background-color: var(--bg-dark);
            border: 1px solid var(--border-subtle);
            border-radius: 6px;
            color: var(--text-light);
            font-size: 0.9em;
            width: 100%;
            box-sizing: border-box;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: var(--accent-primary);
        }

        /* Utility untuk header tabel dan tombol */
        .header-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
        }

        @media (max-width: 600px) {

            th:nth-child(4),
            td:nth-child(4),
            th:nth-child(5),
            td:nth-child(5) {
                display: none;
            }

            /* Hide columns on mobile */
            .navbar {
                flex-direction: column;
                gap: 10px;
                padding: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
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
            <a href="Barang.php" class="nav-link active">Barang</a>
            <a href="../Vendor/Vendor.php" class="nav-link">Vendor</a>
            <a href="../Satuan/satuan.php" class="nav-link">Satuan</a>
            <a href="../Role/manajemen_role.php" class="nav-link">Role</a>
            <a href="../User/manajemen_user.php" class="nav-link">User</a>
        </div>
    </nav>

    <div class="container">
        <h2>Daftar Barang</h2>

        <?php if (!empty($message)): ?>
            <div class="message-box"><?= $message ?></div>
        <?php endif; ?>

        <div class="header-actions">
            <?php if ($isFilterSemua): ?>
                <a href="Barang.php" class="button filter-btn-reset">
                    ↺ Tampilkan Aktif
                </a>
            <?php else: ?>
                <a href="Barang.php?filter=semua" class="button filter-btn-active">
                    ✓ Tampilkan Semua
                </a>
            <?php endif; ?>
        </div>

        <div class="table-wrapper">
            <table id="item-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th>Jenis</th>
                        <th>Nama Barang</th>
                        <th>Nama Satuan</th>
                        <th>Status</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($dataBarang)): ?>
                        <?php $no = 1;
                        foreach ($dataBarang as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars(getJenisName($row['jenis'])) ?></td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td><?= htmlspecialchars($row['nama_satuan']) ?></td>
                                <td>
                                    <?php if ($row['status'] == 1): ?>
                                        <span style="color: var(--accent-green); font-weight:bold;">Aktif</span>
                                    <?php else: ?>
                                        <span style="color: var(--accent-red); opacity: 0.8;">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= number_format($row['harga'], 0, ',', '.') ?></td>
                                <td><?= $row['stok_terakhir'] ?></td>
                                <td class="action-buttons">
                                    <button type="button" class="button edit-btn" onclick="showEditForm(
                                        '<?= $row['idbarang'] ?>',
                                        '<?= $row['idsatuan'] ?>',
                                        '<?= htmlspecialchars($row['jenis']) ?>',
                                        '<?= htmlspecialchars($row['nama_barang']) ?>',
                                        <?= $row['status'] ?>, 
                                        '<?= $row['harga'] ?>'
                                    )">Edit</button>

                                    <a href="Barang.php?delete=<?= $row['idbarang'] ?>" class="button delete-btn"
                                        onclick="return confirm('Hapus barang ID <?= $row['idbarang'] ?>?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center; padding:15px; opacity:0.8;">
                                Belum ada data barang.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <button id="toggle-add-form-btn" class="button button-lg">Tambah Barang Baru</button>
        </div>

        <form id="add-item-form" class="hidden-form" method="post">
            <h3 class="form-title">Form Tambah Barang</h3>
            <div class="form-input-group">
                <select name="jenis" required>
                    <option value="">-- Pilih Jenis --</option>
                    <?php foreach ($jenisBarang as $code => $name): ?>
                        <option value="<?= $code ?>"><?= htmlspecialchars($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="nama_barang" required placeholder="Nama Barang">
                <select name="idsatuan" required>
                    <option value="">-- Pilih Satuan --</option>
                    <?php foreach ($satuanList as $satuan): ?>
                        <option value="<?= $satuan['idsatuan'] ?>"><?= htmlspecialchars($satuan['nama_satuan']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" required>
                    <option value="1">Status: Aktif</option>
                    <option value="0">Status: Nonaktif</option>
                </select>
                <input type="number" name="harga" required placeholder="Harga">
            </div>
            <button type="submit" name="create">Simpan Barang</button>
        </form>

        <form id="edit-item-form" class="hidden-form" method="POST">
            <h3 class="form-title">Edit Barang <span id="edit-id-display"></span></h3>
            <input type="hidden" name="idbarang" id="edit-idbarang">

            <div class="form-input-group">
                <select name="idsatuan" id="edit-idsatuan" required>
                    <option value="">Pilih Satuan</option>
                    <?php foreach ($satuanList as $satuan): ?>
                        <option value="<?= $satuan['idsatuan'] ?>"><?= htmlspecialchars($satuan['nama_satuan']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="jenis" id="edit-jenis" required>
                    <?php foreach ($jenisBarang as $code => $name): ?>
                        <option value="<?= $code ?>"><?= htmlspecialchars($name) ?></option>
                    <?php endforeach; ?>
                </select>

                <input type="text" name="nama_barang" id="edit-nama-barang" placeholder="Nama Barang" required>
                <input type="number" name="harga" id="edit-harga" placeholder="Harga" required>

                <select name="status" id="edit-status" required>
                    <option value="1">Status: Aktif</option>
                    <option value="0">Status: Nonaktif</option>
                </select>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" name="update_final">Update Barang</button>
                <button type="button" onclick="cancelEdit()" class="button"
                    style="background-color: #6b7280; color: white;">Batal</button>
            </div>
        </form>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleAddBtn = document.getElementById('toggle-add-form-btn');
            const addForm = document.getElementById('add-item-form');
            const editForm = document.getElementById('edit-item-form');

            toggleAddBtn.addEventListener('click', function () {
                const isVisible = addForm.style.display === 'flex';
                if (!isVisible) {
                    editForm.style.display = 'none';
                    toggleAddBtn.textContent = 'Batal';
                } else {
                    toggleAddBtn.textContent = 'Tambah Barang Baru';
                }
                addForm.style.display = isVisible ? 'none' : 'flex';
                if (addForm.style.display === 'flex') {
                    window.scrollTo({ top: addForm.offsetTop - 70, behavior: 'smooth' });
                }
            });
        });

        function cancelEdit() {
            document.getElementById('edit-item-form').style.display = 'none';
            document.getElementById('toggle-add-form-btn').textContent = 'Tambah Barang Baru';
        }

        function showEditForm(id, idsatuan, jenis, nama_barang, status_val, harga) {
            const addForm = document.getElementById('add-item-form');
            const editForm = document.getElementById('edit-item-form');
            const toggleAddBtn = document.getElementById('toggle-add-form-btn');

            addForm.style.display = 'none';
            toggleAddBtn.textContent = 'Tambah Barang Baru';
            editForm.style.display = 'flex';

            document.getElementById('edit-idbarang').value = id;
            document.getElementById('edit-idsatuan').value = idsatuan;
            document.getElementById('edit-jenis').value = jenis;
            document.getElementById('edit-nama-barang').value = nama_barang;
            document.getElementById('edit-harga').value = harga;
            document.getElementById('edit-status').value = status_val;

            document.getElementById('edit-id-display').textContent = `(ID: ${id})`;
            window.scrollTo({ top: editForm.offsetTop - 70, behavior: 'smooth' });
        }
    </script>
</body>

</html>