<?php
declare(strict_types=1);

require_once __DIR__ . '/booking_service.php';

function handle_booking_action(PDO $pdo, string $action): never
{
    $equipmentId = 0;

    try {

        if ($action !== 'create_booking') {
            throw new RuntimeException('Aksi reservasi tidak dikenal.');
        }

        // Hanya pengguna biasa yang boleh membuat reservasi.
        $user = require_role(['user']);

        $read = static function (string $key, int $maxLength): string {
            $value = $_POST[$key] ?? '';

            if (!is_string($value)) {
                return '';
            }

            return text_substr(trim($value), 0, $maxLength);
        };

        $equipmentId = filter_var(
            $_POST['equipment_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? null,
            FILTER_VALIDATE_INT
        );

        $startDate = $read('start_date', 10);
        $endDate = $read('end_date', 10);
        $customerNote = $read('customer_note', 1000);

        if (!$equipmentId || $equipmentId < 1) {
            throw new RuntimeException('Perlengkapan tidak valid.');
        }

        if (!$quantity || $quantity < 1) {
            throw new RuntimeException('Jumlah perlengkapan tidak valid.');
        }

        // Validasi format dan urutan tanggal.
        try {
            $rentalDays = rental_days($startDate, $endDate);
        } catch (InvalidArgumentException $exception) {
            throw new RuntimeException('Tanggal penyewaan tidak valid.');
        }

        if ($startDate < date('Y-m-d')) {
            throw new RuntimeException(
                'Tanggal mulai sewa tidak boleh sudah lewat.'
            );
        }

        // Mulai transaksi agar pengecekan stok dan penyimpanan
        // reservasi dilakukan sebagai satu proses.
        $pdo->beginTransaction();

        $equipment = lock_and_validate_booking_stock(
            $pdo,
            (int) $equipmentId,
            $startDate,
            $endDate,
            (int) $quantity
        );

        // Ambil data kontak terbaru dari akun pengguna.
        $stmt = $pdo->prepare(
            "SELECT name, email, phone
             FROM users
             WHERE id = ? AND is_active = 1
             LIMIT 1"
        );

        $stmt->execute([(int) $user['id']]);
        $customer = $stmt->fetch();

        if (!$customer) {
            throw new RuntimeException(
                'Data akun pengguna tidak ditemukan.'
            );
        }

        $unitPrice = (float) $equipment['daily_rate'];

        $totalPrice = $unitPrice * $rentalDays * (int) $quantity;

        // Kode reservasi unik.
        $bookingCode = 'CR-' . date('Ymd') . '-'
            . strtoupper(bin2hex(random_bytes(3)));

        $stmt = $pdo->prepare(
            "INSERT INTO bookings (
                booking_code,
                user_id,
                equipment_id,
                quantity,
                start_date,
                end_date,
                rental_days,
                unit_price,
                total_price,
                status,
                payment_status,
                contact_name,
                contact_email,
                contact_phone,
                customer_note
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'unpaid', ?, ?, ?, ?)"
        );

        $stmt->execute([
            $bookingCode,
            (int) $user['id'],
            (int) $equipmentId,
            (int) $quantity,
            $startDate,
            $endDate,
            $rentalDays,
            $unitPrice,
            $totalPrice,
            $customer['name'],
            $customer['email'],
            $customer['phone'] ?? '',
            $customerNote
        ]);

        $pdo->commit();

        flash(
            'success',
            'Reservasi berhasil dibuat. Kode reservasi kamu: ' . $bookingCode
        );

        redirect('equipment-detail', [
            'id' => (int) $equipmentId
        ]);

    } catch (InvalidArgumentException $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('error', 'Tanggal reservasi tidak valid.');

    } catch (RuntimeException $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('error', $exception->getMessage());

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($exception->__toString());

        flash(
            'error',
            'Terjadi kesalahan saat menyimpan reservasi. Silakan coba kembali.'
        );
    }

    if ($equipmentId > 0) {
        redirect('equipment-detail', ['id' => $equipmentId]);
    }

    redirect('equipment');
}
