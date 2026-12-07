<?php
declare(strict_types=1);

final class Audit
{
    public static function log(string $action, string $targetType, ?int $targetId, string $details = ''): void
    {
        try {
            $q = Database::getConnexion()->prepare(
                'INSERT INTO audit_log (actor_id, actor_name, action, target_type, target_id, details, ip)
                 VALUES (:actor, :name, :action, :ttype, :tid, :details, :ip)'
            );
            $q->execute([
                'actor'   => AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : null,
                'name'    => (string) ($_SESSION['username'] ?? 'system'),
                'action'  => $action,
                'ttype'   => $targetType,
                'tid'     => $targetId,
                'details' => mb_substr($details, 0, 255),
                'ip'      => clientIp(),
            ]);
        } catch (PDOException $e) {
        }
    }
}
