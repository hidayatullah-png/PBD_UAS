-- SQL to create function, procedure and views for margin & detail_penjualan
-- Review before running. Replace database name if needed.

USE `uts`;

DELIMITER $$

-- Function to get active margin
DROP FUNCTION IF EXISTS getMarginAktif$$
CREATE FUNCTION getMarginAktif() RETURNS DECIMAL(5,2)
DETERMINISTIC
BEGIN
    DECLARE v_margin DECIMAL(5,2) DEFAULT 0;

    SELECT persen INTO v_margin
    FROM margin_penjualan
    WHERE status = 1
    ORDER BY updated_at DESC
    LIMIT 1;

    RETURN IFNULL(v_margin, 0);
END$$

-- Procedure to set active margin
DROP PROCEDURE IF EXISTS sp_set_margin_aktif$$
CREATE PROCEDURE sp_set_margin_aktif(
    IN p_persen DOUBLE,
    IN p_iduser INT
)
BEGIN
    -- 1. Nonaktifkan semua margin sebelumnya
    UPDATE margin_penjualan
    SET status = 0;

    -- 2. Tambahkan margin baru & langsung aktif
    INSERT INTO margin_penjualan (persen, status, iduser, created_at, updated_at)
    VALUES (p_persen, 1, p_iduser, NOW(), NOW());
END$$

DELIMITER ;

-- Views (v_margin_penjualan and view_detail_penjualan)
DROP VIEW IF EXISTS v_margin_penjualan;
CREATE VIEW v_margin_penjualan AS
SELECT
    mp.idmargin_penjualan AS idmargin_penjualan,
    mp.persen AS margin_persen,
    (CASE WHEN mp.status = 1 THEN 'Aktif' ELSE 'Nonaktif' END) AS status_margin,
    mp.created_at AS created_at,
    mp.updated_at AS updated_at,
    mp.iduser AS iduser,
    u.username AS dibuat_oleh,
    r.nama_role AS role_user
FROM margin_penjualan mp
LEFT JOIN `user` u ON mp.iduser = u.iduser
LEFT JOIN role r ON u.idrole = r.idrole
ORDER BY mp.created_at DESC;

DROP VIEW IF EXISTS view_detail_penjualan;
CREATE VIEW view_detail_penjualan AS
SELECT
    d.iddetail_penjualan AS iddetail_penjualan,
    d.idpenjualan AS idpenjualan,
    b.nama AS nama_barang,
    b.jenis AS jenis,
    d.harga_satuan AS harga_satuan,
    d.jumlah AS jumlah,
    d.subtotal AS subtotal
FROM detail_penjualan d
JOIN barang b ON d.idbarang = b.idbarang
ORDER BY d.idpenjualan, d.iddetail_penjualan;

-- End of script
