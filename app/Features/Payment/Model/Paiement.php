<?php

declare(strict_types=1);

namespace App\Features\Payment\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use LogicException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * @property int $id_paiement
 */
class Paiement extends ActiveRecord
{
    protected string $primaryKey = 'id_paiement';

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'paiement');
    }

    /**
     * @return array{
     *     id:int,
     *     status:string,
     *     expires_at:string,
     *     seat_count:int,
     *     total:float,
     *     departure_time:string,
     *     departure_station:string,
     *     destination_station:string,
     *     can_submit:bool,
     *     payments:array<int,array{id:int,mode:string,reference:string,status:string,created_at:string}>
     * }|null
     */
    public function getCheckout(int $reservationId, int $userId): ?array
    {
        $reservation = $this->queryOne(
            "SELECT booking.id_reservation, booking.statut_reservation, booking.expires_at,
                    booking.nombre_place_reservation, booking.montant_reservation,
                    departure.date_depart, origin.libele AS departure_station,
                    destination.libele AS destination_station,
                    (SELECT COUNT(*) FROM detail_reservation detail
                     WHERE detail.id_reservation = booking.id_reservation) AS detail_count,
                    (SELECT COALESCE(SUM(detail.prix), 0) FROM detail_reservation detail
                     WHERE detail.id_reservation = booking.id_reservation) AS detail_total,
                    CASE WHEN datetime(booking.expires_at) > CURRENT_TIMESTAMP
                         THEN 1 ELSE 0 END AS is_unexpired
             FROM reservation booking
             JOIN depart_trajet departure ON departure.id_depart = booking.id_depart
             JOIN trajet route ON route.id_trajet = departure.id_trajet
             JOIN gare_routier origin
               ON origin.id_gare_routier = route.id_gare_routier_depart
             JOIN gare_routier destination
               ON destination.id_gare_routier = route.id_gare_routier_destinateur
             WHERE booking.id_reservation = :reservation_id
               AND booking.id_utilisateur = :user_id",
            [
                'reservation_id' => $reservationId,
                'user_id' => $userId,
            ]
        );
        if ($reservation === null) {
            return null;
        }

        $paymentRows = $this->queryRows(
            'SELECT id_paiement, mode_paiement, reference_paiement,
                    statut_paiement, date_paiement
             FROM paiement
             WHERE id_reservation = :reservation_id
             ORDER BY id_paiement DESC',
            ['reservation_id' => $reservationId]
        );
        $payments = [];
        $hasPendingPayment = false;
        $hasValidPayment = false;
        foreach ($paymentRows as $payment) {
            $status = (string) $payment['statut_paiement'];
            $hasPendingPayment = $hasPendingPayment || $status === 'en attente';
            $hasValidPayment = $hasValidPayment || $status === 'valide';
            $payments[] = [
                'id' => (int) $payment['id_paiement'],
                'mode' => (string) ($payment['mode_paiement'] ?? ''),
                'reference' => (string) ($payment['reference_paiement'] ?? ''),
                'status' => $status,
                'created_at' => (string) $payment['date_paiement'],
            ];
        }

        $seatCount = (int) $reservation['nombre_place_reservation'];
        $detailCount = (int) $reservation['detail_count'];
        $total = (float) $reservation['montant_reservation'];
        $detailTotal = (float) $reservation['detail_total'];
        $isConsistent = $seatCount > 0
            && $detailCount === $seatCount
            && abs($detailTotal - $total) < 0.005;

        return [
            'id' => (int) $reservation['id_reservation'],
            'status' => (string) $reservation['statut_reservation'],
            'expires_at' => (string) $reservation['expires_at'],
            'seat_count' => $seatCount,
            'total' => $total,
            'departure_time' => (string) $reservation['date_depart'],
            'departure_station' => (string) $reservation['departure_station'],
            'destination_station' => (string) $reservation['destination_station'],
            'can_submit' => $reservation['statut_reservation'] === 'en attente'
                && (int) $reservation['is_unexpired'] === 1
                && $isConsistent
                && !$hasPendingPayment
                && !$hasValidPayment,
            'payments' => $payments,
        ];
    }

    public function startOrangeMoneyPayment(
        int $reservationId,
        int $userId,
        string $reference
    ): int {
        $reference = trim($reference);
        if (
            $reservationId < 1
            || $userId < 1
            || strlen($reference) < 4
            || strlen($reference) > 100
            || preg_match('/[\x00-\x1F\x7F]/', $reference) === 1
        ) {
            throw new RuntimeException('La référence de transaction est invalide.');
        }

        $transactionOpen = false;
        try {
            $this->db->exec('BEGIN IMMEDIATE');
            $transactionOpen = true;

            $reservation = $this->queryOne(
                "SELECT booking.id_reservation, booking.statut_reservation,
                        booking.expires_at, booking.nombre_place_reservation,
                        booking.montant_reservation,
                        (SELECT COUNT(*) FROM detail_reservation detail
                         WHERE detail.id_reservation = booking.id_reservation) AS detail_count,
                        (SELECT COALESCE(SUM(detail.prix), 0) FROM detail_reservation detail
                         WHERE detail.id_reservation = booking.id_reservation) AS detail_total,
                        CASE WHEN datetime(booking.expires_at) > CURRENT_TIMESTAMP
                             THEN 1 ELSE 0 END AS is_unexpired
                 FROM reservation booking
                 JOIN utilisateur user
                   ON user.id_utilisateur = booking.id_utilisateur
                  AND user.status_utilisateur = 1
                 WHERE booking.id_reservation = :reservation_id
                   AND booking.id_utilisateur = :user_id",
                [
                    'reservation_id' => $reservationId,
                    'user_id' => $userId,
                ]
            );
            if ($reservation === null) {
                throw new RuntimeException('Réservation introuvable pour ce compte.');
            }
            if (
                $reservation['statut_reservation'] !== 'en attente'
                || (int) $reservation['is_unexpired'] !== 1
            ) {
                throw new RuntimeException('Cette réservation n’est plus payable.');
            }

            $total = (float) $reservation['montant_reservation'];
            if (
                (int) $reservation['nombre_place_reservation'] < 1
                || (int) $reservation['detail_count'] !== (int) $reservation['nombre_place_reservation']
                || abs((float) $reservation['detail_total'] - $total) >= 0.005
                || $total <= 0
            ) {
                throw new RuntimeException('Le montant ou les places de la réservation sont incohérents.');
            }

            if ($this->hasPaymentStatus($reservationId, 'valide')) {
                throw new RuntimeException('Cette réservation possède déjà un paiement valide.');
            }

            $pendingPayment = $this->queryOne(
                "SELECT id_paiement, reference_paiement
                 FROM paiement
                 WHERE id_reservation = :reservation_id
                   AND statut_paiement = 'en attente'
                 LIMIT 1",
                ['reservation_id' => $reservationId]
            );
            if ($pendingPayment !== null) {
                if (strcasecmp((string) $pendingPayment['reference_paiement'], $reference) === 0) {
                    $this->db->exec('COMMIT');
                    $transactionOpen = false;
                    return (int) $pendingPayment['id_paiement'];
                }
                throw new RuntimeException('Un paiement est déjà en attente de vérification.');
            }

            if ($this->referenceAlreadyUsed($reference)) {
                throw new RuntimeException('Cette référence de transaction a déjà été utilisée.');
            }

            $statement = $this->db->prepare(
                "INSERT INTO paiement
                    (id_reservation, montant_paiement, mode_paiement,
                     statut_paiement, reference_paiement)
                 VALUES (:reservation_id, :amount, 'Orange Money', 'en attente', :reference)"
            );
            $statement->execute([
                'reservation_id' => $reservationId,
                'amount' => $total,
                'reference' => $reference,
            ]);
            $paymentId = (int) $this->db->lastInsertId();

            $this->db->exec('COMMIT');
            $transactionOpen = false;

            return $paymentId;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->exec('ROLLBACK');
            }
            if (
                $exception instanceof PDOException
                && stripos($exception->getMessage(), 'unique') !== false
            ) {
                throw new RuntimeException(
                    'Cette référence ou cette réservation possède déjà un paiement en attente.',
                    0,
                    $exception
                );
            }
            throw $exception;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getAdminPayments(): array
    {
        return $this->queryRows(
            "SELECT payment.id_paiement, payment.id_reservation,
                    payment.montant_paiement, payment.mode_paiement,
                    payment.reference_paiement, payment.statut_paiement,
                    payment.date_paiement, booking.statut_reservation,
                    booking.expires_at, user.nom_utilisateur, user.email_utilisateur,
                    departure.date_depart, origin.libele AS departure_station,
                    destination.libele AS destination_station,
                    booking.nombre_place_reservation,
                    CASE WHEN booking.statut_reservation = 'en attente'
                                   AND datetime(booking.expires_at) > CURRENT_TIMESTAMP
                                   AND booking.montant_reservation = payment.montant_paiement
                                   AND booking.nombre_place_reservation = (
                                       SELECT COUNT(*) FROM detail_reservation detail
                                       WHERE detail.id_reservation = booking.id_reservation
                                   )
                                   AND booking.montant_reservation = (
                                       SELECT COALESCE(SUM(detail.prix), 0)
                                       FROM detail_reservation detail
                                       WHERE detail.id_reservation = booking.id_reservation
                                   )
                         THEN 1 ELSE 0 END AS can_validate
             FROM paiement payment
             JOIN reservation booking ON booking.id_reservation = payment.id_reservation
             JOIN utilisateur user ON user.id_utilisateur = booking.id_utilisateur
             JOIN depart_trajet departure ON departure.id_depart = booking.id_depart
             JOIN trajet route ON route.id_trajet = departure.id_trajet
             JOIN gare_routier origin
               ON origin.id_gare_routier = route.id_gare_routier_depart
             JOIN gare_routier destination
               ON destination.id_gare_routier = route.id_gare_routier_destinateur
             ORDER BY CASE payment.statut_paiement
                        WHEN 'en attente' THEN 0
                        WHEN 'valide' THEN 1
                        WHEN 'refusé' THEN 2
                        WHEN 'remboursé' THEN 3
                        ELSE 4 END,
                      payment.date_paiement DESC, payment.id_paiement DESC"
        );
    }

    public function validatePayment(int $paymentId, ?int $actorId = null): void
    {
        $this->inTransaction(function () use ($paymentId, $actorId): void {
            $payment = $this->getPaymentForUpdate($paymentId);
            $this->assertPendingPaymentCanBeValidated($payment);

            if ($this->hasPaymentStatus((int) $payment['id_reservation'], 'valide')) {
                throw new RuntimeException('Cette réservation possède déjà un paiement valide.');
            }

            $statement = $this->db->prepare(
                "UPDATE paiement SET statut_paiement = 'valide'
                 WHERE id_paiement = :payment_id AND statut_paiement = 'en attente'"
            );
            $statement->execute(['payment_id' => $paymentId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Ce paiement n’est plus en attente.');
            }

            $statement = $this->db->prepare(
                "UPDATE reservation
                 SET statut_reservation = 'confirmée', expires_at = NULL
                 WHERE id_reservation = :reservation_id
                   AND statut_reservation = 'en attente'
                   AND datetime(expires_at) > CURRENT_TIMESTAMP"
            );
            $statement->execute(['reservation_id' => (int) $payment['id_reservation']]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('La réservation a expiré ou a déjà changé de statut.');
            }

            $this->db->runQuery(
                'INSERT INTO historique_statut_reservation
                    (id_reservation, ancien_statut, nouveau_statut, change_at, id_acteur)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    (int) $payment['id_reservation'],
                    'en attente',
                    'confirmée',
                    date('Y-m-d H:i:s'),
                    $actorId,
                ]
            );
        });
    }

    public function refusePayment(int $paymentId): void
    {
        $this->inTransaction(function () use ($paymentId): void {
            $payment = $this->getPaymentForUpdate($paymentId);
            if ($payment['statut_paiement'] !== 'en attente') {
                throw new RuntimeException('Seul un paiement en attente peut être refusé.');
            }

            $statement = $this->db->prepare(
                "UPDATE paiement SET statut_paiement = 'refusé'
                 WHERE id_paiement = :payment_id AND statut_paiement = 'en attente'"
            );
            $statement->execute(['payment_id' => $paymentId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Ce paiement n’est plus en attente.');
            }
        });
    }

    public function refundPayment(int $paymentId): void
    {
        $this->inTransaction(function () use ($paymentId): void {
            $payment = $this->getPaymentForUpdate($paymentId);
            if (
                $payment['statut_paiement'] !== 'valide'
                || $payment['statut_reservation'] !== 'confirmée'
            ) {
                throw new RuntimeException('Seul un paiement valide d’une réservation confirmée peut être remboursé.');
            }

            $statement = $this->db->prepare(
                "UPDATE paiement SET statut_paiement = 'remboursé'
                 WHERE id_paiement = :payment_id AND statut_paiement = 'valide'"
            );
            $statement->execute(['payment_id' => $paymentId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Ce paiement n’est plus valide.');
            }
        });
    }

    /**
     * @param array<string,mixed> $payment
     */
    private function assertPendingPaymentCanBeValidated(array $payment): void
    {
        if ($payment['statut_paiement'] !== 'en attente') {
            throw new RuntimeException('Seul un paiement en attente peut être validé.');
        }
        if (
            $payment['statut_reservation'] !== 'en attente'
            || (int) $payment['is_unexpired'] !== 1
        ) {
            throw new RuntimeException('La réservation associée n’est plus payable.');
        }

        if (
            (float) $payment['montant_paiement'] <= 0
            || abs((float) $payment['montant_paiement'] - (float) $payment['montant_reservation']) >= 0.005
            || (int) $payment['detail_count'] !== (int) $payment['nombre_place_reservation']
            || abs((float) $payment['detail_total'] - (float) $payment['montant_reservation']) >= 0.005
        ) {
            throw new RuntimeException('Le montant du paiement ne correspond pas à la réservation.');
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function getPaymentForUpdate(int $paymentId): array
    {
        $payment = $this->queryOne(
            "SELECT payment.id_paiement, payment.id_reservation,
                    payment.montant_paiement, payment.statut_paiement,
                    booking.statut_reservation, booking.expires_at,
                    booking.montant_reservation, booking.nombre_place_reservation,
                    (SELECT COUNT(*) FROM detail_reservation detail
                     WHERE detail.id_reservation = booking.id_reservation) AS detail_count,
                    (SELECT COALESCE(SUM(detail.prix), 0) FROM detail_reservation detail
                     WHERE detail.id_reservation = booking.id_reservation) AS detail_total,
                    CASE WHEN datetime(booking.expires_at) > CURRENT_TIMESTAMP
                         THEN 1 ELSE 0 END AS is_unexpired
             FROM paiement payment
             JOIN reservation booking ON booking.id_reservation = payment.id_reservation
             WHERE payment.id_paiement = :payment_id",
            ['payment_id' => $paymentId]
        );
        if ($payment === null) {
            throw new RuntimeException('Paiement introuvable.');
        }

        return $payment;
    }

    private function hasPaymentStatus(int $reservationId, string $status): bool
    {
        return $this->queryOne(
            'SELECT id_paiement FROM paiement
             WHERE id_reservation = :reservation_id
               AND statut_paiement = :status
             LIMIT 1',
            [
                'reservation_id' => $reservationId,
                'status' => $status,
            ]
        ) !== null;
    }

    private function referenceAlreadyUsed(string $reference): bool
    {
        return $this->queryOne(
            'SELECT id_paiement FROM paiement
             WHERE lower(trim(reference_paiement)) = lower(trim(:reference))
             LIMIT 1',
            ['reference' => $reference]
        ) !== null;
    }

    /**
     * @param callable():void $operation
     */
    private function inTransaction(callable $operation): void
    {
        $transactionOpen = false;
        try {
            $this->db->exec('BEGIN IMMEDIATE');
            $transactionOpen = true;
            $operation();
            $this->db->exec('COMMIT');
            $transactionOpen = false;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    private function queryRows(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    private function queryOne(string $sql, array $params = []): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }
}
