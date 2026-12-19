<?php
/**
 * PaymentService: Demo bKash and Visa/Mastercard validation and processing.
 * Never stores full card numbers, CVV, expiry, or bKash PIN/OTP.
 */

class PaymentService
{
    public static function isValidBkashPhone(string $phone): bool
    {
        return (bool)preg_match('/^01[3-9]\d{8}$/', trim($phone));
    }

    public static function luhnCheck(string $number): bool
    {
        $digits = preg_replace('/\D+/', '', $number);
        if (strlen($digits) < 13 || strlen($digits) > 19) {
            return false;
        }
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = (int)$digits[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = !$alt;
        }
        return ($sum % 10) === 0;
    }

    public static function detectCardBrand(string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', $number);
        if (str_starts_with($digits, '4')) {
            return 'Visa';
        }
        if (preg_match('/^(5[1-5]|2[2-7])/', $digits)) {
            return 'Mastercard';
        }
        return null;
    }

    public static function isFutureExpiry(string $expiry): bool
    {
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2}|\d{4})$/', trim($expiry), $m)) {
            return false;
        }
        $month = (int)$m[1];
        $year = (int)$m[2];
        if ($year < 100) {
            $year += 2000;
        }
        $expDate = DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%04d-%02d-01', $year, $month));
        if (!$expDate) {
            return false;
        }
        $currentMonth = new DateTimeImmutable('first day of this month');
        return $expDate >= $currentMonth;
    }

    public static function recordPayment(
        PDO $pdo,
        int $bookingId,
        string $method,
        float $amount,
        bool $isSuccess,
        string $brand,
        string $last4
    ): array {
        $txId = strtoupper($method) . '-DEMO-' . strtoupper(bin2hex(random_bytes(4)));
        $status = $isSuccess ? 'paid' : 'failed';
        $paidAt = $isSuccess ? date('Y-m-d H:i:s') : null;

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO payments (booking_id, method, amount, status, transaction_id, account_brand, account_last4, paid_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$bookingId, $method, $amount, $status, $txId, $brand, $last4, $paidAt]);

            if ($isSuccess) {
                $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?")->execute([$bookingId]);
            }

            $pdo->commit();
            return [
                'status'         => $status,
                'transaction_id' => $txId,
                'brand'          => $brand,
                'last4'          => $last4,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
