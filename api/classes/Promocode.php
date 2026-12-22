<?php
class Promocode {
  public static function list(): array {
    return Database::pdo()->query('SELECT * FROM promocodes ORDER BY id DESC')->fetchAll();
  }

  public static function create(array $d): array {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('INSERT INTO promocodes (code, discount_type, discount_value, valid_until, usage_limit) VALUES (?,?,?,?,?)');
    $stmt->execute([
      strtoupper($d['code']),
      $d['discount_type'],
      $d['discount_value'],
      $d['valid_until'] ?: null,
      $d['usage_limit'] ?: 100
    ]);
    return ['id' => (int)$pdo->lastInsertId()];
  }

  public static function delete(int $id): void {
    Database::pdo()->prepare('DELETE FROM promocodes WHERE id = ?')->execute([$id]);
  }

  public static function findByCode(string $code): ?array {
    $stmt = Database::pdo()->prepare('SELECT * FROM promocodes WHERE code = ? AND is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE()) AND used_count < usage_limit');
    $stmt->execute([strtoupper($code)]);
    return $stmt->fetch() ?: null;
  }
}