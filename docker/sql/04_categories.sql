CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`name`, `description`)
VALUES ('Kombi', 'Priestranné vozidlá na rodinné výlety aj dlhšie trasy'),
       ('SUV', 'Vyšší posed, pohon všetkých kolies a komfort do každého terénu'),
       ('Sedan', 'Reprezentatívne a pohodlné vozidlá na pracovné cesty aj víkendy'),
       ('Kupé', 'Dynamické športové vozidlá s dôrazom na dizajn a jazdné vlastnosti'),
       ('Superšport', 'Extrémny výkon a zážitková jazda pre náročných vodičov');

ALTER TABLE `cars`
    ADD COLUMN `category_id` INT NULL AFTER `title`,
    ADD CONSTRAINT `fk_cars_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE;

UPDATE `cars` SET `category_id` = 1 WHERE `id` = 1;
UPDATE `cars` SET `category_id` = 2 WHERE `id` = 2;
UPDATE `cars` SET `category_id` = 3 WHERE `id` = 3;
UPDATE `cars` SET `category_id` = 4 WHERE `id` IN (4, 5);
UPDATE `cars` SET `category_id` = 5 WHERE `id` = 6;
