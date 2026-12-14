<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Audit;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/** Corbeille centralisée réservée aux administrateurs. */
class CorbeilleController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private Audit $audit;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Audit $audit = null)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->audit = $audit ?? new Audit($db);
    }

    public function index(): void
    {
        $items = [];
        $routes = $this->db->runQuery(
            'SELECT t.id_trajet AS id, t.deleted_at, gd.libele AS depart, ga.libele AS arrivee
             FROM trajet t JOIN gare_routier gd ON gd.id_gare_routier=t.id_gare_routier_depart
             JOIN gare_routier ga ON ga.id_gare_routier=t.id_gare_routier_destinateur
             WHERE t.deleted_at IS NOT NULL ORDER BY t.deleted_at DESC'
        )->fetchAll();
        foreach (is_array($routes) ? $routes : [] as $row) {
            $items[] = ['type' => 'trajet', 'id' => (int) $row['id'], 'label' => $row['depart'].' → '.$row['arrivee'], 'deleted_at' => $row['deleted_at']];
        }

        $types = $this->db->runQuery(
            'SELECT id_type_voiture AS id, libele, deleted_at FROM type_voiture WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
        )->fetchAll();
        foreach (is_array($types) ? $types : [] as $row) {
            $items[] = ['type' => 'type', 'id' => (int) $row['id'], 'label' => (string) $row['libele'], 'deleted_at' => $row['deleted_at']];
        }

        $reservations = $this->db->runQuery(
            'SELECT r.id_reservation AS id, r.deleted_at, u.nom_utilisateur
             FROM reservation r JOIN utilisateur u ON u.id_utilisateur=r.id_utilisateur
             WHERE r.deleted_at IS NOT NULL ORDER BY r.deleted_at DESC'
        )->fetchAll();
        foreach (is_array($reservations) ? $reservations : [] as $row) {
            $items[] = ['type' => 'reservation', 'id' => (int) $row['id'], 'label' => 'Réservation n°'.$row['id'].' — '.$row['nom_utilisateur'], 'deleted_at' => $row['deleted_at']];
        }

        $csrf = bin2hex(random_bytes(32));
        $this->session->set('corbeille_csrf', $csrf);
        $success = $this->session->get('corbeille_success');
        $error = $this->session->get('corbeille_error');
        $this->session->delete('corbeille_success');
        $this->session->delete('corbeille_error');
        $this->app->render('admin/corbeille', [
            'items' => $items,
            'csrf_token' => $csrf,
            'flash_success' => is_string($success) ? $success : '',
            'flash_error' => is_string($error) ? $error : '',
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Corbeille'],
            ],
        ]);
    }

    /** @param array<string,mixed> $params */
    public function restore(array $params): void
    {
        if (!$this->validCsrf()) {
            $this->fail('La session du formulaire a expiré.', '/admin/corbeille');
            return;
        }
        $type = is_string($params['type'] ?? null) ? $params['type'] : '';
        $id = (int) ($params['id'] ?? 0);
        $ok = false;
        if ($type === 'trajet') {
            $ok = $this->db->runQuery('UPDATE trajet SET deleted_at=NULL WHERE id_trajet=? AND deleted_at IS NOT NULL', [$id])->rowCount() > 0;
        } elseif ($type === 'type') {
            $ok = $this->db->runQuery('UPDATE type_voiture SET deleted_at=NULL WHERE id_type_voiture=? AND deleted_at IS NOT NULL', [$id])->rowCount() > 0;
        } elseif ($type === 'reservation') {
            $ok = $this->db->runQuery('UPDATE reservation SET deleted_at=NULL WHERE id_reservation=? AND deleted_at IS NOT NULL', [$id])->rowCount() > 0;
        }
        if ($ok) {
            $this->audit->log($this->actorId(), $type.'_restored', $type.':'.$id);
            $this->session->set('corbeille_success', 'Élément restauré. Les données liées ne sont pas restaurées automatiquement.');
        } else {
            $this->fail('Élément introuvable ou déjà restauré.', '/admin/corbeille');
            return;
        }
        $this->app->redirect('/admin/corbeille');
    }

    /** @param array<string,mixed> $params */
    public function destroy(array $params): void
    {
        if (!$this->validCsrf()) {
            $this->fail('La session du formulaire a expiré.', '/admin/corbeille');
            return;
        }
        $type = is_string($params['type'] ?? null) ? $params['type'] : '';
        $id = (int) ($params['id'] ?? 0);
        $ok = false;

        if ($type === 'reservation') {
            $this->db->beginTransaction();
            try {
                $this->db->runQuery('DELETE FROM detail_reservation WHERE id_reservation=?', [$id]);
                $this->db->runQuery('DELETE FROM paiement WHERE id_reservation=?', [$id]);
                $deleted = $this->db->runQuery('DELETE FROM reservation WHERE id_reservation=? AND deleted_at IS NOT NULL', [$id]);
                $this->db->commit();
                $ok = $deleted->rowCount() > 0;
            } catch (\PDOException $exception) {
                $this->db->rollBack();
            }
        } elseif ($type === 'trajet') {
            $deps = $this->db->runQuery('SELECT COUNT(*) AS total FROM depart_trajet WHERE id_trajet=?', [$id])->fetch();
            if (!is_array($deps) || (int) $deps['total'] === 0) {
                $this->db->runQuery('DELETE FROM frais_trajet WHERE id_trajet=?', [$id]);
                $deleted = $this->db->runQuery('DELETE FROM trajet WHERE id_trajet=? AND deleted_at IS NOT NULL', [$id]);
                $ok = $deleted->rowCount() > 0;
            }
        } elseif ($type === 'type') {
            $deps = $this->db->runQuery('SELECT COUNT(*) AS total FROM voiture WHERE id_type_voiture=?', [$id])->fetch();
            if (is_array($deps) && (int) $deps['total'] === 0) {
                $deleted = $this->db->runQuery('DELETE FROM type_voiture WHERE id_type_voiture=? AND deleted_at IS NOT NULL', [$id]);
                $ok = $deleted->rowCount() > 0;
            }
        }

        if ($ok) {
            $this->audit->log($this->actorId(), $type.'_hard_deleted', $type.':'.$id);
            $this->session->set('corbeille_success', 'Suppression définitive effectuée.');
        } else {
            $this->fail('Suppression définitive impossible : des données liées existent encore.', '/admin/corbeille');
            return;
        }
        $this->app->redirect('/admin/corbeille');
    }

    private function validCsrf(): bool
    {
        $data = $this->app->request()->data;
        $token = $data['csrf_token'] ?? null;
        $expected = $this->session->get('corbeille_csrf');
        return is_string($token) && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    private function actorId(): ?int
    {
        $id = $this->session->get('user_id');
        return is_int($id) && $id > 0 ? $id : null;
    }

    private function fail(string $message, string $url): void
    {
        $this->session->set('corbeille_error', $message);
        $this->app->redirect($url);
    }
}
