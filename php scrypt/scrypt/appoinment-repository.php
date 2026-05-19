<?php

class AppointmentRepository extends AbstractRepository
{
    protected string $table = 'appointments';
    protected string $primaryKey = 'appointment_id';

    public function getAppointmentsByDate(
        string $date
    ): array {

        $sql = "
            SELECT a.*, s.service_name
            FROM appointments a
            JOIN services s
                ON a.service_id = s.service_id
            WHERE DATE(a.appointment_date) = :date
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':date' => $date
        ]);

        return $stmt->fetchAll();
    }

    public function createAppointment(
        int $carId,
        int $serviceId,
        string $datetime,
        float $totalPrice
    ): int {

        try {

            $this->pdo->beginTransaction();

            $checkSql = "
                SELECT COUNT(*) as total
                FROM service_required_parts srp
                JOIN spare_parts sp
                    ON srp.part_id = sp.part_id
                WHERE srp.service_id = :service_id
                  AND sp.quantity_in_stock < srp.required_quantity
            ";

            $checkStmt = $this->pdo->prepare($checkSql);

            $checkStmt->execute([
                ':service_id' => $serviceId
            ]);

            $result = $checkStmt->fetch();

            if ($result['total'] > 0) {
                throw new RepositoryException(
                    'Недостаточно запчастей'
                );
            }

            $sql = "
                INSERT INTO appointments
                (car_id, service_id, appointment_date, total_price)
                VALUES
                (:car_id, :service_id, :appointment_date, :total_price)
            ";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                ':car_id' => $carId,
                ':service_id' => $serviceId,
                ':appointment_date' => $datetime,
                ':total_price' => $totalPrice
            ]);

            $updateSql = "
                UPDATE spare_parts sp
                JOIN service_required_parts srp
                    ON sp.part_id = srp.part_id
                SET sp.quantity_in_stock =
                    sp.quantity_in_stock - srp.required_quantity
                WHERE srp.service_id = :service_id
            ";

            $updateStmt = $this->pdo->prepare($updateSql);

            $updateStmt->execute([
                ':service_id' => $serviceId
            ]);

            $this->pdo->commit();

            return (int)$this->pdo->lastInsertId();

        } catch (Exception $e) {

            $this->pdo->rollBack();

            throw new RepositoryException(
                $e->getMessage()
            );
        }
    }

    public function updateStatus(
        int $appointmentId,
        string $status
    ): bool {

        $sql = "
            UPDATE appointments
            SET status = :status
            WHERE appointment_id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':status' => $status,
            ':id' => $appointmentId
        ]);
    }
}