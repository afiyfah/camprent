<?php
declare(strict_types=1);

/**
 * Convert an article title into a URL-safe slug.
 * Kept independent from the database so it can be covered by CLI tests.
 */
function camprent_content_slug(string $title): string
{
    $transliterated = function_exists('iconv')
        ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title)
        : $title;

    if ($transliterated === false || $transliterated === '') {
        $transliterated = $title;
    }

    $slug = preg_replace('/[^a-z0-9]+/i', '-', $transliterated);
    $slug = strtolower(trim((string) $slug, '-'));

    return $slug !== '' ? $slug : 'artikel';
}

/** Only public HTTP(S) URLs are accepted for article cover images. */
function camprent_content_is_http_url(string $url): bool
{
    if ($url === '') return true;
    if (filter_var($url, FILTER_VALIDATE_URL) === false) return false;

    $scheme = strtolower((string) (parse_url($url, PHP_URL_SCHEME) ?? ''));
    return in_array($scheme, ['http', 'https'], true);
}

/** Folder simpan gambar sampul artikel (relatif terhadap root project). */
const CAMPRENT_ARTICLE_COVER_DIR = 'uploads/articles/';

/**
 * Cek apakah ada file sampul yang dipilih di form.
 * Mengembalikan false bila input file dibiarkan kosong.
 */
function camprent_article_cover_submitted(): bool
{
    return isset($_FILES['cover_file'])
        && is_array($_FILES['cover_file'])
        && (int) ($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/**
 * Simpan file sampul artikel dari $_FILES['cover_file'] ke uploads/articles/.
 * Aturannya sama dengan upload foto perlengkapan: JPG/PNG/WEBP/GIF, maks 5 MB,
 * jenis file dicek dari isinya, dan nama file dibuat acak.
 *
 * @return array{0: string, 1: string} [path relatif untuk database, path lengkap di disk]
 */
function camprent_store_article_cover(): array
{
    $file = $_FILES['cover_file'];
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_OK);

    if ($uploadError !== UPLOAD_ERR_OK) {
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('Ukuran gambar sampul terlalu besar. Maksimal 5 MB.');
        }
        throw new RuntimeException('Upload gambar sampul gagal. Silakan coba kembali.');
    }

    $fileSize = (int) ($file['size'] ?? 0);
    if ($fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar sampul harus lebih dari 0 dan maksimal 5 MB.');
    }

    $temporaryFile = (string) ($file['tmp_name'] ?? '');
    if ($temporaryFile === '' || !is_uploaded_file($temporaryFile)) {
        throw new RuntimeException('File gambar sampul tidak valid.');
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryFile);
    if (!isset($allowedMimeTypes[$mimeType])) {
        throw new RuntimeException('Format gambar sampul harus JPG, PNG, WEBP, atau GIF.');
    }
    if (@getimagesize($temporaryFile) === false) {
        throw new RuntimeException('File yang dipilih bukan gambar yang valid.');
    }

    $uploadDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
        . 'uploads' . DIRECTORY_SEPARATOR . 'articles';

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Folder upload gambar sampul tidak dapat dibuat.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('Folder upload gambar sampul tidak memiliki izin tulis.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimeTypes[$mimeType];
    $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($temporaryFile, $destination)) {
        throw new RuntimeException('Gambar sampul gagal disimpan ke folder upload.');
    }

    return [CAMPRENT_ARTICLE_COVER_DIR . $filename, $destination];
}

/**
 * Hapus file sampul lama, tapi hanya yang ada di uploads/articles/.
 * Sampul lama berupa URL (misalnya dari data awal) dibiarkan.
 */
function camprent_delete_article_cover(?string $coverImage): void
{
    if (!$coverImage || !str_starts_with($coverImage, CAMPRENT_ARTICLE_COVER_DIR)) {
        return;
    }

    $filename = basename($coverImage);
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return;
    }

    $fullPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
        . 'uploads' . DIRECTORY_SEPARATOR . 'articles' . DIRECTORY_SEPARATOR . $filename;

    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Handle article CMS actions. The caller must already have validated the POST
 * request and CSRF token (the central actions dispatcher does this).
 */
function handle_content_action(PDO $pdo, string $action): never
{
    require_role(['staff', 'admin']);

    if ($action === 'save_article') {
        $id = max(0, (int) ($_POST['article_id'] ?? 0));
        $title = post_string('title', 180);
        $excerpt = post_string('excerpt', 350);
        $content = post_string('content', 20000);
        $status = post_string('status', 20);
        $removeCover = ($_POST['remove_cover'] ?? '') === '1';

        if ($title === '' || $excerpt === '' || $content === '') {
            throw new RuntimeException('Judul, ringkasan, dan isi artikel wajib diisi.');
        }
        if (!in_array($status, ['draft', 'published'], true)) {
            throw new RuntimeException('Status artikel tidak valid.');
        }

        $existing = null;
        if ($id > 0) {
            $find = $pdo->prepare('SELECT id, published_at, cover_image FROM articles WHERE id = ? LIMIT 1');
            $find->execute([$id]);
            $existing = $find->fetch();
            if (!$existing) {
                throw new RuntimeException('Artikel yang ingin diperbarui tidak ditemukan.');
            }
        }

        // Sampul lama tetap dipakai kalau tidak ada file baru / tidak dicentang hapus.
        $oldCover = $existing['cover_image'] ?? null;
        $coverImage = $removeCover ? null : $oldCover;
        $newCoverFile = null;

        if (camprent_article_cover_submitted()) {
            [$coverImage, $newCoverFile] = camprent_store_article_cover();
        }

        try {
            $publishedAt = null;
            if ($id > 0) {
                if ($status === 'published') {
                    $publishedAt = $existing['published_at'] ?: date('Y-m-d H:i:s');
                }

                $slug = camprent_content_slug($title) . '-' . $id;
                $update = $pdo->prepare(
                    'UPDATE articles
                     SET title = ?, slug = ?, excerpt = ?, content = ?, cover_image = ?, status = ?, published_at = ?
                     WHERE id = ?'
                );
                $update->execute([$title, $slug, $excerpt, $content, $coverImage ?: null, $status, $publishedAt, $id]);
                log_action($pdo, 'article_updated', 'article', $id, 'Artikel ' . $title . ' diperbarui.');
            } else {
                if ($status === 'published') {
                    $publishedAt = date('Y-m-d H:i:s');
                }

                $slug = camprent_content_slug($title) . '-' . bin2hex(random_bytes(4));
                $insert = $pdo->prepare(
                    'INSERT INTO articles (author_id, title, slug, excerpt, content, cover_image, status, published_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    current_user()['id'], $title, $slug, $excerpt, $content,
                    $coverImage ?: null, $status, $publishedAt,
                ]);
                $id = (int) $pdo->lastInsertId();
                log_action($pdo, 'article_created', 'article', $id, 'Artikel ' . $title . ' dibuat.');
            }
        } catch (Throwable $exception) {
            // Simpan ke database gagal: buang file sampul yang baru di-upload.
            if ($newCoverFile !== null && is_file($newCoverFile)) {
                @unlink($newCoverFile);
            }
            throw $exception;
        }

        // Database sudah tersimpan: file sampul lama boleh dihapus kalau diganti/dihapus.
        if ($oldCover !== null && $oldCover !== $coverImage) {
            camprent_delete_article_cover($oldCover);
        }

        flash('success', $status === 'published' ? 'Artikel berhasil disimpan dan dipublikasikan.' : 'Artikel berhasil disimpan sebagai draft.');
        redirect('manage-articles');
    }

    if ($action === 'delete_article') {
        $id = (int) ($_POST['article_id'] ?? 0);
        if ($id < 1) {
            throw new RuntimeException('Artikel yang akan dihapus tidak valid.');
        }

        $find = $pdo->prepare('SELECT title, cover_image FROM articles WHERE id = ? LIMIT 1');
        $find->execute([$id]);
        $article = $find->fetch();
        if (!$article) {
            throw new RuntimeException('Artikel tidak ditemukan atau sudah dihapus.');
        }

        $delete = $pdo->prepare('DELETE FROM articles WHERE id = ?');
        $delete->execute([$id]);
        camprent_delete_article_cover($article['cover_image'] ?? null);
        log_action($pdo, 'article_deleted', 'article', $id, 'Artikel ' . $article['title'] . ' dihapus.');
        flash('success', 'Artikel berhasil dihapus.');
        redirect('manage-articles');
    }

    throw new RuntimeException('Aksi pengelolaan artikel tidak dikenal.');
}
