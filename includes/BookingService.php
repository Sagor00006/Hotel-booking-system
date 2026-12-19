<?php
/**
 * BookingService: availability checks, lazy expiry, transactional booking creation, and status transitions.
 */

class BookingService
{
    public static function expireStalePendingBookings(PDO $pdo): void
    {
        $minutes = PENDING_EXPIRY_MINUTES;
        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET status = 'cancelled'
             WHERE status = 'pending'
               AND created_at < (NOW() - INTERVAL ? MINUTE)"
        );
        $stmt->execute([$minutes]);
    }

    public static function isRoomAvailable(PDO $pdo, int $roomId, string $checkIn, string $checkOut): bool
    {
        self::expireStalePendingBookings($pdo);

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE room_id = ?
               AND status IN ('pending', 'confirmed')
               AND check_in < ?
               AND check_out > ?"
        );
        $stmt->execute([$roomId, $checkOut, $checkIn]);
        return (int)$stmt->fetchColumn() === 0;
    }

    public static function validateDates(string $checkIn, string $checkOut): array
    {
        $inDt = DateTimeImmutable::createFromFormat('Y-m-d', $checkIn);
        $outDt = DateTimeImmutable::createFromFormat('Y-m-d', $checkOut);
        $today = new DateTimeImmutable('today');

        if (!$inDt || !$outDt) {
            throw new InvalidArgumentException('Invalid check-in or check-out date format.');
        }
        if ($inDt < $today) {
            throw new InvalidArgumentException('Check-in date cannot be in the past.');
        }
        if ($outDt <= $inDt) {
            throw new InvalidArgumentException('Check-out date must be after check-in date.');
        }

        $nights = (int)$inDt->diff($outDt)->days;
        if ($nights < 1 || $nights > MAX_BOOKING_NIGHTS) {
            throw new InvalidArgumentException('Stay duration must be between 1 and ' . MAX_BOOKING_NIGHTS . ' nights.');
        }

        return ['nights' => $nights];
    }

    public static function createBooking(
        PDO $pdo,
        int $userId,
        int $roomId,
        string $checkIn,
        string $checkOut,
        int $guests,
        string $guestName,
        string $guestPhone,
        string $specialRequests = ''
    ): array {
        $dateInfo = self::validateDates($checkIn, $checkOut);
        $nights = $dateInfo['nights'];

        if (trim($guestName) === '' || trim($guestPhone) === '') {
            throw new InvalidArgumentException('Guest name and phone number are required.');
        }

        $pdo->beginTransaction();
        try {
            // Lock room row to prevent concurrent overlapping bookings
            $roomStmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ? AND is_active = 1 FOR UPDATE');
            $roomStmt->execute([$roomId]);
            $room = $roomStmt->fetch();

            if (!$room) {
                throw new RuntimeException('Selected room is not available.');
            }
            if ($guests < 1 || $guests > (int)$room['max_guests']) {
                throw new InvalidArgumentException('Guest count exceeds room capacity of ' . $room['max_guests'] . '.');
            }

            // Expire stale pending bookings before checking overlap
            self::expireStalePendingBookings($pdo);

            $overlapStmt = $pdo->prepare(
                "SELECT id FROM bookings
                 WHERE room_id = ?
                   AND status IN ('pending', 'confirmed')
                   AND check_in < ?
                   AND check_out > ?
                 LIMIT 1"
            );
            $overlapStmt->execute([$roomId, $checkOut, $checkIn]);
            if ($overlapStmt->fetch()) {
                throw new RuntimeException('Sorry, this room is already booked for the selected dates.');
            }

            // Server-side price calculation (never trust client total)
            $subtotal = round((float)$room['price_per_night'] * $nights, 2);
            $taxAmount = round($subtotal * TAX_RATE, 2);
            $totalAmount = round($subtotal + $taxAmount, 2);
            $bookingRef = 'SS-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $insertStmt = $pdo->prepare(
                "INSERT INTO bookings
                 (user_id, room_id, check_in, check_out, guests, nights, subtotal, tax_amount, total_amount, status, guest_name, guest_phone, special_requests, booking_ref)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)"
            );
            $insertStmt->execute([
                $userId,
                $roomId,
                $checkIn,
                $checkOut,
                $guests,
                $nights,
                $subtotal,
                $taxAmount,
                $totalAmount,
                trim($guestName),
                trim($guestPhone),
                trim($specialRequests),
                $bookingRef,
            ]);

            $bookingId = (int)$pdo->lastInsertId();
            $pdo->commit();

            return [
                'id'           => $bookingId,
                'booking_ref'  => $bookingRef,
                'nights'       => $nights,
                'subtotal'     => $subtotal,
                'tax_amount'   => $taxAmount,
                'total_amount' => $totalAmount,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function cancelByCustomer(PDO $pdo, int $bookingId, int $userId): void
    {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$bookingId, $userId]);
            $booking = $stmt->fetch();

            if (!$booking) {
                throw new RuntimeException('Booking not found.');
            }
            if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
                throw new RuntimeException('Only pending or confirmed bookings can be cancelled.');
            }

            $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bookingId]);
            $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE booking_id = ? AND status = 'paid'")->execute([$bookingId]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateStatusByOwner(PDO $pdo, int $bookingId, int $ownerId, string $newStatus): void
    {
        $allowedTransitions = [
            'pending'   => ['confirmed', 'cancelled'],
            'confirmed' => ['completed', 'cancelled'],
        ];

        $stmt = $pdo->prepare(
            "SELECT b.id, b.status
             FROM bookings b
             JOIN rooms r ON b.room_id = r.id
             JOIN hotels h ON r.hotel_id = h.id
             WHERE b.id = ? AND h.owner_id = ?"
        );
        $stmt->execute([$bookingId, $ownerId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            throw new RuntimeException('Booking not found or access denied.');
        }

        $currentStatus = $booking['status'];
        if (!isset($allowedTransitions[$currentStatus]) || !in_array($newStatus, $allowedTransitions[$currentStatus], true)) {
            throw new RuntimeException("Invalid status transition from {$currentStatus} to {$newStatus}.");
        }

        $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$newStatus, $bookingId]);
    }
}
