<?php
declare(strict_types=1);
namespace MMIG46\Services;
use MMIG46\Core\DB;
use MMIG46\Core\Seo;
use MMIG46\Models\MailOutbox;
use MMIG46\Models\MembershipApplication;

final class MembershipWorkflow
{
    public static function approve(
        int $applicationId,
        int $adminId,
        bool $board,
        bool $payment,
        bool $linkExisting = false,
        bool $sendPasswordLink = true
    ): int {
        if (!$board || !$payment) {
            throw new \InvalidArgumentException('Vorstandsaufnahme und Zahlungseingang müssen bestätigt werden.');
        }

        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM membership_applications WHERE id=? FOR UPDATE');
            $stmt->execute([$applicationId]);
            $application = $stmt->fetch();
            if (!$application || !in_array($application['status'], ['pending', 'manual_review'], true)) {
                throw new \RuntimeException('Antrag ist nicht freigabefähig.');
            }

            $email = strtolower(trim((string) $application['private_email']));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Die Antragsadresse ist ungültig.');
            }

            $stmt = $pdo->prepare('SELECT id, role FROM users WHERE email=? AND LOWER(email)=BINARY ? FOR UPDATE');
            $stmt->execute([$email, $email]);
            $user = $stmt->fetch();
            if (!$sendPasswordLink && !$user) {
                throw new \RuntimeException('Für die Bestätigung ohne Passwort-Link muss ein Benutzerkonto mit der Antragsadresse bestehen.');
            }
            if ($sendPasswordLink && $user && !$linkExisting) {
                throw new \RuntimeException('Zu dieser E-Mail existiert ein Benutzer. Die ausdrückliche Verknüpfung wurde nicht bestätigt.');
            }

            $stmt = $pdo->prepare('SELECT id, status, user_id FROM members WHERE application_id=? FOR UPDATE');
            $stmt->execute([$applicationId]);
            $placeholder = $stmt->fetch();
            if ($sendPasswordLink && (!$placeholder || $placeholder['status'] !== 'pending')) {
                throw new \RuntimeException('Pending-Mitglied fehlt oder ist nicht freigabefähig.');
            }

            $name = trim($application['first_name'] . ' ' . $application['last_name']);
            if ($user) {
                $userId = (int) $user['id'];
                $memberId = self::assignExistingUser($userId, $email, $placeholder, $application, $name, $sendPasswordLink);
                if ($user['role'] === 'guest') {
                    $pdo->prepare("UPDATE users SET role='member' WHERE id=?")->execute([$userId]);
                }
            } else {
                $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'member')")
                    ->execute([$name, $email, $hash]);
                $userId = (int) $pdo->lastInsertId();
                $memberId = (int) $placeholder['id'];
                self::activateMember($memberId, $userId);
            }

            $now = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE membership_applications SET status='approved',approved_member_id=?,board_confirmed_at=?,board_confirmed_by=?,payment_confirmed_at=?,payment_confirmed_by=?,decided_at=?,decided_by=? WHERE id=?")
                ->execute([$memberId, $now, $adminId, $now, $adminId, $now, $adminId, $applicationId]);

            if ($sendPasswordLink) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 86400);
                $pdo->prepare('UPDATE users SET reset_token_hash=?,reset_expires_at=? WHERE id=?')
                    ->execute([hash('sha256', $token), $expires, $userId]);
                $url = Seo::absoluteUrl('/passwort-setzen?token=' . rawurlencode($token));
                MailOutbox::queueInTransaction(
                    'password_link',
                    $email,
                    $application['language'] === 'en' ? 'Set your MMIG46 password' : 'Ihr MMIG46-Passwort festlegen',
                    ['url' => $url, 'language' => $application['language']],
                    'membership_application',
                    $applicationId,
                    'approval-password-' . $applicationId
                );
            }
            $pdo->commit();
            return $userId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function assignExistingUser(
        int $userId,
        string $email,
        array|false $placeholder,
        array $application,
        string $name,
        bool $sendPasswordLink
    ): int {
        $pdo = DB::pdo();
        $placeholderId = (int) ($placeholder['id'] ?? 0);
        if (!empty($placeholder['user_id']) && (int) $placeholder['user_id'] !== $userId) {
            throw new \RuntimeException('Der Antrag ist bereits einem anderen Benutzer zugeordnet.');
        }

        $match = 'user_id=?';
        $params = [$placeholderId, $userId];
        if (!$sendPasswordLink) {
            $match .= " OR (status='active' AND LOWER(email)=BINARY ?)";
            $params[] = $email;
        }
        $stmt = $pdo->prepare("SELECT id, status, user_id FROM members WHERE id<>? AND ($match) FOR UPDATE");
        $stmt->execute($params);
        $matches = $stmt->fetchAll();
        $member = $matches[0] ?? null;
        if ($member) {
            if ($sendPasswordLink || count($matches) !== 1 || $member['status'] !== 'active'
                || (!empty($member['user_id']) && (int) $member['user_id'] !== $userId)) {
                throw new \RuntimeException('Die Mitgliedszuordnung ist nicht eindeutig. Bitte prüfen Sie die vorhandenen Datensätze.');
            }
            if ($placeholder && ($placeholder['status'] !== 'pending' || !empty($placeholder['user_id']))) {
                throw new \RuntimeException('Der vorläufige Mitgliedsdatensatz muss vor der Bestätigung geprüft werden.');
            }
            if (empty($member['user_id'])) {
                $pdo->prepare('UPDATE members SET user_id=? WHERE id=?')->execute([$userId, $member['id']]);
            }
            if ($placeholder) {
                $pdo->prepare("UPDATE members SET status='rejected',is_public=0,internal_notes=CONCAT_WS(CHAR(10), internal_notes, ?) WHERE id=?")
                    ->execute(['Aufnahme für vorhandenes Mitglied #' . $member['id'] . ' bestätigt.', $placeholderId]);
            }
            return (int) $member['id'];
        }

        if ($placeholder && $placeholder['status'] === 'active' && (int) $placeholder['user_id'] === $userId) {
            return $placeholderId;
        }
        if ($placeholder && $placeholder['status'] !== 'pending') {
            throw new \RuntimeException('Der Mitgliedsdatensatz ist nicht freigabefähig.');
        }

        $memberId = $placeholderId ?: MembershipApplication::createMemberPlaceholder((int) $application['id'], $application, $email, $name);
        self::activateMember($memberId, $userId);
        return $memberId;
    }

    private static function activateMember(int $memberId, int $userId): void
    {
        DB::pdo()->prepare("UPDATE members SET user_id=?,status='active',is_public=0 WHERE id=?")
            ->execute([$userId, $memberId]);
    }

    public static function reject(int $applicationId,int $adminId,string $status='rejected'): void
    {
        if (!in_array($status,['rejected','cancelled'],true)) throw new \InvalidArgumentException('Ungültiger Status.');
        $pdo=DB::pdo(); $pdo->beginTransaction();
        try {
            $stmt=$pdo->prepare('SELECT status FROM membership_applications WHERE id=? FOR UPDATE'); $stmt->execute([$applicationId]); $current=$stmt->fetchColumn();
            if (!$current || !in_array($current, ['pending', 'manual_review'], true)) throw new \RuntimeException('Nur offene Anträge können abgelehnt oder storniert werden.');
            $now=date('Y-m-d H:i:s');
            $pdo->prepare('UPDATE membership_applications SET status=?,decided_at=?,decided_by=? WHERE id=?')->execute([$status,$now,$adminId,$applicationId]);
            $pdo->prepare("UPDATE members SET status='rejected',is_public=0 WHERE application_id=? AND status='pending'")->execute([$applicationId]);
            $pdo->commit();
        } catch (\Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    }
}
