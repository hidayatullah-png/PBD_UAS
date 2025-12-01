<?php
include "../../koneksi.php";

class RoleRepository
{
    private mysqli $dbconn;

    public function __construct()
    {
        $db = new Koneksi();
        $this->dbconn = $db->getConnection();
    }

    public function getAllRoles(): array
    {
        $result = $this->dbconn->query("SELECT idrole, nama_role FROM view_role ORDER BY idrole ASC");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function __destruct()
    {
        if ($this->dbconn) {
            $this->dbconn->close();
        }
    }
}

$repo = new RoleRepository();
$roles = $repo->getAllRoles();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Daftar Role</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Palet Warna: Dark Slate & Gold/Amber Accent */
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

        /* ... (CSS Styles omitted for brevity) ... */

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
            margin-bottom: 25px;
            font-weight: 700;
        }

        /* Table Styling */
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

        td:nth-child(1) {
            text-align: center;
            /* ID Role di tengah */
            width: 80px;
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

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                padding: 15px;
                gap: 15px;
            }

            .nav-links {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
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
            <a href="manajemen_role.php" class="nav-link active">Role</a>
            <a href="../User/manajemen_user.php" class="nav-link">User</a>
        </div>
    </nav>

    <div class="container">
        <h2>Daftar Role Pengguna</h2>
        <p style="text-align: right; margin-bottom: 10px; font-size: 0.8em; opacity: 0.7;">
            Logged in as: <strong> Super Admin</strong>
        </p>

        <table>
            <thead>
                <tr>
                    <th>ID Role</th>
                    <th>Nama Role</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($roles)): ?>
                    <?php foreach ($roles as $row): ?>
                        <tr>
                            <td><?= $row['idrole'] ?></td>
                            <td><?= htmlspecialchars($row['nama_role']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2" style="text-align:center; opacity:0.8; padding: 15px;">Belum ada role yang
                            didefinisikan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>