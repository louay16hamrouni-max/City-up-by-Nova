<?php
declare(strict_types=1);
final class ProfilePhoto
{
    private static function path(int $id): string { return __DIR__ . '/../../storage/profile-' . $id . '.img'; }
    public static function exists(int $id): bool { return $id > 0 && is_file(self::path($id)); }
    public static function markup(): string {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        return self::exists($id) ? '<img class="cu-profile-photo" src="index.php?page=profile-photo" alt="Profile photo">' : '<i class="fa-regular fa-circle-user" aria-hidden="true"></i>';
    }
    public static function save(int $id, array $file): void {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) throw new RuntimeException('Choose a valid image (maximum 2 MB).');
        $tmp = $file['tmp_name'];
        if (filesize($tmp) > 2 * 1024 * 1024) throw new RuntimeException('Maximum image size is 2 MB.');
        $info = @getimagesize($tmp);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!$info || !in_array($mime, ['image/jpeg','image/png','image/webp'], true) || $info['mime'] !== $mime || $info[0] > 5000 || $info[1] > 5000) throw new RuntimeException('Choose a JPG, PNG or WebP image up to 5000 × 5000 pixels.');
        if (!move_uploaded_file($tmp, self::path($id))) throw new RuntimeException('Could not save the photo. Check storage permissions.');
    }
    public static function remove(int $id): void { if (self::exists($id) && !unlink(self::path($id))) throw new RuntimeException('Could not remove the photo.'); }
    public static function send(int $id): void {
        if (!self::exists($id)) { http_response_code(404); return; }
        $path = self::path($id);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) { http_response_code(404); return; }
        header('Content-Type: ' . $mime); header('X-Content-Type-Options: nosniff'); readfile($path);
    }
}
