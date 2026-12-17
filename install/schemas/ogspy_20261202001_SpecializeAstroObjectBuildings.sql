CREATE TABLE IF NOT EXISTS `ogspy_game_astro_object_building`
(
    `astro_object_id` INT UNSIGNED NOT NULL,
    `fields`          SMALLINT(3)  NOT NULL DEFAULT '0',
    `boosters`        VARCHAR(64)  NOT NULL DEFAULT 'm:0:0_c:0:0_d:0:0_e:0:0_p:0_m:0',
    `temperature_min` SMALLINT     NOT NULL DEFAULT '0',
    `temperature_max` SMALLINT     NOT NULL DEFAULT '0',
    `Sat`             SMALLINT(5)  NOT NULL DEFAULT '0',
    `Sat_percentage`  SMALLINT(3)  NOT NULL DEFAULT '100',
    `FOR`             SMALLINT(5)  NOT NULL DEFAULT '0',
    `FOR_percentage`  SMALLINT(3)  NOT NULL DEFAULT '100',
    `M`               SMALLINT     NOT NULL DEFAULT '0',
    `M_percentage`    SMALLINT(3)  NOT NULL DEFAULT '100',
    `C`               SMALLINT     NOT NULL DEFAULT '0',
    `C_Percentage`    SMALLINT(3)  NOT NULL DEFAULT '100',
    `D`               SMALLINT     NOT NULL DEFAULT '0',
    `D_percentage`    SMALLINT(3)  NOT NULL DEFAULT '100',
    `CES`             SMALLINT     NOT NULL DEFAULT '0',
    `CES_percentage`  SMALLINT(3)  NOT NULL DEFAULT '100',
    `CEF`             SMALLINT     NOT NULL DEFAULT '0',
    `CEF_percentage`  SMALLINT(3)  NOT NULL DEFAULT '100',
    `UdR`             SMALLINT     NOT NULL DEFAULT '0',
    `UdN`             SMALLINT     NOT NULL DEFAULT '0',
    `CSp`             SMALLINT     NOT NULL DEFAULT '0',
    `HM`              SMALLINT     NOT NULL DEFAULT '0',
    `HC`              SMALLINT     NOT NULL DEFAULT '0',
    `HD`              SMALLINT     NOT NULL DEFAULT '0',
    `Lab`             SMALLINT     NOT NULL DEFAULT '0',
    `Ter`             SMALLINT     NOT NULL DEFAULT '0',
    `DdR`             SMALLINT     NOT NULL DEFAULT '0',
    `Silo`            SMALLINT     NOT NULL DEFAULT '0',
    `Dock`            SMALLINT     NOT NULL DEFAULT '0',
    `Scanner`         SMALLINT     NOT NULL DEFAULT '0',
    `BaLu`            SMALLINT     NOT NULL DEFAULT '0',
    `Pha`             SMALLINT     NOT NULL DEFAULT '0',
    `PoSa`            SMALLINT     NOT NULL DEFAULT '0',
    PRIMARY KEY (`astro_object_id`)
) DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_bin;

SET @specialize_buildings_sql = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ogspy_game_astro_object' AND COLUMN_NAME = 'fields'),
    'INSERT INTO `ogspy_game_astro_object_building`
     (`astro_object_id`, `fields`, `boosters`, `temperature_min`, `temperature_max`, `Sat`, `Sat_percentage`,
      `FOR`, `FOR_percentage`, `M`, `M_percentage`, `C`, `C_Percentage`, `D`, `D_percentage`, `CES`,
      `CES_percentage`, `CEF`, `CEF_percentage`, `UdR`, `UdN`, `CSp`, `HM`, `HC`, `HD`, `Lab`, `Ter`, `DdR`,
      `Silo`, `Dock`, `Scanner`, `BaLu`, `Pha`, `PoSa`)
     SELECT `id`, `fields`, `boosters`, `temperature_min`, `temperature_max`, `Sat`, `Sat_percentage`,
            `FOR`, `FOR_percentage`, `M`, `M_percentage`, `C`, `C_Percentage`, `D`, `D_percentage`, `CES`,
            `CES_percentage`, `CEF`, `CEF_percentage`, `UdR`, `UdN`, `CSp`, `HM`, `HC`, `HD`, `Lab`, `Ter`, `DdR`,
            `Silo`, `Dock`, `Scanner`, `BaLu`, `Pha`, `PoSa`
     FROM `ogspy_game_astro_object` WHERE `type` IN (''planet'', ''moon'')',
    'SELECT 1'
);
PREPARE specialize_buildings_statement FROM @specialize_buildings_sql;
EXECUTE specialize_buildings_statement;
DEALLOCATE PREPARE specialize_buildings_statement;

ALTER TABLE `ogspy_game_astro_object`
    DROP COLUMN IF EXISTS `fields`,
    DROP COLUMN IF EXISTS `boosters`,
    DROP COLUMN IF EXISTS `temperature_min`,
    DROP COLUMN IF EXISTS `temperature_max`,
    DROP COLUMN IF EXISTS `Sat`,
    DROP COLUMN IF EXISTS `Sat_percentage`,
    DROP COLUMN IF EXISTS `FOR`,
    DROP COLUMN IF EXISTS `FOR_percentage`,
    DROP COLUMN IF EXISTS `M`,
    DROP COLUMN IF EXISTS `M_percentage`,
    DROP COLUMN IF EXISTS `C`,
    DROP COLUMN IF EXISTS `C_Percentage`,
    DROP COLUMN IF EXISTS `D`,
    DROP COLUMN IF EXISTS `D_percentage`,
    DROP COLUMN IF EXISTS `CES`,
    DROP COLUMN IF EXISTS `CES_percentage`,
    DROP COLUMN IF EXISTS `CEF`,
    DROP COLUMN IF EXISTS `CEF_percentage`,
    DROP COLUMN IF EXISTS `UdR`,
    DROP COLUMN IF EXISTS `UdN`,
    DROP COLUMN IF EXISTS `CSp`,
    DROP COLUMN IF EXISTS `HM`,
    DROP COLUMN IF EXISTS `HC`,
    DROP COLUMN IF EXISTS `HD`,
    DROP COLUMN IF EXISTS `Lab`,
    DROP COLUMN IF EXISTS `Ter`,
    DROP COLUMN IF EXISTS `DdR`,
    DROP COLUMN IF EXISTS `Silo`,
    DROP COLUMN IF EXISTS `Dock`,
    DROP COLUMN IF EXISTS `Scanner`,
    DROP COLUMN IF EXISTS `BaLu`,
    DROP COLUMN IF EXISTS `Pha`,
    DROP COLUMN IF EXISTS `PoSa`;
