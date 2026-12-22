<?php
class Hall {
  public static function list(): array {
    return Database::pdo()->query('SELECT * FROM halls WHERE is_active = 1 ORDER BY id')->fetchAll();
  }

  public static function create(array $d): array {
    $stmt = Database::pdo()->prepare('INSERT INTO halls (name, description, area, height, equipment, rules, base_price) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([
      $d['name'],
      $d['description'] ?? '',
      $d['area'] ?? '',
      $d['height'] ?? '',
      $d['equipment'] ?? '',
      $d['rules'] ?? '',
      $d['basePrice']
    ]);
    return ['id' => (int)Database::pdo()->lastInsertId()];
  }

  public static function update(int $id, array $d): void {
    $stmt = Database::pdo()->prepare('UPDATE halls SET name=?, description=?, area=?, height=?, equipment=?, rules=?, base_price=? WHERE id=?');
    $stmt->execute([
      $d['name'],
      $d['description'] ?? '',
      $d['area'] ?? '',
      $d['height'] ?? '',
      $d['equipment'] ?? '',
      $d['rules'] ?? '',
      $d['basePrice'],
      $id
    ]);
  }

  public static function delete(int $id): void {
    Database::pdo()->prepare('DELETE FROM halls WHERE id = ?')->execute([$id]);
  }
}