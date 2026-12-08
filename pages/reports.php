<?php
declare(strict_types=1);

require_role(['staff', 'admin']);

// =====================================================
// STATISTIK RESERVASI
// =====================================================
$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total_bookings,
        SUM(status = 'pending') AS pending_bookings,
        SUM(status = 'confirmed') AS confirmed_bookings,
        SUM(status = 'picked_up') AS picked_up_bookings,
        SUM(status = 'completed') AS completed_bookings,
        SUM(status = 'cancelled') AS cancelled_bookings,
        SUM(status = 'rejected') AS rejected_bookings,
        SUM(
            CASE
                WHEN status = 'completed' THEN total_price
                ELSE 0
            END
        ) AS total_revenue
    FROM bookings
");

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// =====================================================
// FILTER STATUS
// =====================================================
$allowedStatuses = [
    'pending',
    'confirmed',
    'picked_up',
    'completed',
    'cancelled',
    'rejected'
];

$filterStatus = $_GET['status'] ?? '';

if (!in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = '';
}

// =====================================================
// DATA LAPORAN RESERVASI
// =====================================================
$sql = "
    SELECT
        b.id,
        b.booking_code,
        b.contact_name,
        b.contact_email,
        e.name AS equipment_name,
        b.quantity,
        b.start_date,
        b.end_date,
        b.rental_days,
        b.total_price,
        b.status,
        b.payment_status,
        b.created_at
    FROM bookings b
    JOIN equipment e ON b.equipment_id = e.id
";

$params = [];

if ($filterStatus !== '') {
    $sql .= " WHERE b.status = ?";
    $params[] = $filterStatus;
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// SUMMARY
// =====================================================
$totalBookings = (int) ($stats['total_bookings'] ?? 0);
$pendingBookings = (int) ($stats['pending_bookings'] ?? 0);
$confirmedBookings = (int) ($stats['confirmed_bookings'] ?? 0);
$pickedUpBookings = (int) ($stats['picked_up_bookings'] ?? 0);
$completedBookings = (int) ($stats['completed_bookings'] ?? 0);
$cancelledBookings = (int) ($stats['cancelled_bookings'] ?? 0);
$rejectedBookings = (int) ($stats['rejected_bookings'] ?? 0);
$totalRevenue = (float) ($stats['total_revenue'] ?? 0);
?>

<section class="dashboard-shell staff-panel">
    <div class="container">

    <!-- PAGE HEADER -->
    <div class="equipment-page-header">
        <div>
            <span class="equipment-eyebrow">RESERVATION REPORT</span>

            <h1>Laporan Reservasi</h1>

            <p>
                Pantau aktivitas reservasi, status penyewaan,
                dan pendapatan CampRent secara menyeluruh.
            </p>
        </div>

        <div class="equipment-header-icon">
            <span>📊</span>
        </div>
    </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main reports-page">

    <!-- STATISTICS -->
    <div class="equipment-summary-grid reports-summary-grid">

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-total">
                <span>📋</span>
            </div>

            <div>
                <p>Total Reservasi</p>
                <h3><?= $totalBookings ?></h3>
                <span class="equipment-summary-note">
                    Seluruh transaksi reservasi
                </span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-stock">
                <span>⏳</span>
            </div>

            <div>
                <p>Menunggu</p>
                <h3><?= $pendingBookings ?></h3>
                <span class="equipment-summary-note">
                    Menunggu konfirmasi
                </span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-active">
                <span>✓</span>
            </div>

            <div>
                <p>Dikonfirmasi</p>
                <h3><?= $confirmedBookings ?></h3>
                <span class="equipment-summary-note">
                    Reservasi telah disetujui
                </span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-available">
                <span>🏕️</span>
            </div>

            <div>
                <p>Sedang Disewa</p>
                <h3><?= $pickedUpBookings ?></h3>
                <span class="equipment-summary-note">
                    Perlengkapan sedang digunakan
                </span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-active">
                <span>☑</span>
            </div>

            <div>
                <p>Selesai</p>
                <h3><?= $completedBookings ?></h3>
                <span class="equipment-summary-note">
                    Penyewaan telah selesai
                </span>
            </div>
        </div>

        <div class="equipment-summary-card reports-revenue-card">
            <div class="equipment-summary-icon equipment-icon-available">
                <span>💰</span>
            </div>

            <div>
                <p>Total Pendapatan</p>
                <h3 class="reports-revenue-value">
                    <?= e(money($totalRevenue)) ?>
                </h3>
                <span class="equipment-summary-note">
                    Dari reservasi selesai
                </span>
            </div>
        </div>

    </div>

    <!-- ADDITIONAL STATUS SUMMARY -->
    <section class="equipment-list-card reports-status-overview">

        <div class="equipment-section-heading">
            <div class="equipment-section-title">

                <div class="equipment-heading-icon">
                    ▤
                </div>

                <div>
                    <h2>Ringkasan Status Reservasi</h2>

                    <p>
                        Distribusi reservasi berdasarkan status transaksi.
                    </p>
                </div>

            </div>
        </div>

        <div class="reports-status-grid">

            <div class="reports-status-item">
                <span class="reports-status-dot reports-dot-pending"></span>
                <div>
                    <span>Menunggu</span>
                    <strong><?= $pendingBookings ?></strong>
                </div>
            </div>

            <div class="reports-status-item">
                <span class="reports-status-dot reports-dot-confirmed"></span>
                <div>
                    <span>Dikonfirmasi</span>
                    <strong><?= $confirmedBookings ?></strong>
                </div>
            </div>

            <div class="reports-status-item">
                <span class="reports-status-dot reports-dot-picked-up"></span>
                <div>
                    <span>Sedang Disewa</span>
                    <strong><?= $pickedUpBookings ?></strong>
                </div>
            </div>

            <div class="reports-status-item">
                <span class="reports-status-dot reports-dot-completed"></span>
                <div>
                    <span>Selesai</span>
                    <strong><?= $completedBookings ?></strong>
                </div>
            </div>

            <div class="reports-status-item">
                <span class="reports-status-dot reports-dot-cancelled"></span>
                <div>
                    <span>Dibatalkan</span>
                    <strong><?= $cancelledBookings ?></strong>
                </div>
            </div>

            <div class="reports-status-item">
                <span class="reports-status-dot reports-dot-rejected"></span>
                <div>
                    <span>Ditolak</span>
                    <strong><?= $rejectedBookings ?></strong>
                </div>
            </div>

        </div>

    </section>

    <!-- RESERVATION TABLE -->
    <section class="equipment-list-card reports-list-card">

        <div class="equipment-section-heading equipment-list-heading">

            <div class="equipment-section-title">

                <div class="equipment-heading-icon">
                    ▤
                </div>

                <div>
                    <h2>Daftar Reservasi</h2>

                    <p>
                        Detail transaksi penyewaan perlengkapan CampRent.
                    </p>
                </div>

            </div>

            <span class="equipment-total-label">
                <?= count($reports) ?> data
            </span>

        </div>

        <!-- FILTER -->
        <div class="reports-filter-wrapper">

            <form
                method="get"
                action="<?= e(url('home')) ?>"
                class="reports-filter-form"
            >

                <input
                    type="hidden"
                    name="page"
                    value="reports"
                >

                <div class="reports-filter-field">

                    <label for="status">
                        Filter Status Reservasi
                    </label>

                    <select name="status" id="status">

                        <option value="">
                            Semua Status
                        </option>

                        <?php foreach ($allowedStatuses as $status): ?>
                            <option
                                value="<?= e($status) ?>"
                                <?= $filterStatus === $status
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= e(status_text($status)) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="reports-filter-actions">

                    <button
                        type="submit"
                        class="equipment-btn equipment-btn-primary"
                    >
                        <span>⌕</span>
                        Filter Data
                    </button>

                    <a
                        href="<?= e(url('reports')) ?>"
                        class="equipment-btn equipment-btn-secondary"
                    >
                        Reset
                    </a>

                </div>

            </form>

        </div>

        <!-- TABLE -->
        <div class="table-responsive equipment-table-wrapper">

            <table class="equipment-management-table reports-table">

                <thead>
                    <tr>
                        <th>KODE RESERVASI</th>
                        <th>PELANGGAN</th>
                        <th>PERLENGKAPAN</th>
                        <th>JUMLAH</th>
                        <th>TANGGAL SEWA</th>
                        <th>DURASI</th>
                        <th>TOTAL HARGA</th>
                        <th>STATUS</th>
                        <th>PEMBAYARAN</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($reports)): ?>
                        <tr>
                            <td colspan="9">

                                <div class="equipment-empty-state">
                                    <div class="equipment-empty-icon">
                                        📋
                                    </div>

                                    <h3>Tidak Ada Data Reservasi</h3>

                                    <p>
                                        Belum ada reservasi yang sesuai
                                        dengan filter yang dipilih.
                                    </p>
                                </div>

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($reports as $report): ?>

                            <tr>

                                <!-- BOOKING CODE -->
                                <td>
                                    <strong class="reports-booking-code">
                                        <?= e($report['booking_code']) ?>
                                    </strong>

                                    <span class="reports-booking-date">
                                        <?= e(date_id($report['created_at'])) ?>
                                    </span>
                                </td>

                                <!-- CUSTOMER -->
                                <td>
                                    <div class="reports-customer-cell">

                                        <strong>
                                            <?= e($report['contact_name']) ?>
                                        </strong>

                                        <span>
                                            <?= e($report['contact_email']) ?>
                                        </span>

                                    </div>
                                </td>

                                <!-- EQUIPMENT -->
                                <td>
                                    <strong class="reports-equipment-name">
                                        <?= e($report['equipment_name']) ?>
                                    </strong>
                                </td>

                                <!-- QUANTITY -->
                                <td>
                                    <span class="equipment-stock-number">
                                        <?= (int) $report['quantity'] ?> unit
                                    </span>
                                </td>

                                <!-- RENTAL DATES -->
                                <td>
                                    <div class="reports-date-cell">

                                        <span>
                                            <?= e(date_id($report['start_date'])) ?>
                                        </span>

                                        <span class="reports-date-separator">
                                            sampai
                                        </span>

                                        <span>
                                            <?= e(date_id($report['end_date'])) ?>
                                        </span>

                                    </div>
                                </td>

                                <!-- DURATION -->
                                <td>
                                    <span class="equipment-category-badge">
                                        <?= (int) $report['rental_days'] ?> hari
                                    </span>
                                </td>

                                <!-- PRICE -->
                                <td>
                                    <strong class="equipment-price">
                                        <?= e(money((float) $report['total_price'])) ?>
                                    </strong>
                                </td>

                                <!-- BOOKING STATUS -->
                                <td>
                                    <span class="<?= e(status_class($report['status'])) ?>">
                                        <?= e(status_text($report['status'])) ?>
                                    </span>
                                </td>

                                <!-- PAYMENT STATUS -->
                                <td>
                                    <span class="<?= e(status_class($report['payment_status'])) ?>">
                                        <?= e(status_text($report['payment_status'])) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

            </div>
        </div>

    </div>
</section>
