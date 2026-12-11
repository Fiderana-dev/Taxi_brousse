<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use flight\database\SimplePdo;
use ReflectionMethod;

/**
 * Jeu de données minimal mais cohérent pour les tests « niveau 2 ».
 * Applique le schéma de référence (déjà muni de deleted_at) puis insère
 * trajets, véhicules, départs et réservations.
 */
final class Fixtures
{
    public static function load(SimplePdo $db): void
    {
        $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/database/schema.sql');
        $splitSql = new ReflectionMethod(MigrateCommand::class, 'splitSql');
        $splitSql->setAccessible(true);
        /** @var array<int,string> $statements */
        $statements = $splitSql->invoke(new MigrateCommand([]), $sql);
        foreach ($statements as $statement) {
            $db->exec($statement);
        }

        $db->exec(
            "INSERT INTO utilisateur
                (id_utilisateur, nom_utilisateur, email_utilisateur, telephone_utilisateur,
                 mdp_utilisateur, status_utilisateur)
             VALUES
                (1, 'Client A', 'clienta@example.com', '0320000001', '" . password_hash('client123', PASSWORD_DEFAULT) . "', 1),
                (2, 'Client B', 'clientb@example.com', '0320000002', '" . password_hash('client456', PASSWORD_DEFAULT) . "', 1)"
        );
        $db->exec(
            "INSERT INTO admin (id_admin, nom_admin, email_admin, mdp_admin) VALUES
                (1, 'Administrateur', 'admin@example.com', '" . password_hash('admin123', PASSWORD_DEFAULT) . "'),
                (2, 'Gestionnaire', 'gestion@example.com', '" . password_hash('gest123', PASSWORD_DEFAULT) . "')"
        );
        $db->exec(
            "INSERT INTO type_voiture (id_type_voiture, libele, nombre_place_voiture) VALUES
                (1, 'Starex', 9), (2, 'Phase 3', 22)"
        );
        $db->exec("INSERT INTO voiture (id_voiture, id_type_voiture, num_voiture) VALUES (1, 1, 'AB-1'), (2, 2, 'CD-2')");
        for ($seat = 1; $seat <= 9; $seat++) {
            $db->exec('INSERT INTO place_voiture (id_voiture, numero_place) VALUES (1, ' . $seat . ')');
        }
        for ($seat = 1; $seat <= 22; $seat++) {
            $db->exec('INSERT INTO place_voiture (id_voiture, numero_place) VALUES (2, ' . $seat . ')');
        }
        $db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele) VALUES
                (1, 'Gare routière Antananarivo - Analamanga'),
                (2, 'Gare routière Antsirabe - Vakinankaratra'),
                (3, 'Gare routière Fianarantsoa - Haute Matsiatra'),
                (4, 'Gare routière Mahajanga - Boeny')"
        );
        $db->exec(
            "INSERT INTO trajet (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur, distance) VALUES
                (1, 1, 2, 170), (2, 2, 3, 120), (3, 1, 3, 290)"
        );
        $db->exec(
            "INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur, distance, deleted_at)
             VALUES (4, 4, 1, 500, datetime('now'))"
        );
        $db->exec(
            "INSERT INTO frais_trajet (id_frais_trajet, id_trajet, frais_trajet, date_frais) VALUES
                (1, 1, 8000, '2026-01-01'), (2, 2, 6000, '2026-01-01'), (3, 3, 12000, '2026-01-01')"
        );
        $db->exec(
            "INSERT INTO depart_trajet (id_depart, id_trajet, id_voiture, date_depart, statut_depart) VALUES
                (1, 1, 1, datetime('now', '+1 day'), 'prevu'),
                (2, 2, 2, datetime('now', '+2 day'), 'prevu'),
                (3, 3, 1, datetime('now', '+3 day'), 'prevu')"
        );
        $db->exec(
            "INSERT INTO reservation
                (id_reservation, id_utilisateur, id_depart, nombre_place_reservation,
                 montant_reservation, statut_reservation, expires_at, deleted_at)
             VALUES
                (1, 1, 1, 2, 16000, 'confirmée', NULL, NULL),
                (2, 1, 2, 1, 6000, 'en attente', datetime('now', '+10 minutes'), NULL),
                (3, 2, 1, 1, 8000, 'annulée', NULL, NULL),
                (4, 1, 3, 1, 12000, 'confirmée', NULL, datetime('now'))"
        );
        $db->exec(
            "INSERT INTO detail_reservation (id_detail_reservation, id_reservation, id_place_voiture, prix) VALUES
                (1, 1, 1, 8000), (2, 1, 2, 8000), (3, 2, 1, 6000),
                (4, 3, 2, 8000), (5, 4, 3, 12000)"
        );
        $db->exec(
            "INSERT INTO paiement (id_paiement, id_reservation, montant_paiement, statut_paiement) VALUES
                (1, 1, 16000, 'confirmé')"
        );
    }
}
