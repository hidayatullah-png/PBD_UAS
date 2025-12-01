<?php
session_start();

// 1. Cek Login
if (!isset($_SESSION['iduser'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='../../login.php';</script>";
    exit;
}

require_once 'PenjualanRepository.php';
$repo = new PenjualanRepository();

// ============================================================
// 2. HANDLE REQUEST AJAX
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);

    if (isset($input['action']) && $input['action'] == 'simpan_transaksi') {
        ob_clean(); 
        header('Content-Type: application/json');
        
        $idUser = $_SESSION['iduser'];
        $idMargin = $input['id_margin'];
        $items = $input['items'];

        if (empty($items) || empty($idMargin)) {
            echo json_encode(['status' => false, 'msg' => 'Keranjang kosong atau Margin belum dipilih!']);
            exit;
        }

        $result = $repo->createTransaksi($idUser, $idMargin, $items);
        echo json_encode($result);
        exit;
    }
}

// 3. AMBIL DATA
$listBarang = $repo->getAllBarang(); 
$listMargin = $repo->getAllMargins();

// cari margin aktif (tidak bisa diubah oleh user)
$activeMargin = null;
foreach ($listMargin as $m) {
    if (isset($m['status_margin']) && strtolower($m['status_margin']) === 'aktif') {
        $activeMargin = $m;
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Kasir</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #111827;       /* Lebih gelap untuk background body */
            --bg-card: #1f2937;       /* Card sedikit lebih terang */
            --bg-input: #374151;
            --text-main: #f9fafb;
            --text-muted: #9ca3af;
            --border-color: #4b5563;
            
            --primary: #F59E0B;       /* Amber/Gold */
            --primary-hover: #d97706;
            --success: #10b981;
            --success-hover: #059669;
            --danger: #ef4444;
            --danger-hover: #dc2626;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-main);
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        /* Navbar Modern */
        .navbar {
            width: 100%;
            max-width: 1000px;
            background-color: var(--bg-card);
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid var(--border-color);
            box-sizing: border-box;
        }
        .nav-brand { font-size: 1.25rem; font-weight: 700; letter-spacing: 0.5px; color: var(--primary); }
        .back-link { color: var(--text-muted); text-decoration: none; font-size: 0.9rem; transition: 0.2s; }
        .back-link:hover { color: var(--text-main); }

        /* Card Container */
        .container {
            width: 100%;
            max-width: 1000px;
            background-color: var(--bg-card);
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            box-sizing: border-box;
            border: 1px solid var(--border-color);
        }

        /* Header Section */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        h2 { margin: 0; font-size: 1.5rem; font-weight: 700; color: var(--text-main); }
        .cancel-btn { color: var(--text-muted); text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: 0.2s; }
        .cancel-btn:hover { color: var(--danger); }

        /* Form Elements */
        label { display: block; margin-bottom: 8px; font-size: 0.85rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
        
        select, input {
            width: 100%;
            padding: 12px 15px;
            background-color: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-main);
            font-size: 0.95rem;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
            box-sizing: border-box;
        }
        select:focus, input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15);
        }

        /* Grid System untuk Form Barang */
        .input-grid {
            display: grid;
            grid-template-columns: 3fr 1fr 1.5fr 1fr; /* Barang lebih lebar */
            gap: 15px;
            align-items: end; /* Tombol sejajar bawah */
            margin-bottom: 25px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
        }
        .btn:active { transform: translateY(1px); }

        .btn-add { background-color: var(--primary); color: #111827; height: 46px; } /* Tinggi disamakan dengan input */
        .btn-add:hover { background-color: var(--primary-hover); }

        .btn-save { background-color: var(--success); color: white; font-size: 1rem; margin-top: 25px; letter-spacing: 0.5px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2); }
        .btn-save:hover { background-color: var(--success-hover); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3); transform: translateY(-1px); }

        .btn-danger { background-color: var(--bg-input); color: var(--danger); padding: 6px 12px; font-size: 0.8rem; border: 1px solid transparent; width: auto; }
        .btn-danger:hover { border-color: var(--danger); background-color: rgba(239, 68, 68, 0.1); }

        /* Table Modern */
        .table-container {
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
            background-color: var(--bg-dark);
        }
        table { width: 100%; border-collapse: collapse; }
        th {
            background-color: #27303f;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        td {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.95rem;
            color: var(--text-main);
        }
        tr:last-child td { border-bottom: none; }
        
        /* Footer Total */
        tfoot { background-color: #1f2937; }
        tfoot td { padding: 20px 15px; }
        .total-label { text-align: right; color: var(--text-muted); font-size: 0.9rem; }
        .total-amount { text-align: right; color: var(--primary); font-size: 1.2rem; font-weight: 700; }

        /* Alerts */
        #alert-area { margin-bottom: 20px; }
        .alert { padding: 15px; border-radius: 8px; font-weight: 500; text-align: center; font-size: 0.9rem; }
        .alert-success { background-color: rgba(16, 185, 129, 0.2); color: var(--success); border: 1px solid var(--success); }
        .alert-danger { background-color: rgba(239, 68, 68, 0.2); color: var(--danger); border: 1px solid var(--danger); }

        /* Responsive */
        @media (max-width: 768px) {
            .input-grid { grid-template-columns: 1fr 1fr; }
            .input-grid > div:first-child { grid-column: span 2; } /* Barang full width */
            .btn-add { grid-column: span 2; } /* Tombol full width */
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="nav-left">
            <a href="../superadmin.php" class="back-link">← Kembali ke Dashboard</a>
        </div>
        <div class="nav-brand">Lilyna Corp.</div>
    </nav>

    <div class="container">
        <div class="header-section">
            <h2>🌺 Input Penjualan Baru</h2>
            <a href="penjualan.php" class="cancel-btn">Batal & Kembali</a>
        </div>
        
        <div id="alert-area"></div>

        <div style="margin-bottom: 25px; display:flex; gap:12px; align-items:center;">
            <div style="flex:1;">
                <label>Margin Penjualan (Aktif)</label>
                <?php if ($activeMargin): ?>
                    <input type="text" id="marginDisplay" value="<?= 'Margin ' . $activeMargin['margin_persen'] . '% (Aktif)' ?>" readonly style="background-color:var(--bg-input);" />
                    <input type="hidden" id="marginActiveId" value="<?= $activeMargin['idmargin_penjualan'] ?>">
                <?php else: ?>
                    <input type="text" id="marginDisplay" value="-- Tidak ada margin aktif --" readonly style="background-color:var(--bg-input); color:var(--text-muted);" />
                    <input type="hidden" id="marginActiveId" value="">
                <?php endif; ?>
            </div>
        </div>

        <div class="input-grid">
            <div>
                <label>Pilih Barang</label>
                <select id="barangSelect" onchange="updateHarga()">
                    <option value="">-- Cari Barang --</option>
                    <?php foreach($listBarang as $b): 
                        if ($b['stok_terakhir'] > 0) {
                            $info = $repo->getBarangById($b['idbarang']); 
                    ?>
                        <option value="<?= $b['idbarang'] ?>" 
                                data-nama="<?= htmlspecialchars($b['nama_barang']) ?>"
                                data-stok="<?= $b['stok_terakhir'] ?>"
                                data-harga="<?= $info['harga_jual'] ?>">
                            <?= htmlspecialchars($b['nama_barang']) ?> (Stok: <?= $b['stok_terakhir'] ?>)
                        </option>
                    <?php } endforeach; ?>
                </select>
            </div>
            
            <div>
                <label>Jumlah</label>
                <input type="number" id="qtyInput" value="1" min="1">
            </div>
            
            <div>
                <label>Harga Satuan (Est)</label>
                <input type="text" id="hargaDisplay" readonly value="0" style="text-align: right;">
            </div>
            
            <div>
                <label style="visibility: hidden;">Aksi</label> 
                <button type="button" class="btn btn-add" onclick="tambahItem()">+ Tambah</button>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Nama Barang</th>
                        <th style="text-align: right;">Harga</th>
                        <th style="text-align: center;">Qty</th>
                        <th style="text-align: right;">Subtotal</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="keranjangBody">
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-muted);">
                            Belum ada barang yang ditambahkan.
                        </td>
                    </tr>
                </tbody>
                <tfoot id="totalFooter" style="display:none;">
                    <tr>
                        <td colspan="3" class="total-label">Total Sementara</td>
                        <td class="total-amount" id="grandTotal">Rp 0</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <button type="button" class="btn btn-save" onclick="simpanTransaksi()">
            Proses Transaksi
        </button>

    </div>

    <script>
        let keranjang = [];
        const formatRupiah = (angka) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka);

        function updateHarga() {
            const select = document.getElementById('barangSelect');
            const option = select.options[select.selectedIndex];
            if(option.value) {
                const harga = parseFloat(option.dataset.harga);
                document.getElementById('hargaDisplay').value = formatRupiah(harga);
            } else {
                document.getElementById('hargaDisplay').value = "0";
            }
        }

        function tambahItem() {
            const select = document.getElementById('barangSelect');
            const qtyInput = document.getElementById('qtyInput');
            const option = select.options[select.selectedIndex];

            if (!option.value) { alert("Pilih barang terlebih dahulu"); return; }

            const id = option.value;
            const stok = parseInt(option.dataset.stok);
            const harga = parseFloat(option.dataset.harga);
            const qty = parseInt(qtyInput.value);

            if (qty > stok) { alert(`Stok tidak mencukupi! Tersisa: ${stok}`); return; }
            if (qty <= 0) { alert("Jumlah minimal 1"); return; }

            const idx = keranjang.findIndex(item => item.idbarang === id);
            if (idx > -1) {
                if (keranjang[idx].qty + qty > stok) { alert("Total jumlah melebihi stok tersedia!"); return; }
                keranjang[idx].qty += qty;
                keranjang[idx].subtotal = keranjang[idx].qty * harga;
            } else {
                keranjang.push({
                    idbarang: id,
                    nama: option.dataset.nama,
                    harga: harga,
                    qty: qty,
                    subtotal: qty * harga
                });
            }

            renderTable();
            select.value = ""; 
            qtyInput.value = 1; 
            updateHarga();
        }

        function hapusItem(index) {
            keranjang.splice(index, 1);
            renderTable();
        }

        function renderTable() {
            const tbody = document.getElementById('keranjangBody');
            const tfoot = document.getElementById('totalFooter');
            tbody.innerHTML = "";
            let total = 0;

            if (keranjang.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 30px; color: var(--text-muted);">Belum ada barang yang ditambahkan.</td></tr>`;
                tfoot.style.display = 'none';
                return;
            }

            keranjang.forEach((item, i) => {
                total += item.subtotal;
                tbody.innerHTML += `
                    <tr>
                        <td>${item.nama}</td>
                        <td style="text-align: right;">${formatRupiah(item.harga)}</td>
                        <td style="text-align: center;">${item.qty}</td>
                        <td style="text-align: right;">${formatRupiah(item.subtotal)}</td>
                        <td style="text-align: center;">
                            <button class="btn btn-danger" onclick="hapusItem(${i})">Hapus</button>
                        </td>
                    </tr>`;
            });
            document.getElementById('grandTotal').innerText = formatRupiah(total);
            tfoot.style.display = 'table-row-group';
        }

        async function simpanTransaksi() {
            const marginId = document.getElementById('marginActiveId') ? document.getElementById('marginActiveId').value : '';
            
            if (!marginId) { alert("Tidak ada margin aktif. Hubungi administrator."); return; }
            if (keranjang.length === 0) { alert("Keranjang belanja masih kosong."); return; }

            if (!confirm("Apakah data sudah benar? Transaksi akan diproses.")) return;

            try {
                const response = await fetch('form_penjualan.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'simpan_transaksi', id_margin: marginId, items: keranjang })
                });

                const result = await response.json();
                const alertArea = document.getElementById('alert-area');
                
                if (result.status) {
                    alertArea.innerHTML = `<div class="alert alert-success">✅ ${result.msg}</div>`;
                    keranjang = []; renderTable();
                    setTimeout(() => { window.location.href = 'penjualan.php'; }, 1500);
                } else {
                    alertArea.innerHTML = `<div class="alert alert-danger">❌ ${result.msg}</div>`;
                }

            } catch (error) {
                console.error(error);
                alert("Terjadi kesalahan koneksi ke server.");
            }
        }
    </script>
</body>
</html>