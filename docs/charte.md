# Charte graphique — TransNosy

## Identité

- **Nom produit :** TransNosy — taxi-brousse.
- **Logo :** pictogramme de véhicule + texte « TransNosy », dans l'en-tête (`app/views/layout.php`).
- **Ton :** phrases courtes, concrètes, bienveillantes. Chaque message combine une **icône** (✔ succès, ⚠ erreur), un **mot** (« Succès », « Erreur ») et le texte : l'information ne repose jamais sur la couleur seule.
- **Design de référence :** maquette « Transportation Services » (`Template.jpg`) — hero coloré avec véhicules, grille de services, sections claires, CTA contrastés, panneau sombre, typographie grasse, libellés courts en majuscules. Adaptation retenue : **bleu dominant, touches orange** (et non l'orange dominant de la maquette).

## Couleurs

Feuille unique : `public/assets/theme.css` (variables dans `:root`). La page Destinations ajoute `public/assets/destinations/destinations.css`, qui réutilise les mêmes variables.

| Rôle | Variable CSS | Valeur | Emploi |
|------|--------------|--------|--------|
| Bleu nuit (en-tête, hero, pied de page) | `--blue-950` | `#061633` | fonds sombres, titres sur fond clair |
| Bleu profond | `--blue-900` | `#0a2651` | titres secondaires, libellés |
| Bleu bandeau services / bouton secondaire | `--blue-800` | `#103b78` | grille de services, `.btn--secondary` |
| Bleu liens | `--blue-700` | `#1555a3` | liens, survols |
| Bleu focus / bordures actives | `--blue-600` | `#1f6fc7` | `:focus` des champs |
| Orange vif (décoratif, grands titres) | `--orange-bright` | `#f26722` | titre hero, graphique, grand numéro de téléphone, bandeau bus |
| Orange soutenu (texte et boutons) | `--orange` | `#c9500a` | boutons primaires, accents, survols de la grille de services |
| Orange survol | `--orange-dark` | `#9a3412` | survol des boutons primaires |
| Fond doux orange | `--orange-soft` | `#fff1e8` | badge « en attente », confirmation de réservation |
| Texte principal | `--ink` | `#17253b` | corps de page sur fond clair |
| Texte secondaire | `--muted` | `#65758d` | métadonnées, aides |
| Cartes | `--surface` | `#ffffff` | `.card`, tuiles, tableaux |
| Fond de page | `--soft` | `#f4f7fb` | sections alternées |
| Bordures | `--line` | `#d8e3f0` | cadres, séparateurs |
| Succès | `--success` | `#14804a` | messages de confirmation, badge « confirmée » |
| Erreur | `--danger` | `#c13b2f` | messages d'erreur, bouton dangereux |
| Avertissement | `--warning` | `#9c4a05` | badge « à vérifier » sur `--orange-soft` |

## Contraste mesuré (WCAG 2.1, luminance relative)

| Combinaison | Rapport | Seuil AA |
|-------------|---------|----------|
| Texte `#17253b` sur blanc | **15,4:1** | 4,5:1 ✔ |
| Texte secondaire `#65758d` sur blanc | **4,7:1** | 4,5:1 ✔ |
| Lien `#1555a3` sur blanc | **7,3:1** | 4,5:1 ✔ |
| Blanc sur bouton primaire `#c9500a` | **4,5:1** | 4,5:1 ✔ |
| Blanc sur `#103b78` (bouton secondaire) | **10,9:1** | 4,5:1 ✔ |
| Navigation `#dbe8f8` sur `#061633` | **14,4:1** | 4,5:1 ✔ |
| Avertissement `#9c4a05` sur `#fff1e8` | **5,6:1** | 4,5:1 ✔ |

L'orange vif `#f26722` de la maquette (3,1:1 avec du blanc) n'est utilisé que pour les éléments décoratifs et les très grands titres (≥ 3:1 pour les grands textes). Les textes et boutons utilisent l'orange soutenu `#c9500a`.

## Composants (trois niveaux de boutons maximum)

1. **Primaire** `.btn--primary` — action principale (réserver, enregistrer, confirmer, obtenir un tarif).
2. **Secondaire** `.btn--secondary` — action alternative (retour, modifier, voir les trajets).
3. **Quiet / danger** `.btn--quiet`, `.btn--danger` — actions peu fréquentes ou destructives, toujours accompagnées d'une confirmation `confirm()`.

Champs et tableaux homogènes : bordure `--line`, rayon 8 px, padding partagé. Les tableaux sont dans `.table-scroll` pour rester lisibles sur téléphone. Les états vides utilisent `.empty-state` avec une consigne d'action.

Page d'accueil : hero bleu nuit (`hero`), grille de services 4 colonnes (`services__grid`), sections alternées blanc/gris doux (`section--white` / `section--soft`), panneau sombre de contact (`quote__panel`), FAQ en `<details>` (`faq`). Aucun formulaire factice : les appels à l'action renvoient vers les routes existantes (`/trajets`, `/reservation`, `/destinations`, `/mes-reservations`).

## Responsive

- En-tête et navigation en `flex-wrap`, collants (`position: sticky`).
- Grilles `repeat(auto-fit, minmax(...))` pour cartes, tuiles et statistiques ; grille de services 4 → 2 → 1 colonnes.
- `@media (max-width: 1024px)` : hero et sections en une colonne.
- `@media (max-width: 760px)` : navigation réduite, tableaux défilants, champs pleine largeur.
- `@media (max-width: 520px)` : boutons du hero pleine largeur, grilles de statistiques 2 colonnes, tableaux compacts.

Les feuilles sont `public/assets/theme.css` (toutes les pages, chargée par les deux layouts) et `public/assets/destinations/destinations.css` (page Destinations uniquement). Aucun style inline : la CSP n'autorise que `'self'` et les blocs `nonce`.
