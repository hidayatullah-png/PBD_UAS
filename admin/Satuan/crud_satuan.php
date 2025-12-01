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
}
?>