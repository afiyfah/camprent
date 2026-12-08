<?php
declare(strict_types=1);

require_login();
require_role(['staff', 'admin']);

// =====================================================
// RINGKASAN DATA RESERVASI
// =====================================================
$stmt = $pdo->query(
    "SELECT
        COUNT(*) AS total_bookings,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_bookings,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_bookings,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings
    FROM bookings"
);

$bookingSummary = $stmt->fetch();

// =====================================================
// SIMULASI PENDAPATAN
// =====================================================
$stmt = $pdo->query(
    "SELECT COALESCE(SUM(total_price), 0) AS total_revenue
    FROM bookings
    WHERE payment_status = 'paid_demo'
    AND status IN ('confirmed', 'picked_up', 'completed')"
);

$revenue = $stmt->fetch();

// =====================================================
// RESERVASI TERBARU
// =====================================================
$stmt = $pdo->query(
    "SELECT
        b.id,
        b.booking_code,
        b.total_price,
        b.status,
        b.payment_status,
        b.created_at,
        u.name AS customer_name,
        e.name AS equipment_name
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN equipment e ON e.id = b.equipment_id
    ORDER BY b.created_at DESC
    LIMIT 10"
);

$recentBookings = $stmt->fetchAll();

// =====================================================
// LABEL STATUS
// =====================================================
$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'picked_up' => 'Sedang Disewa',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
    'rejected' => 'Ditolak',
];

$statusClasses = [
    'pending' => 'status-warning',
    'confirmed' => 'status-success',
    'picked_up' => 'status-neutral',
    'completed' => 'status-success',
    'cancelled' => 'status-danger',
    'rejected' => 'status-danger',
];

$currentRole = ucfirst(current_user()['role']);
?>

<section class="dashboard-shell staff-dashboard-page">
    <div class="container">

        <!-- HEADER DASHBOARD -->
        <div class="dashboard-heading staff-dashboard-heading">
            <div>
                <span class="eyebrow">CampRent Management</span>

                <h1>Dashboard <?= e($currentRole) ?>.</h1>

                <p>
                    Ringkasan aktivitas penyewaan perlengkapan
                    CampRent dan pemantauan reservasi terbaru.
                </p>
            </div>
        </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

        <!-- STATISTIK RESERVASI -->
        <div class="staff-dashboard-stats">

            <div class="stat-card staff-stat-total">
                <div class="staff-stat-top">
                    <span>Total Reservasi</span>
                    <div class="staff-stat-icon">📋</div>
                </div>

                <strong>
                    <?= number_format(
                        (int) ($bookingSummary['total_bookings'] ?? 0),
                        0,
                        ',',
                        '.'
                    ) ?>
                </strong>

                <small>Seluruh reservasi CampRent</small>
            </div>

            <div class="stat-card staff-stat-pending">
                <div class="staff-stat-top">
                    <span>Reservasi Menunggu</span>
                    <div class="staff-stat-icon">⏳</div>
                </div>

                <strong>
                    <?= number_format(
                        (int) ($bookingSummary['pending_bookings'] ?? 0),
                        0,
                        ',',
                        '.'
                    ) ?>
                </strong>

                <small>Menunggu konfirmasi staff</small>
            </div>

            <div class="stat-card staff-stat-confirmed">
                <div class="staff-stat-top">
                    <span>Reservasi Dikonfirmasi</span>
                    <div class="staff-stat-icon">✓</div>
                </div>

                <strong>
                    <?= number_format(
                        (int) ($bookingSummary['confirmed_bookings'] ?? 0),
                        0,
                        ',',
                        '.'
                    ) ?>
                </strong>

                <small>Reservasi telah disetujui</small>
            </div>

            <div class="stat-card staff-stat-completed">
                <div class="staff-stat-top">
                    <span>Reservasi Selesai</span>
                    <div class="staff-stat-icon">🏕️</div>
                </div>

                <strong>
                    <?= number_format(
                        (int) ($bookingSummary['completed_bookings'] ?? 0),
                        0,
                        ',',
                        '.'
                    ) ?>
                </strong>

                <small>Transaksi yang telah selesai</small>
            </div>

        </div>

        <!-- SIMULASI PENDAPATAN -->
        <div class="staff-revenue-card">
            <div class="staff-revenue-info">
                <span class="eyebrow">Revenue Overview</span>

                <h2>Simulasi Pendapatan</h2>

                <p>
                    Estimasi pendapatan dari reservasi
                    dengan pembayaran demo yang tercatat.
                </p>
            </div>

            <div class="staff-revenue-value">
                <span>Total Pendapatan Demo</span>

                <strong>
                    <?= e(money($revenue['total_revenue'] ?? 0)) ?>
                </strong>

                <small>Based on paid demo transactions</small>
            </div>
        </div>

        <!-- RESERVASI TERBARU -->
        <div class="panel-card staff-bookings-panel">

            <div class="panel-head staff-bookings-heading">
                <div>
                    <span class="eyebrow">Booking Overview</span>

                    <h2>Reservasi Terbaru</h2>

                    <p>
                        Daftar reservasi terbaru pelanggan
                        yang tercatat di CampRent.
                    </p>
                </div>

                <span class="staff-booking-count">
                    <?= count($recentBookings) ?> Reservasi
                </span>
            </div>

            <?php if (empty($recentBookings)): ?>

                <div class="empty-state">
                    <div class="empty-icon">📋</div>

                    <strong>Belum Ada Reservasi</strong>

                    <p>
                        Data reservasi pelanggan akan ditampilkan
                        di bagian ini.
                    </p>
                </div>

            <?php else: ?>

                <div class="data-table-wrap staff-bookings-table-wrap">
                    <table class="data-table staff-bookings-table">

                        <thead>
                            <tr>
                                <th>Kode Reservasi</th>
                                <th>Pelanggan</th>
                                <th>Perlengkapan</th>
                                <th>Total Harga</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($recentBookings as $booking): ?>

                                <?php
                                $bookingStatus = $booking['status'];

                                $statusLabel = $statusLabels[$bookingStatus]
                                    ?? $bookingStatus;

                                $statusClass = $statusClasses[$bookingStatus]
                                    ?? 'status-neutral';
                                ?>

                                <tr>
                                    <td>
                                        <strong class="staff-booking-code">
                                            <?= e($booking['booking_code']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= e($booking['customer_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($booking['equipment_name']) ?>
                                    </td>

                                    <td>
                                        <strong class="staff-booking-price">
                                            <?= e(money($booking['total_price'])) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <span class="status <?= e($statusClass) ?>">
                                            <?= e($statusLabel) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a
                                            class="staff-detail-link"
                                            href="<?= e(url('booking-detail', [
                                                'id' => $booking['id']
                                            ])) ?>"
                                        >
                                            Lihat Detail ↗
                                        </a>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

            <?php endif; ?>

        </div>

            </div>
        </div>
    </div>
</section>