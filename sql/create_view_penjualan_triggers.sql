-- SQL to (re)create view `view_penjualan` and triggers for penjualan/detail_penjualan
-- Review the content before running. Requires appropriate privileges.

USE `uts`;

-- Make sure dependent function exists: GETMARGINAKTIF()
-- If GETMARGINAKTIF does not exist, create or remove its usage in the SELECT below.

DROP VIEW IF EXISTS view_penjualan;
CREATE OR REPLACE VIEW view_penjualan AS
SELECT 
    p.idpenjualan AS idpenjualan,
    p.created_at AS tanggal_penjualan,
    u.iduser AS iduser,
    u.username AS nama_user,
    m.idmargin_penjualan AS idmargin_penjualan,
    m.persen AS margin_persen,
    m.status AS status_margin,
    CASE WHEN m.status = 1 THEN 'Aktif' ELSE 'Nonaktif' END AS status_margin_text,
    GETMARGINAKTIF() AS margin_berlaku,
    p.subtotal_nilai AS subtotal_nilai,
    p.ppn AS ppn,
    p.total_nilai AS total_nilai,
    COALESCE(p.status, 'D') AS status
FROM penjualan p
JOIN `user` u ON p.iduser = u.iduser
LEFT JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
ORDER BY p.created_at DESC;

-- DROP triggers if they exist to avoid duplicate-names error
DROP TRIGGER IF EXISTS tr_after_insert_detail_penjualan;
DROP TRIGGER IF EXISTS tr_after_update_detail_penjualan;
DROP TRIGGER IF EXISTS tr_after_delete_detail_penjualan;

DELIMITER $$

CREATE TRIGGER tr_after_insert_detail_penjualan
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    UPDATE penjualan p
    JOIN (
        SELECT idpenjualan, SUM(subtotal) AS subtotal
        FROM detail_penjualan
        WHERE idpenjualan = NEW.idpenjualan
    ) d ON p.idpenjualan = d.idpenjualan
    SET p.subtotal_nilai = d.subtotal,
        p.ppn = d.subtotal * 0.10,
        p.total_nilai = d.subtotal * 1.10;
END $$

CREATE TRIGGER tr_after_update_detail_penjualan
AFTER UPDATE ON detail_penjualan
FOR EACH ROW
BEGIN
    UPDATE penjualan p
    JOIN (
        SELECT idpenjualan, SUM(subtotal) AS subtotal
        FROM detail_penjualan
        WHERE idpenjualan = NEW.idpenjualan
    ) d ON p.idpenjualan = d.idpenjualan
    SET p.subtotal_nilai = d.subtotal,
        p.ppn = d.subtotal * 0.10,
        p.total_nilai = d.subtotal * 1.10;
END $$

CREATE TRIGGER tr_after_delete_detail_penjualan
AFTER DELETE ON detail_penjualan
FOR EACH ROW
BEGIN
    UPDATE penjualan p
    JOIN (
        SELECT idpenjualan, COALESCE(SUM(subtotal), 0) AS subtotal
        FROM detail_penjualan
        WHERE idpenjualan = OLD.idpenjualan
    ) d ON p.idpenjualan = d.idpenjualan
    SET p.subtotal_nilai = d.subtotal,
        p.ppn = d.subtotal * 0.10,
        p.total_nilai = d.subtotal * 1.10;
END $$

DELIMITER ;

-- End of script
