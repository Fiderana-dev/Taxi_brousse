# Maquettes — TransNosy (niveau 2)

Maquettes textuelles (filaires) validées avant intégration. Chaque écran respecte la charte (`docs/charte.md`) et le layout commun.

## 1. Catalogue — `/trajets`

```
[TransNosy] Accueil | Nos trajets | Destinations | Réserver | ... | Déconnexion
Fil d'Ariane : Accueil › Nos trajets
┌──────────────────────────────────────────────────────────┐
| Nos trajets                                              |
| [Rechercher une gare…] [Région ▾] [Catégorie ▾] [Tri ▾]  |
| [Filtrer]                                                |
| 36 trajets disponibles.                                  |
| ┌──────────┐ ┌──────────┐ ┌──────────┐                   |
| | [Starex] | | [Phase 3]| | [Starex] |                   |
| | Tana →   | | Tana →   | | Fiana →  |                   |
| | Antsirabe| | Fiana    | | Toamasina|                   |
| | 170 km   | | 290 km   | | 59 km    |                   |
| | 8 000 Ar | | 12 000 Ar| | 6 000 Ar |                   |
| └──────────┘ └──────────┘ └──────────┘                   |
└──────────────────────────────────────────────────────────┘
État vide : « Aucun trajet ne correspond à votre recherche. »
```

Variantes : recherche différée (350 ms), tri par distance / tarif / nom, filtres conservés dans l'URL.

## 2. Détail d'un trajet — `/trajets/@id`

```
Fil d'Ariane : Accueil › Nos trajets › Antsirabe
[Antananarivo → Antsirabe]  [Starex]
170 km · 9 places par véhicule · 8 000 Ar la place
[ Réserver une place ]
Départs à venir
| Date et heure | Véhicule | Catégorie | Places libres |
```

## 3. Mes réservations — `/mes-reservations`

```
Fil d'Ariane : Accueil › Mes réservations
[Statut ▾] [Date] [Tri ▾] [Appliquer]
| N° | Trajet | Départ | Places | Statut | Montant | Détail |
Total confirmé (lignes affichées) : 16 000 Ar
État vide : « Modifiez les filtres ou réservez une place. »
```

Détail (`/mes-reservations/@id`) : lignes une par place, prix unitaire copié, total recalculé, actions « Annuler » / « Retirer de ma liste ».

## 4. Tableau de bord — `/admin/dashboard`

```
[Aujourd'hui] [7 jours] [30 jours]
┌──────────┐┌──────────┐┌──────────┐┌──────────┐
| Du jour  || En att.  || CA       || Période  |
| 3        || 1        || 16 000 Ar|| 4        |
└──────────┘└──────────┘└──────────┘└──────────┘
Évolution des réservations
▂ ▄ ▆ █ ▃ ▇ ▂   (par jour sur 7/30 j, par heure sur 1 j)
```

## 5. Profil — `/profil` et `/profil/mot-de-passe`

```
[ ✔ Succès : Vos informations ont été mises à jour. ]
Rôle actuel : user (non modifiable depuis ce formulaire)
Nom [..........]  E-mail [..........]  Téléphone [..........]
[ Enregistrer ]        Changer mon mot de passe →

Ancien mot de passe [..........] ⚠ message près du champ
Nouveau mot de passe [..........]
Confirmation [..........]
[ Modifier le mot de passe ]
```

## 6. Administration des trajets / types / réservations

```
[Actifs] [Archivés]        [Ajouter un trajet]
| ID | Départ | Destination | Distance | Tarif | Départs | Détails |
Détail : historique des tarifs, départs, [Modifier] [Archiver]
         [Restaurer] [Supprimer définitivement] (confirmation JS)
```

Les boutons destructifs portent toujours un libellé explicite et une confirmation. Aucune action n'est signalée par la couleur seule.
