<?php
require_once "../../koneksi.php";

$dbconn = new Koneksi();
$conn = $dbconn->getConnection();
$user = null;
$message = '';

// Handle form submission for updating the user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $iduser = $_POST['iduser'] ?? 0;
    $username = trim($_POST['username'] ?? '');

    if (!empty($iduser) && !empty($username)) {
        // Use prepared statements to prevent SQL injection
        $stmt = $conn->prepare("UPDATE user SET username = ? WHERE iduser = ?");
        $stmt->bind_param("si", $username, $iduser);

        if ($stmt->execute()) {
            header("Location: manajemen_user.php");
            exit;
        } else {
            echo "Gagal update data user";
        }
    } else {
        $message = "Error: ID User atau Username tidak boleh kosong.";
    }
}

// Fetch user data for the form if an ID is provided in the URL
if (isset($_GET['id'])) {
    $iduser = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT iduser, username FROM user WHERE iduser = ?");
    $stmt->bind_param("i", $iduser);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
    } else {
        $message = "User tidak ditemukan.";
    }
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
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
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-light);
            padding: 20px;
            box-sizing: border-box;
            line-height: 1.5;
        }

        .form-container {
            background-color: var(--bg-card);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
            max-width: 400px;
            margin: 20px auto;
        }

        h2 {
            color: var(--accent-primary);
            margin-top: 0;
            border-bottom: 2px solid var(--accent-primary);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #d1d5db;
            /* Lighter text for labels */
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid var(--border-subtle);
            background-color: #4b5563;
            /* Slightly lighter input background */
            color: var(--text-light);
            font-size: 1em;
            box-sizing: border-box;
        }

        input[type="number"]:read-only {
            background-color: #374151;
            cursor: not-allowed;
            opacity: 0.7;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 6px;
            background-color: var(--accent-blue);
            color: white;
            font-size: 1em;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-submit:hover {
            background-color: var(--accent-blue-hover);
        }

        .message {
            padding: 15px;
            border-radius: 6px;
            text-align: center;
            font-weight: 500;
            background-color: #ef4444;
            /* Red for errors */
            color: white;
        }
    </style>
</head>

<body>
    <div class="form-container">
        <h2>Edit User</h2>

        <?php if (!empty($message) && strpos(strtolower($message), 'berhasil') === false): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if ($user): ?>
            <form action="edit_user.php" method="POST">
                <input type="hidden" name="iduser" value="<?= $user['iduser'] ?>">

                <div class="form-group">
                    <label for="iduser_display">ID User</label>
                    <input type="number" id="iduser_display" value="<?= $user['iduser'] ?>" readonly>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>"
                        required autofocus>
                </div>

                <button type="submit" class="btn-submit">Update Username</button>
            </form>
        <?php elseif (empty($message)): ?>
            <p class="message">ID User tidak valid atau tidak diberikan.</p>
        <?php endif; ?>
    </div>
    <?php if (!empty($successMessage)): ?>
        <script>
            setTimeout(function () {
                if (window.opener) {
                    // This reloads the page that opened the popup (manajemen_user.php)
                    window.opener.location.reload();
                }
                // This closes the popup window
                window.close();
            }, 2000); // 2-second delay
        </script>
    <?php endif; ?>
</body>

</html>