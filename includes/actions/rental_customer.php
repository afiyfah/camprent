<?php
declare(strict_types=1);

// =====================================================
// TRACK BOOKING - LACAK RESERVASI
// =====================================================

if ($action === 'track_booking') {

    unset($_SESSION['camprent_tracking_result']);

    $code = is_string($_POST['booking_code'] ?? null)
        ? trim($_POST['booking_code'])
        : '';

    $contact = is_string($_POST['contact'] ?? null)
        ? trim($_POST['contact'])
        : '';

    // Membatasi percobaan pencarian per sesi
    $now = time();

    $attempts = array_values(array_filter(
        $_SESSION['camprent_track_attempts'] ?? [],
        static fn($t) => $t > $now - 60
    ));

    if (count($attempts) >= 8) {
        flash(
            'error',
            'Terlalu banyak percobaan. Coba kembali dalam satu menit.'
        );

        redirect('track');
    }

    $attempts[] = $now;

    $_SESSION['camprent_track_attempts'] = $attempts;

    // Validasi input pengguna
    if (
        $code === ''
        || $contact === ''
        || text_length($code) > 24
        || text_length($contact) > 160
    ) {
        flash(
            'error',
            'Masukkan kode booking dan kontak yang valid.'
        );

        redirect('track');
    }

    try {

        // Mencari reservasi berdasarkan kode dan kontak
        $stmt = $pdo->prepare(
            "SELECT
                b.booking_code,
                b.quantity,
                b.start_date,
                b.end_date,
                b.status,
                e.name AS equipment_name
             FROM bookings b
             JOIN equipment e ON e.id = b.equipment_id
             WHERE b.booking_code = ?
             AND (
                b.contact_email = ?
                OR b.contact_phone = ?
             )
             LIMIT 1"
        );

        $stmt->execute([
            $code,
            $contact,
            $contact
        ]);

        $result = $stmt->fetch();

        if ($result) {

            $_SESSION['camprent_tracking_result'] = $result;

        } else {

            flash(
                'error',
                'Reservasi tidak ditemukan. Periksa kembali kode dan kontak.'
            );
        }

    } catch (PDOException $exception) {

        error_log($exception->getMessage());

        flash(
            'error',
            'Pencarian belum berhasil. Silakan coba lagi.'
        );
    }

    redirect('track');
}


// =====================================================
// REQUEST CANCELLATION - AJUKAN PEMBATALAN
// =====================================================

if ($action === 'request_cancellation') {

    // Memastikan pengguna sudah login sebagai user
    $customer = require_role(['user']);

    $id = filter_var(
        $_POST['booking_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $reason = is_string($_POST['reason'] ?? null)
        ? trim($_POST['reason'])
        : '';

    // Validasi ID reservasi
    if (!$id || $id < 1) {

        flash('error', 'Reservasi tidak valid.');

        redirect('my-bookings');
    }

    // Validasi alasan pembatalan
    if ($reason === '' || text_length($reason) > 1000) {

        flash(
            'error',
            'Isi alasan pembatalan, maksimal 1000 karakter.'
        );

        redirect('request-cancel', ['id' => $id]);
    }

    try {

        $pdo->beginTransaction();

        // Memastikan reservasi milik pengguna yang login
        $stmt = $pdo->prepare(
            "SELECT id, status
             FROM bookings
             WHERE id = ?
             AND user_id = ?
             FOR UPDATE"
        );

        $stmt->execute([
            $id,
            $customer['id']
        ]);

        $booking = $stmt->fetch();

        if (!$booking) {

            throw new RuntimeException(
                'Reservasi tidak ditemukan atau tidak dapat diakses.'
            );
        }

        // Memeriksa pengajuan pembatalan sebelumnya
        $stmt = $pdo->prepare(
            "SELECT status
             FROM cancellation_requests
             WHERE booking_id = ?
             ORDER BY id DESC
             LIMIT 1"
        );

        $stmt->execute([$id]);

        $latest = $stmt->fetchColumn();

        // Memeriksa apakah reservasi boleh dibatalkan
        if (!can_request_cancellation(
            $booking['status'],
            $latest === false ? null : $latest
        )) {

            throw new RuntimeException(
                'Reservasi ini tidak dapat diajukan pembatalan saat ini.'
            );
        }

        // Menyimpan pengajuan pembatalan ke database
        $stmt = $pdo->prepare(
            "INSERT INTO cancellation_requests
                (booking_id, user_id, reason, status)
             VALUES (?, ?, ?, 'pending')"
        );

        $stmt->execute([
            $id,
            $customer['id'],
            $reason
        ]);

        $requestId = (int) $pdo->lastInsertId();

        // Mencatat aktivitas pengguna
        log_action(
            $pdo,
            'request_cancellation',
            'cancellation_request',
            $requestId,
            'Pengajuan pembatalan reservasi.'
        );

        // Menyimpan transaksi
        $pdo->commit();

        flash(
            'success',
            'Pengajuan pembatalan berhasil dikirim. Menunggu pemeriksaan staff.'
        );

        redirect('booking-detail', ['id' => $id]);

    } catch (PDOException $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($exception->getMessage());

        flash(
            'error',
            'Pengajuan belum berhasil. Silakan coba kembali.'
        );

    } catch (RuntimeException $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('error', $exception->getMessage());

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($exception->getMessage());

        flash(
            'error',
            'Pengajuan belum berhasil. Silakan coba kembali.'
        );
    }

    redirect('booking-detail', ['id' => $id]);
}