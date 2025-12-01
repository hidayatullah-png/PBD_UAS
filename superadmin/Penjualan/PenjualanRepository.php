<?php
require_once '../../koneksi.php';

class PenjualanRepository
{
    private mysqli $db;

    public function __construct()
    {
        $koneksi = new Koneksi();
        $this->db = $koneksi->getConnection();
    }

    // ==========================================
    // BAGIAN BARANG
    // ==========================================
    public function getAllBarang()
    {
        $sql = "SELECT * FROM view_barang ORDER BY nama_barang ASC";
        $result = $this->db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getBarangById($id)
    {
        $sql = "SELECT *, hitung_harga_jual_dengan_margin(idbarang) as harga_jual 
                FROM view_barang WHERE idbarang = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ==========================================
    // BAGIAN TRANSAKSI / PENJUALAN
    // ==========================================
    public function createTransaksi($idUser, $idMargin, $items)
    {
        $this->db->begin_transaction();

        try {
            // 1. Insert Header (Nilai 0 dulu, Trigger akan update otomatis)
            $sqlHead = "INSERT INTO penjualan (iduser, idmargin_penjualan, subtotal_nilai, ppn, total_nilai, created_at) 
                        VALUES (?, ?, 0, 0, 0, NOW())";
            $stmtHead = $this->db->prepare($sqlHead);
            $stmtHead->bind_param("ii", $idUser, $idMargin);
            $stmtHead->execute();

            $idPenjualan = $this->db->insert_id;

            // 2. Siapkan statement Detail SAJA
            // (Procedure dihapus karena sudah ditangani Trigger Database)
            $sqlDetail = "INSERT INTO detail_penjualan (idpenjualan, idbarang, harga_satuan, jumlah, subtotal) VALUES (?, ?, ?, ?, ?)";
            $stmtDetail = $this->db->prepare($sqlDetail);

            // 3. Loop Barang
            foreach ($items as $item) {
                $idBarang = (int) $item['idbarang'];
                $qty = (int) $item['qty'];
                $harga = (double) $item['harga'];
                $subtotal = $harga * $qty;

                // Insert Detail
                // Saat execute ini, Trigger 'tr_after_insert...' di DB akan jalan otomatis:
                // 1. Potong Stok
                // 2. Update Total Harga di Header
                $stmtDetail->bind_param("iidid", $idPenjualan, $idBarang, $harga, $qty, $subtotal);

                if (!$stmtDetail->execute()) {
                    throw new Exception("Gagal input detail barang ID: $idBarang");
                }
            }

            // 4. Commit
            $this->db->commit();
            return ["status" => true, "id" => $idPenjualan, "msg" => "Transaksi Berhasil Disimpan!"];

        } catch (Exception $e) {
            $this->db->rollback();
            return ["status" => false, "msg" => "Gagal: " . $e->getMessage()];
        }
    }

    // Margin aktif (Untuk Dropdown)
    public function getAllMargins()
    {
        // Pastikan view_margin_aktif sudah dibuat di database (dari langkah sebelumnya)
        $sql = "SELECT * FROM view_margin_aktif ORDER BY created_at DESC";
        $result = $this->db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    public function getAllPenjualan()
    {
        $sql = "SELECT 
                    p.idpenjualan,
                    p.created_at,
                    p.subtotal_nilai,
                    p.ppn,
                    p.total_nilai,
                    u.username AS nama_kasir,
                    m.persen AS margin_persen
                FROM penjualan p
                JOIN user u ON p.iduser = u.iduser
                LEFT JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
                ORDER BY p.created_at DESC";

        $result = $this->db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    public function getDetailPenjualan($idpenjualan)
    {
        $sql = "SELECT 
                    dp.iddetail_penjualan,
                    b.nama AS nama_barang,
                    dp.jumlah,
                    dp.harga_satuan,
                    dp.subtotal
                FROM detail_penjualan dp
                JOIN barang b ON dp.idbarang = b.idbarang
                WHERE dp.idpenjualan = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $idpenjualan);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>