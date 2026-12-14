# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | … |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (nom, prénom) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | … |
| Nom du projet | … |
| Adresse du dépôt Git | … |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

Détail des choix et des tests : [Avancement_binome_niveau3_partie1.md](Avancement_binome_niveau3_partie1.md).

**Points de la partie 1 encore fragiles à corriger avant de continuer :** le lien de vérification/réinitialisation est simulé dans `app/log/mail.log` ; prévoir un transport SMTP réel pour la mise en production.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | À faire | … |
| 2 | Alertes du tableau de bord | Terminé | 14-12-2026 |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [ ] | … | … |
| Restauration d'un élément | [ ] | … | … |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [ ] | … | … |
| Restauration et suppression définitive écrites dans le journal | [ ] | … | … |
| Règle appliquée aux données liées lors d'une restauration | [ ] | … | … |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

…

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

…

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 14-12-2026 | les deux (avec IA) |
| Alerte de commandes en retard | [x] | 14-12-2026 | les deux (avec IA) |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 14-12-2026 | les deux (avec IA) |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 14-12-2026 | les deux (avec IA) |
| Calcul des alertes réalisé côté base de données | [x] | 14-12-2026 | les deux (avec IA) |

**Définitions retenues :**

Adaptées à TransNosy (taxi-brousse) : le « produit » est un départ (`depart_trajet`) et la « commande » est une réservation (`reservation`).

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : **valeur fixe de 3 places libres restantes ou moins**. Les places libres d'un départ = total des places du véhicule (`place_voiture`) − places occupées par une réservation confirmée ou en attente non expirée sur ce départ (réservations supprimées logiquement exclues). Seuls les départs futurs programmés (`date_depart >= maintenant`, statut prévu/programmé) d'un trajet non supprimé sont concernés.
- Critère d'une commande en retard : réservation **« en attente »** (non supprimée logiquement) dont le départ est **déjà passé** (`depart_trajet.date_depart < maintenant`) : le départ a eu lieu sans que la réservation soit confirmée.

Chaque alerte affiche une icône (⚠ stock bas, ⏰ retard) **et** un texte avec le nombre concerné, puis son lien mène à `/admin/reservations?alerte=stock-bas` ou `?alerte=en-retard`, qui applique le même critère en base dans la liste des réservations. Le calcul est fait en SQL dans `Reservation::alerts()` (et `Reservation::listAll()` pour le filtre) ; le tableau de bord ne fait qu'afficher le résultat.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT depart.id_depart, depart.gare_depart, depart.gare_arrivee,
       depart.date_depart, depart.places_total, depart.places_occupees,
       depart.places_total - depart.places_occupees AS places_libres
FROM (
    SELECT d.id_depart,
           gd.libele AS gare_depart,
           ga.libele AS gare_arrivee,
           d.date_depart,
           (SELECT COUNT(*)
            FROM place_voiture p
            WHERE p.id_voiture = d.id_voiture) AS places_total,
           (SELECT COUNT(DISTINCT detail.id_place_voiture)
            FROM detail_reservation detail
            JOIN reservation r
              ON r.id_reservation = detail.id_reservation
            WHERE r.id_depart = d.id_depart
              AND r.deleted_at IS NULL
              AND (r.statut_reservation = 'confirmée'
                   OR (r.statut_reservation = 'en attente'
                       AND datetime(r.expires_at) > CURRENT_TIMESTAMP))) AS places_occupees
    FROM depart_trajet d
    JOIN trajet t
      ON t.id_trajet = d.id_trajet AND t.deleted_at IS NULL
    JOIN gare_routier gd
      ON gd.id_gare_routier = t.id_gare_routier_depart
    JOIN gare_routier ga
      ON ga.id_gare_routier = t.id_gare_routier_destinateur
    WHERE d.date_depart >= CURRENT_TIMESTAMP
      AND lower(trim(d.statut_depart)) IN ('prevu', 'prévu', 'programme', 'programmé', 'scheduled')
) AS depart
WHERE depart.places_total - depart.places_occupees <= 3
ORDER BY depart.date_depart;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ ] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 Alertes du tableau de bord | IA (OpenCode) | Implémenter les alertes stock bas / réservations en retard dans le tableau de bord, avec listes filtrées liées | Tests PHPUnit ajoutés (modèle + contrôleurs) relus et exécutés ; `composer check` vert ; vérification HTTP sur serveur local | Calcul SQL dans `Reservation::alerts()`, filtre `alerte` dans la liste admin des réservations, branchement dashboard, suivi complété |
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
