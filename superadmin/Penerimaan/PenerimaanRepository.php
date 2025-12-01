<?php

class PenerimaanRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Finalisasi penerimaan via stored procedure
     */
    public function finalisasiPenerimaan(int $idpenerimaan): bool
    {
        if ($idpenerimaan <= 0) {
            throw new Exception("ID penerimaan tidak valid.");
        }

        $stmt = $this->conn->prepare("CALL finalisasi_status_penerimaan(?)");
        if (!$stmt) {
            throw new Exception("Gagal menyiapkan stored procedure: " . $this->conn->error);
        }

        $stmt->bind_param("i", $idpenerimaan);
        if (!$stmt->execute()) {
            throw new Exception("Gagal mengeksekusi finalisasi: " . $stmt->error);
        }

        // Bersihkan sisa result dari procedure
        while ($stmt->more_results() && $stmt->next_result()) {
        }
        $stmt->close();

        return true;
    }

    /**
     * Finalisasi semua penerimaan untuk satu pengadaan
     */
    public function finalisasiPengadaan(int $idpengadaan): void
    {
        $stmt = $this->conn->prepare("SELECT idpenerimaan FROM penerimaan WHERE idpengadaan = ?");
        $stmt->bind_param("i", $idpengadaan);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $this->finalisasiPenerimaan((int) $row['idpenerimaan']);
        }
        $stmt->close();
    }

    /**
     * Ambil header penerimaan
     */
    public function getHeader(int $idpenerimaan): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT 
                idpenerimaan,
                idpengadaan,
                created_at,
                status,
                status_text,
                iduser,
                nama_user
            FROM v_penerimaan
            WHERE idpenerimaan = ?
        ");
        if (!$stmt) {
            throw new Exception("Gagal menyiapkan query: " . $this->conn->error);
        }

        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return $data ?: null;
    }

    /**
     * Ambil detail penerimaan
     */
    public function getDetail(int $idpenerimaan): array
    {
        $stmt = $this->conn->prepare("
            SELECT 
                iddetail_penerimaan,
                idpenerimaan,
                idpengadaan,
                nama_vendor,
                nama_barang,
                jenis_barang,
                jumlah_terima,
                harga_satuan_terima,
                sub_total_terima
            FROM view_detail_penerimaan
            WHERE idpenerimaan = ?
        ");
        if (!$stmt) {
            throw new Exception("Gagal menyiapkan query: " . $this->conn->error);
        }

        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        return $data;
    }

    /**
     * Update jumlah_terima + sub_total
     * Hanya bisa diubah jika status < F
     */
    public function updateDetailJumlah(int $iddetail_penerimaan, int $jumlah_baru): bool
    {
        $stmtCheck = $this->conn->prepare("
            SELECT p.status, d.harga_satuan_terima
            FROM detail_penerimaan d
            JOIN penerimaan p ON p.idpenerimaan = d.idpenerimaan
            WHERE d.iddetail_penerimaan = ?
        ");
        $stmtCheck->bind_param("i", $iddetail_penerimaan);
        $stmtCheck->execute();
        $row = $stmtCheck->get_result()->fetch_assoc();
        $stmtCheck->close();

        if (!$row) {
            throw new Exception("Detail penerimaan tidak ditemukan.");
        }

        if ($row['status'] === 'F') {
            throw new Exception("Penerimaan sudah final, tidak bisa diubah.");
        }

        $harga = (float) $row['harga_satuan_terima'];
        $subtotal = $jumlah_baru * $harga;

        $stmtUpdate = $this->conn->prepare("
            UPDATE detail_penerimaan
            SET jumlah_terima = ?, sub_total_terima = ?
            WHERE iddetail_penerimaan = ?
        ");
        $stmtUpdate->bind_param("idi", $jumlah_baru, $subtotal, $iddetail_penerimaan);
        $success = $stmtUpdate->execute();
        $stmtUpdate->close();

        return $success;
    }

    /**
     * Buat penerimaan tambahan (menggunakan SP buat_penerimaan_tambahan)
     * Mengembalikan ID penerimaan baru
     */
    public function buatPenerimaanTambahan(int $idpengadaan_target, int $iduser_pembuat): int
    {
        // 1. Validasi ID Pengadaan target
        if ($idpengadaan_target <= 0) {
            throw new Exception("ID Pengadaan tidak valid.");
        }

        // 2. Panggil SP dengan DUA parameter yang benar (ID Pengadaan dan ID User)
        // SP Anda: CALL buat_penerimaan_tambahan(p_idpengadaan, p_iduser)
        $stmt = $this->conn->prepare("CALL buat_penerimaan_tambahan(?, ?)");

        if (!$stmt) {
            throw new Exception("Gagal menyiapkan procedure buat_penerimaan_tambahan: " . $this->conn->error);
        }

        // BIND DUA PARAMETER
        $stmt->bind_param("ii", $idpengadaan_target, $iduser_pembuat);

        // Eksekusi dan tangani error dari SP (misal: Pengadaan sudah selesai)
        if (!$stmt->execute()) {
            throw new Exception("Gagal mengeksekusi procedure: " . $stmt->error);
        }

        $result = $stmt->get_result();
        if (!$result) {
            // Perlu membersihkan sisa result sebelum melempar exception
            while ($stmt->more_results() && $stmt->next_result()) {
            }
            $stmt->close();
            throw new Exception("Tidak ada ID baru yang dikembalikan.");
        }

        $newId = $result->fetch_assoc()['id_penerimaan_baru'];

        // Bersihkan sisa result dari procedure
        while ($stmt->more_results() && $stmt->next_result()) {
        }
        $stmt->close();

        return (int) $newId;
    }

    /**
     * Insert detail penerimaan dari detail pengadaan
     * Digunakan saat membuat penerimaan pertama
     */
    public function insertDetailDariPengadaan(int $idpenerimaan, int $idpengadaan): void
    {
        $stmt = $this->conn->prepare("
            INSERT INTO detail_penerimaan (idpenerimaan, idbarang, jumlah_terima, harga_satuan_terima)
            SELECT 
                ?,
                dp.idbarang,
                0,
                dp.harga_satuan
            FROM detail_pengadaan dp
            WHERE dp.idpengadaan = ?
        ");
        
        if (!$stmt) {
            throw new Exception("Gagal menyiapkan query: " . $this->conn->error);
        }

        $stmt->bind_param("ii", $idpenerimaan, $idpengadaan);
        if (!$stmt->execute()) {
            throw new Exception("Gagal insert detail penerimaan: " . $stmt->error);
        }
        $stmt->close();
    }
}

