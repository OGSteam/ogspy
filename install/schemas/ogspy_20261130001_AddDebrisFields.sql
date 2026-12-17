CREATE TABLE IF NOT EXISTS `ogspy_game_debris_field`
(
    `galaxy`           SMALLINT UNSIGNED NOT NULL,
    `system`           SMALLINT UNSIGNED NOT NULL,
    `position`         TINYINT UNSIGNED  NOT NULL,
    `metal`            BIGINT UNSIGNED   NOT NULL,
    `crystal`          BIGINT UNSIGNED   NOT NULL,
    `deuterium`        BIGINT UNSIGNED   NULL,
    `observed_at`      INT UNSIGNED      NOT NULL,
    `observer_user_id` INT               NOT NULL,
    PRIMARY KEY (`galaxy`, `system`, `position`)
) ENGINE = InnoDB;
