<?php
declare(strict_types=1);

/**
 * CampRent - Action Dispatcher
 * Menangani aksi artikel dan reservasi.
 */

require_post();

$action = post_string('action', 60);

// =====================================================
// RESERVASI
// =====================================================
if ($action === 'create_booking') {

    require_once __DIR__ . '/booking.php';

    handle_booking_action($pdo, $action);
}

// =====================================================
// ARTIKEL
// =====================================================
require_once __DIR__ . '/actions/content.php';

try {

    if (!in_array($action, ['save_article', 'delete_article'], true)) {
        throw new RuntimeException(
            'Aksi pengelolaan artikel tidak dikenal.'
        );
    }

    handle_content_action($pdo, $action);

} catch (PDOException $exception) {

    error_log($exception->__toString());

    flash(
        'error',
        'Terjadi kesalahan database. Periksa tabel artikel dan coba kembali.'
    );

    redirect('manage-articles');

} catch (RuntimeException $exception) {

    flash('error', $exception->getMessage());

    redirect('manage-articles');

} catch (Throwable $exception) {

    error_log($exception->__toString());

    flash(
        'error',
        'Terjadi kesalahan sistem saat mengelola artikel.'
    );

    redirect('manage-articles');
}
