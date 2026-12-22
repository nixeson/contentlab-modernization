<?php
class Review {
  public static function listAll(): array {
    return Database::pdo()->query('SELECT r.*, u.full_name as user_name FROM reviews r JOIN users u ON u.id = r.user_id ORDER BY r.created_at DESC')->fetchAll();
  }

  public static function listByUser(int $userId): array {
    $stmt = Database::pdo()->prepare('SELECT r.*, h.name as hall_name FROM reviews r JOIN bookings b ON b.id = r.booking_id JOIN halls h ON h.id = b.hall_id WHERE r.user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
  }

  public static function listApproved(): array {
    return Database::pdo()->query('SELECT r.*, u.full_name as user_name, h.name as hall_name FROM reviews r JOIN users u ON u.id = r.user_id JOIN bookings b ON b.id = r.booking_id JOIN halls h ON h.id = b.hall_id WHERE r.status = "approved" ORDER BY r.created_at DESC LIMIT 3')->fetchAll();
  }

  public static function create(array $d, int $userId): array {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('INSERT INTO reviews (booking_id, user_id, rating, comment) VALUES (?,?,?,?)');
    $stmt->execute([$d['bookingId'], $userId, $d['rating'], $d['comment'] ?? '']);
    return ['id' => (int)$pdo->lastInsertId()];
  }

  public static function updateStatus(int $id, string $status): void {
    Database::pdo()->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([$status, $id]);
  }
}