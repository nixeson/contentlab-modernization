<?php
class Database {
  private static ?PDO $pdo = null;
  public static function pdo(): PDO {
    if (self::$pdo === null) {
      $cfg = require __DIR__ . '/../config.php';
      $d = $cfg['db'];
      $dsn = "mysql:host={$d['host']};dbname={$d['name']};charset={$d['charset']}";
      self::$pdo = new PDO($dsn, $d['user'], $d['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ]);
    }
    return self::$pdo;
  }
}