<?php

$title = 'Accueil — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$body_class = 'home-page';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$busSvg = '
<svg class="hero__bus" viewBox="0 0 320 150" role="img" aria-label="Autocar TransNosy">
    <rect class="bus-body" x="8" y="18" width="304" height="86" rx="16"></rect>
    <rect class="bus-window" x="22" y="32" width="52" height="30" rx="6"></rect>
    <rect class="bus-window" x="84" y="32" width="52" height="30" rx="6"></rect>
    <rect class="bus-window" x="146" y="32" width="52" height="30" rx="6"></rect>
    <rect class="bus-window" x="208" y="32" width="52" height="30" rx="6"></rect>
    <rect class="bus-window" x="270" y="32" width="30" height="30" rx="6"></rect>
    <rect class="bus-stripe" x="8" y="72" width="304" height="10"></rect>
    <rect class="bus-stripe" x="8" y="88" width="304" height="4"></rect>
    <circle class="bus-wheel" cx="70" cy="110" r="18"></circle>
    <circle class="bus-hub" cx="70" cy="110" r="8"></circle>
    <circle class="bus-wheel" cx="250" cy="110" r="18"></circle>
    <circle class="bus-hub" cx="250" cy="110" r="8"></circle>
    <rect x="292" y="80" width="10" height="10" rx="2" fill="#f26722"></rect>
</svg>';

ob_start();
?>
<section class="hero">
    <div class="hero__inner">
        <div>
            <h1>Services de <span>transport</span> interurbain</h1>
            <p class="hero__lead">
                Réservez vos places de taxi-brousse entre les gares routières de Madagascar :
                tarifs affichés avant le paiement, places numérotées, départs quotidiens.
            </p>
            <div class="hero__actions">
                <a class="btn btn--primary" href="<?= $escape($base_url . 'trajets') ?>"><span class="button-label">Voir les trajets</span></a>
                <a class="btn btn--secondary" href="<?= $escape($base_url . 'reservation') ?>"><span class="button-label">Réserver une place</span></a>
            </div>
        </div>
        <div class="hero__art" aria-hidden="true">
            <img class="hero__image" src="<?= $escape($base_url . 'assets/images/minibus-transnosy.png') ?>" alt="" loading="eager">
        </div>
    </div>
</section>

<nav class="services" aria-label="Nos services">
    <div class="services__grid">
        <a class="services__item" href="<?= $escape($base_url . 'trajets') ?>">Trajets interurbains</a>
        <a class="services__item" href="<?= $escape($base_url . 'reservation') ?>">Réservation de places</a>
        <a class="services__item" href="<?= $escape($base_url . 'destinations') ?>">Destinations desservies</a>
        <a class="services__item" href="<?= $escape($base_url . 'trajets') ?>">Départs quotidiens</a>
        <a class="services__item" href="<?= $escape($base_url . 'reservation') ?>">Groupes &amp; événements</a>
        <a class="services__item" href="<?= $escape($base_url . 'destinations') ?>">Transferts de gare</a>
        <a class="services__item" href="<?= $escape($base_url . 'trajets') ?>">Tarifs transparents</a>
        <a class="services__item" href="<?= $escape($base_url . 'mes-reservations') ?>">Suivi de réservation</a>
    </div>
</nav>

<section class="section section--white">
    <div class="section__inner">
        <span class="section__eyebrow">Nos trajets</span>
        <h2>Explorez nos trajets</h2>
        <p class="section__intro">
            Des liaisons régulières entre les grandes villes du pays, avec le tarif affiché
            dès le catalogue et le total recalculé depuis les places choisies.
        </p>

        <div class="vehicles">
            <div>
                <h3>Toutes distances, tous groupes.</h3>
                <p>
                    Que vous voyagiez seul, en famille ou en groupe, la réservation se fait
                    en quelques étapes : trajet, date, places, puis paiement par référence.
                    Votre réservation reste consultable et annulable depuis votre compte.
                </p>
                <ul class="vehicles__list">
                    <li>Liaisons entre gares routières de Madagascar</li>
                    <li>Places numérotées, choisies à la réservation</li>
                    <li>Tarif affiché avant tout paiement</li>
                    <li>Annulation et suppression logique depuis « Mes réservations »</li>
                </ul>
                <p><a class="btn btn--primary" href="<?= $escape($base_url . 'trajets') ?>"><span class="button-label">Voir tous les trajets</span></a></p>
            </div>
            <div class="vehicles__art" aria-hidden="true"><?= $busSvg ?></div>
        </div>
    </div>
</section>

<section class="section section--soft">
    <div class="section__inner">
        <span class="section__eyebrow">Pour qui ?</span>
        <h2>Des trajets pour chaque voyage</h2>
        <p class="section__intro">Les mêmes départs quotidiens, adaptés à vos besoins.</p>

        <div class="feature-grid">
            <article class="feature-card">
                <div class="feature-card__art" aria-hidden="true">
                    <svg viewBox="0 0 160 90" fill="none" stroke="currentColor" stroke-width="4">
                        <rect x="14" y="22" width="86" height="34" rx="8"></rect>
                        <rect x="100" y="30" width="34" height="26" rx="8"></rect>
                        <path d="M22 56l10-16h36l10 16M106 56l8-12h16l8 12"></path>
                        <circle cx="42" cy="62" r="8" fill="currentColor" stroke="none"></circle>
                        <circle cx="118" cy="62" r="8" fill="currentColor" stroke="none"></circle>
                    </svg>
                </div>
                <h3>Petits groupes &amp; familles</h3>
                <ul>
                    <li>Réservation de 1 à 9 places sur les minibus</li>
                    <li>Choix des places numérotées</li>
                    <li>Confirmation immédiate après validation du paiement</li>
                </ul>
            </article>

            <article class="feature-card">
                <div class="feature-card__art" aria-hidden="true">
                    <svg viewBox="0 0 160 90" fill="none" stroke="currentColor" stroke-width="4">
                        <rect x="12" y="18" width="118" height="42" rx="9"></rect>
                        <path d="M24 30h18v14H24zM50 30h18v14H50zM76 30h18v14H76zM102 30h18v14h-18z"></path>
                        <circle cx="42" cy="66" r="8" fill="currentColor" stroke="none"></circle>
                        <circle cx="104" cy="66" r="8" fill="currentColor" stroke="none"></circle>
                    </svg>
                </div>
                <h3>Groupes &amp; événements</h3>
                <ul>
                    <li>Grands véhicules jusqu’à 22 places</li>
                    <li>Plusieurs places réservées en une seule commande</li>
                    <li>Suivi centralisé dans « Mes réservations »</li>
                </ul>
            </article>

            <article class="feature-card">
                <div class="feature-card__art" aria-hidden="true">
                    <svg viewBox="0 0 160 90" fill="none" stroke="currentColor" stroke-width="4">
                        <rect x="14" y="20" width="92" height="40" rx="6"></rect>
                        <path d="M106 28h22l12 16v16h-34z"></path>
                        <path d="M128 44h12M118 44v16"></path>
                        <circle cx="44" cy="66" r="8" fill="currentColor" stroke="none"></circle>
                        <circle cx="116" cy="66" r="8" fill="currentColor" stroke="none"></circle>
                    </svg>
                </div>
                <h3>Longues &amp; courtes distances</h3>
                <ul>
                    <li>Trajets régionaux et longues distances</li>
                    <li>Distance et tarif affichés pour chaque liaison</li>
                    <li>Départs à venir visibles sur la fiche trajet</li>
                </ul>
            </article>
        </div>
    </div>
</section>

<section class="section section--white">
    <div class="section__inner">
        <div class="reserve">
            <div>
                <h2>Commencez votre réservation</h2>
                <p>
                    Choisissez un trajet, sélectionnez vos places, puis envoyez votre référence
                    de paiement. La réservation est confirmée après validation par notre équipe.
                </p>
            </div>
            <div>
                <p class="reserve__phone"><a href="tel:+261341234567">034 12 345 67</a></p>
                <a class="btn btn--primary" href="<?= $escape($base_url . 'reservation') ?>"><span class="button-label">Réserver en ligne</span></a>
            </div>
        </div>

        <div class="testimonials home-gap">
            <blockquote class="testimonial">
                <span class="testimonial__icon" aria-hidden="true">❝</span>
                <p>Réservation simple, places choisies à l’écran et confirmation claire après validation du paiement.</p>
                <strong>Cliente régulière — Antananarivo</strong>
            </blockquote>
            <blockquote class="testimonial">
                <span class="testimonial__icon" aria-hidden="true">❝</span>
                <p>Le tarif est affiché dès le catalogue et le total correspond exactement aux places réservées.</p>
                <strong>Voyageur — Antsirabe</strong>
            </blockquote>
            <blockquote class="testimonial">
                <span class="testimonial__icon" aria-hidden="true">❝</span>
                <p>Je retrouve mes réservations, je peux les annuler ou les archiver depuis mon compte.</p>
                <strong>Groupe familial — Fianarantsoa</strong>
            </blockquote>
        </div>
    </div>
</section>

<section class="section section--white section--no-top">
    <div class="section__inner">
        <div class="quote">
            <div class="faq">
                <span class="section__eyebrow">Questions fréquentes</span>
                <h2>Avant de partir</h2>
                <details>
                    <summary>Comment réserver une place ?</summary>
                    <p>Créez un compte (vérifiez votre adresse e-mail), ouvrez un trajet, choisissez la date, le départ et vos places, puis envoyez votre référence de paiement.</p>
                </details>
                <details>
                    <summary>Quand ma réservation est-elle confirmée ?</summary>
                    <p>Elle reste « en attente » tant que le paiement n’a pas été validé. Vous suivez son statut dans « Mes réservations ».</p>
                </details>
                <details>
                    <summary>Puis-je annuler une réservation ?</summary>
                    <p>Oui, depuis le détail de la réservation, tant qu’elle est en attente ou confirmée. Vous pouvez aussi l’archiver (suppression logique).</p>
                </details>
                <details>
                    <summary>J’ai oublié mon mot de passe, que faire ?</summary>
                    <p>Utilisez « Mot de passe oublié » sur la page de connexion : un lien à usage unique, valable 30 minutes, est envoyé sur votre adresse.</p>
                </details>
            </div>

            <div class="quote__panel">
                <h2>Prêt à voyager avec TransNosy ?</h2>
                <p>
                    Parcourez les trajets desservis, comparez les tarifs et les distances,
                    puis réservez vos places en quelques minutes.
                </p>
                <a class="btn btn--primary" href="<?= $escape($base_url . 'trajets') ?>"><span class="button-label">Obtenir un tarif</span></a>
                <p class="quote__links">
                    <a href="<?= $escape($base_url . 'inscription') ?>">Créer un compte</a>
                    · <a href="<?= $escape($base_url . 'connexion') ?>">Se connecter</a>
                </p>
            </div>
        </div>
    </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
