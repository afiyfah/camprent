<?php
declare(strict_types=1);

/**
 * CampRent - Action Dispatcher
 * Menangani aksi reservasi, perlengkapan, kategori, dan artikel.
 */

require_post();

$action = post_string('action', 60);
// TRACK BOOKING DAN REQUEST CANCELLATION
if (in_array(
    $action,
    ['track_booking', 'request_cancellation'],
    true
)) {
    require __DIR__ . '/actions/rental_customer.php';
    exit;
}

// =====================================================
// RESERVASI
// =====================================================
if ($action === 'create_booking') {
    require_once __DIR__ . '/booking.php';

    handle_booking_action($pdo, $action);
    exit;
}

// =====================================================
// PERLENGKAPAN DAN KATEGORI
// =====================================================
if (in_array($action, [
    'save_equipment',
    'deactivate_equipment',
    'save_category'
], true)) {
    require __DIR__ . '/equipment_actions.php';
    exit;
}

// =====================================================
// ARTIKEL
// =====================================================
require_once __DIR__ . '/actions/content.php';

try {
    if (!in_array($action, [
        'save_article',
        'delete_article'
    ], true)) {
        throw new RuntimeException(
            'Aksi yang diminta tidak dikenal.'
        );
    }

    handle_content_action($pdo, $action);

} catch (PDOException $exception) {
    error_log($exception->__toString());

    flash(
        'error',
        'Terjadi kesalahan database. Periksa data dan coba kembali.'
    );

    redirect('manage-articles');

} catch (RuntimeException $exception) {
    flash('error', $exception->getMessage());

    redirect('manage-articles');

} catch (Throwable $exception) {
    error_log($exception->__toString());

    flash(
        'error',
        'Terjadi kesalahan sistem saat memproses aksi.'
    );

    redirect('manage-articles');
}