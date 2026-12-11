# Note de recherche — TransNosy / FlightPHP niveau 2

## Problématique

Comment ajouter à une application FlightPHP de réservation de taxi-brousse un catalogue filtrable, un suivi des réservations, un tableau de bord, une suppression logique réversible et un espace profil sécurisé, sans changer l'architecture du squelette (routes → contrôleurs → modèles ActiveRecord → vues) ?

## Choix techniques et justifications

1. **Un seul chemin de données.** Les contrôleurs injectent `flight\Engine`, `SimplePdo`, `Session` et `Flash` via Dice (`app/config/services.php`) ; aucun `Flight::` ni `$_ENV` dans `app/`. Les modèles étendent `flight\ActiveRecord` et gardent le SQL de rapport dans des méthodes dédiées avec requêtes préparées.
2. **Vues PHP natives du projet.** Le dépôt utilise `flight\template\View` (`.php`, `ob_start()`, `require layout.php`) et non Twig, malgré la documentation générique du squelette. Les nouvelles vues suivent **le pattern réel du dépôt** pour garantir l'homogénéité (principe « one pattern per concern » de `AGENTS.md`).
3. **Routes dynamiques Flight v3.** Le format `{id}` n'est pas reconnu par `flight\net\Route::matchUrl()` dans la version installée : seules les expressions `@id` produisent des paramètres. Toutes les routes dynamiques ont été converties ; les contrôleurs acceptent indifféremment un tableau `['id' => …]` (tests) ou la valeur scalaire fournie par le routeur (production). C'était le point fragile hérité du niveau 1.
4. **Suppression logique.** Une colonne `deleted_at` sur `trajet`, `type_voiture` et `reservation` (migration `20261211100000_level2_soft_delete.sql`) permet d'archiver sans casser l'historique. Les listes, le catalogue, les régions et le calcul des places libres filtrent `deleted_at IS NULL`. La suppression définitive, réservée aux routes `/admin`,ascade sur `detail_reservation` et `paiement` dans une transaction.
5. **Cohérence des totaux.** `Reservation::sumConfirmed()` est la source unique du chiffre d'affaires ; le tableau de bord et le pied de la liste affichent la même valeur. Les lignes portent `prix` copié au moment de la réservation, donc le total reste stable même si le tarif du trajet change ensuite, et `syncTotals()` le recalcule depuis les lignes après chaque changement de statut.
6. **Sécurité.** CSRF sur tous les POST (connexion, inscription, réservation, admin, profil, déconnexion, suppressions), `hash_equals` pour la comparaison, `password_hash`/`password_verify` avec rehash automatique des anciens mots de passe en clair, `Session::regenerate(true)` lors des changements de privilège, en-têtes CSP avec nonce et `style-src 'self' 'nonce-…'` (d'où des classes CSS de hauteur pour le graphique au lieu de styles inline), échappement manuel systématique via `$escape()`.
7. **Retours utilisateur.** Service `Flash` partagé (get + delete en une opération), messages avec icône et mot-clé, fil d'Ariane sur les écrans de détail/formulaire, états vides explicites, boutons désactivés à l'envoi par un script nonce, paramètres de filtre conservés dans l'URL pour « retour » et rafraîchissement sans perte de contexte.

## Méthode de vérification

- 69 tests PHPUnit (unitaires, `Engine` mocké, SQLite en mémoire) couvrent les filtres, le tri, l'archivage, la cascade, les droits, le CSRF, le profil et les totaux.
- PHPStan niveau 8 sur `app/`, `tests/`, `public/` sans erreur.
- Test HTTP réel (smoke test) via `php -S` : accueil, catalogue, détail, destinations, connexion, inscription, tableaux de bord/admin/profil et suivi des réservations (200), zones protégées (303 vers `/connexion`).

## Sources

- Documentation FlightPHP — routing, contrôleurs, DI : https://docs.flightphp.com
- FlightPHP core (`vendor/flightphp/core/flight/net/Route.php`, `Dispatcher.php`, `Engine.php`) — syntaxe `@paramètre`, dispatch des callbacks, `halt()`.
- FlightPHP ActiveRecord — https://docs.flightphp.com/awesome-plugins/active-record
- FlightPHP Session — https://docs.flightphp.com/awesome-plugins/session
- SimplePdo (`vendor/flightphp/core/flight/database/SimplePdo.php`) — `runQuery()` n'accepte que des paramètres positionnels `?`.
- Runway (migrations) — https://docs.flightphp.com/awesome-plugins/runway
- WCAG 2.1 — contraste (https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html)
- Règles du projet : `AGENTS.md`, `SECURITY.md` et les `AGENTS.md` scopés.
