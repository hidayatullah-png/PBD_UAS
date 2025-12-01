<?php
require_once "../../koneksi.php";

class DataUser
{
    private mysqli $conn;

    public function __construct()
    {
        $dbconn = new Koneksi();
        $this->conn = $dbconn->getConnection();
    }

    public function getAllUsers(): array
    {
        // Mengambil semua data user, diurutkan DESC (terbaru di atas)
        $sql = "SELECT iduser, username, idrole, role FROM view_user ORDER BY iduser DESC";
        $result = $this->conn->query($sql);
        $users = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
        }
        return $users;
    }

    public function deleteUser(int $id): bool
    {
        $sql = "DELETE FROM user WHERE iduser = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            return $stmt->affected_rows > 0;
        } else {
            error_log("Execute failed: " . $stmt->error);
            return false;
        }
    }
}

$dataUser = new DataUser();

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($dataUser->deleteUser($id)) {
        header("Location: manajemen_user.php?msg=User berhasil dihapus.");
    } else {
        header("Location: manajemen_user.php?msg=Gagal menghapus user atau user tidak ditemukan.");
    }
    exit();
}

$users = $dataUser->getAllUsers();
$message = isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar User</title>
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
            --accent-red-hover: #dc2626;
            --accent-blue: #3b82f6;
            --accent-blue-hover: #2563eb;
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

        /* Navbar Styling (disederhanakan) */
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
            font-size: 0.9em;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .back-link:hover {
            opacity: 1;
            text-decoration: underline;
        }

        /* Flat Navigation Links */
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
            font-size: 0.9em;
            transition: background-color 0.3s, color 0.3s;
            font-weight: 500;
        }

        .nav-link:hover {
            background-color: var(--border-subtle);
        }

        .nav-link.active {
            background-color: var(--accent-primary);
            color: var(--bg-navbar);
            font-weight: 700;
        }

        /* Main Container */
        .container {
            width: 100%;
            max-width: 1000px;
            background-color: var(--bg-card);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.7);
        }

        /* Titles and Headings */
        h2 {
            font-size: 2em;
            color: var(--accent-primary);
            border-bottom: 3px solid var(--accent-primary);
            padding-bottom: 10px;
            margin-top: 0;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .button-right-align {
            width: 100%;
            text-align: right;
            margin-bottom: 25px;
        }

        /* Notifikasi */
        .notification {
            padding: 15px;
            background-color: #1d4ed8;
            color: white;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        /* Form Styling */
        .form-section {
            background-color: #2c3543;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .form-group-grid {
            display: grid;
            /* Grid diubah menjadi 2 kolom untuk layout yang lebih rapi */
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--text-light);
        }

        .form-group {
            margin-bottom: 15px;
        }

        input[type=text],
        input[type=password],
        select {
            padding: 10px;
            background-color: var(--bg-dark);
            border: 1px solid var(--border-subtle);
            border-radius: 6px;
            color: var(--text-light);
            font-size: 0.9em;
            box-sizing: border-box;
            width: 100%;
        }

        /* Table Styling */
        .table-wrapper {
            overflow-x: auto;
        }

        table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        th,
        td {
            padding: 12px 15px;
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
            text-align: center;
        }

        td {
            text-align: center;
            font-size: 0.95em;
        }

        td:nth-child(2) {

            text-align: left;
        }

        tr:nth-child(even) {
            background-color: #41454c;
        }

        tr:nth-child(odd) {
            background-color: var(--bg-card);
        }

        tr:hover {
            background-color: #515967;
            transition: background-color 0.2s ease;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            justify-content: center;
        }

        .btn {
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 0.9em;
            text-decoration: none;
            font-weight: 500;
            display: inline-block;
            transition background: 0.2s, transform 0.1s;
            color: white;
            border: none;
        }

        .btn-edit {
            background: var(--accent-blue);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .btn-edit:hover {
            background: var(--accent-blue-hover);
            transform: translateY(-1px);
        }

        .btn-delete {
            background: var(--accent-red);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .btn-delete:hover {
            background: var(--accent-red-hover);
            transform: translateY(-1px);
        }

        /* Responsive Adjustments */
        @media (max-width: 600px) {
            .button-right-align {
                text-align: center;
                margin-bottom: 20px;
            }

            .button-toggle {
                width: 100%;
                display: block;
            }

            .form-group-grid {
                /* Satu kolom di layar kecil */
                grid-template-columns: 1fr;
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
            <a href="../Barang/Barang.php" class="nav-link">Barang</a>
            <a href="../Vendor/Vendor.php" class="nav-link">Vendor</a>
            <a href="../Satuan/satuan.php" class="nav-link">Satuan</a>
            <a href="../Role/manajemen_role.php" class="nav-link">Role</a>
            <a href="manajemen_user.php" class="nav-link active">User</a>
        </div>
    </nav>
    <div class="container">
        <h2>Daftar User</h2>

        <?php if ($message): ?>
            <div class="notification"><?= $message ?></div>
        <?php endif; ?>

        <div class="button-right-align">
            <a href="tambah_user.php" class="btn btn-edit" style="text-decoration: none;">Tambah User Baru</a>
        </div>

        <p style="text-align: right; margin-bottom: 10px; font-size: 0.8em; opacity: 0.7;">
            Logged in as: <b>Super Admin</b>
        </p>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">No.</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php
                        $no = 1;
                        foreach ($users as $row):
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td><?= $row['role'] ?? '<i style="color: #9ca3af;">Tidak ada role</i>' ?></td>
                                <td class="action-buttons">
                                    <!-- Tombol Edit diubah menjadi link ke halaman terpisah -->
                                    <a href="edit_user.php?id=<?= $row['iduser'] ?>" class="btn btn-edit">
                                        Edit
                                    </a>

                                    <a href="manajemen_user.php?delete=<?= $row['iduser'] ?>"
                                        onclick="return confirm('Yakin ingin menghapus User <?= htmlspecialchars($row['username']) ?>?')"
                                        class="btn btn-delete">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; opacity: 0.7; padding: 20px;">
                                Belum ada data user yang terdaftar.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Logika JavaScript hanya untuk tampilan/toggle dihilangkan
    </script>
</body>

</html>
<?php
// Tutup koneksi
if (isset($dbconn)) {
    $dbconn->close();
}
?>