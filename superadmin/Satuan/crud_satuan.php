<?php
require_once "../../koneksi.php";

class SatuanRepository
{
    private mysqli $conn;

    public function __construct()
    {
        $dbconn = new Koneksi();
        $this->conn = $dbconn->getConnection();
    }

    // Ambil semua data (Opsional: Filter Aktif)
    public function getAllSatuan($showAll = false): array
    {

        if ($showAll) {

            $sql = "SELECT idsatuan, nama_satuan, status AS status_raw FROM satuan ORDER BY status DESC, nama_satuan ASC";
        } else {

            $sql = "SELECT idsatuan, nama_satuan, status AS status_raw FROM satuan WHERE status = 1 ORDER BY nama_satuan ASC";
        }

        $result = $this->conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
    public function create(string $nama, int $status): bool
    {
        $stmt = $this->conn->prepare("CALL createSatuan(?, ?)");
        $stmt->bind_param("si", $nama, $status);
        return $stmt->execute();
    }

    public function update(int $id, string $nama, int $status): bool
    {
        $stmt = $this->conn->prepare("CALL updateSatuan(?, ?, ?)");
        $stmt->bind_param("isi", $id, $nama, $status);
        return $stmt->execute();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("CALL deleteSatuan(?)");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
?>