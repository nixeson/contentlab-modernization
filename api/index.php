<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

require __DIR__ . '/classes/Database.php';
require __DIR__ . '/classes/Auth.php';
require __DIR__ . '/classes/Hall.php';
require __DIR__ . '/classes/Booking.php';
require __DIR__ . '/classes/Notification.php';
require __DIR__ . '/classes/Promocode.php';
require __DIR__ . '/classes/Review.php';

$method = $_SERVER['REQUEST_METHOD'];
$rawPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = preg_replace('#^/contentlab/api#', '', $rawPath);
$path = rtrim($path, '/');
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$userId = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? 'user';

try {
  match (true) {
    // ---- Авторизация ----
    $method === 'POST' && $path === '/auth/register' => print(json_encode(Auth::register($body), JSON_UNESCAPED_UNICODE)),
    $method === 'POST' && $path === '/auth/login' => (function() use ($body) {
      $u = Auth::login($body['login'], $body['password']);
      $_SESSION['user_id'] = $u['id'];
      $_SESSION['role'] = $u['role'];
      return print(json_encode($u, JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'POST' && $path === '/auth/logout' => (function() {
      session_destroy();
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'GET' && $path === '/auth/me' => (function() use ($userId) {
      if (!$userId) throw new Exception('Не авторизован', 401);
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('SELECT id, login, full_name, phone, email, role FROM users WHERE id = ?');
      $stmt->execute([$userId]);
      return print(json_encode($stmt->fetch(), JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Залы ----
    $method === 'GET' && $path === '/halls' => print(json_encode(Hall::list(), JSON_UNESCAPED_UNICODE)),
    $method === 'POST' && $path === '/halls' => (function() use ($body, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      return print(json_encode(Hall::create($body), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'PUT' && preg_match('#^/halls/(\d+)$#', $path, $m) => (function() use ($m, $body, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      Hall::update((int)$m[1], $body);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'DELETE' && preg_match('#^/halls/(\d+)$#', $path, $m) => (function() use ($m, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      Hall::delete((int)$m[1]);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Фото залов ----
    $method === 'GET' && preg_match('#^/halls/(\d+)/photos$#', $path, $m) => (function() use ($m) {
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('SELECT * FROM hall_photos WHERE hall_id = ? ORDER BY sort_order, id');
      $stmt->execute([$m[1]]);
      return print(json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'POST' && preg_match('#^/halls/(\d+)/photos$#', $path, $m) => (function() use ($m, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      if (empty($_FILES['photo'])) throw new Exception('Файл не передан', 400);
      $file = $_FILES['photo'];
      $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
      $allowed = ['jpg','jpeg','png','webp'];
      if (!in_array($ext, $allowed)) throw new Exception('Недопустимый формат файла', 400);
      $dir = __DIR__ . '/../uploads/halls/';
      if (!is_dir($dir)) mkdir($dir, 0777, true);
      $fileName = 'hall_' . $m[1] . '_' . time() . '.' . $ext;
      if (!move_uploaded_file($file['tmp_name'], $dir . $fileName)) throw new Exception('Ошибка сохранения файла', 500);
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('INSERT INTO hall_photos (hall_id, file_path) VALUES (?,?)');
      $stmt->execute([$m[1], 'uploads/halls/' . $fileName]);
      return print(json_encode(['id' => (int)$pdo->lastInsertId(), 'file_path' => 'uploads/halls/' . $fileName], JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'DELETE' && preg_match('#^/photos/(\d+)$#', $path, $m) => (function() use ($m, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('SELECT file_path FROM hall_photos WHERE id = ?');
      $stmt->execute([$m[1]]);
      $photo = $stmt->fetch();
      if ($photo) {
        $full = __DIR__ . '/../' . $photo['file_path'];
        if (file_exists($full)) unlink($full);
        $pdo->prepare('DELETE FROM hall_photos WHERE id = ?')->execute([$m[1]]);
      }
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Услуги ----
    $method === 'GET' && $path === '/services' => (function() {
      return print(json_encode(Database::pdo()->query('SELECT * FROM services ORDER BY id')->fetchAll(), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'POST' && $path === '/services' => (function() use ($body, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('INSERT INTO services (name, price) VALUES (?,?)');
      $stmt->execute([$body['name'], $body['price']]);
      return print(json_encode(['id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'PUT' && preg_match('#^/services/(\d+)$#', $path, $m) => (function() use ($m, $body, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('UPDATE services SET name=?, price=? WHERE id=?');
      $stmt->execute([$body['name'], $body['price'], $m[1]]);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'DELETE' && preg_match('#^/services/(\d+)$#', $path, $m) => (function() use ($m, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      Database::pdo()->prepare('DELETE FROM services WHERE id = ?')->execute([$m[1]]);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Промокоды ----
    $method === 'GET' && $path === '/promocodes' => (function() use ($role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      return print(json_encode(Promocode::list(), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'POST' && $path === '/promocodes' => (function() use ($body, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      return print(json_encode(Promocode::create($body), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'DELETE' && preg_match('#^/promocodes/(\d+)$#', $path, $m) => (function() use ($m, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      Promocode::delete((int)$m[1]);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Занятые слоты ----
    $method === 'GET' && $path === '/bookings/occupied' => (function() {
      return print(json_encode(Booking::occupied((int)$_GET['hallId'], $_GET['date']), JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Мои заявки ----
    $method === 'GET' && $path === '/bookings/my' => (function() use ($userId) {
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('SELECT b.*, h.name as hall_name FROM bookings b JOIN halls h ON h.id = b.hall_id WHERE b.user_id = ? ORDER BY b.created_at DESC');
      $stmt->execute([$userId]);
      return print(json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Все заявки (админ) ----
    $method === 'GET' && $path === '/admin/bookings' => (function() use ($role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      $pdo = Database::pdo();
      $stmt = $pdo->query('SELECT b.*, h.name as hall_name, u.full_name as user_name FROM bookings b JOIN halls h ON h.id = b.hall_id JOIN users u ON u.id = b.user_id ORDER BY b.created_at DESC');
      return print(json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Создать заявку ----
    $method === 'POST' && $path === '/bookings' => print(json_encode(Booking::create($body, (int)$userId), JSON_UNESCAPED_UNICODE)),

    // ---- Отменить заявку ----
    $method === 'POST' && preg_match('#^/bookings/(\d+)/cancel$#', $path, $m) => (function() use ($m, $userId) {
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('UPDATE bookings SET status = "Отменено" WHERE id = ? AND user_id = ? AND status = "Новая"');
      $stmt->execute([$m[1], $userId]);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Перенос заявки (не позднее чем за 24 часа) ----
    $method === 'POST' && preg_match('#^/bookings/(\d+)/reschedule$#', $path, $m) => (function() use ($m, $body, $userId) {
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status = "Новая"');
      $stmt->execute([$m[1], $userId]);
      $b = $stmt->fetch();
      if (!$b) throw new Exception('Заявка не найдена или уже не может быть изменена', 404);
      $now = new DateTime();
      $start = new DateTime($b['date_start']);
      if ($start->getTimestamp() - $now->getTimestamp() < 24 * 3600) {
        throw new Exception('Перенос возможен не позднее чем за 24 часа до съёмки', 400);
      }
      $newStart = new DateTime($body['dateStart']);
      $pdo->beginTransaction();
      $stmt2 = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE hall_id = ? AND status != "Отменено" AND id != ? AND date_start < ? AND date_end > ?');
      $stmt2->execute([$b['hall_id'], $m[1], $newStart->format('Y-m-d H:i:s'), (clone $newStart)->modify('+' . $b['duration_hours'] . ' hours')->format('Y-m-d H:i:s')]);
      if ($stmt2->fetchColumn() > 0) {
        $pdo->rollBack();
        throw new Exception('Выбранное время уже занято', 409);
      }
      $pdo->prepare('UPDATE bookings SET date_start = ? WHERE id = ?')->execute([$newStart->format('Y-m-d H:i:s'), $m[1]]);
      $pdo->commit();
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Сменить статус заявки (админ) ----
    $method === 'POST' && preg_match('#^/bookings/(\d+)/status$#', $path, $m) => (function() use ($m, $body, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
      $stmt->execute([$body['status'], $m[1]]);
      $stmt2 = $pdo->prepare('SELECT user_id FROM bookings WHERE id = ?');
      $stmt2->execute([$m[1]]);
      $b = $stmt2->fetch();
      if ($b) {
        $pdo->prepare('INSERT INTO notifications (user_id, text) VALUES (?,?)')->execute([$b['user_id'], "Статус заявки изменён на {$body['status']}"]);
      }
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Отзывы ----
    $method === 'GET' && $path === '/reviews/my' => (function() use ($userId) {
      return print(json_encode(Review::listByUser((int)$userId), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'GET' && $path === '/reviews' => (function() use ($role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      return print(json_encode(Review::listAll(), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'GET' && $path === '/reviews/approved' => (function() {
      return print(json_encode(Review::listApproved(), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'POST' && $path === '/reviews' => (function() use ($body, $userId) {
      return print(json_encode(Review::create($body, (int)$userId), JSON_UNESCAPED_UNICODE));
    })(),
    $method === 'POST' && preg_match('#^/reviews/(\d+)/status$#', $path, $m) => (function() use ($m, $body, $role) {
      if ($role !== 'admin') throw new Exception('Доступ запрещён', 403);
      Review::updateStatus((int)$m[1], $body['status']);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Профиль ----
    $method === 'POST' && $path === '/profile/update' => (function() use ($body, $userId) {
      $pdo = Database::pdo();
      $stmt = $pdo->prepare('UPDATE users SET phone=?, email=? WHERE id=?');
      $stmt->execute([$body['phone'] ?? null, $body['email'] ?? null, $userId]);
      if (!empty($body['newPassword'])) {
        $hash = password_hash($body['newPassword'], PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([$hash, $userId]);
      }
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    // ---- Уведомления ----
    $method === 'GET' && $path === '/notifications/unread-count' => print(json_encode(['count' => Notification::unreadCount((int)$userId)], JSON_UNESCAPED_UNICODE)),
    $method === 'GET' && $path === '/notifications' => print(json_encode(Notification::list((int)$userId), JSON_UNESCAPED_UNICODE)),
    $method === 'POST' && $path === '/notifications/read-all' => (function() use ($userId) {
      Notification::markAllRead((int)$userId);
      return print(json_encode(['ok' => true], JSON_UNESCAPED_UNICODE));
    })(),

    default => throw new Exception('Not found', 404),
  };
} catch (Throwable $e) {
  http_response_code($e->getCode() ?: 500);
  echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}