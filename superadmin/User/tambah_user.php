<?php
require_once "../../koneksi.php";

// Fungsi untuk hashing password (menggunakan standar PHP)
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT);
}

$dbconn = new Koneksi();
$conn = $dbconn->getConnection();
$message = '';
$roles = []; // Inisialisasi variabel roles

// --- FETCH SEMUA DATA ROLE DARI DATABASE ---
$role_result = $conn->query("SELECT idrole, nama_role FROM role ORDER BY idrole ASC");
if ($role_result) {
    while ($row = $role_result->fetch_assoc()) {
        $roles[] = $row;
    }
    $role_result->close();
}

// Handle form submission for creating a new user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $idrole = (int)($_POST['idrole'] ?? 0);

    if (empty($username) || empty($password) || empty($idrole)) {
        $message = "Error: Username, Password, dan Role harus diisi!";
    } else {
        $hashed_password = hashPassword($password);

        $sql = "INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        // --- PERBAIKAN: Mengaktifkan binding parameter dan eksekusi riil ---
        $stmt->bind_param("ssi", $username, $hashed_password, $idrole);
        
        if ($stmt->execute()) {
            // Redirect ke halaman daftar user setelah sukses
            header("Location: manajemen_user.php?msg=User " . urlencode($username) . " berhasil ditambahkan.");
            exit;
        } else {
            $message = "Gagal menambahkan user: " . $conn->error;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah User Baru</title>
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

        /* Navbar Styling (disertakan untuk konsistensi) */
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

        /* Main Container */
        .container {
            width: 100%;
            max-width: 600px; /* Lebih kecil karena hanya form */
            background-color: var(--bg-card);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.7);
        }

        /* Titles and Headings */
        h2 {
            font-size: 2em;
            color: var(--accent-primary); /* Hijau untuk Create */
            border-bottom: 3px solid var(--accent-primary);
            padding-bottom: 10px;
            margin-top: 0;
            margin-bottom: 25px;
            font-weight: 700;
        }
        
        .notification {
            padding: 10px 15px;
            background: var(--accent-red);
            color: white;
            border-radius: 8px;
            margin-bottom: 15px;
            font-weight: 500;
            text-align: center;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--text-light);
        }

        input[type=text],
        input[type=password],
        select,
        input[type=number]:read-only {
            padding: 10px;
            background-color: var(--bg-dark);
            border: 1px solid var(--border-subtle);
            border-radius: 6px;
            color: var(--text-light);
            font-size: 0.9em;
            box-sizing: border-box;
            width: 100%;
        }

        /* Buttons */
        .btn {
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition background: 0.2s, transform 0.1s;
            color: white; 
            border: none;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-submit {
            background: var(--accent-blue);
            margin-right: 10px;
        }

        .btn-submit:hover {
            background: var(--accent-blue-hover);
            transform: translateY(-1px);
        }
        
        .btn-cancel {
            background: var(--border-subtle);
        }
        
        .btn-cancel:hover {
            background: #6b7280;
            transform: translateY(-1px);
        }
        
        /* Responsive */
        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
        }
    </style>
</head>

<body>
    <!-- Navbar minimal untuk edit page -->
    <nav class="navbar">
        <div class="nav-left">
            <a href="manajemen_user.php" class="back-link">← Kembali ke Daftar User</a>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?>
            <div class="notification" style="background: var(--accent-red);"><?= $message ?></div>
        <?php endif; ?>
        
        <h2>Tambah User Baru</h2>

        <form method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>
            </div>
            
            <div class="form-group">
                <label for="idrole">Role</label>
                <select name="idrole" id="idrole" required>
                    <?php foreach ($roles as $role):  ?> 
                        <option value="<?= $role['idrole'] ?>">
                            <?= $role['nama_role'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="margin-top: 30px; text-align: center;">
                <button type="submit" name="create" class="btn btn-submit">Simpan User</button>
                <a href="manajemen_user.php" class="btn btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</body>

</html>
