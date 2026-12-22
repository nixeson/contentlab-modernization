<?php
class Booking {
  public static function create(array $data, int $userId): array {
    $pdo = Database::pdo();
    $pdo->beginTransaction();
    try {
      $start = new DateTime($data['dateStart']);
      $duration = (int)$data['duration'];
      $end = (clone $start)->modify("+{$duration} hours");

      // 1. Проверка пересечения интервалов
      $stmt = $pdo->prepare('
        SELECT COUNT(*) FROM bookings
        WHERE hall_id = ? AND status != "Отменено"
          AND date_start < ? AND date_end > ?
        FOR UPDATE
      ');
      $stmt->execute([$data['hallId'], $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')]);
      if ($stmt->fetchColumn() > 0) throw new Exception('Выбранное время уже занято', 409);

      // 2. Расчёт цены
      $stmt = $pdo->prepare('SELECT base_price FROM halls WHERE id = ?');
      $stmt->execute([$data['hallId']]);
      $base = (float)$stmt->fetchColumn();
      $isWeekend = in_array((int)$start->format('N'), [6,7], true);
      $total = $base * $duration * ($isWeekend ? 1.2 : 1.0);

      $serviceIds = $data['options'] ?? [];
      $services = [];
      if ($serviceIds) {
        $in = implode(',', array_fill(0, count($serviceIds), '?'));
        $stmt = $pdo->prepare("SELECT id, price FROM services WHERE id IN ($in)");
        $stmt->execute($serviceIds);
        $services = $stmt->fetchAll();
        foreach ($services as $s) $total += (float)$s['price'];
      }

      $promo = null;
      if (!empty($data['promoCode'])) {
        $stmt = $pdo->prepare('SELECT * FROM promocodes WHERE code = ? AND is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE()) AND used_count < usage_limit');
        $stmt->execute([$data['promoCode']]);
        $promo = $stmt->fetch();
        if ($promo) {
          $total -= $promo['discount_type'] === 'percent'
            ? $total * (float)$promo['discount_value'] / 100
            : (float)$promo['discount_value'];
        }
      }
      $total = max(0, $total);

      // 3. Вставка
      $stmt = $pdo->prepare('INSERT INTO bookings (user_id, hall_id, date_start, duration_hours, total_price, promo_code, payment) VALUES (?,?,?,?,?,?,?)');
      $stmt->execute([$userId, $data['hallId'], $start->format('Y-m-d H:i:s'), $duration, $total, $promo['code'] ?? null, $data['payment'] ?? 'Очно']);
      $bookingId = (int)$pdo->lastInsertId();

      if ($services) {
        $stmt = $pdo->prepare('INSERT INTO booking_services (booking_id, service_id, price_at_moment) VALUES (?,?,?)');
        foreach ($services as $s) $stmt->execute([$bookingId, $s['id'], $s['price']]);
      }
      if ($promo) {
        $pdo->prepare('UPDATE promocodes SET used_count = used_count + 1 WHERE id = ?')->execute([$promo['id']]);
      }
      $pdo->prepare('INSERT INTO notifications (user_id, text) VALUES (?,?)')
          ->execute([$userId, 'Заявка создана']);

      $pdo->commit();
      return ['id' => $bookingId, 'totalPrice' => $total];
    } catch (Throwable $e) {
      $pdo->rollBack();
      throw $e;
    }
  }

  public static function occupied(int $hallId, string $date): array {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT date_start, date_end FROM bookings WHERE hall_id = ? AND status != "Отменено" AND DATE(date_start) = ?');
    $stmt->execute([$hallId, $date]);
    return $stmt->fetchAll();
  }
}