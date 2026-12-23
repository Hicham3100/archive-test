# INDEX DE DOCUMENTATION — APPLICATION GED/GDA « ARCHIVE-TEST »

Ce dossier `documentation/` regroupe la documentation technique de l'application
« Archive-Test » (GED/GDA en CodeIgniter 3, PHP 8, MySQL), rédigée à partir de
l'analyse du code **réellement présent** dans le dépôt.

> **Rappel de rigueur** : toute affirmation de ces documents doit être vérifiable
> dans le code. Ce qui ne l'est pas y est signalé comme *« non vérifié »* ou *« à
> confirmer »*. Aucune fonctionnalité inexistante n'est documentée.

---

## Fichiers du dossier

| Fichier | Description |
|---|---|
| `RAPPORT_TECHNIQUE_GED.md` | Rapport technique global : présentation, périmètre, architecture (modules, contrôleur/route/vue), modèles et base de données, sécurité (authentification, RBAC, CSRF, CSP, anti-traversée, IDOR), flux de données, déploiement (XAMPP), recommandations. |
| `ALGORITHMES.md` | Six algorithmes majeurs en pseudo-code lisible (pas de PHP) : (1) Authentification/Login, (2) Dépôt d'un document pré-archive, (3) Validation pré-archive → archive finale, (4) Recherche globale avec filtrage RBAC, (5) Traitement de rétro-conversion, (6) Accès sécurisé à un PDF (protection IDOR). Chaque algorithme précise objectif, acteurs, variables, étapes numérotées, conditions et boucles. |
| `README.md` | Ce fichier : index des documents, sommaire, note sur les limites. |

---

## Sommaire de lecture recommandé

1. **Premier contact** : `RAPPORT_TECHNIQUE_GED.md` → *Résumé exécutif* et
   *Périmètre* pour l'essentiel.
2. **Architecture** : sections *Architecture*, *Modèles et base de données*,
   *Modules et périmètre fonctionnel* du rapport.
3. **Sécurité** : section *Sécurité* du rapport + algorithmes 1 et 6.
4. **Cœur métier** : algorithmes 2, 3, 4, 5 (dépôt, validation, recherche, rétro).

---

## Correspondance algorithme → code

Pour tracer chaque algorithme dans le code source :

| Algorithme | Méthode(s) de référence | Fichier(s) |
|---|---|---|
| 1 — Authentification | `Auth::auth` | `application/controllers/Auth.php` |
| 2 — Dépôt pré-archive | `Documents::save_document` | `application/controllers/Documents.php` |
| 3 — Validation | `Documents::validate_document` | `application/controllers/Documents.php` |
| 4 — Recherche RBAC | `GlobalSearch::index`, `Archive_model::search_archives` + `_apply_structure_filter`, `MY_Controller::_get_current_user_structures` | `application/controllers/GlobalSearch.php`, `application/models/Archive_model.php`, `application/core/MY_Controller.php` |
| 5 — Rétro-conversion | `Retro::create_box / open_box / upload_doc / close_scan / classify / assign_classif / close_classement / validate_box` | `application/controllers/Retro.php` |
| 6 — PDF protégé (IDOR) | `Documents::view_pdf_protected`, `Documents::serve_protected_pdf` | `application/controllers/Documents.php` |

> **À confirmer** : le tracé exact des chemins de fichiers entre
> `uploads/archives_finales/` (cibles des rétro-valides) et `assets/archives/`
> (cibles des validations classiques) est décrit dans `ALGORITHMES.md` ; la
> localisation physique définitive de chaque type de flux doit être confirmée
> sur l'instance de production (état du disque non vérifié ici).

---

## Note sur les limites

- Ces documents décrivent le comportement **du code source uniquement** ; ils
  ne constituent pas un référentiel métier formel.
- Les résultats de tests, les tailles de tables et les chiffres de production ne
  sont **pas** reportés ici (aucun test n'a été exécuté dans le cadre de cette
  rédaction).
- Tout élément non vérifiable dans le dépôt est explicitement marqué *« non
  vérifié »* ou *« à confirmer »* dans le rapport et les algorithmes.
