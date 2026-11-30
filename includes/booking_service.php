<?php
declare(strict_types=1);

/**
 * Memeriksa stok berdasarkan tanggal reservasi.
 * Panggil setelah transaksi database dimulai.
 */
function lock_and_validate_booking_stock(
    PDO $pdo,
    int $equipmentId,
    string $startDate,
    string $endDate,
    int $quantity
): array {

    $stmt = $pdo->prepare(
        "SELECT id, name, daily_rate, total_stock, unavailable_stock
         FROM equipment
         WHERE id = ? AND is_active = 1
         LIMIT 1
         FOR UPDATE"
    );

    $stmt->execute([$equipmentId]);
    $equipment = $stmt->fetch();

    if (!$equipment) {
        throw new RuntimeException(
            'Perlengkapan tidak ditemukan atau sudah tidak aktif.'
        );
    }

    $capacity = max(
        0,
        (int) $equipment['total_stock'] -
        (int) $equipment['unavailable_stock']
    );

    if ($capacity < 1) {
        throw new RuntimeException(
            'Stok perlengkapan sedang tidak tersedia.'
        );
    }

    $stmt = $pdo->prepare(
        "SELECT start_date, end_date, quantity
         FROM bookings
         WHERE equipment_id = ?
           AND status IN ('pending', 'confirmed', 'picked_up')
           AND start_date <= ?
           AND end_date >= ?"
    );

    $stmt->execute([
        $equipmentId,
        $endDate,
        $startDate
    ]);

    $reservations = [];

    foreach ($stmt->fetchAll() as $row) {
        $reservations[] = [
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'quantity' => (int) $row['quantity']
        ];
    }

    $reservations[] = [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'quantity' => $quantity
    ];

    $peakUsage = max_concurrent_reservations($reservations);

    if ($peakUsage > $capacity) {
        throw new RuntimeException(
            'Stok tidak mencukupi untuk tanggal dan jumlah yang dipilih.'
        );
    }

    return $equipment;
}

/**
 * Mengubah status booking.
 * Contoh:
 * pending -> confirmed
 * pending -> rejected
 * confirmed -> picked_up
 */
function transition_booking_status(
    PDO $pdo,
    int $bookingId,
    string $newStatus
): void {

    if ($bookingId < 1) {
        throw new InvalidArgumentException('ID booking tidak valid.');
    }

    // Status completed harus melalui pencatatan pengembalian.
    if ($newStatus === 'completed') {
        throw new RuntimeException(
            'Penyelesaian booking harus melalui proses pengembalian.'
        );
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "SELECT id, status
             FROM bookings
             WHERE id = ?
             LIMIT 1
             FOR UPDATE"
        );

        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            throw new RuntimeException('Booking tidak ditemukan.');
        }

        $currentStatus = (string) $booking['status'];

        if (!can_transition_booking($currentStatus, $newStatus)) {
            throw new RuntimeException(
                'Perubahan status booking tidak diperbolehkan.'
            );
        }

        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );

        $stmt->execute([
            $newStatus,
            $bookingId
        ]);

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

/**
 * Mencatat pengembalian perlengkapan.
 * Status booking berubah dari picked_up menjadi completed.
 */
function record_booking_return(
    PDO $pdo,
    int $bookingId,
    string $conditionStatus,
    ?string $notes = null,
    float $replacementCost = 0,
    ?int $staffId = null
): void {

    if ($bookingId < 1) {
        throw new InvalidArgumentException('ID booking tidak valid.');
    }

    $allowedConditions = [
        'normal',
        'damaged',
        'lost'
    ];

    if (!in_array($conditionStatus, $allowedConditions, true)) {
        throw new InvalidArgumentException(
            'Kondisi barang tidak valid.'
        );
    }

    if (!is_finite($replacementCost) || $replacementCost < 0) {
        throw new InvalidArgumentException(
            'Biaya penggantian tidak valid.'
        );
    }

    if ($staffId !== null && $staffId < 1) {
        throw new InvalidArgumentException('ID staff tidak valid.');
    }

    $notes = $notes !== null ? trim($notes) : null;

    if ($conditionStatus !== 'normal' && $replacementCost > 0 && empty($notes)) {
        throw new InvalidArgumentException(
            'Catatan kondisi barang harus diisi.'
        );
    }

    $pdo->beginTransaction();

    try {
        // Kunci booking selama proses pengembalian.
        $stmt = $pdo->prepare(
            "SELECT id, status
             FROM bookings
             WHERE id = ?
             LIMIT 1
             FOR UPDATE"
        );

        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            throw new RuntimeException('Booking tidak ditemukan.');
        }

        if ($booking['status'] !== 'picked_up') {
            throw new RuntimeException(
                'Barang hanya dapat dikembalikan jika booking berstatus picked_up.'
            );
        }

        // Cegah pencatatan pengembalian ganda.
        $stmt = $pdo->prepare(
            "SELECT id
             FROM booking_returns
             WHERE booking_id = ?
             LIMIT 1"
        );

        $stmt->execute([$bookingId]);

        if ($stmt->fetch()) {
            throw new RuntimeException(
                'Pengembalian untuk booking ini sudah tercatat.'
            );
        }

        // Simpan data pengembalian.
        $stmt = $pdo->prepare(
            "INSERT INTO booking_returns (
                booking_id,
                condition_status,
                notes,
                replacement_cost,
                staff_id
            ) VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $bookingId,
            $conditionStatus,
            $notes,
            $replacementCost,
            $staffId
        ]);

        // Selesaikan booking.
        if (!can_transition_booking('picked_up', 'completed')) {
            throw new RuntimeException(
                'Perubahan status menjadi completed tidak diperbolehkan.'
            );
        }

        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET status = 'completed',
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );

        $stmt->execute([$bookingId]);

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}
