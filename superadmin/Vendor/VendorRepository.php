<?php
class VendorRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Mengambil semua data vendor dari VIEW (Format Text: Aktif/Nonaktif)
     * Digunakan untuk tampilan Tabel Utama
     */
    public function getAllVendors($onlyActive = false): array
    {
        // Ambil semua kolom (*) karena view sudah kita lengkapi dengan raw data
        $sql = "SELECT * FROM view_vendor";

        if ($onlyActive) {
            $sql .= " WHERE status_raw = 'A'"; // Gunakan status_raw untuk filter
        }

        $sql .= " ORDER BY status_raw ASC";

        $vendors = [];
        if ($result = $this->conn->query($sql)) {
            while ($row = $result->fetch_assoc()) {
                $vendors[] = $row;
            }
        }
        return $vendors;
    }

    /**
     * Mengambil hanya vendor AKTIF dari VIEW
     * Digunakan untuk Dropdown di Form Pengadaan/Transaksi
     */
    public function getActiveVendors(): array
    {
        $sql = "SELECT * FROM view_vendor_aktif ORDER BY nama_vendor ASC";
        $result = $this->conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Mengambil 1 data vendor berdasarkan ID (Data Mentah)
     * Digunakan untuk mengisi Form Edit (agar value 'A', 'N', '1', '0' terbaca)
     */
    public function getVendorById(int $id): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM vendor WHERE idvendor = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc(); // Kembalikan null jika tidak ditemukan
    }

    /**
     * CREATE: Menambah Vendor Baru (Panggil SP createVendor)
     * Params: nama (string), badan_hukum ('1'/'0'), status ('A'/'N')
     */
    public function create(string $nama, string $badan_hukum, string $status): bool
    {
        $stmt = $this->conn->prepare("CALL createVendor(?, ?, ?)");
        // sss = string, string, string
        $stmt->bind_param("sss", $nama, $badan_hukum, $status);

        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    /**
     * UPDATE: Mengubah Data Vendor (Panggil SP updateVendor)
     * Params: id (int), nama (string), badan_hukum ('1'/'0'), status ('A'/'N')
     */
    public function update(int $id, string $nama, string $badan_hukum, string $status): bool
    {
        $stmt = $this->conn->prepare("CALL updateVendor(?, ?, ?, ?)");
        // isss = int, string, string, string
        $stmt->bind_param("isss", $id, $nama, $badan_hukum, $status);

        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    /**
     * DELETE: Menghapus Vendor (Panggil SP deleteVendor)
     */
    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("CALL deleteVendor(?)");
        // i = int
        $stmt->bind_param("i", $id);

        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }
}
?>