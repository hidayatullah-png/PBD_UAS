<?php
require_once "../../koneksi.php";
require_once "VendorRepository.php";

$db = new Koneksi();
$conn = $db->getConnection();
$repo = new VendorRepository($conn);

// ---- LOGIC FILTER BARU ----
// Cek apakah user meminta filter SEMUA data (kebalikan dari default)
$isFilterSemua = isset($_GET['filter']) && $_GET['filter'] === 'semua';

if ($isFilterSemua) {

    $vendors = $repo->getAllVendors();
    
} else {
    $vendors = $repo->getActiveVendors();
}


?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data Vendor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* --- STYLE TEMPLATE DARK MODE --- */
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

        /* Navbar */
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

        .nav-left { display: flex; align-items: center; gap: 20px; }
        .nav-brand { font-size: 1.5em; font-weight: 700; letter-spacing: 1px; }
        .back-link { color: var(--text-light); text-decoration: none; font-size: 0.9em; opacity: 0.8; transition: 0.3s; }
        .back-link:hover { opacity: 1; text-decoration: underline; }
        
        .nav-links { display: flex; gap: 15px; }
        .nav-link { color: var(--text-light); text-decoration: none; padding: 10px 15px; border-radius: 8px; font-size: 0.9em; font-weight: 500; transition: 0.3s; }
        .nav-link:hover { background-color: var(--border-subtle); }
        .nav-link.active { background-color: var(--accent-primary); color: var(--bg-navbar); font-weight: 700; }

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

        .message-box {
            padding: 15px;
            background-color: #1d4ed8;
            color: white;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .header-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
        }

        /* Table */
        .table-wrapper { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3); margin-top: 10px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border-subtle); white-space: nowrap; }
        th { background-color: #2c2f35; color: var(--accent-primary); font-weight: 700; text-transform: uppercase; font-size: 0.9em; border-bottom: 2px solid var(--accent-primary); }
        tr:nth-child(even) { background-color: #41454c; }
        tr:nth-child(odd) { background-color: var(--bg-card); }
        tr:hover { background-color: #515967; transition: 0.2s; }

        /* Buttons */
        button, .button {
            padding: 10px 15px; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;
            transition: 0.2s; text-decoration: none; color: #1f2937; text-align: center;
            white-space: nowrap; box-shadow: 0 3px 6px rgba(0, 0, 0, 0.3); display: inline-block; font-size: 0.9em;
        }
        button:hover, .button:hover { transform: translateY(-2px); box-shadow: 0 5px 10px rgba(0, 0, 0, 0.4); }
        .button-lg { padding: 12px 25px; font-size: 1em; margin-top: 20px; }
        
        .action-buttons { display: flex; gap: 6px; }
        .action-buttons > * { padding: 6px 10px; font-size: 0.75em; margin-top: 0; }

        .edit-btn { background-color: var(--accent-blue); color: white; }
        .edit-btn:hover { background-color: var(--accent-blue-hover); }
        .delete-btn { background-color: var(--accent-red); color: white; }
        .delete-btn:hover { background-color: var(--accent-red-hover); }
        .btn-add, #toggle-add-form-btn { background-color: var(--accent-primary); }
        .btn-update { background-color: var(--accent-blue); color: white; }

        /* Filter Buttons */
        .filter-btn-active { background-color: var(--accent-green); color: white; }
        .filter-btn-active:hover { background-color: var(--accent-green-hover); }
        .filter-btn-reset { background-color: #4b5563; color: white; }
        .filter-btn-reset:hover { background-color: #374151; }

        /* Forms */
        .hidden-form { display: none; background-color: #2c3543; padding: 20px; border-radius: 8px; margin-top: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); border: 1px solid var(--border-subtle); flex-direction: column; gap: 15px; }
        .form-title { margin: 0 0 15px 0; color: var(--accent-primary); font-size: 1.2em; border-bottom: 1px solid var(--border-subtle); padding-bottom: 10px; }
        .form-input-group { display: flex; gap: 10px; flex-wrap: wrap; }
        .form-input-group > * { flex-grow: 1; min-width: 150px; }
        input, select { padding: 10px; background-color: var(--bg-dark); border: 1px solid var(--border-subtle); border-radius: 6px; color: var(--text-light); font-size: 0.9em; width: 100%; box-sizing: border-box; }
        input:focus, select:focus { outline: none; border-color: var(--accent-primary); }

        @media (max-width: 600px) {
            .navbar { flex-direction: column; gap: 10px; padding: 15px; }
            .nav-links { flex-wrap: wrap; justify-content: center; }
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
            <a href="../barang/barang.php" class="nav-link">Barang</a>
            <a href="vendor.php" class="nav-link active">Vendor</a>
            <a href="../Satuan/satuan.php" class="nav-link">Satuan</a>
            <a href="../Role/manajemen_role.php" class="nav-link">Role</a>
            <a href="../User/manajemen_user.php" class="nav-link">User</a>
        </div>
    </nav>

    <div class="container">
        <h2>Daftar Vendor</h2>

        <p style="text-align: right; margin-bottom: 10px; font-size: 0.8em; opacity: 0.7;">
            Logged in as: <b>Super Admin</b>
        </p>

        <!-- TOMBOL FILTER -->
        <div class="header-actions">
            <?php if ($isFilterSemua): ?>
                <a href="Vendor.php" class="button filter-btn-reset">↺ Tampilkan Aktif</a>
            <?php else: ?>
                <a href="Vendor.php?filter=semua" class="button filter-btn-active">✓ Tampilkan Semua</a>
            <?php endif; ?>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Vendor</th>
                        <th>Badan Hukum</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vendors)): ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding:20px; opacity:0.7;">Tidak ada data vendor.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($vendors as $v): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($v['nama_vendor']) ?></td>
                                <td>
                                    <?php if ($v['badan_hukum_raw'] == '1'): ?>
                                        <span style="color: #60a5fa;"><?= htmlspecialchars($v['badan_hukum']) ?></span>
                                    <?php else: ?>
                                        <span><?= htmlspecialchars($v['badan_hukum']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($v['status_raw'] == 'A'): ?>
                                        <span style="color: var(--accent-green); font-weight:bold;"><?= htmlspecialchars($v['status_text']) ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--accent-red); opacity: 0.8;"><?= htmlspecialchars($v['status_text']) ?></span>
                                    <?php endif; ?>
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