<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/domain.php';

$tests = [
    'Pending ke Confirmed' => can_transition_booking('pending', 'confirmed'),
    'Pending ke Rejected' => can_transition_booking('pending', 'rejected'),
    'Confirmed ke Picked Up' => can_transition_booking('confirmed', 'picked_up'),
    'Picked Up ke Completed' => can_transition_booking('picked_up', 'completed'),
    'Completed tidak bisa kembali ke Pending' => !can_transition_booking('completed', 'pending'),
    'Tanggal rental 1-3 dihitung 3 hari' => rental_days('2026-12-01', '2026-12-03') === 3,
    'Tanggal bertumpuk terdeteksi' => dates_overlap('2026-12-01', '2026-12-05', '2026-12-03', '2026-12-07'),
    'Stok tersedia dihitung benar' => available_stock(10, [2, 3]) === 5,
];

$failed = 0;

foreach ($tests as $name => $result) {
    if ($result) {
        echo "[BERHASIL] $name" . PHP_EOL;
    } else {
        echo "[GAGAL] $name" . PHP_EOL;
        $failed++;
    }
}

echo PHP_EOL . "Total: " . count($tests) . " pengujian" . PHP_EOL;
echo "Gagal: " . $failed . PHP_EOL;
