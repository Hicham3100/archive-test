# ALGORITHMES — APPLICATION GED/GDA « ARCHIVE-TEST »

Document accompagnant le *Rapport technique* (`RAPPORT_TECHNIQUE_GED.md`).
Chaque algorithme est donné en pseudo-code lisible (pas de code PHP), avec en-tête
(objectif, acteurs), variables, étapes numérotées, conditions et boucles. Les
noms de fonctions renvoient aux méthodes réelles du code.

---

## ALGORITHME 1 — Authentification (Login)

- **Objectif** : authentifier un utilisateur, durcir la session et l'orienter vers son espace.
- **Acteurs** : utilisateur (formulaire de connexion), serveur, cache, base `tb_authentification` + `login_history`.
- **Référence** : `Auth::auth`

**Variables**
- `username`, `password` — entrées du formulaire
- `cache_key` — clé du compteur d'essais
- `attempts` — nombre d'échecs récents
- `user` — ligne d'authentification
- jeton de session (nouveau `session_id`)

**Étapes**
1. Lire `username` et `password` depuis le formulaire (filtrage XSS natif).
2. SI `logged_in` est déjà vrai ALORS rediriger vers l'accueil et **FIN**.
3. Construire `cache_key = "login_attempts_" + md5(username + IP)`.
4. Lire `attempts` depuis le cache (0 si absent).
5. **ANTIBRUTE-FORCE** : SI `attempts ≥ 5` ALORS
   - afficher « Trop de tentatives. Réessayez dans 15 minutes. » et **FIN** (pas d'incrément).
6. Interroger la base : `user = login(username)` (l'objet compte ou nul).
7. SI `user` est nul **OU** `password_verify(password, user.password)` est faux ALORS
   - enregistrer l'essai dans le cache : `attempts + 1` (durée 900 s = 15 min)
   - journaliser `log_login(username, 'failed')`
   - afficher « Identifiants incorrects. » et **FIN**.
8. SI `user.status ≠ 'enabled'` ALORS
   - journaliser `log_login(username, 'disabled')`
   - afficher « Compte désactivé. » et **FIN**.
9. **REHACHAGE** : SI `password_needs_rehash(user.password)` ALORS
   - remplacer le mot de passe stocké par `password_hash(password, Argon2ID)` (mise à jour en base).
10. **SUCCÈS** :
    - effacer le compteur d'essais (`cache.delete(cache_key)`).
    - journaliser `log_login(username, 'success')`.
    - écrire la session : `logged_in`, `user_id`, `username`, `role`, `grade`, `lname`, `fname`.
    - **RÉGÉNÉRATION DE SESSION** : `session_regenerate_id(true)` puis renvoyer le cookie de session
      (HttpOnly, SameSite=Lax) avec le nouvel identifiant.
11. Rediriger vers l'accueil des documents et **FIN**.

**Boucles / conditions résumées** : une seule condition d'anti-brute-force, un test de hachage,
un rehash conditionnel. Pas de boucle.

---

## ALGORITHME 2 — Dépôt d'un document (Pré-archive)

- **Objectif** : enregistrer un courrier en zone pré-archive avec son fichier.
- **Acteurs** : gestionnaire / administrateur, formulaire, base `tb_documents`, disque `uploads/documents/`, journal `activity_log`.
- **Référence** : `Documents::save_document`

**Variables**
- champs du formulaire (`numero_boite`, `emetteur`, `destinataire`, `nature_document`, `sous_nature`, `structure_dam`, …)
- `fichier_path` — chemin relatif du fichier déposé (ou nul)
- `data` — jeu à insérer

**Étapes**
1. **DROITS** : `_check_login` ; exiger la permission `prearchives/ajouter` (sinon 403).
2. **VALIDATION FORMULAIRE** : règles `numero_boite`, `emetteur`, `destinataire`, `nature_document` obligatoires.
   SI échec ALORS rejouer la page avec les erreurs et **FIN**.
3. **VALIDATION FICHIER** : SI un fichier est présent ALORS
   - contraindre : répertoire cible `uploads/documents/`, types `pdf|doc|docx|xls|xlsx|jpg|png`, taille ≤ 10 Mo.
   - **NOM ALÉATOIRE** : `encrypt_name = TRUE` (nom chiffré, non devinable).
   - **DÉPLACEMENT PHYSIQUE** : exécuter l'upload vers `uploads/documents/<nom_chiffré>`.
   - SI échec ALORS afficher les erreurs d'upload et **FIN**.
   - Sinon `fichier_path = "uploads/documents/" + nom_chiffré`.
4. **INSERTION EN BASE** : construire `data` (champs + `fichier_path` + `created_by` + horodatage)
   et insérer dans `tb_documents`.
5. **JOURNALISATION** : `log_activity(username, 'Création document', 'Boîte n°' + numero_boite)`.
6. Rediriger avec message succès/échec et **FIN**.

**Conditions** : validation formulaire, présence du fichier, résultat de l'insertion. Pas de boucle.

---

## ALGORITHME 3 — Validation (Pré-archive → Archive finale)

- **Objectif** : basculer un document validé de `tb_documents` vers `tb_archives`, de façon atomique.
- **Acteurs** : administrateur / gestionnaire, base (`tb_documents`, `tb_archives`), disque (`assets/archives/<boîte>/`), journal `activity_log`.
- **Référence** : `Documents::validate_document`

**Variables**
- `document_id`, `numero_boite` — entrées
- `document` — ligne pré-archive
- `fichier_source`, `dossier_cible`, `fichier_cible`
- `insert_ok`, `delete_ok`

**Étapes**
1. **DROITS** : `_check_login` ; si l'utilisateur ne peut pas valider (`_can_validate`) ALORS
   répondre `status = false` et **FIN**.
2. **RÉCUPÉRATION** : `document = get_document_by_id(document_id)` ; si introuvable ALORS `false` et **FIN**.
3. **VÉRIFICATION DISQUE** : si `document.fichier` est vide **OU** le fichier n'existe pas sur le disque
   ALORS `false` (fichier source manquant) et **FIN**.
4. **PRÉPARATION CIBLE** :
   - `dossier_cible = assets/archives/` + numéro de boîte normalisé (padding 7).
   - créer le dossier récursivement s'il est absent.
5. **COPIE PHYSIQUE** : copier le fichier source vers `assets/archives/<boîte>/<nom>` ;
   SI échec ALORS `false` et **FIN**.
6. **TRANSACTION ATOMIQUE** :
   - `trans_start()`
   - `insert_ok = INSERT tb_archives` (avec le chemin cible comme `fichier`)
   - `delete_ok = DELETE tb_documents` (le pré-archive)
   - `trans_complete()`
   - **ROLLBACK** : SI `trans_status() = false` **OU** `insert_ok = false` **OU** `delete_ok = false`
     ALORS la transaction est annulée, répondre `status = false` et **FIN** (le document reste en pré-archive).
7. **SUCCÈS** : journaliser `log_activity('Validation archive', …)` et répondre `status = true`.

**Boucles / conditions** : plusieurs conditions de garde ; le cœur est la transaction avec rollback. Pas de boucle.

---

## ALGORITHME 4 — Recherche globale avec filtrage RBAC

- **Objectif** : renvoyer des résultats de recherche restreints aux documents accessibles à l'utilisateur.
- **Acteurs** : tout utilisateur connecté, base multi-tables, module RBAC (`Rbac_model`).
- **Références** : `GlobalSearch::index`, `Archive_model::search_archives` + `_apply_structure_filter`, `_get_current_user_structures`

**Variables**
- `term` — mot-clé saisi
- `filters`, `sources`, `tri`, `sens`, `page`, `per_page`
- `role_name` — rôle résolu (super_admin, admin, gestionnaire, utilisateur, lecteur)
- `structures` — structures autorisées de l'utilisateur
- `recherche`

**Étapes**
1. **LECTURE** : récupérer le mot-clé `term` et les filtres (GET/POST), `tri`, `sens`, pagination.
2. **RÉCUPÉRATION RÔLE + STRUCTURES** :
   - `role_name` : dériver le rôle le plus fort de l'utilisateur (RBAC, repli sur `role`/`grade`).
   - `structures = get_user_structures(username)` (liste des structures de sa fiche).
3. **CONSTRUCTION DE LA REQUÊTE** :
   - composer une interrogation Query Builder sur les tables concernées (selon `sources`) ;
   - appliquer `term` + `filters` ;
   - **FILTRE SELON RÔLE** :
     - SI rôle est **admin** ALORS aucun filtre de structure (accès universel, `structures = []`);
     - SINON (gestionnaire/utilisateur) ALORS restreindre la requête : `structure_dam IN (structures)`
       (comparaison sur `structure_dam` uniquement, jamais sur `sous_nature`).
   - appliquer tri, ordre et pagination (`per_page` bornée 5..100).
4. **EXÉCUTION** : exécuter la requête → `recherche` (lignes + total).
5. **RETOUR** : renvoyer `recherche` (résultats paginés) et **FIN**.

**Boucles / conditions** : branchement de rôle admin vs utilisateur ; boucle implicite de pagination.

---

## ALGORITHME 5 — Traitement Rétro-conversion

- **Objectif** : faire passer un stock antérieur (boîtes) de la zone de scan à la zone d'archives finales.
- **Acteurs** : gestionnaire / chef (validation), base `retro_boxes`/`retro_documents`/`retro_audit`/`tb_archives`, disque.
- **Références** : `Retro::create_box`, `open_box`, `upload_doc`, `close_scan`, `classify`/`assign_classif`, `close_classement`, `validate_box`

**Étapes (par phase)**

**A. Création de la boîte temporaire**
1. Exiger le droit `retro/creer`.
2. Insérer une boîte dans `retro_boxes` (statut `en_attente` ou `en_cours`).

**B. Ouverture + scan vrac**
3. `open_box` : passer la boîte en statut de scan ; le scan est ouvert.
4. **SCAN** : pour CHAQUE document soumis (`TANT QUE` il reste des fichiers) :
   - validation upload (types `pdf|jpg|jpeg|png|tiff`, ≤ 20 Mo, nom chiffré, dossier `uploads/retro/`);
   - insertion dans `retro_documents` (`file_path = uploads/retro/<nom>`, métadonnées).
5. `close_scan` : refermer la phase de scan (statut `scanne`).

**C. Classement virtuel**
6. `classify` / `assign_classif` : pour CHAQUE document non classé (`POUR` chaque document) :
   - associer un nœud du plan de classement (`classification_node_id`) ;
   - vérifier que TOUS les documents ont un classement (sinon le blocage de validation).
7. `close_classement` : refermer la phase de classement (statut `classe`).

**D. Validation par le chef**
8. `validate_box` : exiger le droit `retro/valider` ; vérifier statut `classe` et zéro document non classé.
9. **Génération du numéro définitif** : `DEF-RETRO-AAAA-NNN`.
10. **Copie physique préalable** : pour CHAQUE document ayant un `file_path` :
    - `POUR` chaque doc : copier le fichier de `uploads/retro/` vers `uploads/archives_finales/AAAA/boîte/<aléatoire>.ext` ;
    - vérifier intégrité (taille identique) ;
    - **SI une copie échoue** : supprimer TOUTES les copies de cet appel, journaliser l'erreur,
      ne PAS toucher au statut ni insérer (retour arrière), **FIN**.
11. **Migration transactionnelle vers `tb_archives`** :
    - `trans_start()` ;
    - `POUR` chaque doc : `INSERT tb_archives` (`fichier` = chemin de la copie) + `link_to_final_archive` ;
    - mettre à jour le statut de la boîte (`valide`) **dans** la transaction ;
    - `trans_complete()` ;
    - **ROLLBACK** : SI échec ALORS supprimer les copies créées, journaliser, laisser la boîte en `classe`, **FIN**.
12. Journaliser l'audit (`retro_audit`) et afficher le résultat.

**Boucles** : scan (TANT QUE), classement (POUR), copies et insertions (POUR). Conditions d'échec avec rollback.

---

## ALGORITHME 6 — Accès sécurisé à un PDF (protection IDOR)

- **Objectif** : servir un PDF protégé par jeton, en interdisant l'accès non autorisé (traversée de chemin + droits).
- **Acteurs** : utilisateur connecté, base de droits, session, base de fichiers, visionneuse PDF (pdf.js + filigrane CSS).
- **Références** : `Documents::view_pdf_protected`, `Documents::serve_protected_pdf`

**Variables**
- `file` — chemin relatif demandé (GET)
- `chemin_reel` — résultat de `realpath`
- `dossiers_autorises` — liste des préfixes autorisés (`assets/archives/`, `uploads/`, `uploads/documents/`)
- `role`, `structures` — droits de l'utilisateur
- `token` — jeton à usage unique

**Étapes**
1. **CONTRAINTES** : `_check_login` ; si `file` est vide ALORS 404 et **FIN**.
2. **VÉRIFICATION CHEMIN (anti-traversée)** :
   - `chemin_reel = realpath(FCPATH + file)` ;
   - SI `chemin_reel` est nul **OU** ne commence par AUCUN des `dossiers_autorises` ALORS 404 ;
   - SI `file` ne finit pas par `.pdf` **OU** le fichier n'existe pas ALORS 404 et **FIN**.
3. **VÉRIFICATION DES DROITS (selon rôle et structure)** :
   - SI l'utilisateur est **admin** **OU** **gestionnaire** ALORS accès accordé ;
   - SINON :
     - chercher la ligne `tb_archives.fichier = file` → SI trouvée ET `structure_dam` dans `structures` ALORS accès ;
     - SINON chercher `tb_documents.fichier = file` → idem ;
     - SINON chercher `digital_documents` → idem ;
     - **SI aucun accès** (fichier orphelin ou structure étrangère) ALORS **BLOCAGE 404** et **FIN**.
4. **GÉNÉRATION TOKEN UNIQUE** : `token = hex( random_bytes(32) )` ;
   - stocker `session["pdf_token_" + token] = chemin_reel` (usage unique, consommé au service).
5. **REDIRECTION VERS LA VISIONNEUSE** :
   - construire l'URL de service `serve_protected_pdf?token=…` ;
   - afficher la vue `pdf_viewer_protected` (pdf.js + filigrane CSS user/IP/date, clic droit / impression bloqués côté client).
6. (À la demande du fichier) **SERVING** : `serve_protected_pdf` relit le jeton, vérifie qu'il existe encore,
   le **consomme** (suppression de la session), renvoie le PDF avec `nosniff`, **FIN**.

**Boucles / conditions** : itération sur les dossiers autorisés (étape 2) et sur les trois sources de droits (étape 3) ;
le refus produit systématiquement un 404.
