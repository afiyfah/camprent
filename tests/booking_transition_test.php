<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/domain.php';

$from = 'pending';
$to = 'confirmed';

if (can_transition_booking($from, $to)) {
    echo "BERHASIL: Booking boleh berubah dari pending menjadi confirmed.";
} else {
    echo "GAGAL: Perubahan status tidak diizinkan.";
}
