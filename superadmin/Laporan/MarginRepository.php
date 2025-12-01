<?php
require_once "../../koneksi.php";

class DataMargin
{
    private mysqli $conn;

    public function __construct()
    {
        $dbconn = new Koneksi();
        $this->conn = $dbconn->getConnection();
    }

    // 1. AMBIL SEMUA MARGIN (View: v_margin_penjualan)
    public function getAllMargins(): array
    {
        $sql = "SELECT * FROM v_margin_penjualan ORDER BY created_at DESC";
        $result = $this->conn->query($sql);
        $margins = [];

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Manual Mapping: Bikin status_raw dari text status_margin
                $row['status_raw'] = ($row['status_margin'] === 'Aktif') ? 1 : 0;
                $margins[] = $row;
            }
        }
        return $margins;
    }

    // 2. AMBIL HANYA MARGIN AKTIF (View: view_margin_aktif)
    public function getActiveMargins(): array
    {
        $sql = "SELECT * FROM view_margin_aktif ORDER BY created_at DESC";
        $result = $this->conn->query($sql);
        $margins = [];

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // === PERBAIKAN DISINI ===
                // Kita tambahkan logic mapping yang sama agar 'status_raw' tersedia
                $row['status_raw'] = ($row['status_margin'] === 'Aktif') ? 1 : 0;
                $margins[] = $row;
            }
        }
        
        return $margins;
    }

    // 3. AMBIL SINGLE DATA BY ID (Untuk Edit Form)
    public function getMarginById(int $id): ?array
    {
        $sql = "SELECT * FROM v_margin_penjualan WHERE idmargin_penjualan = ?";
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) return null;

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            // Manual Mapping untuk Form Edit
            $data['status_raw'] = ($data['status_margin'] === 'Aktif') ? 1 : 0;
            return $data;
        }

        return null;
    }

    // 4. CREATE (SP: sp_set_margin_aktif)
    public function createMargin(float $persen, ?int $iduser): bool
    {
        if (is_null($iduser)) {
            $stmt = $this->conn->prepare("CALL sp_set_margin_aktif(?, NULL)");
            if (!$stmt) return false;
            $stmt->bind_param("d", $persen);
        } else {
            $stmt = $this->conn->prepare("CALL sp_set_margin_aktif(?, ?)");
            if (!$stmt) return false;
            $stmt->bind_param("di", $persen, $iduser);
        }

        $success = $stmt->execute();
        while ($this->conn->more_results() && $this->conn->next_result()); 
        $stmt->close();

        return $success;
    }

    // 5. UPDATE (SP: sp_update_margin)
    public function updateMargin(int $idmargin, float $persen, int $status): bool
    {
        $stmt = $this->conn->prepare("CALL sp_update_margin(?, ?, ?)");
        if (!$stmt) return false;

        $stmt->bind_param("idi", $idmargin, $persen, $status);

        $success = $stmt->execute();
        while ($this->conn->more_results() && $this->conn->next_result());
        $stmt->close();

        return $success;
    }

    // 6. DELETE (SP: sp_delete_margin)
    public function deleteMargin(int $idmargin): bool
    {
        $stmt = $this->conn->prepare("CALL sp_delete_margin(?)");
        if (!$stmt) return false;

        $stmt->bind_param("i", $idmargin);

        $success = $stmt->execute();
        while ($this->conn->more_results() && $this->conn->next_result());
        $stmt->close();

        return $success;
    }
}
?>