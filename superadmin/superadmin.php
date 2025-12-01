<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dasbor Super Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    /* Menggunakan font Inter untuk tampilan modern */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');

    body {
      font-family: 'Inter', sans-serif;
      background-color: #1f2937;
    }

    /* Warna emas untuk aksen */
    .accent-gold {
      color: #d4af37;
    }

    .sidebar-link {
      display: flex;
      align-items: center;
      transition: all 0.2s ease;
      cursor: pointer;
      /* Menambahkan cursor pointer untuk elemen yang dapat diklik */
    }

    .sidebar-link.active {
      background-color: #4b5563;
      color: white;
      font-weight: 600;
    }

    /* Kelas untuk panah dropdown yang berputar */
    .rotate-180 {
      transform: rotate(180deg);
    }
  </style>
</head>

<body class="flex h-screen overflow-hidden">
  <!-- Sidebar -->
  <aside class="w-64 bg-gray-900 text-gray-200 flex flex-col">
    <div class="p-6 border-b border-gray-700">
      <h2 class="text-2xl font-bold accent-gold">SISTEM LILYNA.CORP</h2>
    </div>

    <nav class="flex-grow p-4 space-y-2">
      <!-- 1. Dashboard -->
      <a href="#" class="sidebar-link p-3 rounded-lg hover:bg-gray-800 active">Dashboard</a>

      <!-- 2. Dropdown Data Master -->
      <div class="relative">
        <button id="masterBtn" class="sidebar-link w-full p-3 rounded-lg hover:bg-gray-800 justify-between">
          <span class="flex items-center">Data Master</span>
          <svg id="masterArrow" class="h-5 w-5 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg"
            fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
              d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" />
          </svg>
        </button>
        <div id="masterMenu" class="hidden pl-8 mt-1 space-y-1 bg-gray-800 rounded-b-lg">
          <a href="User/manajemen_user.php"
            class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Manajemen User</a>
          <a href="Role/manajemen_role.php"
            class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Manajemen Role</a>
          <a href="Vendor/Vendor.php" class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Vendor</a>
          <span class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Satuan</span>
          <a href="Barang/Barang.php" class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Barang</a>
        </div>
      </div>

      <!-- 3. Dropdown Transaksi (Penjualan, Pengadaan, Retur) -->
      <div class="relative">
        <button id="transaksiBtn" class="sidebar-link w-full p-3 rounded-lg hover:bg-gray-800 justify-between">
          <span class="flex items-center">Transaksi</span>
          <svg id="transaksiArrow" class="h-5 w-5 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg"
            fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
              d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" />
          </svg>
        </button>
        <div id="transaksiMenu" class="hidden pl-8 mt-1 space-y-1 bg-gray-800 rounded-b-lg">
          <a href="Pengadaan/Pengadaan.php"
            class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Pengadaan</a>
          <a href="Penerimaan/penerimaan.php"
            class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Penerimaan</a>
          <a href="Penjualan/penjualan.php"
            class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Penjualan</a>
          <a href="Stok/kartu_stok.php" class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Kartu Stok</a>
        </div>
      </div>

      <!-- 4. Dropdown Analisis & Laporan (Margin Penjualan, Laporan lainnya) -->
      <div class="relative">
        <button id="analisisBtn" class="sidebar-link w-full p-3 rounded-lg hover:bg-gray-800 justify-between">
          <span class="flex items-center">Analisis & Laporan</span>
          <svg id="analisisArrow" class="h-5 w-5 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg"
            fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
              d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" />
          </svg>
        </button>
        <div id="analisisMenu" class="hidden pl-8 mt-1 space-y-1 bg-gray-800 rounded-b-lg">
          <a href="Laporan/margin.php"
            class="block p-2 rounded-lg text-sm hover:bg-gray-700 cursor-pointer">Margin Penjualan</a>
        </div>
      </div>
    </nav>

    <!-- Logout -->
    <div class="p-4 border-t border-gray-700">
      <a href="../login.php"
        class="sidebar-link w-full p-3 rounded-lg text-red-400 hover:bg-red-900 hover:bg-opacity-50">
        Keluar
      </a>
    </div>
  </aside>

  <!-- Konten Utama -->
  <main class="flex-1 bg-gray-800 p-6 text-white overflow-y-auto">

    <!-- HEADER DENGAN PFP DAN NAMA PENGGUNA -->
    <header class="flex justify-between items-center bg-gray-900 p-4 rounded-xl shadow-lg mb-6">
      <h1 class="text-3xl font-bold">Dashboard</h1>

      <!-- PFP dan Informasi Pengguna -->
      <div class="flex items-center space-x-3">
        <div class="text-right hidden sm:block">
          <p class="text-sm font-medium text-white">Bruce Wayne</p>
          <p class="text-xs text-gray-400">Selamat Datang!</p>
        </div>
        <!-- Lingkaran PFP Dummy -->
        <img class="w-12 h-12 rounded-full border-2 border-yellow-500 object-cover"
          src="https://i.pinimg.com/736x/e9/71/c2/e971c23658190b39603a6f0bb6360dfc.jpg"
          onerror="this.onerror=null;this.src='https://i.pinimg.com/736x/e9/71/c2/e971c23658190b39603a6f0bb6360dfc.jpg"
          alt="Profile Picture Admin">
      </div>
    </header>

    <!-- KONTEN DASHBOARD BAWAH -->
    <section>
      <h2 class="text-2xl font-semibold mb-2">Ringkasan Operasional</h2>
      <p class="text-gray-400 mb-6">Selamat. Berjuang. Sukses. 🙌</p>

      <!-- Placeholder untuk ringkasan (Cards) -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-gray-900 p-6 rounded-xl shadow-lg border border-gray-700">
          <p class="text-gray-400 text-sm">Total Penjualan Bulan Ini</p>
          <p class="text-3xl font-extrabold text-white mt-1">Rp 45.000.000</p>
        </div>
        <div class="bg-gray-900 p-6 rounded-xl shadow-lg border border-gray-700">
          <p class="text-gray-400 text-sm">Margin Kotor Rata-rata</p>
          <p class="text-3xl font-extrabold text-green-400 mt-1">15%</p>
        </div>
        <div class="bg-gray-900 p-6 rounded-xl shadow-lg border border-gray-700">
          <p class="text-gray-400 text-sm">Stok Kritis</p>
          <p class="text-3xl font-extrabold text-red-400 mt-1">40 Barang</p>
        </div>
      </div>
    </section>

  </main>

  <script>
    // Fungsi umum untuk mengatur fungsionalitas dropdown
    function setupDropdown(btnId, menuId, arrowId) {
      const btn = document.getElementById(btnId);
      const menu = document.getElementById(menuId);
      const arrow = document.getElementById(arrowId);

      if (btn && menu && arrow) {

        btn.addEventListener('click', () => {
          // Toggle visibilitas menu
          menu.classList.toggle('hidden');
          // Toggle rotasi panah
          arrow.classList.toggle('rotate-180');
        });
      }
    }

    // Inisialisasi semua dropdown menu
    setupDropdown('masterBtn', 'masterMenu', 'masterArrow');
    setupDropdown('transaksiBtn', 'transaksiMenu', 'transaksiArrow');
    setupDropdown('analisisBtn', 'analisisMenu', 'analisisArrow');

  </script>
</body>

</html>