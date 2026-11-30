TRUNCATE TABLE `ogspy_game_lifeform_building`;
TRUNCATE TABLE `ogspy_game_lifeform_research`;
TRUNCATE TABLE `ogspy_game_lifeform_resource`;
TRUNCATE TABLE `ogspy_game_lifeform_resource_history`;
TRUNCATE TABLE `ogspy_game_player_defense`;
TRUNCATE TABLE `ogspy_game_player_fleet`;
TRUNCATE TABLE `ogspy_game_player_spy`;
TRUNCATE TABLE `ogspy_game_spy`;
TRUNCATE TABLE `ogspy_game_rc_round_attack`;
TRUNCATE TABLE `ogspy_game_rc_round_defense`;
TRUNCATE TABLE `ogspy_game_rc_round`;
TRUNCATE TABLE `ogspy_game_rc`;

DROP TABLE IF EXISTS `ogspy_game_astro_object`;
DROP TABLE IF EXISTS `ogspy_game_position`;

CREATE TABLE `ogspy_game_position`
(
    `id`      INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `galaxy`  SMALLINT UNSIGNED NOT NULL,
    `system`  SMALLINT UNSIGNED NOT NULL,
    `row`     TINYINT UNSIGNED  NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `coordinates` (`galaxy`, `system`, `row`)
) DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_bin;

CREATE TABLE `ogspy_game_astro_object`
(
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `external_id`         INT          NULL COMMENT 'Identifiant fourni par OGame, absent pour les objets locaux',
    `position_id`         INT UNSIGNED NOT NULL,
    `type`                VARCHAR(16)  NOT NULL DEFAULT 'planet' COMMENT 'Type objet : planet, moon,...',
    `name`                VARCHAR(50)  NOT NULL DEFAULT '',
    `player_id`           INT          NOT NULL DEFAULT '0',
    `fields`              SMALLINT(3)  NOT NULL DEFAULT '0',
    `boosters`            VARCHAR(64)  NOT NULL DEFAULT 'm:0:0_c:0:0_d:0:0_e:0:0_p:0_m:0',
    `temperature_min`     SMALLINT     NOT NULL DEFAULT '0',
    `temperature_max`     SMALLINT     NOT NULL DEFAULT '0',
    `Sat`                 SMALLINT(5)  NOT NULL DEFAULT '0',
    `Sat_percentage`      SMALLINT(3)  NOT NULL DEFAULT '100',
    `FOR`                 SMALLINT(5)  NOT NULL DEFAULT '0',
    `FOR_percentage`      SMALLINT(3)  NOT NULL DEFAULT '100',
    `M`                   SMALLINT     NOT NULL DEFAULT '0',
    `M_percentage`        SMALLINT(3)  NOT NULL DEFAULT '100',
    `C`                   SMALLINT     NOT NULL DEFAULT '0',
    `C_Percentage`        SMALLINT(3)  NOT NULL DEFAULT '100',
    `D`                   SMALLINT     NOT NULL DEFAULT '0',
    `D_percentage`        SMALLINT(3)  NOT NULL DEFAULT '100',
    `CES`                 SMALLINT     NOT NULL DEFAULT '0',
    `CES_percentage`      SMALLINT(3)  NOT NULL DEFAULT '100',
    `CEF`                 SMALLINT     NOT NULL DEFAULT '0',
    `CEF_percentage`      SMALLINT(3)  NOT NULL DEFAULT '100',
    `UdR`                 SMALLINT     NOT NULL DEFAULT '0',
    `UdN`                 SMALLINT     NOT NULL DEFAULT '0',
    `CSp`                 SMALLINT     NOT NULL DEFAULT '0',
    `HM`                  SMALLINT     NOT NULL DEFAULT '0',
    `HC`                  SMALLINT     NOT NULL DEFAULT '0',
    `HD`                  SMALLINT     NOT NULL DEFAULT '0',
    `Lab`                 SMALLINT     NOT NULL DEFAULT '0',
    `Ter`                 SMALLINT     NOT NULL DEFAULT '0',
    `DdR`                 SMALLINT     NOT NULL DEFAULT '0',
    `Silo`                SMALLINT     NOT NULL DEFAULT '0',
    `Dock`                SMALLINT     NOT NULL DEFAULT '0',
    `Scanner`             SMALLINT     NOT NULL DEFAULT '0',
    `BaLu`                SMALLINT     NOT NULL DEFAULT '0',
    `Pha`                 SMALLINT     NOT NULL DEFAULT '0',
    `PoSa`                SMALLINT     NOT NULL DEFAULT '0',
    `last_update`         INT          NOT NULL DEFAULT '0',
    `last_update_moon`    INT          NOT NULL DEFAULT '0',
    `last_update_user_id` INT          NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`),
    UNIQUE KEY `external_id` (`external_id`),
    UNIQUE KEY `position_type` (`position_id`, `type`),
    KEY `player_id` (`player_id`)
) DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_bin;
