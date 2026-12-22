<?php
require __DIR__ . '/classes/Database.php';
try {
  $pdo = Database::pdo();
  echo "Подключение к БД успешно! Таблиц: " . count($pdo->query('SHOW TABLES')->fetchAll());
} catch (Throwable $e) {
  echo "Ошибка: " . $e->getMessage();
}