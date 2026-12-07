# Taxi Brousse

Squelette MVC PHP basé sur FlightPHP, prêt pour le développement futur de l'application Taxi Brousse.

## Architecture

- `public/` : point d'entrée HTTP
- `app/Controller/` : contrôleurs injectés par Dice
- `app/Model/` : futurs modèles
- `app/views/` : vues Twig
- `app/Utils/` : classes utilitaires de configuration et base de données
- `app/config/` : bootstrap, configuration, services et routes
- `app/commands/` : commandes Runway
- `migrations/` : migrations SQL
- `tests/Unit/` : tests PHPUnit

## Démarrage

```bash
composer start
```

Puis ouvrir `http://localhost:8000`.

## Vérifications

```bash
composer check
```
