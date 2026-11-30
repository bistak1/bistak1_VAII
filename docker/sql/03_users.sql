CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` VARCHAR(20) NOT NULL DEFAULT 'user'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`name`, `email`, `password`, `role`)
VALUES ('Administrátor CARENT', 'admin@carent.sk', '$2y$12$bjj/wrwA62wnmatrP8wZJOV5uTDGVjeDhpvFmHDu22RdEFIfliNrq', 'admin'),
       ('Martin Kováč', 'user@carent.sk', '$2y$12$jdijh/E5BdwzDpdYVjvfaewbbI46bOmy0hH1KpmtY0wqTVbMM0rPy', 'user');

ALTER TABLE `reservations`
    ADD COLUMN `user_id` INT NULL AFTER `car`,
    ADD CONSTRAINT `fk_reservations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE;

UPDATE `reservations` SET `user_id` = 2 WHERE `id` IN (1, 2);
UPDATE `reservations` SET `user_id` = 1 WHERE `id` = 3;
