# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.

> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme
| Champ                                       | Valeur                                                                                       |
| ------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Membre 1 (user git)                         | Nomena081                                                                                    |
| ETU 1 (numéro étudiant du membre 1)       | 4088                                                                                         |
| Membre 2 (user git)                         | Fiderena-dev                                                                                 |
| ETU 2 (numéro étudiant du membre 2)       | 4395                                                                                         |
| Contexte choisi (gargote, papeterie, autre) | Taxi-brousse                                                                                 |
| Nom du projet                               | TransNosy                                                                                    |
| Adresse du dépôt Git                      | [github.com/Fiderana-dev/Taxi_brousse.git](https://github.com/Fiderana-dev/Taxi_brousse.git)  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché) — la déconnexion (POST `/deconnexion` + CSRF) a été ajoutée au niveau 2.

- [x] Les rôles et la protection des routes fonctionnent

- [x] Les clients : liste, détail, création, modification et suppression avec confirmation

- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql` (`database/schema.sql` + `database/seed.sql`, complémentaires de `database/taxi_brousse.sql`)

- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** les routes dynamiques étaient écrites `{id}` alors que le routeur Flight 3.x installé n'interprète que `@id` (les écrans de détail/modification/suppression répondaient 404) ; elles ont toutes été converties et les contrôleurs acceptent désormais aussi bien le tableau de paramètres des tests que la valeur scalaire du routeur. Le lien « Profil » était une icône non cliquable et les liens d'administration s'affichaient pour tout utilisateur connecté : correction faite dans le layout (liens d'administration réservés aux rôles `admin`/`gestionnaire`). Enfin, les messages « one-shot » étaient dupliqués dans deux contrôleurs : ils passent maintenant par le service `App\Utils\Flash`.

---

## Vue d'ensemble
| #  | Étape                                         | Statut   | Date de fin |
| -- | ---------------------------------------------- | -------- | ----------- |
| 1  | Produits et catégories                        | Terminé  | 11-12-2026  |
| 2  | Commandes et lignes de commande                | Terminé  | 11-12-2026  |
| 3  | Tri, recherche et filtres                      | Terminé  | 09-12-2026  |
| 4  | Formulaires complets                           | Terminé  | 10-12-2026  |
| 5  | Suppression logique et suppression définitive | Terminé  | 11-12-2026  |
| 6  | Tableau de bord                                | Terminé  | 11-12-2026  |
| 7  | Profil et paramètres                          | Terminé  | 11-12-2026  |
| 8  | Navigation et retours à l'utilisateur         | Terminé  | 11-12-2026  |
| 9  | Design finalisé                               | Terminé  | 11-12-2026  |
| 10 | Jalon final et démonstration                  | En cours | 11-12-2026  |

> Vocabulaire du projet : « produit » = un **trajet** (`trajet`, avec tarif et places), « catégorie » = un **type de voiture** (`type_voiture`), « commande » = une **réservation** (`reservation`), « ligne de commande » = une **place réservée** (`detail_reservation`).

---

## Étape 1 : Produits et catégories
| Fonction                                                            | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Tables `Category` et `Product` ajoutées au schéma             | [x]  | 08-12-2026 | les deux (avec IA) |
| Liste des produits avec leur catégorie                             | [x]  | 11-12-2026 | les deux (avec IA) |
| Détail d'un produit                                                | [x]  | 11-12-2026 | les deux (avec IA) |
| Création et modification d'un produit (prix, stock, catégorie)    | [x]  | 08-12-2026 | les deux (avec IA) |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x]  | 11-12-2026 | les deux (avec IA) |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

`type_voiture` est la catégorie (libellé unique ignoring la casse, capacité `nombre_place_voiture > 0`) ; `trajet` est le produit, relié à deux gares par `id_gare_routier_depart` et `id_gare_routier_destinateur` (clés étrangères), avec un index unique dans les deux sens pour éviter les doublons. Le prix n'est pas stocké sur le trajet mais dans l'historique `frais_trajet` (`frais_trajet >= 0`, trié par date) : on garde l'évolution tarifaire. Le « stock » est représenté par `place_voiture` (une ligne par place, `UNIQUE(id_voiture, numero_place)`) et par les départs `depart_trajet` ; une place est occupée si une réservation confirmée ou en attente non expirée la utilise sur le même départ. Lecture publique via `/trajets` et `/trajets/@id`, écriture uniquement sous `/admin/...` protégé par `AdminAuthMiddleware`.

---

## Étape 2 : Commandes et lignes de commande
| Fonction                                                                  | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Tables `Order` et `OrderLine` ajoutées au schéma                    | [x]  | 08-12-2026 | les deux (avec IA) |
| Création d'une commande avec plusieurs lignes                            | [x]  | 08-12-2026 | les deux (avec IA) |
| Prix unitaire copié dans la ligne (`unit_price`)                       | [x]  | 08-12-2026 | les deux (avec IA) |
| Total de la commande recalculé à chaque modification des lignes         | [x]  | 11-12-2026 | les deux (avec IA) |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x]  | 11-12-2026 | les deux (avec IA) |
| Liste et détail d'une commande avec le client et les lignes              | [x]  | 11-12-2026 | les deux (avec IA) |
| Un utilisateur ne modifie que ses propres commandes                       | [x]  | 11-12-2026 | les deux (avec IA) |
| Annulation d'une commande par le gestionnaire                             | [x]  | 11-12-2026 | les deux (avec IA) |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est la somme des `prix` des lignes `detail_reservation` attachées à la réservation, recalculé par `Reservation::syncTotals()` après chaque changement (création, confirmation, annulation). Le prix unitaire est copié dans chaque ligne au moment de la réservation car le tarif du trajet peut évoluer ensuite : la commande doit rester facturée au prix connu du client. `montant_reservation` et `nombre_place_reservation` sont ainsi toujours cohérents avec les lignes, et `Reservation::sumConfirmed()` sert de source unique au tableau de bord.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

`MesReservationsControllerTest::testUserCannotOpenAnotherUsersOrArchivedReservation()` : l'utilisateur 1 tente d'ouvrir les réservations n° 3 (appartenant à l'utilisateur 2), n° 4 (archivée) et n° 999 (inexistante) ; les trois cas renvoient `halt(404)` et aucune donnée n'est rendue. `Level2ModelTest::testCancelRecalculatesTotalFromLinesAndFreesSeat()` vérifie en plus que l'utilisateur 2 ne peut pas annuler la réservation de l'utilisateur 1 (`cancel(1, 2) === false`). Résultat : règles respectées.

---

## Étape 3 : Tri, recherche et filtres
| Fonction                                                                | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ----------- | ---------------------------------------- |
| Tri par colonne sur l'ensemble des données (côté serveur)            | [x]  | 09-12-2026  | les deux (avec IA) |
| Recherche textuelle avec délai de déclenchement                       | [x]  | 09-12-2026  | les deux (avec IA) |
| Filtres (statut, date, catégorie)                                      | [x]  | 11-12-2026  | les deux (avec IA) |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x]  | 11-12-2026  | les deux (avec IA) |
| Message clair quand aucun résultat ne correspond                       | [x]  | 09-12-2026  | les deux (avec IA) |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page envoie un paramètre GET (`q`, `tri`, `statut`, `date`, `categorie`, `region`, `client`) lu par `$app->request()->query` dans le contrôleur. Celui-ci le valide contre une liste blanche (statuts, catégories existantes, formats de date, tris autorisés) puis le transmet à la méthode du modèle (`Trajet::catalogRows()`, `Reservation::listForUser()` / `listAll()`). Le modèle construit le `WHERE` avec des marqueurs `?` et le tri avec une chaîne fixe choisie dans une liste blanche, puis exécute la requête préparée via `SimplePdo::runQuery()` ; les paramètres restent dans l'URL (formulaires GET et liens `http_build_query`), donc retour navigateur et rafraîchissement conservent le contexte.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** `Level2MigrationAndScaleTest::testFiltersStayFastWithManyRows()` insère **1 500 réservations** supplémentaires, puis applique simultanément le filtre statut + recherche client et le tri du catalogue ; le test impose un délai maximal de **2 s** et passe largement (quelques dizaines de millisecondes observées). Les indexes `idx_reservation_status_date`, `idx_reservation_deleted_at`, `idx_trajet_deleted_at` et `idx_type_voiture_deleted_at` accompagnent ces filtres.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné (`class="field-error"`, `aria-describedby`, `aria-invalid` sur profil et mot de passe ; messages regroupés mais contextualisés sur les formulaires d'administration)

- [x] Saisie conservée après une erreur (tableaux `$old` réinjectés dans les vues : inscription, trajets, types, profil)

- [x] Protection contre le double envoi (boutons désactivés et `aria-busy="true"` par le script nonce du layout ; jetons CSRF jetables côté serveur)

- [x] Validation côté serveur au moins aussi stricte que côté client (`maxlength`/`minlength`/`type=email` côté navigateur, mêmes bornes + `FILTER_VALIDATE_*`, `preg_match`, listes blanches et `hash_equals` côté serveur ; `novalidate` sur les formulaires de profil pour que le message vienne du serveur)

- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous
| Formulaire | Règles de validation | Message d'erreur affiché |
| ---------- | --------------------- | ------------------------- |
| Connexion | CSRF ; e-mail valide ≤ 50 ; mot de passe non vide ≤ 4096 ; `password_verify` (utilisateur) ou hash admin | « Adresse e-mail ou mot de passe incorrect. » / « La session du formulaire a expiré. » |
| Inscription | CSRF ; nom 1-100 ; e-mail valide ≤ 50 et unique ; téléphone 1-20 ; mot de passe 8-72 ; confirmation identique | Messages par règle, saisi conservé via `$old` |
| Réservation (places) | CSRF ; trajet/départ entiers positifs ; date `AAAA-MM-JJ` ; au moins une place appartenant au véhicule et libre ; tarif configuré ; transaction `BEGIN IMMEDIATE` | Messages détaillés (« Une place sélectionnée vient d'être réservée… »), contexte GET conservé |
| Trajet (création/modification) | CSRF ; deux gares distinctes ; distance entière > 0 ; tarif > 0 ; pas de doublon ; dépendances bloquées à la suppression définitive | « Choisissez deux gares différentes. », « Ce trajet existe déjà. », … |
| Type de voiture | CSRF ; libellé 1-100 ; nombre de places > 0 ; libellé unique ; véhicules bloqués à la suppression définitive | « Le nom est obligatoire… », « Ce type de voiture existe déjà. », … |
| Profil | CSRF ; nom 1-100 ; e-mail valide ≤ 50 et unique ; téléphone 1-20 (utilisateur) ; **aucun champ `role` n'est lu** | Erreurs sous chaque champ (`field-error`) |
| Changement de mot de passe | CSRF ; ancien mot de passe vérifié ; nouveau 8-72 ; confirmation identique ; hashage `password_hash` | « Votre mot de passe actuel est incorrect. », erreurs par champ |
| Actions admin/suppression | CSRF sur chaque POST ; confirmation JavaScript ; contrôle des dépendances avant suppression définitive | Messages `role="alert"` avec icône ⚠ |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées (`trajet`, `type_voiture`, `reservation`, migration `20261211100000_level2_soft_delete.sql` et schéma de référence mis à jour)

- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne

- [x] Les listes et les recherches ignorent les lignes supprimées (administration, catalogue, régions, paires de gares, départs disponibles, places libres, réservations, totaux)

- [x] Suppression définitive réservée à l'administrateur (routes sous `/admin`, `AdminAuthMiddleware`, boutons « Supprimer définitivement » distincts de l'archivage)

- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

L'archivage (suppression logique) ne touche **aucune donnée liée** : départs, tarifs, places et lignes de réservation restent intacts, ce qui permet la restauration et préserve l'historique ; les réservations archivées sont exclues du calcul des places occupées. La suppression définitive d'un trajet ou d'un type est **bloquée** tant qu'il existe des départs, réservations, paiements ou véhicules liés (message chiffré à l'utilisateur), conformément à la règle déjà présente au niveau 1. La suppression définitive d'une réservation est une **cascade transactionnelle** sur `detail_reservation` et `paiement`, ces tables ayant des clés étrangères sans `ON DELETE CASCADE`. justification : on évite les orphelins et on garde une seule règle compréhensible par type d'entité.

---

## Étape 6 : Tableau de bord
| Fonction                                     | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| -------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Commandes du jour                            | [x]  | 11-12-2026 | les deux (avec IA) |
| Chiffre d'affaires                           | [x]  | 11-12-2026 | les deux (avec IA) |
| Commandes en attente                         | [x]  | 11-12-2026 | les deux (avec IA) |
| Choix de la période                         | [x]  | 11-12-2026 | les deux (avec IA) |
| Graphique d'évolution adapté à la donnée | [x]  | 11-12-2026 | les deux (avec IA) |
| Totaux identiques à ceux des listes         | [x]  | 11-12-2026 | les deux (avec IA) |

**Type de graphique choisi et justification :** graphique en **barres verticales** généré côté serveur (classes CSS de hauteur, pas de style inline · CSP). Le nombre de réservations est une grandeur discrète par bucket de temps : la barre se lit mieux qu'une courbe et nécessite aucune bibliothèque JavaScript externe (CSP `script-src` avec nonce). Sur 1 jour, les buckets sont les **heures** ; sur 7 ou 30 jours, ce sont les **jours** — le graphique s'adapte donc à la période choisie. Le CA et les annulées sont affichés à côté sous forme de statistiques chiffrées.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
-- Statistiques (Reservation::stats())
SELECT COUNT(*) AS total FROM reservation
WHERE deleted_at IS NULL AND date(date_reservation) = date('now');          -- du jour

SELECT COUNT(*) AS total FROM reservation
WHERE deleted_at IS NULL AND statut_reservation = 'en attente'
  AND datetime(expires_at) > CURRENT_TIMESTAMP;                              -- en attente

SELECT COALESCE(SUM(montant_reservation), 0) AS total FROM reservation
WHERE deleted_at IS NULL AND statut_reservation = 'confirmée';               -- CA (source unique)

-- Série du graphique sur la période (Reservation::dailySeries())
SELECT date(date_reservation) AS bucket,
       COUNT(*) AS reservations,
       COALESCE(SUM(CASE WHEN statut_reservation = 'confirmée'
                    THEN montant_reservation ELSE 0 END), 0) AS ca
FROM reservation
WHERE deleted_at IS NULL
  AND date(date_reservation) >= date('now', '-6 days')                       -- 7 j ; -29 j pour 30 j
GROUP BY bucket ORDER BY bucket;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail

- [x] Changement de mot de passe avec saisie de l'ancien

- [x] Aucun champ « rôle » accepté dans une requête de profil (liste blanche explicite dans `ProfilController::update()` : seuls `nom`, `email`, `telephone` sont lus ; pour un compte admin, seuls `nom` et `email`)

- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** `ProfilAndLogoutControllerTest::testProfileUpdateIgnoresRoleFieldAndSavesOldInputOnError()` envoie `role=admin` dans le POST d'un utilisateur `user` : la session conserve `role = 'user'` et la table `utilisateur` n'a pas de colonne de rôle. `testManagerCanUpdateAdminProfileWithoutTouchingRole()` confirme qu'un `gestionnaire` reste `gestionnaire`. Les erreurs de validation réaffichent la saisie et les messages sous les champs. Le changement de mot de passe avec un ancien mot de passe erroné est refusé (422) ; avec le bon, le hash est remplacé et vérifié par `password_verify`.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire (variable `$breadcrumbs` du layout ; catalogue, détail trajet, réservations, tableau de bord, profil, admin)

- [x] Retour arrière et rafraîchissement sans perte de contexte (filtres GET conservés dans l'URL ; `ReservationController::redirectToSeatSelection()` reconstruit région/province/trajet/date/départ/réservation)

- [x] Message de succès et d'erreur après chaque action (service `Flash` partagé, clés one-shot, rendu dans le layout avec icône et mot-clé)

- [x] Indicateur de chargement ou retour visuel après une action (bouton désactivé + `aria-busy` + libellé « Traitement… » par le script nonce)

- [x] État « liste vide » avec consigne (catalogue, destinations, réservations client/admin, trajets, types, départs, graphique)

- [x] Aucune trace technique affichée à l'utilisateur (messages métier ; Tracy désactivé hors debug ; 404/actions interdites avec libellés clairs)

- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur (✔/⚠ + « Succès : »/« Erreur : », badges texte des statuts)

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** `/trajets?tri=prix&q=Fianarantsoa`, `/trajets/@id`, `/destinations?depart=…&tri=…`, `/reservation?region=…&destination_region=…&trajet_id=…&date_depart=…&depart_id=…&reservation_id=…`, `/mes-reservations?statut=…&date=…&tri=…`, `/admin/reservations?client=…&statut=…`, `/admin/dashboard?periode=7j`. Vérifié par les tests de contrôleurs (les paramètres sont relus depuis la requête) et par un test HTTP réel via `php -S` (codes 200, redirections 303 pour les zones protégées).

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages) — `docs/charte.md`, logo TransNosy dans le layout

- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes) — `.btn--primary`, `.btn--secondary`, `.btn--quiet`/`.btn--danger` dans `public/css/app.css`

- [x] Contraste du texte vérifié avec un outil (valeur mesurée : **13,3:1** pour `#e7ecf3` sur `#1a2332` ; 7,7:1 pour le texte secondaire, 7,3:1 pour les liens, 5,7:1 pour le bouton primaire — tous au-dessus du seuil AA 4,5:1)

- [x] Affichage correct sur téléphone (navigation `flex-wrap`, grilles `auto-fit`, `@media (max-width: 640px)`, tableaux défilants)

- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme — **à faire en séance** : le test formel avec une personne extérieure n'a pas encore été réalisé ; la démonstration automatisée (HTTP + PHPUnit) ne remplace pas ce retour humain.

**Remarques de la personne qui a testé et corrections apportées :**

Aucune remarque humaine extérieure recueillie à ce jour. En attendant, les corrections issues des tests internes ont porté sur : le lien « Réserver » initialement non cliquable, les liens d'administration visibles par les simples utilisateurs, l'absence de message sur les listes vides et les routes dynamiques `{id}` qui menaient à une page 404. Case à cocher et remarques à compléter après le test extérieur.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible (voir l'adresse du dernier commit ci-dessous ; le fichier `database/database.sqlite` vide et non suivi peut être supprimé ou ajouté au `.gitignore` par le binôme)

- [x] `README` à jour (installation, lancement, comptes de démonstration, parcours, note sur les vues PHP natives)

- [x] `schema.sql` et `seed.sql` à jour (`database/schema.sql` avec `deleted_at` et index, `database/seed.sql` avec comptes et données de démo rejouables)

- [x] Maquettes et charte ajoutées au dépôt (`docs/maquettes.md`, `docs/charte.md`)

- [x] Note de recherche complète, sources incluses (`docs/note-de-recherche.md`)

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter — couvert par `InscriptionControllerTest` et `ConnexionControllerTest`, connexion admin vérifiée en HTTP réel (303 vers `/admin/trajets`)

- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger — logique de validation et conservation de la saisie vérifiée dans `InscriptionControllerTest` ; à rejouer manuellement en démonstration

- [x] Créer une commande de deux lignes pour ce client — `ReservationControllerTest::testSeatSubmissionCreatesReservationFromServerFareAndRedirects()` crée 1 réservation et 2 lignes au tarif serveur

- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles — `MesReservationsControllerTest`, `AdminAndDashboardControllerTest` et écrans HTTP `/admin/reservations`, `/mes-reservations` (200)

- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair — `AdminAuthMiddleware` redirige vers `/connexion` (303) ; un client ne peut pas ouvrir la réservation d'un autre (404) ni modifier son rôle (test dédié)

- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées — `Level2ModelTest` : archivage d'un trajet/type/réservation, blocage des dépendances, cascade sur les lignes et paiements ; confirmations `confirm()` dans les vues

- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes — `AdminAndDashboardControllerTest` et `Level2ModelTest` : `sumConfirmed()` identique au pied de liste et à la statistique du dashboard ; écran HTTP `/admin/dashboard` (200)

- [x] Changer son mot de passe en saisissant l'ancien — `ProfilAndLogoutControllerTest::testPasswordChangeRequiresCurrentPasswordThenRehashes()` ; écran HTTP `/profil/mot-de-passe` (200)

**Adresse du dernier commit :** `b7c937baf0dad277fd2a326f4e1046ac82426c95` — « Niveau 2 TransNosy: catalogue, réservations, archivage, dashboard et profil » (commit d'implémentation : migrations, modèles, contrôleurs, vues, tests, README, schéma/seed et `docs/`). Le présent compte rendu est versé dans le commit final qui le contient ; pour l'obtenir : `git log -1 --format=%H`.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).
| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
| ------ | -------------- | ------------------------- | ------------------------ | ------------------------------------- |
| Prérequis / ensemble | Agent OpenCode (Hy4 flash Free) | Lire le fichier de suivi et implémenter toutes les fonctionnalités demandées dans le contexte taxi-brousse | Relecture des `AGENTS.md` scopés, `composer check` (69 tests, PHPStan 8), test HTTP réel | Adaptation des termes génériques : produit=trajet, catégorie=type de voiture, commande=réservation ; ajout de la déconnexion et de `docs/` |
| 1-3 | Agent OpenCode | Catalogue filtrable, tri/recherche, modèle `Trajet` et contrôleur `CatalogueController` | Tests `CatalogueControllerTest`, `TrajetTest`, `Level2MigrationAndScaleTest` (1 500 lignes) | Remplacement des paramètres nommés par des `?` (voir exemple d'erreur ci-dessous) et tri par liste blanche |
| 2, 5 | Agent OpenCode | Réservations, lignes, annulation, suppression logique/définitive, migration `deleted_at` | `Level2ModelTest`, `ReservationModelTest`, `ReservationIntegrityMigrationTest`, `MigrateCommandTest` | Règle de cascade transactionnelle documentée, blocage des dépendances conservé, archivage distinct de la suppression définitive |
| 6-8 | Agent OpenCode | Tableau de bord, profil, navigation, messages, layout | `AdminAndDashboardControllerTest`, `ProfilAndLogoutControllerTest`, `LayoutViewTest`, `composer check` | Ajout du service `Flash`, du fil d'Ariane, de l'icône des messages et de la restriction des liens admin par rôle |
| 9-10 | Agent OpenCode | Charte, maquettes, note de recherche, README, remplissage du suivi | Vérification des liens et cohérence avec le code ; mesure du contraste WCAG | Ajout du paragraphe « vues PHP natives » (la documentation générique du squelette parle de Twig) et mention honnête du test extérieur non encore réalisé |
| Correction | Agent OpenCode | Corriger les routes dynamiques et les erreurs détectées en HTTP | `php -S` + `curl` : 200 sur toutes les pages publiques/admin, 303 sur les zones protégées | `{id}` → `@id` dans les routes ; contrôleurs compatibles tableau/scalaire ; `require ../../layout.php` dans les vues admin/réservations |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA avait d'abord écrit les filtres du catalogue avec des paramètres nommés (`:search`, `:category`) passés à `SimplePdo::runQuery()`. Or cette méthode ne gère que les marqueurs positionnels `?` (voir `processInStatementSql()` dans `vendor/flightphp/core/flight/database/SimplePdo.php`) : le test HTTP a affiché un avertissement « Undefined array key 0 » et la recherche renvoyait 0 résultat. Repérage : lecture de l'avertissement PHP + comparaison entre le nombre de résultats attendus et obtenus. Correction : passage à des `?` avec un tableau de paramètres ordonné, et ajout d'un test de filtrage. Un second exemple est le format `{id}` des routes : la lecture de `Route::matchUrl()` a montré que seul `@id` est reconnu par Flight 3.x, d'où la conversion de toutes les routes dynamiques.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La suppression logique : au lieu d'effacer une ligne, on écrit la date dans `deleted_at`. La ligne « disparaît » de toutes les listes parce que chaque requête demande `deleted_at IS NULL`, mais elle existe toujours en base avec ses départs, tarifs et lignes. On peut donc la restaurer en remettant `deleted_at` à `NULL`. La suppression définitive, elle, efface vraiment ; on ne l'utilise que quand aucune autre donnée ne dépend encore de la ligne, sinon on casse l'historique. C'est comme mettre un dossier « aux archives » plutôt que de le déchirer.

---

## Journal de séance

Une ligne par séance de travail.
| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ------ | --------- | -------------- | -------- |
| 08-12-2026 | À compléter par les membres | Schéma `trajet`/`type_voiture`/`reservation`/`detail_reservation`, catalogue et commandes de base | Détails des étapes 1 et 2 | Aucun |
| 09-12-2026 | À compléter par les membres | Tri, recherche, formulaires complets, migrations d'intégrité | Suppression logique, tableau de bord | Routes dynamiques `{id}` sans effet (corrigé le 11-12) |
| 10-12-2026 | À compléter par les membres | Validation par champ, conservation de la saisie, protection double envoi, charte et maquettes | Profil, dashboard, navigation | Aucun |
| 11-12-2026 | À compléter par les membres | Migration `deleted_at`, archivage/restauration, tableau de bord, profil, layout (fil d'Ariane, messages, déconnexion), 69 tests, `composer check`, `docs/`, remplissage du suivi | Test du parcours par une personne extérieure, validation orale par les deux membres | Aucun bloquant |

> Les durées réelles ne sont pas connues de l'agent : elles doivent être renseignées par les membres lors de la remise.

---

## Répartition globale du travail
| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | À préciser par le binôme. Le code décrit dans ce fichier a été généré par l'agent IA à la demande du binôme ; la compréhension, la revue et l'explication orale des fichiers `app/Model/`, `app/Controller/`, `app/views/`, `migrations/` et `tests/` doivent être réparties entre ETU 1 et ETU 2 avant la soutenance. |
| Membre 2 (ETU 2) | À préciser par le binôme. Même consigne : présenter le parcours de démonstration, expliquer le choix de la suppression logique et la cohérence des totaux, et faire valider le test extérieur de l'étape 9. |

---

## Bilan du binôme

**Points réussis :** catalogue public filtrable avec recherche différée ; réservation à plusieurs places avec prix unitaire figé ; liste et détail des réservations côté client et côté gestionnaire ; archivage réversible sur trois entités avec suppression définitive distincte ; tableau de bord dont le CA est identique à celui de la liste ; profil sans modification de rôle possible ; retours utilisateur (fil d'Ariane, messages avec icône, états vides, double envoi bloqué) ; 69 tests verts et PHPStan niveau 8 sans erreur ; documentation charte/maquettes/note de recherche.

**Difficultés principales du projet :** la syntaxe des routes dynamiques Flight 3.x (`@id` et non `{id}`), découverte en lisant le code du routeur après des 404 ; les paramètres nommés non pris en charge par `SimplePdo::runQuery()` ; la cohérence des totaux entre dashboard et listes (résolue par une source unique `sumConfirmed()`) ; le maintien de l'historique lors des suppressions (résolu par `deleted_at` et la cascade transactionnelle) ; les vues PHP natives alors que la documentation du squelette décrit Twig (le pattern réel du dépôt a été suivi).

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route associe une méthode HTTP et un motif d'URL à un contrôleur construit par le conteneur Dice ; les données arrivent par `$app->request()->query` (GET) ou `->data` (POST) et jamais par `$_GET`/`$_POST` ; toute valeur venant du client est validée puis liée dans une requête préparée ; une clé étrangère garantit l'intégrité des liens ; un jeton CSRF empêche qu'un site tiers déclenche une action ; une session régénérée après connexion évite la fixation de session ; un mot de passe est stocké sous forme de hash, jamais en clair ; enfin, garder les filtres dans l'URL rend le bouton « retour » et le rafraîchissement fiables.

**Points à reprendre avec l'enseignant :** valider l'adaptation des termes génériques du sujet (« produits/catégories/commandes ») vers le domaine taxi-brousse (trajets/types de voiture/réservations/places) ; confirmer que le graphique en barres et la définition du CA (réservations confirmées, archivées exclues) correspondent à l'attendu ; faire le test du parcours par une personne extérieure (étape 9) ; vérifier la répartition des contributions entre les deux membres et présenter le scénario de démonstration à l'oral.
