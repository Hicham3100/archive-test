# RAPPORT TECHNIQUE — APPLICATION GED/GDA « ARCHIVE-TEST »

**Service des Archives — Centre des Techniques Spatiales**

| | |
|---|---|
| **Version du document** | 1.0 |
| **Date** | 2026-12-20 |
| **Auteur** | Rédaction technique (agent IA assistée) — vérifié sur le code du dépôt |
| **Classification** | Document interne |

---

## 1. Résumé exécutif

Le présent rapport documente l'application GED/GDA « Archive-Test » (CodeIgniter 3 / PHP 8 / MySQL, XAMPP), développée pour le Service des Archives du Centre des Techniques Spatiales. L'application couvre : l'authentification avec renforcement anti-brute-force, les pré-archives (dépôt de documents), les archives finales (recherche filtrée, visionnage protégé par jeton), le module Personnel sortant (fiches, bordereaux de transmission PDF/QR), le module Rétro-conversion du stock antérieur (boîtes, scan, classement, validation avec migration vers les archives finales), le plan de classement et les journaux d'audit et de consultation. L'état global est **stabilisé sur les axes sécurité** (corrections IDOR, jetons d'usage unique, protection CSRF, CSP par nonces, fichiers non exposés via `.htaccess` « Require all denied », transactions atomiques sur les parcours écriture). Les limites majeures : huit modules administratifs (prêts, archives numériques, conservation, élimination, versements, sauvegardes, métadonnées dynamiques, archives physiques) sont **inactivés par configuration** (`modules_actifs = false`) et leurs tables n'existent pas dans la base ; la dépendance GD (filigrane et QR des bordereaux) n'est pas activée dans `php.ini`.

**Recommandations prioritaires (P1)** : (1) activer l'extension GD pour rendre effectifs le filigrane et le QR code ; (2) supprimer les tables manquantes ou réactiver les modules associés (prêts, conservation, élimination) ; (3) finaliser le module d'exploration documentaire (cf. mission en cours) pour exploiter le plan de classement existant.

---

## 2. Contexte et objectifs

- **Besoin métier** : gestion électronique des documents (GED) et gestion des archives (GDA) au sein du Service des Archives — enregistrement des courriers (pré-archives), classement et archivage définitif (archives finales), traitement rétroactif du stock antérieur (module Rétro), suivi des dossiers du personnel sortant avec bordereaux de transmission.
- **Public cible** : agents (lecture), gestionnaires (CRUD + validation), administrateurs (gestion complète, RBAC), archivistes (classement, audit, consultations).
- **Périmètre** : l'application web `db_archive` sous XAMPP ; hors périmètre : les modules administratifs désactivés (§5) et l'interopérabilité externe (non vérifiée).

---

## 3. Architecture technique

**Stack** : Apache (XAMPP) / PHP 8 / MySQL (`db_archive`) / CodeIgniter 3 / Bootstrap 5.3 + Bootstrap Icons / jQuery 3.7.1 / pdf.js 3.11.174 / Dompdf (PDF) / endroid/qr-code 4.8 (QR) / FPDF+FPDI (filigrane).

**Schéma MVC** : les contrôleurs héritent de `MY_Controller` (`application/core/MY_Controller.php`), qui centralise : timeout d'inactivité 30 min, détection des grades (`_is_admin` / `_is_gestionnaire` / `_is_utilisateur`), guards (`_check_login`, `_require_admin`, `_require_write_access`, `_check_personnel_access`), permissions RBAC (`_has_permission` / `_require_permission`, source `Rbac_model` + repli hérité role/grade), structures de l'utilisateur (`_get_current_user_structures`). Les vues sont assemblées `header` → vue métier → `footer` (le footer charge jQuery, Bootstrap, le script CSRF global et les scripts de modales).

**Arborescence clé** :

```
archive-test/
├── application/
│   ├── controllers/   21 contrôleurs (Documents, Retro, Personnel, Auth, …)
│   ├── models/        15 modèles (Archive_model, Retro_model, Rbac_model, …)
│   ├── views/         vues PHP (header, footer, login, prearchive, archive_final, …)
│   ├── config/        routes.php (230 routes), config.php, modules.php
│   ├── core/          MY_Controller.php (guards), MY_Loader, …
│   ├── helpers/       csp_helper (nonces CSP), menu_helper (navigation par grade), …
│   ├── language/      …
│   └── migrations/sql/ scripts SQL (004_personnel_structure_dam.sql, …)
├── assets/            js (archive_final.js, retro.js, …), css, archives/ (PDF, .htaccess)
├── uploads/           documents/, dossiers_personnel/, retro/ (vide), archives_finales/ (créée par la validation rétro)
└── vendor/            dépendances Composer (Dompdf, endroid/qr-code, …)
```

| Composant | Technologie | Rôle |
|---|---|---|
| Serveur | Apache (XAMPP) | Hbergement, `.htaccess` (protection des dossiers fichiers) |
| Langage | PHP 8 (CI 3) | Logique applicative MVC |
| BDD | MySQL `db_archive` | 22 tables (voir §6) |
| Front | Bootstrap 5.3, jQuery 3.7.1, Bootstrap Icons, pdf.js 3.11.174 | Interfaces, modales, visionnage PDF |
| PDF | Dompdf (librairie `Pdf_report`), FPDF/FPDI (`Pdf_watermark`) | Bordereaux, rapports, filigrane |
| QR | endroid/qr-code 4.8 (PngWriter, dépend GD) | QR des bordereaux de transmission |
| Sécurité | `csp_helper` (nonces), jetons session à usage unique, Argon2ID | CSP, anti-IDOR, hachage |

---

## 4. Modules fonctionnels

### 4.1 Modules opérationnels

| Module | Description | Statut | Dépendances |
|---|---|---|---|
| Authentification (`Auth`) | Connexion Argon2ID (+rehash), anti-brute-force 5 essais/15 min (cache fichier par IP+login), `login_history`, régénération de session, timeout 30 min | Opérationnel | `tb_authentification`, `login_history`, cache fichiers |
| Pré-archives (`Documents`) | Dépôt de documents (`save_document`, validation + upload 10 Mo, nom chiffré, `uploads/documents/`), recherche AJAX paginée filtrable par structure | Opérationnel | `tb_documents`, `Rbac_model` |
| Archives finales (`Documents`) | Validation pré-archive → archive (transaction atomique + copie physique dans `assets/archives/<boîte>/`), recherche filtrée, CSV (admin), aperçu PDF protégé (jeton + filigrane CSS client + pdf.js) et téléchargement réservé admin, aperçu/TL des archives (`preview_archive_file`/`download_archive_file`, restriction `structure_dam`) | Opérationnel | `tb_archives`, `consultation_log`, pdf.js |
| Personnel sortant (`Personnel`) | CRUD fiches (`tb_personnel_sortant`), filtres (motif, structure `structure_dam` — migration 004), sélection multiple + bordereau de transmission par lot (PDF Dompdf + QR endroid), aperçu/téléchargement des fichiers (filigrane si GD), journal `consultation_log` | Opérationnel (QR et filigrane inopérants tant que GD est désactivé) | Dompdf, endroid/qr-code, GD (non activée) |
| Rétro-conversion (`Retro`) | Boîtes de traitement du stock antérieur : création, scan vrac (PDF/images 20 Mo, `uploads/retro/`), classement virtuel (nœud de plan), validation (numéro définitif `DEF-RETRO-AAAA-NNN`, **copie physique** dans `uploads/archives_finales/` + migration transactionnelle vers `tb_archives` + audit `retro_audit`) | Opérationnel | `retro_boxes`, `retro_documents`, `retro_audit`, `tb_archives` |
| Plan de classement (`Classification`) | Fonds (`fonds`) et arborescence de nœuds (`classification_nodes`, 9 nœuds / 1 fonds), CRUD admin, import/export JSON | Opérationnel (admin) | `fonds`, `classification_nodes` |
| Recherche globale (`GlobalSearch`) | Recherche multi-sources (archives, numérique, physique, classement) avec rôles RBAC et structures ; sauvegarde de recherches et historique | Partiel (cf. 4.2) | `Global_search_model`, tables optionnelles |
| RBAC / utilisateurs / rôles | Rôles et permissions par module (`Rbac.php`, `Users.php`, `Admin`), journaux `role_audit`, `activity_log` | Opérationnel | `roles`, `role_permissions`, `user_roles`, `permissions` |
| Corbeille (`Admin`) | Soft-delete et restauration | Opérationnel | `trash` |
| Consultations (`Admin`) | Relecture du journal `consultation_log` | Opérationnel | `consultation_log` |

### 4.2 Modules partiels

| Module | Description | Statut | Dépendances |
|---|---|---|---|
| Recherche globale — recherches sauvegardées / historique | Les méthodes lisent `saved_searches` et `search_history` **avec garde `table_exists`** ; ces tables n'existent pas dans `db_archive` (vérifié) : la fonctionnalité est donc inerte | Partiel | tables absentes |
| QR / filigrane des bordereaux et aperçus | Le code est écrit (`PngWriter` endroid, `Pdf_watermark`) mais GD est commentée dans `php.ini` (ligne 925) : échecs gérés par journaux d'erreur, contenu produit sans QR/filigrane | Partiel (dépendant environnement) | extension GD |
| Tables rétro / classification | Restaurées en décembre 2026 (commits de stabilisation) ; `uploads/retro/` vide au dernier état vérifié, 5 lignes dans `tb_archives` | Partiel (données) | — |

### 4.3 Modules non implémentés (désactivés par configuration, à ne pas confondre avec des bugs)

Les contrôleurs et modèles existent dans le dépôt mais les modules sont désactivés dans `application/config/modules.php` (`modules_actifs`), et leurs tables ne sont pas présentes dans `db_archive` (vérifié) :

| Module | Contrôleur / modèle | `modules_actifs` | Table |
|---|---|---|---|
| Prêts (`loans`) | `Loans.php` / `Loan_model` | `false` | absente |
| Archives numériques (`digital`) | `Digital.php` / `Digital_model` | `false` | absente |
| Conservation & cycle (`retention`) | `Retention.php` / `Retention_model` | `false` | absente |
| Élimination / transferts (`disposal`) | `Disposal.php` / `Disposal_model` | `false` | absente |
| Versements (`deposits`) | `Deposits.php` / `Deposit_model` | `false` | absente |
| Sauvegardes & intégrité (`backups`) | `Backups.php` / `Backup_model` | `false` | non vérifiée |
| Métadonnées dynamiques (`metadata`) | `Metadata.php` / `Dynamic_metadata_model`, `Ocr_model` | `false` | non vérifiée |
| Archives physiques (`physical`) | `Physical.php` / `Physical_model` | `false` | non vérifiée |

> **Note** : `modules.php` ne déclare que `personnel => true` et les huit modules ci-dessus en `false` ; les autres modules (auth, pré-archives, archives, rétro, classification, RBAC) ne dépendent pas de ce tableau.

---

## 5. Base de données

Tables réellement présentes dans `db_archive` (vérifiées par `SHOW TABLES` — 22 tables) :

| Table | Rôle | Relations principales |
|---|---|---|
| `tb_authentification` | Comptes (role, grade, `structures` TEXT = liste CSV des structures) | — |
| `roles`, `permissions`, `role_permissions`, `user_roles` | RBAC (permissions par module/action) | `user_roles(user_id) → users` ; `role_permissions(role_id) → roles` |
| `users`, `role_audit` | Utilisateurs et audit des rôles | `users` ↔ `tb_authentification` (non vérifié : clé de liaison) |
| `tb_documents` | Pré-archives | — (lien vers `tb_archives` uniquement via `validate_document`) |
| `tb_archives` | Archives finales | `fichier` → chemin disque (`assets/archives`, `uploads/*`) |
| `tb_personnel_sortant` | Dossiers du personnel sortant (`fichiers` JSON, `structure_dam`) | — |
| `personnel_bordereaux`, `personnel_bordereau_items` | Bordereaux de transmission par lot | `items(bordereau_id, personnel_id)` |
| `retro_boxes`, `retro_documents`, `retro_audit` | Rétro-conversion (boîtes, documents scannés, journal d'audit) | `retro_documents(retro_box_id)` ; `retro_documents.final_archive_id → tb_archives` |
| `fonds`, `classification_nodes` | Plan de classement (fonds et nœuds arborescents) | `classification_nodes(fonds_id, parent_id)` |
| `consultation_log` | Journal des consultations (aperçus/TL) | `document_id` générique |
| `activity_log` | Journal d'activité (créations, validations) | — |
| `login_history` | Historique des connexions | — |
| `trash` | Corbeille (soft-delete) | — |
| `tb_menus` | Menus dynamiques | — |

**Schéma textuel des relations clés** :

```
tb_authentification (comptes, role, grade, structures CSV)
        │
        ├─ user_roles ─ roles ─ role_permissions ─ permissions   (RBAC)
        │
        ├─ activity_log / login_history / role_audit              (traçabilité)
        │
        ├─ tb_documents ─(validate_document, transaction)─► tb_archives
        │                                                        │
        ├─ retro_boxes ─ retro_documents ─(validate_box)──► tb_archives
        │                                        (fichier: uploads/retro/…)    (fichier: copies)
        │
        ├─ fonds ─ classification_nodes (parent_id)               (plan de classement)
        │
        ├─ tb_personnel_sortant ─ personnel_bordereau_items ◄─ personnel_bordereaux
        │
        └─ consultation_log (aperçus/téléchargements, document_type)
```

---

## 6. Sécurité

### 6.1 Mesures implémentées (vérifiées dans le code)

| Domaine | Mesure | Lieu (vérifié) |
|---|---|---|
| Mots de passe | `password_verify` + `password_needs_rehash` (Argon2ID) | `Auth::auth` |
| Anti-brute-force | 5 essais / 15 min par IP+login (cache fichiers, TTL 900 s), compteur remis à zéro au succès | `Auth::auth` |
| Sessions | `session_regenerate_id(true)` à la connexion ; timeout inactivité 30 min centralisé ; cookie session `HttpOnly`, `SameSite=Lax`, `Secure=false` (HTTP uniquement — poste de travail XAMPP) | `Auth::auth`, `MY_Controller` |
| CSRF | Protection native CI + jeton injecté côté client (`csrf.js`, prérequis `ajaxPrefilter` sur les POST) ; champ caché dans les formulaires de modales | `config.php` (CSRF), `csrf.js` |
| CSP | Nonces générés par `csp_helper` (`csp_script_tag`, `csp_link_tag`) sur tous les scripts, y compris CDN (pdf.js, jQuery, Bootstrap) | `helpers/csp_helper.php` |
| XSS | `form_validation` (XSS clean par défaut), `html_escape` dans les vues, escaping des valeurs JSON (`JSON_HEX_*`) | vues, `Personnel.php` |
| Injections SQL | Query Builder systématique ; entrées `TRUE` (escaping) ; aucune requête concaténée détectée sur les parcours vérifiés | `Documents.php`, `Retro.php`, modèles |
| IDOR / accès fichiers | `view_pdf_protected` : realpath confiné à 3 répertoires autorisés, jeton de session à **usage unique**, droits par structure (`structure_dam` de la ligne, jamais par `sous_nature`) ; `preview_*`/`download_*` : realpath confiné + correspondance exacte en base ; dossiers `uploads/`, `assets/archives/`, `uploads/archives_finales/` protégés par `.htaccess` « Require all denied » | `Documents.php`, `Retro.php` |
| Droits d'écriture | `_require_write_access` (admin/gestionnaire) ; téléchargeurs d'archives et de dossiers personnel réservés à l'admin (`show_error` 403) | `MY_Controller`, `Documents.php`, `Personnel.php` |
| Transactions atomiques | `trans_start/trans_complete` + rollback explicite : validation pré-archive→archive, validation boîte rétro (insertions + statut + copies orphelines supprimées sur échec) | `Documents.php`, `Retro.php` |
| Traversées de chemin | Rejet des `..` et backslash avant `realpath` (personnel, archives) | `Personnel.php`, `Documents.php` |

### 6.2 Rôles et permissions (RBAC)

Trois niveaux (vérifiés dans `MY_Controller`) : **Administrateur** (`role=1`, accès total), **Gestionnaire** (`role=2, grade='Gestionnaire'`, alias legacy `'Directeur'` — CRUD et validations), **Utilisateur** (lecture seule, contenu restreint aux structures de sa fiche `tb_authentification.structures`). La permission est d'abord consultée dans `Rbac_model` (tables `roles`/`role_permissions`/`user_roles`), avec repli hérité sur role/grade. Le filtrage structure pour un utilisateur non admin/gestionnaire se fait **uniquement** sur `structure_dam` (jamais par `sous_nature`).

### 6.3 Traçabilité

`activity_log` (actions métier : création, validation), `consultation_log` (chaque aperçu/téléchargement de document : `document_type` vérifié : `archive`, `Archives`, `archive_download`, `bordereau`, `personnel`, `personnel_download`), `login_history` (connexions réussies/échouées/désactivées), `retro_audit` (parcours rétro par boîte), `role_audit`. La journalisation est protégée par `table_exists` et ne bloque jamais le service.

---

## 7. Workflows métier

### 7.1 Workflow standard — Pré-archive → Archive finale

```
┌─────────────┐   ┌──────────────┐   ┌───────────────────────┐
│  DÉPÔT      │   │  RECHERCHE   │   │  VALIDATION (admin/   │
│  save_doc   │──►│  prearchive │──►│  gestionnaire)        │
└─────────────┘   └──────────────┘   └──────────┬────────────┘
  formulaire + upload                             │
  (10 Mo, nom chiffré)                            ▼
  insertion tb_documents              ┌───────────────────────┐
  log activity_log                    │ TRANSACTION ATOMIQUE   │
                                      │  INSERT tb_archives    │
                                      │  COPY vers             │
                                      │  assets/archives/<boîte>│
                                      │  DELETE tb_documents   │
                                      │  ROLLBACK si échec     │
                                      └──────────┬────────────┘
                                                 ▼
                                    consultation (view_pdf_protected
                                    + jeton unique + filtrage structure)
```

### 7.2 Workflow Rétro-conversion (traitement du stock antérieur)

```
┌────────────┐   ┌────────────┐   ┌───────────────┐   ┌────────────────┐
│ CRÉATION   │──►│ OUVERTURE  │──►│ SCAN VRAC     │──►│ CLASSEMENT     │
│ boîte      │   │ (statut    │   │ PDF/images    │   │ virtuel (nœud │
│ (en_attente│   │  en_cours) │   │ 20 Mo,        │   │  de plan de   │
│  /en_cours)│   │            │   │  uploads/retro│   │  classement)  │
└────────────┘   └────────────┘   └───────────────┘   └───────┬────────┘
                                                              ▼
┌────────────────┐   ┌──────────────────────┐   ┌───────────────────────┐
│ ARCHIVE FINALE │◄──│ VALIDATION CHEF      │◄──│ FIN DE SCAN / DE     │
│ tb_archives +  │   │ (tous docs classés,  │   │ CLASSEMENT (statut   │
│ copie physique │   │  statut → valide,    │   │  scanne / classe)    │
│ dans           │   │  DEF-RETRO-AAAA-NNN, │   │                      │
│ uploads/       │   │  TRANSACTION + copies│   │                       │
│ archives_      │   │  supprimées si échec)│   │                       │
│ finales/AAAA/  │   └──────────────────────┘   └───────────────────────┘
└────────────────┘
(consultation ultérieure via preview_archive_file / view_pdf_protected)
```

---

## 8. État des tests et validation

| Test | Résultat | Commentaire |
|---|---|---|
| Syntaxe PHP des fichiers modifiés (`php -l`) | Reçu sans erreur sur les fichiers de cette session | Exécuté sur `Documents.php`, `Retro.php`, `Personnel.php`, `routes.php`, vues |
| Syntaxe JS (`node --check`) | Reçu sans erreur | `archive_final.js`, `personnel_list_static.js`, etc. |
| QR endroid 4.8 en CLI | Data URI non vide produite (≈1000 caractères) avec `-d extension=gd` | Testé hors de la config Apache (GD y est désactivée) — **non vérifié sous Apache** |
| Migration 004 (`structure_dam` sur `tb_personnel_sortant`) | Appliquée ; test fonctionnel SQL effectué (filtre structure = 1/2 lignes, puis nettoyage) | Idempotente (`PREPARE/EXECUTE`) |
| Tests UI navigateur (modale pdf.js, filtres, aperçus) | **Non vérifié** | Aucun test navigateur automatisé dans le dépôt ; à confirmer manuellement |
| Tests de charge / performances | **Non vérifiés** | Aucun résultat disponible |
| Tests de sécurité (pénétration, fuzzing) | **Non vérifiés** | Seules les mesures défensives documentées (§6) sont vérifiées dans le code |
| Données de production | 6 comptes (`tb_authentification`), 5 archives, 30 consultations (état du 2026-12-20) | Vérifié par requête directe |

---

## 9. Limites et points d'attention

1. **Modules administratifs non implémentés** (prêts, numérique, conservation, élimination, versements, sauvegardes, métadonnées, physiques) : contrôleurs/modèles présents mais modules `false` et tables absentes — aucun test possible.
2. **GD non activée** dans `php.ini` : filigranes PDF et QR des bordereaux inopérants (échecs journalisés, service dégradé mais non bloquant).
3. **Tables de recherche globale absentes** (`saved_searches`, `search_history`) : sauvegarde de recherches et historique inertes (gardes `table_exists`).
4. **`uploads/retro/` vide** (état vérifié) : le workflow rétro n'a pas encore produit de données de validation réelles ; les 5 archives existantes incluent des chemins hétérogènes (`uploads/documents/`, `uploads/retro/`, `assets/archives/`, `uploads/archives_finales/`).
5. **`Cookie Secure=false`** : adapté à XAMPP/HTTP local ; devra être repassé `true` (+ HSTS) en déploiement HTTPS.
6. **Copie physique à la validation rétro** : les originaux de `uploads/retro/` ne sont jamais nettoyés (`delete_document`/`delete_box` suppriment seulement les lignes) — espace disque potentiel.
7. **Dette technique** : fichiers `.bak` (ex. `Retro.php.bak`) et dossier `application_backup_2026-12-13` dans le dépôt ; la classe `Archive.php` héritière contient des méthodes mortes (ex. `serve_personnel_file` non routée).
8. **Risque d'exploitation** : le plan de classement (9 nœuds) n'est **pas encore relié** aux archives finales (aucune colonne de liaison dans `tb_archives`) ; l'arborescence documentaire de consultation (cf. mission explorateur) reste à bâtir.

---

## 10. Recommandations

### 10.1 Court terme (P1)
- Activer l'extension **GD** dans `php.ini` (Apache), puis vérifier filigranes et QR (tests navigateur).
- Nettoyer les artefacts du dépôt (`.bak`, `application_backup_*`) et les méthodes mortes de `Archive.php`.
- Documenter et activer le nettoyage des fichiers orphelins de `uploads/retro/` après validation (à valider avec le Service des Archives).

### 10.2 Moyen terme (P2)
- Finaliser le **module explorateur** (plan de classement + fonds → année → boîte, compteurs, facettes, panneau de détails, aperçu intégré) — mission en cours, lots A/B/C.
- Décider du sort des huit modules administratifs : créer leurs tables et les réactiver (`modules_actifs`), ou retirer les contrôleurs/modèles inutiles.
- Passer le cookie de session en `Secure` avec un déploiement HTTPS d'essai.

### 10.3 Long terme (P3)
- Politique de rétention et d'élimination (module `retention`/`disposal`) avec plans de valorisation conformes à l'archivage.
- Sauvegardes automatisées et contrôle d'intégrité (`backups`) avec journalisation.
- Passage sous un framework de CI3 modernisé (ex. CI4) ou refonte, avec conservation de la base `db_archive`.

---

## 11. Annexes

### A. Liste des contrôleurs (22)

`Admin`, `Archive`, `Auth`, `Backups`, `Classification`, `Deposits`, `Disposal`, `Digital`, `Documents`, `GlobalSearch`, `Help`, `Loans`, `Metadata`, `Physical`, `Personnel`, `Retro`, `Rbac`, `Relationships`, `Retention`, `Search`, `Users` (+ constructeur).

### B. Liste des modèles (15)

`Archive_model`, `Backup_model`, `Classification_model`, `Deposit_model`, `Disposal_model`, `Digital_model`, `Dynamic_metadata_model`, `Global_search_model`, `Loan_model`, `Ocr_model`, `Physical_model`, `Rbac_model`, `Relationship_model`, `Retention_model`, `Retro_model`.

### C. Routes principales (`application/config/routes.php` — 230 routes)

| Famille | Routes représentatives |
|---|---|
| Authentification | `auth/login`, `auth/auth`, `auth/logout` (alias `archive/*`) |
| Pré-archives | `documents/prearchive`, `documents/save_document`, `documents/validate_document`, `documents/search_documents_ajax` |
| Archives finales | `documents/archive_final`, `documents/search_archives_ajax`, `documents/preview_archive_file`, `documents/download_archive_file`, `documents/view_pdf_protected`, `documents/serve_protected_pdf`, `documents/export_archives_csv` (alias `archive/*`) |
| Personnel | `personnel/index`, `personnel/ajouter`, `personnel/modifier`, `personnel/bordereau_pdf`, `personnel/preview_file`, `personnel/download_file` |
| Rétro | `retro/index`, `retro/create_box`, `retro/open_box/(:num)`, `retro/upload_doc`, `retro/close_scan`, `retro/assign_classif`, `retro/close_classement`, `retro/validate_list`, `retro/validate_box/(:num)` |
| Classification | `classification/index`, `classification/export_json`, `classification/import_json`, … |
| RBAC / Admin | `rbac/index`, `admin/dashboard`, `admin/trash`, `admin/consultations`, `users/index`, … |
| Recherche | `global_search/index`, `global_search/save`, … |

> **Avertissement de lisibilité** : les affirmations du présent rapport sont issues du code du dépôt à la date du 20/12/2026 (branche `dev`) ; les éléments non vérifiables dans le code sont explicitement signalés (« non vérifié », « à confirmer »).
