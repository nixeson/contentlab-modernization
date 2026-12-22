<?php
class Notification {
  public static function list(int $userId): array {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
  }

  public static function unreadCount(int $userId): int {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
  }

  public static function markAllRead(int $userId): void {
    Database::pdo()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
  }
}