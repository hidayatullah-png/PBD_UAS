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
        $sql = "SELECT u.iduser, u.username, u.idrole, r.nama_role
                FROM user u
                LEFT JOIN role r ON u.idrole = r.idrole
                ORDER BY u.iduser ASC";

        $result = $this->conn->query($sql);
        $users = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
        }
        return $users;
    }
}

$dataUser = new DataUser();
$users = $dataUser->getAllUsers();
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
            max-width: 1000px;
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

        /* Table Styling */
        .table-wrapper { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3); margin-bottom: 20px; margin-top: 10px; }
        
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border-subtle); white-space: nowrap; }
        th { background-color: #2c2f35; color: var(--accent-primary); font-weight: 700; text-transform: uppercase; font-size: 0.9em; border-bottom: 2px solid var(--accent-primary); }
        tr:nth-child(even) { background-color: #41454c; }
        tr:nth-child(odd) { background-color: var(--bg-card); }
        tr:hover { background-color: #515967; transition: 0.2s; }

        /* Buttons */
        .button {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            display: inline-block;
            font-size: 0.85em;
            text-align: center;
        }
        .button:hover { transform: translateY(-2px); box-shadow: 0 5px 10px rgba(0, 0, 0, 0.4); }
        
        .edit-btn { background-color: var(--accent-blue); color: white; }
        .edit-btn:hover { background-color: var(--accent-blue-hover); }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        @media (max-width: 600px) {
            .navbar { flex-direction: column; gap: 10px; padding: 15px; }
            .nav-links { flex-wrap: wrap; justify-content: center; }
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
            <a href="../Barang/Barang.php" class="nav-link">Barang</a>
            <a href="../Vendor/Vendor.php" class="nav-link">Vendor</a>
            <a href="../Satuan/satuan.php" class="nav-link">Satuan</a>
            <a href="../Role/manajemen_role.php" class="nav-link">Role</a>
            <a href="manajemen_user.php" class="nav-link active">User</a>
        </div>
    </nav>

    <div class="container">
        <h2>Daftar User</h2>

        <p style="text-align: right; margin-bottom: 10px; font-size: 0.8em; opacity: 0.7;">
            Logged in as: <b>Admin</b>
        </p>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID User</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th> </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $row): ?>
                            <tr>
                                <td><?= $row['iduser'] ?></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td>
                                    <?php if ($row['nama_role']): ?>
                                        <span style="color: #9ca3af; font-weight:500;"><?= htmlspecialchars($row['nama_role']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #9ca3af; font-style: italic;">Tidak ada role</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_user.php?id=<?= $row['iduser'] ?>" class="button edit-btn">
                                            Edit
                                        </a>
                                    </div>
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
</body>
</html>