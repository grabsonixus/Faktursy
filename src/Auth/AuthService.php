<?php

declare(strict_types=1);

namespace App\Auth;

use App\Database;
use App\Http\Request;
use DateTimeImmutable;
use PDO;

final class AuthService
{
    private const string REMEMBER_COOKIE = 'faktursy_remember';

    public function __construct(
        private readonly Database $db,
        private readonly int $rememberDays = 90,
        private readonly bool $secureCookie = false,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function currentUser(Request $request): ?array
    {
        $sessionUserId = $_SESSION['user_id'] ?? null;
        if (is_int($sessionUserId) && $sessionUserId > 0) {
            $user = $this->findActiveUserById($sessionUserId);
            if ($user !== null) {
                return $user;
            }
            unset($_SESSION['user_id']);
        }

        $cookieValue = $request->cookies[self::REMEMBER_COOKIE] ?? '';
        if ($cookieValue !== '') {
            return $this->loginFromRememberCookie($cookieValue);
        }

        return null;
    }

    public function attemptLogin(string $email, string $password, string $userAgent, bool $remember = true): bool
    {
        $normalizedEmail = mb_strtolower(trim($email));
        if ($normalizedEmail === '' || $password === '') {
            return false;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT id, password_hash FROM users WHERE email = :email AND is_active = 1 LIMIT 1'
        );
        $stmt->execute(['email' => $normalizedEmail]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row) || !is_string($row['password_hash'] ?? null)) {
            return false;
        }

        if (!password_verify($password, $row['password_hash'])) {
            return false;
        }

        $userId = (int) $row['id'];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $userId;

        if ($remember) {
            $this->issueRememberToken($userId, $userAgent);
        }

        return true;
    }

    public function logout(Request $request): void
    {
        $cookieValue = $request->cookies[self::REMEMBER_COOKIE] ?? '';
        if ($cookieValue !== '' && str_contains($cookieValue, ':')) {
            [$selector] = explode(':', $cookieValue, 2);
            $stmt = $this->db->pdo()->prepare('DELETE FROM user_remember_tokens WHERE selector = :selector');
            $stmt->execute(['selector' => $selector]);
        }

        $this->clearRememberCookie();
        unset($_SESSION['user_id']);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        if (mb_strlen($newPassword) < 8) {
            return false;
        }

        $stmt = $this->db->pdo()->prepare('SELECT password_hash FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row) || !is_string($row['password_hash'] ?? null)) {
            return false;
        }

        if (!password_verify($currentPassword, $row['password_hash'])) {
            return false;
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $this->db->pdo()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $update->execute(['hash' => $newHash, 'id' => $userId]);

        return true;
    }

    public function createPasswordResetToken(string $email): ?string
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $stmt = $this->db->pdo()->prepare('SELECT id FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
        $stmt->execute(['email' => $normalizedEmail]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return null;
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = (new DateTimeImmutable('+60 minutes'))->format('Y-m-d H:i:s');

        $insert = $this->db->pdo()->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)'
        );
        $insert->execute([
            'user_id' => (int) $row['id'],
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        return $rawToken;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loginFromRememberCookie(string $cookieValue): ?array
    {
        if (!str_contains($cookieValue, ':')) {
            $this->clearRememberCookie();
            return null;
        }

        [$selector, $validator] = explode(':', $cookieValue, 2);
        if ($selector === '' || $validator === '') {
            $this->clearRememberCookie();
            return null;
        }

        $stmt = $this->db->pdo()->prepare(
            'SELECT id, user_id, validator_hash, expires_at FROM user_remember_tokens WHERE selector = :selector LIMIT 1'
        );
        $stmt->execute(['selector' => $selector]);
        $tokenRow = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($tokenRow)) {
            $this->clearRememberCookie();
            return null;
        }

        $expiresAt = is_string($tokenRow['expires_at'] ?? null) ? $tokenRow['expires_at'] : '';
        if ($expiresAt === '' || strtotime($expiresAt) < time()) {
            $this->deleteRememberTokenById((int) $tokenRow['id']);
            $this->clearRememberCookie();
            return null;
        }

        $expectedHash = is_string($tokenRow['validator_hash'] ?? null) ? $tokenRow['validator_hash'] : '';
        if (!hash_equals($expectedHash, hash('sha256', $validator))) {
            $this->deleteRememberTokenById((int) $tokenRow['id']);
            $this->clearRememberCookie();
            return null;
        }

        $user = $this->findActiveUserById((int) $tokenRow['user_id']);
        if ($user === null) {
            $this->deleteRememberTokenById((int) $tokenRow['id']);
            $this->clearRememberCookie();
            return null;
        }

        $_SESSION['user_id'] = (int) $user['id'];

        $newExpires = (new DateTimeImmutable(sprintf('+%d days', $this->rememberDays)))->format('Y-m-d H:i:s');
        $refresh = $this->db->pdo()->prepare(
            'UPDATE user_remember_tokens SET expires_at = :expires_at, last_used_at = NOW() WHERE id = :id'
        );
        $refresh->execute([
            'expires_at' => $newExpires,
            'id' => (int) $tokenRow['id'],
        ]);
        $this->setRememberCookie($selector . ':' . $validator);

        return $user;
    }

    private function issueRememberToken(int $userId, string $userAgent): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $validatorHash = hash('sha256', $validator);
        $expiresAt = (new DateTimeImmutable(sprintf('+%d days', $this->rememberDays)))->format('Y-m-d H:i:s');

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO user_remember_tokens (user_id, selector, validator_hash, user_agent, expires_at)
             VALUES (:user_id, :selector, :validator_hash, :user_agent, :expires_at)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'selector' => $selector,
            'validator_hash' => $validatorHash,
            'user_agent' => mb_substr($userAgent, 0, 255),
            'expires_at' => $expiresAt,
        ]);

        $this->setRememberCookie($selector . ':' . $validator);
    }

    private function setRememberCookie(string $value): void
    {
        setcookie(self::REMEMBER_COOKIE, $value, [
            'expires' => time() + ($this->rememberDays * 86400),
            'path' => '/',
            'secure' => $this->secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearRememberCookie(): void
    {
        setcookie(self::REMEMBER_COOKIE, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $this->secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function deleteRememberTokenById(int $id): void
    {
        $stmt = $this->db->pdo()->prepare('DELETE FROM user_remember_tokens WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findActiveUserById(int $id): ?array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT id, name, email, notify_email_enabled, notify_inapp_enabled, notify_hour, notify_days_before, notify_overdue_enabled
             FROM users
             WHERE id = :id AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }
}
