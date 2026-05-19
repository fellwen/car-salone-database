<?php

class ServiceRepository extends AbstractRepository
{
    protected string $table = 'services';
    protected string $primaryKey = 'service_id';

    public function getServicesWithCategory(
        int $categoryId
    ): array {

        $sql = "
            SELECT s.*, sc.category_name
            FROM services s
            JOIN service_categories sc
                ON s.category_id = sc.category_id
            WHERE s.category_id = :category_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':category_id' => $categoryId
        ]);

        return $stmt->fetchAll();
    }
}