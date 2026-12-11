# Charte graphique — TransNosy (niveau 2)

## Identité

- **Nom produit :** TransNosy — taxi-brousse.
- **Logo :** pictogramme de véhicule + texte « TransNosy », dans l'en-tête (`app/views/layout.php`).
- **Ton :** phrases courtes, concretes, bienveillantes. Chaque message combine une **icône** (✔ succès, ⚠ erreur), un **mot** (« Succès », « Erreur ») et le texte : l'information ne repose jamais sur la couleur seule.

## Couleurs

| Rôle | Variable CSS | Valeur | Emploi |
|------|--------------|--------|--------|
| Fond principal | `--bg` | `#0f1419` | corps de page |
| Panneaux / cartes | `--panel` | `#1a2332` | cartes, en-tête, tableaux |
| Texte principal | `--text` | `#e7ecf3` | titres, corps |
| Texte secondaire | `--muted` | `#a8b6cc` | métadonnées, aides |
| Accent / liens | `--accent` | `#7fb2ff` | liens, badges « en attente » |
| Action forte | `--accent-strong` | `#3d8bfd` | bouton primaire, barres du graphique |
| Succès | `--success` | `#8ee6ad` | messages de confirmation, badge « confirmée » |
| Erreur | `--danger` | `#ffb3b3` | messages d'erreur, bouton dangereux |
| Bordures | `--border` | `#2a3548` | cadres, séparateurs |

## Contraste mesuré (WCAG, rapport sur `#1a2332`)

| Combinaison | Rapport | Seuil AA |
|-------------|---------|----------|
| Texte `#e7ecf3` sur panneau | **13,3:1** | 4,5:1 ✔ |
| Texte secondaire `#a8b6cc` sur panneau | **7,7:1** | 4,5:1 ✔ |
| Lien `#7fb2ff` sur panneau | **7,3:1** | 4,5:1 ✔ |
| Texte `#08111f` sur bouton `#3d8bfd` | **5,7:1** | 4,5:1 ✔ |

Mesure effectuée avec la formule WCAG 2.1 (luminance relative relative, `(Lclair + 0,05) / (Lsombre + 0,05)`).

## Composants (trois niveaux de boutons maximum)

1. **Primaire** `.btn--primary` — action principale (réserver, enregistrer, confirmer).
2. **Secondaire** `.btn--secondary` — action alternative (retour, modifier).
3. **Quiet / danger** `.btn--quiet`, `.btn--danger` — actions peu fréquentes ou destructives, toujours accompagnées d'une confirmation `confirm()`.

Champs et tableaux homogènes : même bordure, même rayon, même padding. Les tableaux sont dans `.table-scroll` pour rester lisibles sur téléphone. Les états vides utilisent `.empty-state` avec une consigne d'action.

## Responsive

- En-tête et navigation en `flex-wrap`.
- Grilles `repeat(auto-fit, minmax(...))` pour cartes, tuiles et statistiques.
- `@media (max-width: 640px)` : champs de filtre pleine largeur, tableaux défilants.

Les feuilles sont `app/views/layout.php` (base, avec nonce CSP) et `public/css/app.css` (composants niveau 2). Aucun style inline : la CSP n'autorise que `'self'` et les blocs `nonce`.
