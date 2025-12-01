<?php
// File: KartuStokRepository.php
// Asumsi Koneksi.php sudah tersedia di path yang sesuai

class KartuStokRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Mengambil daftar semua barang untuk dropdown filter.
     */
    public function getAllBarang(): array
    {
        $stmt = $this->conn->query("SELECT idbarang, nama, jenis FROM barang ORDER BY nama ASC");
        return $stmt ? $stmt->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Mengambil nama barang berdasarkan ID Barang.
     * @param int $idbarang ID Barang yang dicari.
     * @return array|null Data barang (idbarang, nama, jenis) atau null jika tidak ditemukan.
     */
    public function getNamaBarangById(int $idbarang): ?array
    {
        $stmt = $this->conn->prepare("SELECT idbarang, nama, jenis FROM barang WHERE idbarang = ?");
        $stmt->bind_param("i", $idbarang);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $result;
    }

    /**
     * Mengambil data kartu stok berdasarkan ID Barang dan filter jenis transaksi.
     * @param int $idbarang ID Barang yang dicari.
     * @param string $jenisTransaksiFilter Filter jenis transaksi ('M' atau 'K').
     * @return array Data riwayat kartu stok.
     */
    public function getKartuStokByBarang(int $idbarang, string $jenisTransaksiFilter = ''): array
    {
        if ($idbarang <= 0) {
            return [];
        }
        
        $sql = "
            SELECT idkartu_stok, created_at, jenis_transaksi, masuk, keluar, stok, idtransaksi
            FROM view_kartu_stok
            WHERE idbarang = ?
        ";
        
        $params = [$idbarang];
        $types = "i";

        if ($jenisTransaksiFilter === 'M' || $jenisTransaksiFilter === 'K') {
            $sql .= " AND jenis_transaksi_raw = ?"; // Asumsi Anda menambahkan kolom 'jenis_transaksi_raw' di view
            $params[] = $jenisTransaksiFilter;
            $types .= "s";
        }
        
        $sql .= " ORDER BY created_at ASC";

        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            // Menggunakan call_user_func_array untuk bind_param dinamis
            $bindParams = array_merge([$types], $params);
            $stmt->bind_param(...$bindParams);
        }
        
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        return $data;
    }

    /**
     * Mengambil semua data kartu stok dari semua barang dengan filter opsional.
     * @param string $jenisTransaksiFilter Filter jenis transaksi ('M' atau 'K').
     * @return array Data riwayat kartu stok untuk semua barang.
     */
    public function getAllKartuStok(string $jenisTransaksiFilter = ''): array
    {
        $sql = "
            SELECT 
                k.idkartu_stok, 
                k.idbarang, 
                b.nama, 
                k.jenis_transaksi, 
                k.masuk, 
                k.keluar, 
                k.stok, 
                k.idtransaksi, 
                k.created_at
            FROM view_kartu_stok k
            JOIN barang b ON k.idbarang = b.idbarang
            WHERE 1=1
        ";
        
        $params = [];
        $types = "";

        if ($jenisTransaksiFilter === 'M' || $jenisTransaksiFilter === 'K') {
            $sql .= " AND k.jenis_transaksi_raw = ?";
            $params[] = $jenisTransaksiFilter;
            $types .= "s";
        }
        
        $sql .= " ORDER BY k.created_at ASC";

        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            $bindParams = array_merge([$types], $params);
            $stmt->bind_param(...$bindParams);
        }
        
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        return $data;
    }
}