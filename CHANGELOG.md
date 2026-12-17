# Journal des modifications

Les changements notables d'OGSpy sont consignés ici. Ce journal suit le format
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) et les versions stables
suivent le [versionnement sémantique](https://semver.org/lang/fr/).

## [Unreleased]

### Added

- Prise en charge des formes de vie dans l'espace personnel : technologies, bâtiments, population, nourriture et historique des ressources.
- Classements des formes de vie.
- Affichage des champs de débris dans la vue galaxie.
- Prise en charge du Scanner d'anomalies dans les bâtiments.
- Filtre de fraîcheur (24 h, 7 jours ou 30 jours) dans les recherches et les rapports d'espionnage favoris.
- Prise en charge des métadonnées des mods dans `composer.json` (`extra.ogspy`) ou, pour les anciens mods, dans `version.txt` ; un mod distribué n'inclut qu'un seul de ces formats.

### Fixed

- Les favoris d'espionnage affichent les rapports enregistrés par chaque utilisateur, quel que soit l'expéditeur. La suppression d'un rapport retire aussi ses favoris associés.
- Corrections des classements d'alliances et des classements des formes de vie.
- Corrections de l'affichage des lunes dans les recherches et de l'historique des formes de vie.

### Changed

- La version des mods utilisant `composer.json` est lue dans le champ `version` à la racine du fichier.
- Nouveau modèle des objets spatiaux et spécialisation des données de construction, avec migrations de base de données.
- Nettoyage des données associées lors de la suppression d'un objet spatial.
- Processus de publication fondé sur les tags de version et prise en charge de PHP 8.6 dans les tests.

## [4.0.3] - 2026-04-14

### Fixed

- Correction de la mise à jour des mods lorsque leur nom interne diffère du nom de leur dossier racine.

## [4.0.2] - 2026-04-14

### Added

- Commandes `verify` et `verify --repair` dans l'installateur CLI pour contrôler et réparer le schéma de base de données.
- Réinitialisation du serveur depuis l'administration, réservée au super-administrateur avec confirmation explicite.

### Fixed

- Correction de régressions du profil, de la connexion, des classements et de la vue galaxie.
- Correction de l'attribution du groupe standard à certains utilisateurs et de la détection des pseudos déjà utilisés sans tenir compte de la casse.
- Correction de l'encodage des textes traduits et de plusieurs problèmes d'interface de navigation.

## [4.0.1] - 2025-09-29

### Added

- Calcul de la production des planètes et des lunes dans l'espace personnel.

### Fixed

- Correction de l'installation et des mises à jour sans migration de base de données.
- Conservation du préfixe des tables pendant l'installation et correction de la gestion du numéro de version des paquets.
- Ajustement de l'affichage des planètes et des lunes dans l'espace personnel.

## [4.0.0] - 2025-08-30

### Added

- Système de migrations et de mise à jour automatique intégré à l'installateur.
- Gestion des rapports d'espionnage favoris et amélioration des statistiques des joueurs.
- Journalisation et outils d'administration enrichis.

### Changed

- Refonte du schéma des joueurs, planètes, lunes, rapports d'espionnage et de combat, ainsi que des modèles associés.
- Réorganisation de la configuration et de la gestion des groupes d'utilisateurs.
- Modernisation de l'espace personnel, de la simulation et des vues de rapports.

## [3.3.10] - 2025-07-03

### Fixed

- Correction du démarrage de l'application et de l'affichage des erreurs Whoops.
- Ajustements du schéma SQL, du modèle d'univers et du processus de publication.

## [3.3.9] - 2024-04-16

### Added

- Traductions anglaises complétées pour les pages d'administration, d'installation, de rapports et de statistiques.

### Changed

- Refonte visuelle des pages galaxie, recherche, rapports, espace personnel et administration.
- Renforcement de la génération des mots de passe et mise à jour des dépendances.

### Fixed

- Corrections de la gestion des mods, des journaux et de plusieurs requêtes SQL.

## [3.3.8] - 2023-05-09

### Added

- #127 Formula library PHP, Ajout centralisation prix des unités Ogame
- #148 Formula library PHP, helper formule - centralisation des formules
- #150 Formula library PHP, Ajout centralisation infos flotte/def (vitesse,fret,rapidfire,etc.)
- Formula library PHP, Ajout centralisation requirements des unités Ogame
- Formula library PHP, Centralisation des prix, coût et cumul et destruction, temps de construction pour def/vso/bat/recherche
- Formula library PHP, Ajout centralisation portée missiles et phalange
- Ajout affichage point dans l'espace perso
- Ajout des langues Bosniens et Croate (bs, bs_BA, hr, hr_HR)
- Ajout prise en charge Ogame V7 et des nouveaux boosters

### Changed

- Centralisation des javascripts

### Fixed

- #109 timer, sortir le javascript de la date
- #117 table TABLE_MOD_USER_CFG
- #137 Mot de passe : Gérer les caractères spéciaux
- #144,145 espace perso/simu, correction formules
- #149 formule phalange pour explorateur
- #163 Gestion des Sessions : Ligne dupliquées
- #164 Nombre de case des planètes et lunes
- #166 Statistiques des membres cassées dans l'état cartographique
- #167 table universe incomplete
- #171 Critère recherche spéciale inactif
- #173 Feature/advanced search (by Binu)
- #160 ajustement largeur menu pour éviter les sauts de lignes (by Steffronte)
- #165 La production ne prends pas en compte les foreuses ni le bonus de classe collecteur
- #293 Page Recherche : Légende indisponible
- #298 Retirer les refs externe, images avatar dev
- Correction formule coût et prix.
- Multiple correction PHP (notice, warning, error) et HTML
- Suppression d'une erreur SQL lors de la modification de l'ordre des colonies dans l'espace personnel (#168).

### Security

- #171 Compatibilité PHP8, éléments dépréciés
- Suppression référence externe (image page OGSteam)

## [3.3.7] - 2020-03-10

### Added

- #69,#70 Autoloader
- #143 Espace personnel : Ajout Foreuse

### Changed

- DB Models #121, #94, #93, #89, #90, #91, #74, #75, #76, #77, #78, #79, #80, #81, #82, #83, #84, #85, #86, #87r

### Fixed

- #133 3.3.7 Suppression Re depuis galaxie
- #134 Champs Metal, Cristal, Deut de ParsedRE -> BigInt
- #135 Impossible de mettre à jour le mot de passe d'un utilisateur
- #138 Incohérence entre les planètes et les lunes
- #139 User last visit not updated anymore
- #151 Réinitialisation mot de passe utilisateur lors de la génération du token
- #154 Sauvegarde Email Utilisateur inopérante
- #155 Espace Personnel : Variation général : Pas de points
- #157 Error on Resize Univers
- #158 Aucun chiffre affiché dans le RC remonté sur l'ogsy
- #161 Suppression colonie dans l'espace personnel en erreu
- #162 Affichage Date Rapport d'espionnage bloqué à 1970

### Security

- #100 Sanitize DB variables

## [3.3.6] - 2019-06-15

### Added

- #123 Supprimer le dossier install après l'installation

### Fixed

- #120 Vue Galaxie : Affichage RE Multiples
- #124 Colonne Dock Manquante dans la table parsedspy après Mise à jour

### Security

- #44 PHP 7.0 Requis

## [3.3.5] - 2019-04-16

### Added

- #10 Abscence du Dock Spatial
- #12 Ajout params pour install
- #51 Information de version incomplet
- #63 Paramètre Vitesse univers configurable à l'installation
- #67 ajout player_id ally id
- #73 Token d'authentification pour API

### Fixed

- #14 Limite Nombre de pts Classement atteint
- #49 Affichage message erreur espace personnelle (Empire)
- #53 Docker : Echec à la création du container
- #57 bug update mod
- #61 Fichier lang_mail.php manquant dans pt-br
- #71 fix_token_3.3.4 (Mail)
- #97 Points par membres manquant pour les classement alliance
- #98 Update vers OGspy 3.3.5 depuis auto update

### Removed

- #64  Remove GCM feature (Obsolete)

### Security

- #45 Agrandir la taille des mots de passe à 64 caractères
- #46 Chiffrement des mots de passes

## [3.3.4] - 2018-10-15

### Added

- Mail, Administration mail enhancement
- Mail, Création Utilisateur
- Token, Class Token
- bibliothèque PHPMailer
- Support Italien

### Changed

- A Propos
- Images des membres de l'OGSteam

### Fixed

- Ajout plasma pour calculer la production de deut
- Erreur Installation si prefixe table manquant
- Comptage des Boosters dans l'espace personnel incorrect
- Page Empire : Warning Boosters bug
- Lien Forum Alliance : Erreur lorsque l'on saisi un lien Https
- Mise à jour pseudo ig dans le profil

## [3.3.2] - 2017-02-17

### Fixed

- Correctif affichage erreur MySQL
- Mise à jour fichiers de langue

## [3.3.1] - 2016-06-26

### Changed

- Internationalisation - Anglais désormais complet
- Phalanges Circulaires
- Logo installation mis à jour
- Mise à jour schéma BDD

## [3.3.0] - 2016-05-24

### Changed

- Internationalisation
- Compatibilité PHP 7
- Univers Circulaires
- Corrections multiples

## [3.2.0] - 2015-05-11

### Changed

- Passage en UTF-8 pour une meilleur gestion des caractères spéciaux
- Compatibilité PHP 5.5
- Sortie de OGSpy pour Android
- Correction erreur de suppression classement alliance
- Mise en forme de la présentation des nombres dans l'espace personnel
- BBCODE avec les identifiants à la création du nouvel utilisateur

## [3.1.3] - 2013-04-01

### Changed

- Correctif pour la suppression d'une planète dans l'espace Personel
- Modification du champ phalanx pour mettre une valeur par défaut
- Réorganisation du profil utilisateur et ajout de l'adresse mail
- Taille d'un champ de la BDD pour les univers > 9 Galaxies
- Correctif Formules de Production
- Ajout du compte Commandant
- Mise à jour de l'équipe OGSteam

## [3.1.2] - 2012-12-24

### Changed

- Compatibilité OGame 5.X
- Correctif de la supression d'un utilisateur
- Correctif du système de Mise à jour
- Mise à jour de l'équipe OGSteam

## [3.1.1] - 2012-11-17

### Changed

- Compatibilité OGame 4.X
- Correction de la maintenance automatique
- Mise à jour de l'équipe OGSteam

## 3.1.0

### Changed

- Compatibilité OGame 3.X:
- Nouveaux classements militaires
- Nouveaux bâtiments.
- Support IPv6.
- Nouveau skin.

## 3.0.8

### Changed

- Affichage RE vue galaxie : affichage de 2 RE : 1 de planète, et 1 de lune, si il(s) existe(nt)
- Modification accés à la base de donnée.
- Mise en place d'un systeme de mise en cache.
- Attribution d'un identifiant unique pour chaque installation.
- Suppression de tous les appels directs à la base de donnée.
- Supression des fichiers obsolétes.
- Mise en conformité des pseudos ingame - Correctifs divers

## 3.0.7

### Changed

- Remplacement de la technologie Expéditions par Astrophysique
- Support d'un nombre de planètes supérieur à 9(Désormais lié à la Technologie Astrophysique)
- Désactivation de l'import par copier - coller
- Remise à jour des Liens vers les sites de l'OGSteam
- Nouvelle Gestion des Id Planètes
- Mise a jour des diverses formules de calcul
- Mise en conformité réglement ogame v1

## 3.0.5

### Changed

- Compatibilité avec OGame 0.78c
- Depots de ravitaillement (optionnel)
- Vitesse de l'univers paramètrable
- Ajout des expéditions
- RC directement parsé dans OGSpy
- Changement de la structure de la base de donnée (optimisation ++++)
- Affichage des RC enregistrés directement sur la vue galaxie

## 3.04b

### Changed

- Suppression du fond transparent pour l'ajout des membres (admin)
- Ajout de flag admin paramétrables sur les mods
- Ajout d'une option de journalisation des erreurs php
- autoupdate: descriptions des mods, plus d'infos sur les droits d'ecritures
- Ajout d'une table de configuration pour les mods avec les fonctions appropriés
- Correction bug sur recherche "stricte"
- Correction du bug de droits insuffisants pour copier/coller les infos
- Amélioration securité
- Correction bug "Illegal mix of collations"
- Correction bug d'ajout de membres

## 3.04

### Changed

- Ajout du mod_Xtense à la base d'OGSpy
- Ajout du mod_autoupdate à la base d'OGSpy
- Ajout d'une fonction "Ajouter tout les membres" pour les groupes
- Correction de bugs lié au passage d'Ogame en version 0.77b

## 3.03

### Changed

- Mise en place du choix de galaxies et de sytèmes par galaxies

## 3.02c

### Changed

- Ordonnancement des mods dans l'administration
- Assouplissement des contrôles sur l'injection de systèmes solaires et rapport d'espionnage
- Modifications mineures de l'interface de l'administration
- Possibilité de désactiver le contrôle des adresses IP provoquant des déconnexions intempestives (AOL, Proxy, etc)
- Correction d'anomalies diverses

## 3.02b

### Changed

- Correction de bugs mineurs

## 3.02

### Changed

- Gestion des utilisateurs par groupe
- Cartographie alliance
- Amélioration de l'interface par l'utilisation de tooltips
- Prise en compte des phalanges et portes spatiales
- Affichage des systèmes solaires et lunes obsolètes
- Mémorisation de rapport d'espionnage dans l'espace personnel
- Optimisation du code pour de meilleurs délais de réponse
- Espace personnel enrichi avec affichage de graphiques
- Calcul de la participation des membres dans la section statistiques
- Gestionnaire d'intégration de mods
- Correction de bugs mineurs
- Incompatibilité avec les versions d'OGS antérieures à la 2.0

## 0.301b

### Changed

- Correction mauvais affichage des joueurs absents
- Correction du bug empêchant de rentrer le classement dans la période 16h-24h
- Bug javascript empêchant de faire des simulations avec Internet Explorer corrigé
- Correction de bugs mineurs

## 0.301

### Changed

- Disponibilité du script de migration des bases de données OGSS -> OGSpy
- Nombre de satellites passé à 5 chiffres dans l'espace personnel
- Ajout d'un nouveau critère de recherche selon les rapports d'espionnage (Merci ben.12)
- Possibilité de visualiser plusieurs systèmes sur une même page par l'intermédiaire de la page statistiques
- Optimisation de l'affichage du classement joueur
- Affichage des systèmes mis à jour dans la section statistiques par secteur
- Correction bug exportation des rapports d'espionnage par système qui envoyait tous les rapports connus vers OGS au lieu du système demandé
- Purge automatique des classements et des rapports d'espionnage selon l'ancienneté ou le nombre maximal autorisé. (Paramétrable dans l'administration)
- Possibilité de supprimer les classements au cas par cas
- Importation du classement directement sur le serveur
- Possibilité d'avoir de nombreuses statistiques par le biais de BBClone
- Faille de sécurité concernant les sessions corrigées

## 0.300f

### Changed

- Les rapports d'espionnage sont affichés du plus récent au plus ancien
- Message dans le journal lorsque l'on envoie le classement
- Exportation de rapports d'espionnage selon une date
- Correction du bug d'affichage classement
- Résumé après envoi de rapports d'espionnage
- Correction du bug de recherche qui empêchait les pages suivantes avec comme un critère différent des coordonnées
- Correction bug dans l'espace personnel, calcul de la production d'énergie et de deutérium faussée

## 0.300e

### Changed

- Correction du bug de recherche qui n'affichait pas les pages avec IE
- Correction du bug de non compatibilité de requetes SQL avec certains serveurs MySQL
- Affichage PHPInfo - Modules PHP dans l'administration
- Correction bug gestion empire (apparition des planètes d'autres joueurs après modification)
- Possibilité de paramétrer le lien du forum affiché sur le menu par l'administration
- Correction du bug d'importation de certains rapports d'espionnage
- Possibilité de contrôler que le serveur soit à jour dans l'administration

## 0.300d

### Changed

- Correction du bug du panneau d'administration et de connexion avec OGS lié à un champ manquant dans la base de données
- Correction bug de recherche des joueurs sans ally
- Correction du bug dans l'espace personnel au sujet du nombre de cases utilisées par planète

## 0.300c

### Changed

- Correction du bug d'importation des rapports d'espionnage
- Correction bug empêchant de modifier les paramètres serveur selon la configuration d'installation employée pour OGSpy
- Correction de bugs mineurs

## 0.300b

### Changed

- Modification des requêtes incompatibles avec MySQL 4.0

## 0.300

### Changed

- Restructuration intégrale du code
- Nouvelle interface utilisateur

[Unreleased]: https://github.com/OGSteam/ogspy/compare/4.0.3...HEAD
[4.0.3]: https://github.com/OGSteam/ogspy/compare/4.0.2...4.0.3
[4.0.2]: https://github.com/OGSteam/ogspy/compare/4.0.1...4.0.2
[4.0.1]: https://github.com/OGSteam/ogspy/compare/4.0.0...4.0.1
[4.0.0]: https://github.com/OGSteam/ogspy/compare/3.3.10...4.0.0
[3.3.10]: https://github.com/OGSteam/ogspy/compare/3.3.9...3.3.10
[3.3.9]: https://github.com/OGSteam/ogspy/compare/3.3.8...3.3.9
[3.3.8]: https://github.com/OGSteam/ogspy/compare/3.3.7...3.3.8
[3.3.7]: https://github.com/OGSteam/ogspy/compare/3.3.6...3.3.7
[3.3.6]: https://github.com/OGSteam/ogspy/compare/3.3.5...3.3.6
[3.3.5]: https://github.com/OGSteam/ogspy/compare/3.3.4...3.3.5
[3.3.4]: https://github.com/OGSteam/ogspy/compare/3.3.2...3.3.4
[3.3.2]: https://github.com/OGSteam/ogspy/compare/3.3.1...3.3.2
[3.3.1]: https://github.com/OGSteam/ogspy/compare/3.3.0...3.3.1
[3.3.0]: https://github.com/OGSteam/ogspy/compare/3.2.0...3.3.0
[3.2.0]: https://github.com/OGSteam/ogspy/compare/3.1.3...3.2.0
[3.1.3]: https://github.com/OGSteam/ogspy/compare/3.1.2...3.1.3
[3.1.2]: https://github.com/OGSteam/ogspy/compare/3.1.1...3.1.2
[3.1.1]: https://github.com/OGSteam/ogspy/releases/tag/3.1.1
