
<?php

$id = max(0, (int) ($_GET['id'] ?? 0));

$item = null;

if ($id > 0) {

    $stmt = $pdo->prepare(
        "SELECT
            e.id,
            e.name,
            e.description,
            e.specifications,
            e.image_url,
            e.daily_rate,
            e.total_stock,
            e.unavailable_stock,
            c.name AS category_name
         FROM equipment e
         INNER JOIN categories c ON c.id = e.category_id
         WHERE e.id = ?
           AND e.is_active = 1
         LIMIT 1"
    );

    $stmt->execute([$id]);

    $item = $stmt->fetch();
}

?>

<?php if (!$item): ?>

    <?php http_response_code(404); ?>

    <section class="content-section">
        <div class="container">

            <div class="empty-state">

                <div class="empty-icon">⌕</div>

                <strong>
                    Perlengkapan tidak ditemukan.
                </strong>

                <p>
                    Perlengkapan mungkin sudah tidak tersedia
                    atau alamat halaman tidak valid.
                </p>

                <a
                    class="btn btn-primary"
                    href="<?= e(url('equipment')) ?>"
                >
                    Kembali ke katalog
                </a>

            </div>

        </div>
    </section>

<?php else: ?>

    <?php

    $availableStock = max(
        0,
        (int) $item['total_stock'] -
        (int) $item['unavailable_stock']
    );

    ?>

    <!-- HEADER DETAIL -->
    <section class="page-hero">

        <div class="container">

            <div class="breadcrumb">

                <a href="<?= e(url('home')) ?>">
                    Beranda
                </a>

                /

                <a href="<?= e(url('equipment')) ?>">
                    Perlengkapan
                </a>

                /

                Detail

            </div>

            <span class="eyebrow">
                Equipment details
            </span>

            <h1>
                Detail Perlengkapan
            </h1>

            <p>
                Kenali perlengkapan sebelum memulai
                petualanganmu bersama CampRent.
            </p>

        </div>

    </section>

    <!-- KONTEN DETAIL -->
    <section class="content-section">

        <div class="container">

            <div class="detail-grid">

                <!-- FOTO PERLENGKAPAN -->
                <div class="detail-photo">

                    <?php if (!empty($item['image_url'])): ?>

                        <img
                            src="<?= e($item['image_url']) ?>"
                            alt="<?= e($item['name']) ?>"
                        >

                    <?php else: ?>

                        <div class="image-fallback">
                            ⌁
                        </div>

                    <?php endif; ?>

                </div>

                <!-- INFORMASI PERLENGKAPAN -->
                <div class="detail-info">

                    <span class="category-label">
                        <?= e($item['category_name']) ?>
                    </span>

                    <h1>
                        <?= e($item['name']) ?>
                    </h1>

                    <p>
                        <?= nl2br(e($item['description'])) ?>
                    </p>

                    <!-- HARGA -->
                    <div class="detail-price">

                        <?= money($item['daily_rate']) ?>

                        <small>/ hari</small>

                    </div>

                    <!-- SPESIFIKASI -->
                    <div class="spec-list">

                        <div class="spec-row">

                            <strong>Kategori</strong>

                            <span>
                                <?= e($item['category_name']) ?>
                            </span>

                        </div>

                        <div class="spec-row">

                            <strong>Spesifikasi</strong>

                            <span>
                                <?= !empty($item['specifications'])
                                    ? nl2br(e($item['specifications']))
                                    : 'Belum tersedia'
                                ?>
                            </span>

                        </div>

                        <div class="spec-row">

                            <strong>Total Stok</strong>

                            <span>
                                <?= (int) $item['total_stock'] ?> unit
                            </span>

                        </div>

                        <div class="spec-row">

                            <strong>Stok Tersedia</strong>

                            <span>
                                <?= $availableStock ?> unit
                            </span>

                        </div>

                        <div class="spec-row">

                            <strong>Harga Sewa</strong>

                            <span>
                                <?= money($item['daily_rate']) ?> / hari
                            </span>

                        </div>

                    </div>

                    <!-- STATUS STOK -->
                    <?php if ($availableStock > 0): ?>

                        <span class="status status-success">
                            Tersedia untuk disewa
                        </span>

                    <?php else: ?>

                        <span class="status status-danger">
                            Stok tidak tersedia
                        </span>

                    <?php endif; ?>

                    <div style="margin-top: 25px;">

                        <a
                            class="btn btn-outline"
                            href="<?= e(url('equipment')) ?>"
                        >
                            ← Kembali ke Perlengkapan
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </section>

<?php endif; ?>
