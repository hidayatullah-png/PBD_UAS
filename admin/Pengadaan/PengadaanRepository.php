<?php
class PengadaanRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;

        // Pastikan session aktif agar bisa ambil iduser
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // === CREATE Pengadaan ===
    public function createPengadaan(int $idvendor): int
    {
        // Ambil iduser dari session login
        if (!isset($_SESSION['iduser'])) {
            throw new Exception("User belum login — iduser tidak ditemukan di session.");
        }

        $iduser = $_SESSION['iduser'];
        $tanggal = date('Y-m-d H:i:s');

        $stmt = $this->conn->prepare("
            INSERT INTO pengadaan (timestamp, status, subtotal_nilai, ppn, total_nilai, iduser, idvendor)
            VALUES (?, 'P', 0, 0, 0, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param("sii", $tanggal, $iduser, $idvendor);
        $stmt->execute();

        $idpengadaan = $stmt->insert_id;
        $stmt->close();

        return $idpengadaan;
    }

    // === CREATE Detail Pengadaan (harga otomatis via trigger) ===
    public function addDetailPengadaan(int $idpengadaan, int $idbarang, int $jumlah): bool
    {
        $stmt = $this->conn->prepare("
            INSERT INTO detail_pengadaan (idpengadaan, idbarang, jumlah)
            VALUES (?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param("iii", $idpengadaan, $idbarang, $jumlah);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    // === FINALISASI Pengadaan ===
    public function finalisasiPengadaan(int $idpengadaan): bool
    {
        $stmt = $this->conn->prepare("CALL hitung_dan_finalisasi_pengadaan(?)");

        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param("i", $idpengadaan);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    // === MEMBUAT PENERIMAAN ===
    public function prosesPenerimaan(int $idpengadaan): bool
    {
        if (!isset($_SESSION['iduser'])) {
            throw new Exception("User belum login — iduser tidak ditemukan di session.");
        }

        $iduser = $_SESSION['iduser'];

        $stmt = $this->conn->prepare("CALL sp_proses_penerimaan_dari_pengadaan(?, ?)");

        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param("ii", $idpengadaan, $iduser);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    // === FINALISASI PENERIMAAN ===
    public function finalisasiPenerimaan(int $idpenerimaan, string $status): bool
    {
        $stmt = $this->conn->prepare("CALL sp_finalisasi_status_penerimaan(?, ?)");

        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param("is", $idpenerimaan, $status);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    // === GET Semua Data Pengadaan ===
    public function getAllPengadaan(): array
    {
        $result = $this->conn->query("SELECT * FROM view_pengadaan");

        if (!$result) {
            throw new Exception("Query failed: " . $this->conn->error);
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // === GET Detail Pengadaan by ID ===
    public function getDetailByPengadaanId(int $idpengadaan): array
    {
        $stmt = $this->conn->prepare("
            SELECT * FROM view_detail_pengadaan
            WHERE idpengadaan = ?
        ");

        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }

        $stmt->bind_param("i", $idpengadaan);
        $stmt->execute();

        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();
        return $data;
    }

    // === FIX: Ambil semua vendor aktif ===
    public function getAllVendor(): array
    {
        // PERBAIKAN DISINI:
        // Ganti 'status' menjadi 'status_text' karena di view namanya sudah berubah
        $query = "SELECT idvendor, nama_vendor 
                  FROM view_vendor 
                  WHERE status_text = 'Aktif'"; 
        
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // === Ambil semua barang aktif ===
    public function getAllBarang(): array
    {
        // Pastikan view_barang memiliki kolom 'status' (angka 1/0) atau 'status_text'
        // Jika error serupa muncul di sini, ganti 'status = 1' menjadi 'status_text = "Aktif"'
        $query = "SELECT idbarang, nama_barang, nama_satuan, harga 
                  FROM view_barang 
                  WHERE status = 1"; 
                  
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function hapusDetailPengadaan($iddetail)
    {
        $query = "DELETE FROM detail_pengadaan WHERE iddetail_pengadaan = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $iddetail);

        if (!$stmt->execute()) {
            throw new Exception("Gagal menghapus detail: " . $stmt->error);
        }

        $stmt->close();
    }

    public function deletePengadaan($idpengadaan)
    {
        $query = "DELETE FROM pengadaan WHERE idpengadaan = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $idpengadaan);
        return $stmt->execute();
    }
}
?>