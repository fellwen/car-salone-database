<?php

class ClientRepository extends AbstractRepository
{
    protected string $table = 'clients';
    protected string $primaryKey = 'client_id';

    public function findByPhone(string $phone): ?array
    {
        $sql = "SELECT * FROM clients
                WHERE phone = :phone";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':phone' => $phone
        ]);

        return $stmt->fetch() ?: null;
    }

    public function create(
        string $fullName,
        string $phone
    ): int {

        $sql = "INSERT INTO clients
                (full_name, phone)
                VALUES
                (:full_name, :phone)";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':full_name' => $fullName,
            ':phone' => $phone
        ]);

        return (int)$this->pdo->lastInsertId();
    }
}