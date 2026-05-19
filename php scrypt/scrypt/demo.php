<?php

require_once 'config.php';

require_once 'dal/Database.php';
require_once 'dal/RepositoryException.php';

require_once 'dal/AbstractRepository.php';

require_once 'dal/ClientRepository.php';
require_once 'dal/ServiceRepository.php';
require_once 'dal/AppointmentRepository.php';

try {

    $pdo = Database::getConnection();

    $clientRepo = new ClientRepository($pdo);

    $serviceRepo = new ServiceRepository($pdo);

    $appointmentRepo =
        new AppointmentRepository($pdo);

    echo "<pre>";

    echo "=== ВСЕ КЛИЕНТЫ ===\n";

    print_r(
        $clientRepo->findAll()
    );

    echo "\n=== КЛИЕНТ ПО ID ===\n";

    print_r(
        $clientRepo->findById(1)
    );

    echo "\n=== ДОБАВЛЕНИЕ КЛИЕНТА ===\n";

    $newClientId = $clientRepo->create(
        'Сергей Иванов',
        '+79998887766'
    );

    echo "Новый ID клиента: "
         . $newClientId . "\n";

    echo "\n=== УСЛУГИ ПО КАТЕГОРИИ ===\n";

    print_r(
        $serviceRepo->getServicesWithCategory(1)
    );

    echo "\n=== СОЗДАНИЕ ЗАПИСИ ===\n";

    $appointmentId =
        $appointmentRepo->createAppointment(
            1,
            3,
            '2026-05-25 12:00:00',
            7000
        );

    echo "ID записи: "
         . $appointmentId . "\n";

    echo "\n=== ОБНОВЛЕНИЕ СТАТУСА ===\n";

    $appointmentRepo->updateStatus(
        $appointmentId,
        'completed'
    );

    echo "Статус обновлён\n";

    echo "\n=== УДАЛЕНИЕ КЛИЕНТА ===\n";

    $clientRepo->delete($newClientId);

    echo "Клиент удалён\n";

    echo "</pre>";

} catch (RepositoryException $e) {

    echo "Ошибка репозитория: "
         . $e->getMessage();

} catch (PDOException $e) {

    echo "Ошибка БД: "
         . $e->getMessage();

} catch (Exception $e) {

    echo "Общая ошибка: "
         . $e->getMessage();
}