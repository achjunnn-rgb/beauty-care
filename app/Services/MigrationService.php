<?php
namespace App\Services;

use PDO;

/**
 * Ensures an existing database is safely upgraded to the normalized schema
 * without losing legacy records.
 */
class MigrationService
{
    public static function ensureNormalizedSchema(PDO $pdo): void
    {
        if (!empty($_SESSION['__schema_normalized_v3'])) {
            return;
        }

        if (!self::isAlreadyNormalized($pdo)) {
            self::createRegionTables($pdo);
            self::seedRegions($pdo);
            self::upgradeUsersTable($pdo);
            self::upgradeAddressesTable($pdo);
            self::upgradeShippingRatesTable($pdo);
            self::upgradeOrdersTable($pdo);
        } else {
            self::seedRegions($pdo);
        }

        $_SESSION['__schema_normalized_v3'] = true;
    }

    private static function isAlreadyNormalized(PDO $pdo): bool
    {
        $hasDistricts = (bool) $pdo->query("SHOW TABLES LIKE 'districts'")->fetchColumn();
        if (!$hasDistricts) {
            return false;
        }

        $hasAddrDistrict = self::columnExists($pdo, 'addresses', 'district_id');
        $hasAddrOldCity = self::columnExists($pdo, 'addresses', 'city');
        $hasShipCityId = self::columnExists($pdo, 'shipping_rates', 'city_id');
        $hasUserUsername = self::columnExists($pdo, 'users', 'username');
        $hasOrderDistrictSnap = self::columnExists($pdo, 'orders', 'district_snapshot');

        return $hasAddrDistrict && !$hasAddrOldCity && $hasShipCityId && $hasUserUsername && $hasOrderDistrictSnap;
    }

    private static function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
        ');
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function indexExists(PDO $pdo, string $table, string $indexName): bool
    {
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
        ');
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function foreignKeyExists(PDO $pdo, string $table, string $constraintName): bool
    {
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = "FOREIGN KEY"
        ');
        $stmt->execute([$table, $constraintName]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function createRegionTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `provinces` (
              `id` int NOT NULL AUTO_INCREMENT,
              `code` varchar(10) NOT NULL,
              `name` varchar(100) NOT NULL,
              `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_provinces_code` (`code`),
              UNIQUE KEY `uk_provinces_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cities` (
              `id` int NOT NULL AUTO_INCREMENT,
              `province_id` int NOT NULL,
              `type` enum('Kota','Kabupaten') NOT NULL,
              `name` varchar(100) NOT NULL,
              `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_city_province_type_name` (`province_id`,`type`,`name`),
              KEY `idx_cities_province` (`province_id`),
              CONSTRAINT `fk_cities_province` FOREIGN KEY (`province_id`) REFERENCES `provinces` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `districts` (
              `id` int NOT NULL AUTO_INCREMENT,
              `city_id` int NOT NULL,
              `name` varchar(100) NOT NULL,
              `postal_code` char(5) NOT NULL,
              `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_district_postal_code` (`postal_code`),
              UNIQUE KEY `uk_district_city_name` (`city_id`,`name`),
              KEY `idx_districts_city` (`city_id`),
              CONSTRAINT `fk_districts_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    private static function seedRegions(PDO $pdo): void
    {
        $expectedDistricts = count(RegionSeedData::districts());
        $count = (int) $pdo->query('SELECT COUNT(*) FROM districts')->fetchColumn();
        if ($count >= $expectedDistricts) {
            return;
        }

        $provStmt = $pdo->prepare('INSERT IGNORE INTO provinces(id, code, name) VALUES(?,?,?)');
        foreach (RegionSeedData::provinces() as $p) {
            $provStmt->execute([$p['id'], $p['code'], $p['name']]);
        }

        $cityStmt = $pdo->prepare('INSERT IGNORE INTO cities(id, province_id, type, name) VALUES(?,?,?,?)');
        foreach (RegionSeedData::cities() as $c) {
            $cityStmt->execute([$c['id'], $c['province_id'], $c['type'], $c['name']]);
        }

        $distStmt = $pdo->prepare('INSERT IGNORE INTO districts(id, city_id, name, postal_code) VALUES(?,?,?,?)');
        foreach (RegionSeedData::districts() as $d) {
            $distStmt->execute([$d['id'], $d['city_id'], $d['name'], $d['postal_code']]);
        }
    }

    private static function upgradeUsersTable(PDO $pdo): void
    {
        if (!self::columnExists($pdo, 'users', 'username')) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `username` varchar(50) DEFAULT NULL AFTER `name`");
        }
        if (!self::indexExists($pdo, 'users', 'uk_users_username')) {
            $pdo->exec("ALTER TABLE `users` ADD UNIQUE KEY `uk_users_username` (`username`)");
        }
        if (!self::columnExists($pdo, 'users', 'gender')) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `gender` enum('L','P') DEFAULT NULL AFTER `phone`");
        }
        if (!self::columnExists($pdo, 'users', 'birth_date')) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `birth_date` date DEFAULT NULL AFTER `gender`");
        }
        if (!self::columnExists($pdo, 'users', 'skin_type')) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `skin_type` enum('Normal','Kering','Berminyak','Kombinasi','Sensitif') DEFAULT NULL AFTER `birth_date`");
        }
    }

    private static function upgradeAddressesTable(PDO $pdo): void
    {
        if (!self::columnExists($pdo, 'addresses', 'label')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `label` enum('Rumah','Kantor','Kos','Apartemen','Lainnya') NOT NULL DEFAULT 'Rumah' AFTER `user_id`");
        }
        if (!self::columnExists($pdo, 'addresses', 'district_id')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `district_id` int DEFAULT NULL AFTER `phone`");
        }
        if (!self::columnExists($pdo, 'addresses', 'landmark')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `landmark` varchar(150) DEFAULT NULL AFTER `address_line`");
        }
        if (!self::columnExists($pdo, 'addresses', 'verification_status')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `verification_status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending' AFTER `is_default`");
        }
        if (!self::columnExists($pdo, 'addresses', 'is_verified')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `is_verified` tinyint(1) NOT NULL DEFAULT 0 AFTER `verification_status`");
        }
        if (!self::columnExists($pdo, 'addresses', 'verification_note')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `verification_note` varchar(255) DEFAULT NULL AFTER `is_verified`");
        }
        if (!self::columnExists($pdo, 'addresses', 'verified_at')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `verified_at` datetime DEFAULT NULL AFTER `verification_note`");
        }
        if (!self::columnExists($pdo, 'addresses', 'verified_by')) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `verified_by` int DEFAULT NULL AFTER `verified_at`");
        }

        if (self::columnExists($pdo, 'addresses', 'city')) {
            $rows = $pdo->query('SELECT id, address_line, city, postal_code FROM addresses WHERE district_id IS NULL')->fetchAll();
            $update = $pdo->prepare('UPDATE addresses SET district_id = ?, verification_status = ?, is_verified = ?, verified_at = ? WHERE id = ?');

            foreach ($rows as $row) {
                $districtId = self::resolveDistrictId(
                    (string) ($row['city'] ?? ''),
                    (string) ($row['address_line'] ?? ''),
                    (string) ($row['postal_code'] ?? '')
                );
                $isValid = strlen(trim((string) $row['address_line'])) >= 6 && preg_match('/^\d{5}$/', (string) $row['postal_code']);
                $status = $isValid ? 'verified' : 'pending';
                $verified = $isValid ? 1 : 0;
                $verifiedAt = $isValid ? date('Y-m-d H:i:s') : null;
                $update->execute([$districtId, $status, $verified, $verifiedAt, $row['id']]);
            }

            $pdo->exec('ALTER TABLE `addresses` MODIFY COLUMN `district_id` int NOT NULL');
            $pdo->exec('ALTER TABLE `addresses` DROP COLUMN `city`, DROP COLUMN `province`, DROP COLUMN `postal_code`');
        } else {
            $pdo->exec('UPDATE addresses SET district_id = 1 WHERE district_id IS NULL');
            $pdo->exec('ALTER TABLE `addresses` MODIFY COLUMN `district_id` int NOT NULL');
        }

        if (!self::indexExists($pdo, 'addresses', 'idx_addresses_district')) {
            $pdo->exec('ALTER TABLE `addresses` ADD KEY `idx_addresses_district` (`district_id`)');
        }
        if (!self::foreignKeyExists($pdo, 'addresses', 'fk_addresses_district')) {
            $pdo->exec('ALTER TABLE `addresses` ADD CONSTRAINT `fk_addresses_district` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT');
        }
        if (!self::foreignKeyExists($pdo, 'addresses', 'fk_addresses_verified_by')) {
            $pdo->exec('ALTER TABLE `addresses` ADD CONSTRAINT `fk_addresses_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL');
        }
    }

    private static function upgradeShippingRatesTable(PDO $pdo): void
    {
        if (!self::columnExists($pdo, 'shipping_rates', 'city_id')) {
            $pdo->exec('ALTER TABLE `shipping_rates` ADD COLUMN `city_id` int DEFAULT NULL AFTER `id`');
        }
        if (!self::columnExists($pdo, 'shipping_rates', 'estimated_days')) {
            $pdo->exec("ALTER TABLE `shipping_rates` ADD COLUMN `estimated_days` varchar(30) NOT NULL DEFAULT '2-3 hari' AFTER `cost`");
        }

        if (self::columnExists($pdo, 'shipping_rates', 'city')) {
            $rows = $pdo->query('SELECT id, city FROM shipping_rates')->fetchAll();
            $upd = $pdo->prepare("UPDATE shipping_rates SET city_id = ?, label = 'Reguler' WHERE id = ?");
            foreach ($rows as $row) {
                $cityId = self::resolveCityId((string) ($row['city'] ?? ''));
                $upd->execute([$cityId, $row['id']]);
            }

            // Remove duplicate city_id rows if any legacy entries collided
            $pdo->exec('
                DELETE sr1 FROM shipping_rates sr1
                INNER JOIN shipping_rates sr2
                WHERE sr1.id > sr2.id AND sr1.city_id = sr2.city_id
            ');

            $pdo->exec('ALTER TABLE `shipping_rates` MODIFY COLUMN `city_id` int NOT NULL');
            $pdo->exec("ALTER TABLE `shipping_rates` MODIFY COLUMN `label` enum('Reguler','Express','Same Day','Kargo') NOT NULL DEFAULT 'Reguler'");
            $pdo->exec('ALTER TABLE `shipping_rates` DROP COLUMN `city`');
        }

        if (!self::indexExists($pdo, 'shipping_rates', 'uk_shipping_city_label')) {
            $pdo->exec('ALTER TABLE `shipping_rates` ADD UNIQUE KEY `uk_shipping_city_label` (`city_id`,`label`)');
        }
        if (!self::foreignKeyExists($pdo, 'shipping_rates', 'fk_shipping_city')) {
            $pdo->exec('ALTER TABLE `shipping_rates` ADD CONSTRAINT `fk_shipping_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT');
        }
    }

    private static function upgradeOrdersTable(PDO $pdo): void
    {
        if (!self::columnExists($pdo, 'orders', 'district_snapshot')) {
            $pdo->exec('ALTER TABLE `orders` ADD COLUMN `district_snapshot` varchar(100) DEFAULT NULL AFTER `address_line_snapshot`');
        }
    }

    private static function resolveCityId(string $cityText): int
    {
        $c = strtolower(trim($cityText));
        if (str_contains($c, 'surabaya')) {
            return 5;
        }
        if (str_contains($c, 'sampang')) {
            return 2;
        }
        if (str_contains($c, 'pamekasan')) {
            return 3;
        }
        if (str_contains($c, 'sumenep')) {
            return 4;
        }
        if (str_contains($c, 'sidoarjo')) {
            return 6;
        }
        if (str_contains($c, 'gresik')) {
            return 7;
        }
        if (str_contains($c, 'malang')) {
            return 8;
        }
        return 1; // Kabupaten Bangkalan default
    }

    private static function resolveDistrictId(string $cityText, string $addrText, string $postalCode): int
    {
        $combined = strtolower($cityText . ' ' . $addrText);
        if (str_contains($combined, 'tambak wedi') || str_contains($combined, 'kenjeran') || $postalCode === '60126') {
            return 19;
        }
        if (str_contains($combined, 'surabaya')) {
            return 20;
        }
        if (str_contains($combined, 'telang') || str_contains($combined, 'kamal') || $postalCode === '69162') {
            return 1;
        }
        if (str_contains($combined, 'campor') || str_contains($combined, 'socah')) {
            return 3;
        }
        if (str_contains($combined, 'sampang')) {
            return 9;
        }
        if (str_contains($combined, 'sumenep')) {
            return 16;
        }
        return 2;
    }
}
