# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité et robustesse)

> Prérequis : niveau 2 validé. Les cases ci-dessous sont cochées quand le code,
> les tests et la documentation correspondants sont en place dans le dépôt.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | … |
| ETU 1 | … |
| Membre 2 (nom, prénom) | … |
| ETU 2 | … |
| Contexte choisi | Taxi-brousse (TransNosy) |
| Nom du projet | Taxi_brousse |
| Adresse du dépôt Git | … |

---

## Vue d'ensemble

| # | Étape | Statut |
|---|---|---|
| 1 | Mot de passe oublié | Terminé |
| 2 | Vérification de l'adresse e-mail | Terminé |
| 3 | Journal des actions sensibles | Terminé |
| 4 | Historique des changements de statut des commandes | Terminé |
| 5 | Tests de sécurité de la partie 1 | Terminé |
| 6 | Jalon de la partie 1 | Terminé (code non poussé, en attente de consigne) |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait |
|---|---|
| Page de demande de réinitialisation | [x] `/mot-de-passe-oublie` |
| Jeton aléatoire stocké avec une date d'expiration | [x] `Tokens::generate()` + `reset_expires_at` |
| Lien de réinitialisation envoyé (envoi simulé) | [x] `app/log/mail.log` |
| Page de saisie du nouveau mot de passe | [x] `/mot-de-passe-reinitialiser/@token` |
| Jeton à usage unique, invalidé après emploi | [x] `clearResetToken()` après succès |
| Message identique que le compte existe ou non | [x] `GENERIC_MESSAGE` |
| Limite du nombre de demandes par adresse ou par période | [x] 3 demandes / heure, adresse hachée |

**Choix à justifier :**

- Durée de validité du jeton : **30 minutes**. C'est assez long pour ouvrir un
  lien depuis une boîte mail, assez court pour limiter la fenêtre d'abus si le
  lien est intercepté.
- Jeton stocké **haché (SHA-256)**. Une fuite de la base ne donne pas de lien
  utilisable : seule la valeur brute, présente dans l'e-mail, permet la
  réinitialisation.
- Envoi **simulé dans `app/log/mail.log`**, hors `public/`. Aucun SMTP n'est
  configuré dans ce projet ; le lien reste consultable uniquement côté serveur.

**Explication en 3 lignes :** un jeton qui n'expire pas reste utilisable des
mois après sa création, même si l'utilisateur a changé d'adresse ; un jeton
réutilisable permet à quiconque l'a intercepté de changer le mot de passe
autant de fois que voulu. Expiration + usage unique limitent ces deux risques.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait |
|---|---|
| Champ de suivi de la verification (`email_verified_at`) | [x] |
| Lien de vérification envoyé à l'inscription | [x] |
| Renvoi possible du lien | [x] `/verification-email/renvoyer` (3 / heure) |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] `EmailVerifiedMiddleware` sur réservation et paiement |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] `pending_email` |
| Ancienne adresse conservée jusqu'à la confirmation | [x] |

**Règle retenue :** un compte dont l'e-mail n'est pas vérifié peut se connecter,
consulter le catalogue, ses réservations et son profil, mais ne peut pas
**réserver ni payer**. Cela évite de bloquer l'exploration du site tout en
empêchant qu'une adresse erronée ou usurpée serve à confirmer une commande.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait |
|---|---|
| Table `journal_actions` | [x] |
| Connexions / échecs / déconnexions | [x] |
| Réinitialisation et vérification | [x] |
| Changements de mot de passe et de profil | [x] |
| Paiements et suppressions admin | [x] |
| Consultation par l'administrateur | [x] `/admin/journal` |

---

## Étape 4 : Historique des statuts des commandes

| Fonction | Fait |
|---|---|
| Table `historique_statut_reservation` | [x] |
| Écriture à la création, confirmation et annulation | [x] |
| Visible dans le détail client et admin | [x] |

---

## Étape 5 : Tests de sécurité

`tests/Unit/Level3SecurityTest.php` couvre : format/hash/expiration des jetons,
limite de débit, absence de jeton brut en base, usage unique des liens,
déplacement de `pending_email` vers `email_utilisateur`, blocage du middleware
pour un compte non vérifié, journal et historique des statuts.

```bash
composer check   # 91 tests, PHPStan niveau 8 : OK
```
