<?php
declare(strict_types=1);

/**
 * CampRent - Equipment & Category Actions
 * Upload gambar perlengkapan dari file lokal.
 */

require_post();
require_role(['staff', 'admin']);

$action = post_string('action', 60);

$newUploadedImagePath = null;

/**
 * Hapus file gambar yang baru diupload apabila proses database gagal.
 */
$cleanupNewImage = static function () use (&$newUploadedImagePath): void {
    if ($newUploadedImagePath !== null && is_file($newUploadedImagePath)) {
        @unlink($newUploadedImagePath);
    }
};

/**
 * Hapus gambar lama hanya dari folder upload perlengkapan.
 */
$deleteEquipmentImage = static function (?string $imagePath): void {
    if (!$imagePath) {
        return;
    }

    $prefix = 'uploads/equipment/';

    if (!str_starts_with($imagePath, $prefix)) {
        return;
    }

    $filename = basename($imagePath);

    if ($filename === '') {
        return;
    }

    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . 'uploads' . DIRECTORY_SEPARATOR
        . 'equipment' . DIRECTORY_SEPARATOR
        . $filename;

    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
};

try {

    // =====================================================
    // SIMPAN PERLENGKAPAN
    // =====================================================
    if ($action === 'save_equipment') {

        $id = (int) ($_POST['id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim(post_string('name', 160));
        $description = trim(post_string('description', 5000));
        $specifications = trim(post_string('specifications', 5000));
        $dailyRate = (float) ($_POST['daily_rate'] ?? 0);
        $totalStock = (int) ($_POST['total_stock'] ?? 0);
        $unavailableStock = (int) ($_POST['unavailable_stock'] ?? 0);

        if ($name === '' || $description === '') {
            throw new RuntimeException('Nama dan deskripsi wajib diisi.');
        }

        if ($categoryId <= 0) {
            throw new RuntimeException('Kategori wajib dipilih.');
        }

        if ($dailyRate < 0 || $totalStock < 0) {
            throw new RuntimeException('Harga dan stok tidak boleh negatif.');
        }

        if ($unavailableStock < 0 || $unavailableStock > $totalStock) {
            throw new RuntimeException('Stok tidak tersedia tidak valid.');
        }

        // Pastikan kategori ada
        $categoryCheck = $pdo->prepare(
            'SELECT id FROM categories WHERE id = ? LIMIT 1'
        );
        $categoryCheck->execute([$categoryId]);

        if (!$categoryCheck->fetch()) {
            throw new RuntimeException('Kategori tidak ditemukan.');
        }

        // Ambil gambar lama untuk proses edit
        $oldImageUrl = null;

        if ($id > 0) {
            $existingStmt = $pdo->prepare(
                'SELECT id, image_url FROM equipment WHERE id = ? LIMIT 1'
            );
            $existingStmt->execute([$id]);
            $existingEquipment = $existingStmt->fetch(PDO::FETCH_ASSOC);

            if (!$existingEquipment) {
                throw new RuntimeException('Perlengkapan tidak ditemukan.');
            }

            $oldImageUrl = $existingEquipment['image_url'] ?? null;
        }

        // Gambar lama tetap digunakan apabila tidak ada file baru
        $imageUrl = $oldImageUrl;

        // =================================================
        // UPLOAD GAMBAR BARU
        // =================================================
        if (
            isset($_FILES['image_file'])
            && is_array($_FILES['image_file'])
            && (int) ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE)
                !== UPLOAD_ERR_NO_FILE
        ) {
            $file = $_FILES['image_file'];

            $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_OK);

            if ($uploadError !== UPLOAD_ERR_OK) {
                if ($uploadError === UPLOAD_ERR_INI_SIZE
                    || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                    throw new RuntimeException(
                        'Ukuran gambar terlalu besar. Maksimal 5 MB.'
                    );
                }

                throw new RuntimeException(
                    'Upload gambar gagal. Silakan coba kembali.'
                );
            }

            $fileSize = (int) ($file['size'] ?? 0);

            if ($fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
                throw new RuntimeException(
                    'Ukuran gambar harus lebih dari 0 dan maksimal 5 MB.'
                );
            }

            $temporaryFile = (string) ($file['tmp_name'] ?? '');

            if ($temporaryFile === '' || !is_uploaded_file($temporaryFile)) {
                throw new RuntimeException('File upload tidak valid.');
            }

            // Validasi MIME dari isi file, bukan nama file
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($temporaryFile);

            $allowedMimeTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];

            if (!isset($allowedMimeTypes[$mimeType])) {
                throw new RuntimeException(
                    'Format gambar harus JPG, PNG, WEBP, atau GIF.'
                );
            }

            // Pastikan file benar-benar dapat dibaca sebagai gambar
            if (@getimagesize($temporaryFile) === false) {
                throw new RuntimeException('File yang dipilih bukan gambar valid.');
            }

            $uploadDirectory = dirname(__DIR__)
                . DIRECTORY_SEPARATOR
                . 'uploads'
                . DIRECTORY_SEPARATOR
                . 'equipment';

            if (
                !is_dir($uploadDirectory)
                && !mkdir($uploadDirectory, 0755, true)
                && !is_dir($uploadDirectory)
            ) {
                throw new RuntimeException(
                    'Folder upload gambar tidak dapat dibuat.'
                );
            }

            if (!is_writable($uploadDirectory)) {
                throw new RuntimeException(
                    'Folder upload gambar tidak memiliki izin tulis.'
                );
            }

            // Nama acak agar tidak bentrok dan tidak menggunakan nama file user
            $newFilename = bin2hex(random_bytes(16))
                . '.'
                . $allowedMimeTypes[$mimeType];

            $destination = $uploadDirectory
                . DIRECTORY_SEPARATOR
                . $newFilename;

            if (!move_uploaded_file($temporaryFile, $destination)) {
                throw new RuntimeException(
                    'Gambar gagal disimpan ke folder upload.'
                );
            }

            $newUploadedImagePath = $destination;

            $imageUrl = 'uploads/equipment/' . $newFilename;
        }

        // =================================================
        // UPDATE PERLENGKAPAN
        // =================================================
        if ($id > 0) {

            $stmt = $pdo->prepare(
                'UPDATE equipment
                 SET category_id = ?, name = ?, description = ?,
                     specifications = ?, image_url = ?, daily_rate = ?,
                     total_stock = ?, unavailable_stock = ?
                 WHERE id = ?'
            );

            $stmt->execute([
                $categoryId,
                $name,
                $description,
                $specifications,
                $imageUrl,
                $dailyRate,
                $totalStock,
                $unavailableStock,
                $id
            ]);

            log_action(
                $pdo,
                'update_equipment',
                'equipment',
                $id,
                'Mengubah perlengkapan: ' . $name
            );

            // Jika upload baru sukses tersimpan di database,
            // gambar lama boleh dihapus dari folder lokal.
            if ($newUploadedImagePath !== null) {
                $deleteEquipmentImage($oldImageUrl);
            }

            $newUploadedImagePath = null;

            flash('success', 'Perlengkapan berhasil diperbarui.');

        } else {

            // Buat slug unik
            $slugBase = strtolower($name);
            $slugBase = preg_replace('/[^a-z0-9]+/', '-', $slugBase);
            $slugBase = trim((string) $slugBase, '-');

            if ($slugBase === '') {
                $slugBase = 'equipment';
            }

            $slug = $slugBase;
            $counter = 2;

            $slugCheck = $pdo->prepare(
                'SELECT id FROM equipment WHERE slug = ? LIMIT 1'
            );

            while (true) {
                $slugCheck->execute([$slug]);

                if (!$slugCheck->fetch()) {
                    break;
                }

                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO equipment
                 (category_id, name, slug, description, specifications,
                  image_url, daily_rate, total_stock, unavailable_stock,
                  is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );

            $stmt->execute([
                $categoryId,
                $name,
                $slug,
                $description,
                $specifications,
                $imageUrl,
                $dailyRate,
                $totalStock,
                $unavailableStock
            ]);

            $newId = (int) $pdo->lastInsertId();

            log_action(
                $pdo,
                'create_equipment',
                'equipment',
                $newId,
                'Menambahkan perlengkapan: ' . $name
            );

            $newUploadedImagePath = null;

            flash('success', 'Perlengkapan berhasil ditambahkan.');
        }

        redirect('manage-equipment');
    }

    // =====================================================
    // NONAKTIFKAN PERLENGKAPAN
    // =====================================================
    if ($action === 'deactivate_equipment') {

        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            throw new RuntimeException('ID perlengkapan tidak valid.');
        }

        $stmt = $pdo->prepare(
            'UPDATE equipment SET is_active = 0 WHERE id = ?'
        );
        $stmt->execute([$id]);

        log_action(
            $pdo,
            'deactivate_equipment',
            'equipment',
            $id,
            'Menonaktifkan perlengkapan ID ' . $id
        );

        flash('success', 'Perlengkapan berhasil dinonaktifkan.');

        redirect('manage-equipment');
    }

    // =====================================================
    // SIMPAN KATEGORI
    // =====================================================
    if ($action === 'save_category') {

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim(post_string('name', 100));
        $description = trim(post_string('description', 255));

        if ($name === '') {
            throw new RuntimeException('Nama kategori wajib diisi.');
        }

        if ($id > 0) {

            $stmt = $pdo->prepare(
                'UPDATE categories
                 SET name = ?, description = ?
                 WHERE id = ?'
            );

            $stmt->execute([
                $name,
                $description !== '' ? $description : null,
                $id
            ]);

            log_action(
                $pdo,
                'update_category',
                'category',
                $id,
                'Mengubah kategori: ' . $name
            );

            flash('success', 'Kategori berhasil diperbarui.');

        } else {

            $slugBase = strtolower($name);
            $slugBase = preg_replace('/[^a-z0-9]+/', '-', $slugBase);
            $slugBase = trim((string) $slugBase, '-');

            if ($slugBase === '') {
                $slugBase = 'kategori';
            }

            $slug = $slugBase;
            $counter = 2;

            $slugCheck = $pdo->prepare(
                'SELECT id FROM categories WHERE slug = ? LIMIT 1'
            );

            while (true) {
                $slugCheck->execute([$slug]);

                if (!$slugCheck->fetch()) {
                    break;
                }

                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO categories (name, slug, description)
                 VALUES (?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $slug,
                $description !== '' ? $description : null
            ]);

            $newId = (int) $pdo->lastInsertId();

            log_action(
                $pdo,
                'create_category',
                'category',
                $newId,
                'Menambahkan kategori: ' . $name
            );

            flash('success', 'Kategori berhasil ditambahkan.');
        }

        redirect('manage-categories');
    }

    throw new RuntimeException(
        'Aksi perlengkapan atau kategori tidak dikenal.'
    );

} catch (PDOException $exception) {

    $cleanupNewImage();

    error_log($exception->__toString());

    flash(
        'error',
        'Terjadi kesalahan database. Periksa data dan coba kembali.'
    );

    redirect(
        $action === 'save_category'
            ? 'manage-categories'
            : 'manage-equipment'
    );

} catch (RuntimeException $exception) {

    $cleanupNewImage();

    flash('error', $exception->getMessage());

    redirect(
        $action === 'save_category'
            ? 'manage-categories'
            : 'manage-equipment'
    );

} catch (Throwable $exception) {

    $cleanupNewImage();

    error_log($exception->__toString());

    flash('error', 'Terjadi kesalahan sistem.');

    redirect(
        $action === 'save_category'
            ? 'manage-categories'
            : 'manage-equipment'
    );
}
