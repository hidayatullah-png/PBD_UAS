<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/class/User.php';
require_once __DIR__ . '/class/Role.php';

class Login
{
    private mysqli $conn;

    public function __construct()
    {
        $db = new Koneksi(); 
        $this->conn = $db->getConnection();
    }

    public function authenticate(string $username, string $password): ?User
    {
        $stmt = $this->conn->prepare("
            SELECT u.iduser, u.username, u.password, r.idrole, r.nama_role
            FROM user u
            INNER JOIN role r ON u.idrole = r.idrole
            WHERE u.username = ? LIMIT 1
        ");

        if (!$stmt) {
            throw new Exception("Query error: " . $this->conn->error);
        }

        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                // Buat objek Role dan User
                $role = new Role($row['idrole'], $row['nama_role']);
                $user = new User($row['iduser'], $row['username'], "", $role);

                // Simpan session login
                $_SESSION['iduser']   = $user->get_id();
                $_SESSION['username'] = $row['username'];
                $_SESSION['role']     = $user->get_role()->get_id();
                $_SESSION['logged_in'] = true;

                return $user;
            }
        }

        return null;
    }
}

// Variabel untuk pesan error dan input
$error_message = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    try {
        $login = new Login();
        $user = $login->authenticate($username, $password);

        if ($user) {
            $roleId = $user->get_role()->get_id();

            // Redirect berdasarkan role
            switch ($roleId) {
                case 1:
                    header('Location: admin/admin.php');
                    break;
                case 5:
                    header('Location: superadmin/superadmin.php');
                    break;
                default:
                    header('Location: dashboard.php');
                    break;
            }
            exit();
        } else {
            $error_message = '❌ Username atau password salah!';
        }
    } catch (Exception $e) {
        $error_message = "⚠️ Terjadi kesalahan saat memproses login. Silakan coba lagi.";
        error_log("Database Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lilyna - Login</title>
    <style>
        /* General Body Styles */
        .background-container {
            background-image: url('https://i.pinimg.com/736x/dd/ab/df/ddabdf4353ad02ff605d30dc2a5c8e4d.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        body {
            font-family: 'Inter', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1f2937 0%, #374151 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            color: #d1d5db;
        }

        /* Login Container */
        .login-container {
            background-color: rgba(17, 24, 39, 0.8);
            backdrop-filter: blur(8px);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-sizing: border-box;
        }

        /* Heading */
        h1 {
            color: #f3f4f6;
            margin-bottom: 30px;
            font-size: 2.2em;
            letter-spacing: 1px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        h3 {
            color: #f3f4f6;
        }

        /* Error Message */
        .error-message {
            color: #fca5a5;
            background-color: #450a0a;
            border: 1px solid #7f1d1d;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95em;
        }

        /* Form Group */
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        /* Labels */
        label {
            display: block;
            margin-bottom: 8px;
            color: #e5e7eb;
            font-weight: bold;
            font-size: 1.1em;
        }

        /* Input Fields */
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            background-color: #374151;
            border: 1px solid #4b5563;
            border-radius: 8px;
            font-size: 1em;
            color: #f3f4f6;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            text-align: left;
            box-sizing: border-box; /* FIXED: Added to prevent width overflow */
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #d4af37;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.3);
        }

        /* Submit Button */
        button[type="submit"] {
            background-color: #f3f4f6;
            color: #111827;
            padding: 15px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
            width: 100%;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
        }

        button[type="submit"]:hover {
            background-color: #d1d5db;
            transform: translateY(-2px);
        }

        button[type="submit"]:active {
            transform: translateY(0);
        }
    </style>
</head>

<body class="min-h-screen background-container">
    <div class="login-container">
        <h1>Lilyna</h1>
        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <h3>Sign in</h3>
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required
                    value="<?php echo htmlspecialchars($username); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <button type="submit">Log In</button>
            </div>
        </form>
    </div>
</body>
</html>