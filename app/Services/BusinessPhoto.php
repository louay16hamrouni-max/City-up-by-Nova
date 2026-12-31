<?php
declare(strict_types=1);
final class BusinessPhoto {
    public const MAX_BYTES = 2097152;
    public static function validate(array $file, bool $remove = false): array|false|null {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) return $remove ? false : null;
        if ($remove) throw new DomainException('Choose either a new photo or remove the current photo.');
        $tmp = $file['tmp_name'] ?? '';
        if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)) throw new DomainException('Photo upload failed. Maximum size: 2 MB.');
        return self::inspect($tmp);
    }
    public static function inspect(string $path): array {
        $size = filesize($path);
        if (!$size || $size > self::MAX_BYTES) throw new DomainException('Photo must be smaller than 2 MB.');
        $info = @getimagesize($path);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!$info || !in_array($mime,['image/jpeg','image/png','image/webp'],true) || $info['mime'] !== $mime || $info[0]>4000 || $info[1]>4000) throw new DomainException('Choose a JPG, PNG or WebP photo up to 4000 × 4000 pixels.');
        $data = file_get_contents($path);
        if ($data === false) throw new DomainException('Could not read the photo.');
        return [$mime,$data];
    }
    public static function apply(PDO $db,int $id,array|false|null $photo): void {
        if ($photo === null) return;
        if ($photo === false) { $db->prepare('DELETE FROM business_photos WHERE business_id=?')->execute([$id]); return; }
        $s=$db->prepare('INSERT INTO business_photos(business_id,mime,photo) VALUES (?,?,?) ON DUPLICATE KEY UPDATE mime=VALUES(mime),photo=VALUES(photo)');
        $s->bindValue(1,$id,PDO::PARAM_INT);$s->bindValue(2,$photo[0]);$s->bindValue(3,$photo[1],PDO::PARAM_LOB);$s->execute();
    }
    public static function exists(int $id): bool {
        if ($id<=0) return false;
        $s=Database::getConnexion()->prepare('SELECT 1 FROM business_photos WHERE business_id=?');$s->execute([$id]);return (bool)$s->fetchColumn();
    }
    public static function markup(array $business,string $kind='card'): string {
        $id=(int)($business['id']??0);$class=$kind==='hero'?'cu-business-photo cu-business-photo-hero':'cu-business-photo';
        if (!self::exists($id)) return '<div class="'. $class .' cu-business-photo-empty"><i class="fa-solid fa-store" aria-hidden="true"></i><span>No photo yet</span></div>';
        return '<img class="'.$class.'" src="index.php?page=business-photo&amp;id='.$id.'" alt="'.h($business['name']??'Business photo').'" loading="lazy">';
    }
    public static function send(int $id,int $user,bool $admin): void {
        $s=Database::getConnexion()->prepare("SELECT p.mime,p.photo FROM business_photos p JOIN businesses b ON b.id=p.business_id WHERE b.id=? AND (b.status='approved' OR b.owner_id=? OR ?=1)");
        $s->execute([$id,$user,$admin?1:0]);$row=$s->fetch();
        if (!$row || !in_array($row['mime'],['image/jpeg','image/png','image/webp'],true)) {http_response_code(404);return;}
        header('Cache-Control: private, no-store');header('Content-Type: '.$row['mime']);header('X-Content-Type-Options: nosniff');echo $row['photo'];
    }
}
