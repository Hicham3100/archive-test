# RAPPORT D’AUDIT — archive-test

## 1. Résumé Exécutif

Le projet dispose d’une architecture GED/GDA structurée, d’un RBAC, de protections CSRF, d’un hachage sécurisé des mots de passe et de contrôles d’accès par structure. Les fichiers numériques sensibles sont également stockés hors du webroot.

Des améliorations sont toutefois nécessaires : durcissement des sessions, limitation des erreurs en production, protection renforcée des fichiers sensibles et validation systématique du contrôle d’accès aux documents.

## 2. Cartographie rapide

- Point d’entrée : `index.php`
- Configuration base de données : `application/config/database.php`
- Paramètres applicatifs : `application/config/config.php`
- Authentification : `application/controllers/Archive.php`, `application/controllers/Auth.php`
- Contrôles RBAC : `application/core/MY_Controller.php`
- Modèles : `application/models/`
- Contrôleurs : `application/controllers/`
- Vues : `application/views/`
- Téléversements : `application/controllers/Documents.php`, `application/controllers/Digital.php`, `application/models/Digital_model.php`
- Conservation : `application/models/Retention_model.php`, `application/controllers/Retention.php`
- Fichiers privés numériques : `C:\archive-ged-private`
- Uploads historiques : `uploads/documents/`, `assets/archives/`

## 3. Tableau des Vulnérabilités

| Niveau | Type de faille | Fichier / Ligne | Description du risque | Correctif suggéré |
|---|---|---|---|---|
| ÉLEVÉ | Régénération de session | `Archive.php:65`, `Auth.php:68` | Aucun appel explicite à `session_regenerate_id()` après connexion. | Régénérer l’identifiant de session après vérification du mot de passe. |
| ÉLEVÉ | Timeout d’inactivité | `application/config/config.php:362-365` | L’expiration est fixée à 2 heures, mais aucun timeout réel d’inactivité n’est implémenté. | Vérifier un horodatage `last_activity` à chaque requête. |
| ÉLEVÉ | Sécurité des cookies | `application/config/config.php:386-387` | HTTPS désactivé dans la configuration, aucun réglage `SameSite` explicite. | Activer `Secure`, `HttpOnly` et `SameSite`. |
| ÉLEVÉ | Affichage des erreurs | `index.php:93-119` | L’environnement par défaut est `development` avec `display_errors = 1`. | Utiliser `production`, désactiver l’affichage et conserver les erreurs dans les journaux. |
| CRITIQUE | Fichiers sensibles | `.env`, `.htaccess`, `backups/`, fichiers SQL | `.env` existe et le `.htaccess` racine ne bloque pas les sauvegardes ou fichiers SQL. | Déplacer les sauvegardes hors du webroot et bloquer les fichiers sensibles. |
| ÉLEVÉ | IDOR PDF | `Archive.php:498-535`, `Documents.php:247-275` | Un chemin peut être fourni directement sans vérifier clairement son lien avec les droits de l’utilisateur. | Vérifier l’enregistrement, la structure, le propriétaire et le niveau de confidentialité. |
| ÉLEVÉ | Upload historique | `Archive.php:324`, `Documents.php:78` | Vérification principalement basée sur l’extension fournie. | Ajouter `finfo`, contrôle du contenu, noms aléatoires et antivirus. |
| MOYEN | CSRF | `config.php:429-433`, vues POST | CSRF activé sur de nombreux formulaires. Certaines routes AJAX/formulaires dynamiques nécessitent une vérification exhaustive. | Ajouter un contrôle systématique sur tous les POST critiques. |
| MOYEN | Fichiers historiques publics | `assets/archives/.htaccess`, `uploads/.htaccess` | Les archives sont accessibles via des chemins web historiques et certaines protections dépendent d’Apache. | Migrer vers un stockage privé avec téléchargement contrôlé. |
| FAIBLE | XSS | Vues principales | Les principales vues utilisent `html_escape()` ou échappement JavaScript. | Appliquer un échappement différent selon HTML, attribut, JS et URL. |
| FAIBLE | Injections SQL | Modèles applicatifs | Absence détectée de concaténation dynamique dans les requêtes principales. | Conserver le Query Builder et les paramètres liés dans toute nouvelle requête. |
| FAIBLE | Hachage des mots de passe | `Archive.php:48,141,271,298`, `Auth.php:51` | Les mots de passe utilisent `password_hash()` et `password_verify()`. | Migrer vers ARGON2ID si compatible. |
| MOYEN | Contrôle numérique | `Digital.php:123-170` | Les documents sont contrôlés par UUID, permission, confidentialité et service. | Étendre les contrôles aux versions, liens physiques et fonds. |
| FAIBLE | Indexation | `002_add_indexes.php` | Les colonnes principales de recherche sont indexées. | Ajouter des index composites pour les recherches simultanées fréquentes. |

## 4. Top 5 des Améliorations Prioritaires

1. Sécuriser `.env`, les sauvegardes, les fichiers SQL et les dossiers sensibles.
2. Régénérer les sessions après authentification et appliquer un timeout d’inactivité.
3. Activer HTTPS puis les attributs `Secure`, `HttpOnly` et `SameSite`.
4. Renforcer le contrôle d’accès aux PDF historiques et supprimer les chemins transmis directement par URL.
5. Uniformiser les téléversements avec `finfo`, des noms aléatoires et un stockage privé.

## 5. Points Forts du Projet

- RBAC fonctionnel avec permissions par module et action.
- Hachage sécurisé des mots de passe.
- Protection CSRF activée sur les principales actions.
- Stockage privé pour les archives numériques.
- Vérification MIME réelle avec `finfo` pour la bibliothèque numérique.
- SHA-256, UUID, déduplication et gestion des versions.
- Filtrage des documents selon les structures autorisées.
- En-têtes de sécurité HTTP déjà présents.
- Index SQL sur les champs de recherche courants.
- Recherche OCR full-text.
- Règles de conservation avec notifications, suspensions et validation double.
- Journalisation des connexions, consultations et activités.
- Échappement des données dans les vues principales.
- Usage de variables d’environnement pour les identifiants de base de données.
- SRI pour Bootstrap et Bootstrap Icons.
