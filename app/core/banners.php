<?php
// Homepage banners: reading, saving and image uploads. Uses the existing `banners` table (position = 'hero').
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog.php';

const BANNER_DIR = __DIR__ . '/../../public/uploads/banners';
const BANNER_URL = '/uploads/banners/';
const BANNER_MAX_BYTES = 5 * 1024 * 1024;
const BANNER_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// Shown when MySQL is not connected, or until the first banner is added in the admin panel.
function banner_default(): array {
    return [['id' => 0, 'title' => 'Shaadi Season Store: everything for their new home', 'image' => '/assets/img/banners/shaadi-season.jpg', 'link_url' => '/products.php']];
}

// Banners to show on the homepage. An empty array means every banner has been hidden.
function banners_active(): array {
    if (!$pdo = db()) return banner_default();
    try {
        $rows = $pdo->query("SELECT id, title, image, link_url, is_active FROM banners WHERE position='hero' ORDER BY sort_order, id")->fetchAll();
    } catch (Throwable $e) { return banner_default(); }
    if (!$rows) return banner_default();
    return array_values(array_filter($rows, fn($b) => (int)$b['is_active'] === 1));
}

function banners_all(PDO $pdo): array {
    return $pdo->query("SELECT * FROM banners WHERE position='hero' ORDER BY sort_order, id")->fetchAll();
}

function banner_find(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare("SELECT * FROM banners WHERE id=? AND position='hero'");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

// The phone image sits beside the desktop one: abc.jpg -> abc-mobile.(jpg|png|webp). No extra database column needed.
function banner_mobile_image(string $image): ?string {
    if ($image === '' || preg_match('#^https?://#', $image)) return null;
    $base = preg_replace('/\.\w+$/', '', '/' . ltrim($image, '/')) . '-mobile.';
    foreach (BANNER_TYPES as $ext) if (is_file(__DIR__ . '/../../public' . $base . $ext)) return $base . $ext;
    return null;
}

// Accepts a path on this site (/products.php) or a full http(s) address.
function banner_link_ok(string $url): bool {
    if ($url === '') return true;
    if (strlen($url) > 255 || preg_match('/[\s\\\\]/', $url)) return false;
    if ($url[0] === '/') return !str_starts_with($url, '//');
    return (bool)preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function ini_bytes(string $key): int {
    $v = trim((string)ini_get($key));
    return (int)$v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr($v, -1))] ?? 1);
}
// Largest image that can really be uploaded: PHP's own limit is often only 2 MB.
function banner_upload_limit(): int {
    $limits = array_filter([BANNER_MAX_BYTES, ini_bytes('upload_max_filesize'), ini_bytes('post_max_size')]);
    return min($limits);
}
function banner_limit_label(): string { return rtrim(rtrim(number_format(banner_upload_limit() / 1048576, 1), '0'), '.') . ' MB'; }

// Checks an upload. Returns its file extension, null when no file was chosen; throws RuntimeException with a readable reason.
function banner_check_upload(?array $f, string $label): ?string {
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if (is_array($err)) throw new RuntimeException("$label: choose one file only.");
    if ($err === UPLOAD_ERR_NO_FILE) return null;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || ($f['size'] ?? 0) > BANNER_MAX_BYTES)
        throw new RuntimeException("$label is too large. The limit is " . banner_limit_label() . '.');
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException("$label did not upload. Please try again.");
    $info = @getimagesize($f['tmp_name']);     // reads the real file content, not the name the browser sent
    $ext = BANNER_TYPES[$info['mime'] ?? ''] ?? null;
    if (!$ext) throw new RuntimeException("$label must be a JPG, PNG or WebP image.");
    return $ext;
}

function banner_store(array $f, string $name): void {
    if (!is_dir(BANNER_DIR) && !@mkdir(BANNER_DIR, 0755, true) && !is_dir(BANNER_DIR)) throw new RuntimeException('Could not create public/uploads/banners. Check folder permissions.');
    if (!@move_uploaded_file($f['tmp_name'], BANNER_DIR . '/' . $name)) throw new RuntimeException('Could not save the image. Check that public/uploads is writable.');
}

// Deletes only files this module uploaded, never the built-in artwork.
function banner_delete_file(?string $path): void {
    if ($path && preg_match('#^/?uploads/banners/([a-f0-9]{24}(?:-mobile)?\.(?:jpg|png|webp))$#', $path, $m)) @unlink(BANNER_DIR . '/' . $m[1]);
}

// Creates ($id = null) or updates a banner. Throws RuntimeException with a message to show the admin.
function banner_save(PDO $pdo, ?int $id, array $in, array $files): void {
    $old = $id ? banner_find($pdo, $id) : null;
    if ($id && !$old) throw new RuntimeException('That banner no longer exists.');
    $title = trim((string)($in['title'] ?? ''));
    $link  = trim((string)($in['link_url'] ?? ''));
    if ($title === '' || preg_match_all('/./us', $title) > 150) throw new RuntimeException('Enter a description of up to 150 characters.');
    if (!banner_link_ok($link)) throw new RuntimeException('The link must start with / (a page on this site) or https://');
    $ext  = banner_check_upload($files['image'] ?? null, 'Desktop image');
    $mExt = banner_check_upload($files['image_mobile'] ?? null, 'Phone image');
    if (!$old && !$ext) throw new RuntimeException('Choose a desktop image.');

    $oldImage  = $old['image'] ?? '';
    $oldMobile = $old ? banner_mobile_image($oldImage) : null;
    $image     = $oldImage;
    $ours      = (bool)preg_match('#^/?uploads/banners/[a-f0-9]{24}\.#', $oldImage);
    if ($mExt && !$ext && !$ours) throw new RuntimeException('Upload the desktop image again together with the phone image.');
    $new = [];
    try {
        $base = $ext ? bin2hex(random_bytes(12)) : pathinfo($oldImage, PATHINFO_FILENAME);
        if ($ext) { $image = BANNER_URL . "$base.$ext"; $new[] = $image; banner_store($files['image'], "$base.$ext"); }
        $keepMobile = $oldMobile && !$mExt && empty($in['remove_mobile']);
        if ($mExt) {
            if (!$ext && $oldMobile) banner_delete_file($oldMobile);
            $m = "$base-mobile.$mExt"; $new[] = BANNER_URL . $m; banner_store($files['image_mobile'], $m);
        } elseif ($ext && $keepMobile) {
            // Desktop image replaced: carry the phone image over to the new name.
            $m = "$base-mobile." . pathinfo($oldMobile, PATHINFO_EXTENSION); $new[] = BANNER_URL . $m;
            @copy(__DIR__ . '/../../public' . $oldMobile, BANNER_DIR . '/' . $m);
        }
        $active = empty($in['is_active']) ? 0 : 1;
        if ($old) {
            $pdo->prepare('UPDATE banners SET title=?, image=?, link_url=?, is_active=? WHERE id=?')->execute([$title, $image, $link ?: null, $active, $id]);
        } else {
            $next = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM banners WHERE position='hero'")->fetchColumn();
            $pdo->prepare("INSERT INTO banners (title, image, link_url, position, sort_order, is_active) VALUES (?,?,?,'hero',?,?)")->execute([$title, $image, $link ?: null, $next, $active]);
        }
    } catch (Throwable $e) {
        foreach ($new as $p) banner_delete_file($p);
        throw $e;
    }
    if ($old && $ext) { banner_delete_file($oldImage); banner_delete_file($oldMobile); }
    elseif ($old && !$mExt && !$keepMobile) banner_delete_file($oldMobile);
}

function banner_toggle(PDO $pdo, int $id): void { $pdo->prepare("UPDATE banners SET is_active = 1 - is_active WHERE id=? AND position='hero'")->execute([$id]); }

function banner_delete(PDO $pdo, int $id): void {
    if (!$b = banner_find($pdo, $id)) return;
    $mobile = banner_mobile_image($b['image']);
    $pdo->prepare('DELETE FROM banners WHERE id=?')->execute([$id]);
    banner_delete_file($b['image']); banner_delete_file($mobile);
}

// Moves a banner one place earlier (-1) or later (+1) and renumbers the list.
function banner_move(PDO $pdo, int $id, int $dir): void {
    $ids = array_map('intval', array_column(banners_all($pdo), 'id'));
    $i = array_search($id, $ids, true); $j = $i + $dir;
    if ($i === false || !isset($ids[$j])) return;
    [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
    $st = $pdo->prepare('UPDATE banners SET sort_order=? WHERE id=?');
    $pdo->beginTransaction();
    foreach ($ids as $n => $x) $st->execute([$n + 1, $x]);
    $pdo->commit();
}
