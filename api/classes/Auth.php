<?php
class Auth {
  public static function register(array $d): array {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE login = ?');
    $stmt->execute([$d['login']]);
    if ($stmt->fetch()) throw new Exception('Логин уже занят');

    $hash = password_hash($d['password'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (login, password_hash, full_name, phone, email, consent_pd) VALUES (?,?,?,?,?,?)');
    $stmt->execute([
      $d['login'], $hash, $d['fullName'],
      $d['phone'] ?? null, $d['email'] ?? null,
      !empty($d['consentPD']) ? 1 : 0,
    ]);
    return ['id' => (int)$pdo->lastInsertId(), 'login' => $d['login']];
  }

  public static function login(string $login, string $password): array {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE login = ?');
    $stmt->execute([$login]);
    $u = $stmt->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) {
      throw new Exception('Неверный логин или пароль');
    }
    return [
      'id' => (int)$u['id'],
      'login' => $u['login'],
      'fullName' => $u['full_name'],
      'role' => $u['role']
    ];
  }
}