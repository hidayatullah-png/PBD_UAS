<?php
class Barang {
    private mysqli $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // CREATE
    public function create(int $idsatuan, string $jenis, string $nama, string $status_text, int $harga): bool {
        $stmt = $this->conn->prepare("CALL createBarang(?, ?, ?, ?, ?)");
        $stmt->bind_param("isssi", $idsatuan, $jenis, $nama, $status_text, $harga);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    // READ (SEMUA DATA - Termasuk Nonaktif)
    public function getAll(): array {
        $sql = "SELECT * FROM view_barang ORDER BY idbarang ASC";
        $result = $this->conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // ✅ READ (KHUSUS BARANG AKTIF) - Tambahan Baru
    public function getBarangAktif(): array {
        // Mengambil dari VIEW khusus barang aktif yang kamu lampirkan
        $sql = "SELECT * FROM view_barang_aktif ORDER BY nama_barang ASC";
        $result = $this->conn->query($sql);
        
        // Kembalikan array kosong jika gagal/kosong, atau array data jika ada
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // UPDATE
    public function update(int $idbarang, int $idsatuan, string $jenis, string $nama, string $status_text, int $harga): bool {
        $stmt = $this->conn->prepare("CALL updateBarang(?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssi", $idbarang, $idsatuan, $jenis, $nama, $status_text, $harga);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    // DELETE
    public function delete(int $idbarang): bool {
        $stmt = $this->conn->prepare("CALL deleteBarang(?)");
        $stmt->bind_param("i", $idbarang);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }
}
?>