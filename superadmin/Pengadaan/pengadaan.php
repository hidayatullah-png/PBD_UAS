<?php
session_start();
require_once __DIR__ . '/../../koneksi.php';
require_once __DIR__ . '/PengadaanRepository.php';

$db = new Koneksi();
$conn = $db->getConnection();
$repo = new PengadaanRepository($conn);

// ✅ Pastikan user sudah login
if (!isset($_SESSION['iduser'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../../login.php';</script>";
    exit;
}

$iduser = $_SESSION['iduser']; // ambil dari session login
$username = $_SESSION['username'] ?? 'User'; // Ambil username

// Ambil data vendor & barang untuk dropdown
$vendorList = $repo->getAllVendor();
$barangList = $repo->getAllBarang();

// Proses tambah pengadaan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pengadaan'])) {
    try {
        $idvendor = $_POST['idvendor'];

        // 1️⃣ buat header pengadaan
        $idpengadaan = $repo->createPengadaan($idvendor);

        // 2️⃣ ambil data barang dalam format JSON
        $barangData = json_decode($_POST['barang_data'], true);

        foreach ($barangData as $b) {
            $idbarang = intval($b['idbarang']);
            $jumlah = intval($b['jumlah']);
            $repo->addDetailPengadaan($idpengadaan, $idbarang, $jumlah);
        }

        // 3️⃣ finalisasi total pengadaan (jalankan procedure)
        $repo->finalisasiPengadaan($idpengadaan);

        echo "<script>alert('Pengadaan berhasil ditambahkan!'); window.location='pengadaan.php';</script>";
        exit;

    } catch (Exception $e) {
        // Tampilkan error di dalam layout
        $errorMessage = "Terjadi kesalahan: " . $e->getMessage();
    }
}

// Ambil daftar pengadaan dari view
$pengadaanList = $repo->getAllPengadaan();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Pengadaan</title>
    <!-- Tambahkan Google Font 'Inter' -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Hapus link Bootstrap, ganti dengan style baru -->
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

        .nav-user-info {
            font-size: 0.9em;
            opacity: 0.8;
        }

        /* Main Container */
        .container {
            width: 100%;
            max-width: 1200px;
            background-color: var(--bg-card);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.7);
            box-sizing: border-box;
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

        h3,
        h4 {
            /* Sub-headings */
            font-size: 1.5em;
            color: var(--accent-primary);
            font-weight: 600;
            margin-top: 40px;
            /* Spasi sebelum daftar */
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-subtle);
            padding-bottom: 10px;
        }

        h5 {
            /* Form sub-title */
            margin-top: 20px;
            margin-bottom: 15px;
            font-size: 1.1em;
            font-weight: 600;
            color: var(--text-light);
        }

        hr {
            border: 0;
            border-top: 1px solid var(--border-subtle);
            margin: 20px 0;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-size: 0.9em;
            font-weight: 500;
        }

        /* Message Box */
        .message-box {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }
        .message-box.error {
             background-color: var(--accent-red);
             color: white;
        }

        .table-wrapper {
            overflow-x: auto;
            width: 100%;
        }

        table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            margin-top: 20px;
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
            transition: background-color 0.2s ease;
        }
        
        td:last-child {
            white-space: normal; /* Izinkan tombol wrap jika perlu */
        }

        input[type=text],
        input[type=number],
        select {
            padding: 10px;
            background-color: var(--bg-dark);
            border: 1px solid var(--border-subtle);
            border-radius: 6px;
            color: var(--text-light);
            font-size: 0.9em;
            transition: border-color 0.3s, box-shadow 0.3s;
            box-sizing: border-box;
            width: 100%;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3);
        }
        
        input[readonly] {
            background-color: #2c3543;
            opacity: 0.7;
            cursor: not-allowed;
        }


        /* Forms */
        .form-input-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end; /* Align items ke bawah */
        }

        .form-input-group > div {
            flex-grow: 1;
            flex-basis: 150px; /* Basis minimum */
        }
        
        /* Div untuk tombol 'Tambah' */
        .form-input-group > .button-wrapper {
            flex-grow: 0;
            flex-basis: auto;
            align-self: flex-end; /* Pastikan nempel di bawah */
        }


        /* Buttons (General) */
        button,
        .button {
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease, box-shadow 0.2s;
            text-decoration: none;
            color: #1f2937;
            text-align: center;
            white-space: nowrap;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
            margin-top: 5px; /* Sedikit margin atas untuk tombol */
        }

        .button-lg {
            padding: 12px 25px;
            font-size: 1em;
            border-radius: 10px;
            margin-top: 20px; /* Margin lebih besar untuk tombol submit */
        }

        button:hover,
        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.4);
        }

        button:active,
        .button:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* Action Buttons in Table Cell */
        .action-buttons {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-direction: row;
            justify-content: flex-start;
        }

        .action-buttons > * {
            width: auto;
            padding: 6px 10px;
            font-size: 0.85em;
            margin-top: 0;
        }
        
        /* Tombol Primary (Kuning) */
        .button-primary {
             background-color: var(--accent-primary);
             color: var(--bg-navbar); /* Teks gelap untuk bg kuning */
        }
        .button-primary:hover {
             background-color: var(--accent-primary-hover);
        }


        .button.edit-btn,
        a.button.edit-btn {
            background-color: var(--accent-blue);
            color: white;
            border: 1px solid #1d4ed8;
        }

        .button.edit-btn:hover,
        a.button.edit-btn:hover {
            background-color: var(--accent-blue-hover);
            color: white;
        }

        
        /* Responsive */
        @media (max-width: 900px) {
            .form-input-group {
                flex-direction: column;
                align-items: stretch;
            }
            .form-input-group > .button-wrapper {
                 align-self: stretch;
            }
            .form-input-group > .button-wrapper > button {
                width: 100%; /* Tombol jadi full-width */
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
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
            .container {
                padding: 20px;
            }
            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }
            .action-buttons > * {
                text-align: center;
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
            h2 {
                font-size: 1.5em;
            }
            h3, h4 {
                font-size: 1.2em;
            }
            .nav-brand {
                font-size: 1.2em;
            }

            th,
            td {
                padding: 10px 8px;
            }
        }

        /* Style untuk wrapper form yang bisa disembunyikan */
        #formTambahWrapper {
            display: none;
            padding: 25px;
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            margin-bottom: 30px;
            background-color: #2c3543; /* Warna sedikit beda untuk "card" */
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        /* Style untuk header dengan tombol (e.g., "Daftar Pengadaan" + "Tambah") */
        .header-with-button {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap; /* Biar wrap di mobile */
            gap: 15px;
            /* Ambil style margin/padding dari H3 */
            margin-top: 40px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-subtle);
            padding-bottom: 10px;
        }

        .header-with-button h3 {
            margin: 0; /* Hapus margin default H3 */
            padding: 0; /* Hapus padding default H3 */
            border: none; /* Hapus border default H3 */
        }

        .header-with-button button {
            margin-top: 0; /* Hapus margin atas default tombol */
        }
    </style>
</head>

<body>

    <!-- Navbar Baru -->
    <nav class="navbar">
        <div class="nav-left">
            <a href="../superadmin.php" class="back-link">← Kembali</a>
            <div class="nav-brand">Lilyna Corp.</div>
        </div>
        <div class="nav-links">
            <a href="Pengadaan.php" class="nav-link active">Pengadaan</a>
            <a href="../Penerimaan/Penerimaan.php" class="nav-link">Penerimaan</a>
            <a href="../Penjualan/Penjualan.php" class="nav-link">Penjualan</a>
            <a href="../Stok/kartu_stok.php" class="nav-link">Stok</a>
        </div>
    </nav>

    <!-- Konten Utama -->
    <div class="container">
        <h2>📦 Transaksi Pengadaan Barang</h2>

        <?php if (isset($errorMessage)): ?>
            <div class="message-box error"><?= $errorMessage ?></div>
        <?php endif; ?>

        <!-- Wrapper untuk Form Tambah Pengadaan -->
        <div id="formTambahWrapper">
            <!-- Form Tambah Pengadaan -->
            <form method="POST" id="formPengadaan">
                <div style="max-width: 450px; margin-bottom: 20px;">
                    <!-- MULAI KONTEN YANG HILANG -->
                    <label for="idvendor">Vendor</label>
                    <select name="idvendor" id="idvendor" required>
                        <option value="">-- Pilih Vendor --</option>
                        <?php foreach ($vendorList as $v): ?>
                            <option value="<?= $v['idvendor'] ?>"><?= htmlspecialchars($v['nama_vendor']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <hr>
                <h5>Tambah Item Barang</h5>

                <div class="form-input-group">
                    <div>
                        <label for="barang">Barang</label>
                        <select id="barang">
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach ($barangList as $b): ?>
                                <option value="<?= $b['idbarang'] ?>" data-harga="<?= $b['harga'] ?>">
                                    <?= htmlspecialchars($b['nama_barang']) ?> (<?= htmlspecialchars($b['nama_satuan']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="jumlah">Jumlah</label>
                        <input type="number" id="jumlah" value="1" min="1">
                    </div>
                    <div>
                        <label for="harga">Harga</label>
                        <input type="number" id="harga" value="0" min="0" readonly>
                    </div>
                    <div class="button-wrapper">
                        <button type="button" class="button-primary" onclick="tambahItem()">+ Tambah</button>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table id="tabelBarang">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Jumlah</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <input type="hidden" name="barang_data" id="barang_data">
                <!-- AKHIR KONTEN YANG HILANG -->

                <!-- <div id="formTambahWrapper"> --> <!-- Ini adalah div duplikat yang saya hapus -->
                <button type="submit" name="submit_pengadaan" class="button-primary button-lg">Simpan Pengadaan</button>
            </form>
        </div> <!-- Akhir dari formTambahWrapper -->


        <!-- Header Daftar Pengadaan dengan Tombol BARU -->
        <div class="header-with-button">
            <h3>📋 Daftar Pengadaan</h3>
            <!-- Tombol untuk toggle form -->
            <button type="button" class="button button-primary" id="toggleFormBtn">+ Tambah Pengadaan Baru</button>
        </div>

        <!-- Daftar Pengadaan (HAPUS H3 di sini) -->
        <!-- <h3>📋 Daftar Pengadaan</h3> --> <!-- Ini diganti oleh header-with-button -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Pengadaan</th>
                        <th>Tanggal</th>
                        <th>Nama User</th>
                        <th>Vendor</th>
                        <th>Status</th>
                        <th>Subtotal</th>
                        <th>PPN(10%)</th>
                        <th>Total Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pengadaanList)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center;">Belum ada data pengadaan</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pengadaanList as $i => $p): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($p['idpengadaan']) ?></td>
                                <td><?= htmlspecialchars($p['timestamp']) ?></td>
                                <td><?= htmlspecialchars($p['nama_user'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($p['nama_vendor'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($p['status_text'] ?? $p['status']) ?></td>
                                <td>Rp<?= number_format($p['subtotal_nilai'], 0, ',', '.') ?></td>
                                <td>Rp<?= number_format($p['ppn'], 0, ',', '.') ?></td>
                                <td>Rp<?= number_format($p['total_nilai'], 0, ',', '.') ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="detail_pengadaan.php?id=<?= $p['idpengadaan'] ?>"
                                            class="button edit-btn">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal/Alert kustom (jika diperlukan) -->
    <div id="customAlert" style="display: none; ..."></div>

    <script>
        // --- Script untuk Toggle Form ---
        document.getElementById('toggleFormBtn').addEventListener('click', function() {
            const formWrapper = document.getElementById('formTambahWrapper');
            const isHidden = formWrapper.style.display === 'none' || formWrapper.style.display === '';
            
            if (isHidden) {
                formWrapper.style.display = 'block';
                this.textContent = 'Tutup Form';
                this.classList.remove('button-primary');
            } else {
                formWrapper.style.display = 'none';
                this.textContent = '+ Tambah Pengadaan Baru';
                this.classList.add('button-primary'); // Kembalikan jadi kuning
            }
        });
        // --- Akhir Script Toggle ---

        let items = [];

        document.getElementById('barang').addEventListener('change', function () {
            const harga = this.selectedOptions[0]?.dataset.harga || 0;
            document.getElementById('harga').value = harga;
        });

        function customAlert(message) {
            // Ganti 'alert()' bawaan dengan modal kustom jika Anda punya
            // Untuk saat ini, kita tetap gunakan alert() agar fungsional
            alert(message);
        }

        function tambahItem() {
            const barang = document.getElementById('barang');
            const idbarang = barang.value;
            const nama = barang.options[barang.selectedIndex].text;
            const jumlah = parseInt(document.getElementById('jumlah').value);
            const harga = parseInt(document.getElementById('harga').value);

            if (!idbarang || jumlah <= 0) {
                customAlert("Pilih barang dan masukkan jumlah yang benar!");
                return;
            }

            const subtotal = jumlah * harga;
            items.push({ idbarang, jumlah, harga });

            const tbody = document.querySelector('#tabelBarang tbody');
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${nama}</td>
                <td>${jumlah}</td>
                <td>Rp${harga.toLocaleString('id-ID')}</td>
                <td>Rp${subtotal.toLocaleString('id-ID')}</td>
            `;
            tbody.appendChild(row);
            updateBarangData();
        }


        function updateBarangData() {
             document.getElementById('barang_data').value = JSON.stringify(items);
        }
    </script>
</body>

</html>