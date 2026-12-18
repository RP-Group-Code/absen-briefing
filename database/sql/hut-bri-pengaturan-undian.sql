-- MySQL / MariaDB. Pilih database Laravel yang berisi hadiah_undi dan migrations.
-- Kedua ejaan Doorprize akan diatur ke mode seluruh kategori setiap kali skrip dijalankan.
CREATE TABLE IF NOT EXISTS undian_category_modes (
    kategori VARCHAR(255) NOT NULL PRIMARY KEY,
    `mode` VARCHAR(16) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO undian_category_modes (kategori, `mode`)
VALUES ('doorprize', 'category'), ('door prize', 'category')
ON DUPLICATE KEY UPDATE `mode` = 'category';

-- Catat hanya migrasi yang belum terdaftar agar Laravel tidak menjalankannya lagi.
SET @batch_undian = (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations);

INSERT INTO migrations (migration, batch)
SELECT '2026_12_19_000001_create_undian_category_modes_table', @batch_undian
FROM migrations
WHERE migration = '2026_12_19_000001_create_undian_category_modes_table'
HAVING COUNT(*) = 0;

INSERT INTO migrations (migration, batch)
SELECT '2026_12_19_000002_enable_doorprize_category_draw', @batch_undian
FROM migrations
WHERE migration = '2026_12_19_000002_enable_doorprize_category_draw'
HAVING COUNT(*) = 0;

COMMIT;

SELECT kategori, `mode` FROM undian_category_modes ORDER BY kategori;
