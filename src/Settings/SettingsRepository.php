<?php

declare(strict_types=1);

namespace App\Settings;

use App\Database;
use PDO;

final class SettingsRepository
{
    /** @var list<string> */
    private const array SMTP_KEYS = [
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_address',
        'mail_from_name',
    ];

    /**
     * @param array<string, mixed> $defaultMailConfig
     */
    public function __construct(
        private readonly Database $db,
        private readonly array $defaultMailConfig,
    ) {
    }

    /**
     * @return array{
     *     host: string,
     *     port: int,
     *     username: string,
     *     password: string,
     *     encryption: string,
     *     from_address: string,
     *     from_name: string
     * }
     */
    public function getMailConfig(): array
    {
        $stored = $this->getMany(self::SMTP_KEYS);

        $host = $stored['mail_host'] ?? (is_string($this->defaultMailConfig['host'] ?? null) ? $this->defaultMailConfig['host'] : 'localhost');
        $portRaw = $stored['mail_port'] ?? (string) (is_int($this->defaultMailConfig['port'] ?? null) ? $this->defaultMailConfig['port'] : 587);
        $username = $stored['mail_username'] ?? (is_string($this->defaultMailConfig['username'] ?? null) ? $this->defaultMailConfig['username'] : '');
        $password = $stored['mail_password'] ?? (is_string($this->defaultMailConfig['password'] ?? null) ? $this->defaultMailConfig['password'] : '');
        $encryption = $stored['mail_encryption'] ?? (is_string($this->defaultMailConfig['encryption'] ?? null) ? $this->defaultMailConfig['encryption'] : 'tls');
        $fromAddress = $stored['mail_from_address'] ?? (is_string($this->defaultMailConfig['from_address'] ?? null) ? $this->defaultMailConfig['from_address'] : 'faktury@example.com');
        $fromName = $stored['mail_from_name'] ?? (is_string($this->defaultMailConfig['from_name'] ?? null) ? $this->defaultMailConfig['from_name'] : 'Faktursy');

        return [
            'host' => trim($host),
            'port' => is_numeric($portRaw) && (int) $portRaw > 0 ? (int) $portRaw : 587,
            'username' => trim($username),
            'password' => $password,
            'encryption' => in_array($encryption, ['tls', 'ssl', 'none'], true) ? $encryption : 'tls',
            'from_address' => trim($fromAddress),
            'from_name' => trim($fromName) !== '' ? trim($fromName) : 'Faktursy',
        ];
    }

    /**
     * @param array{
     *     host: string,
     *     port: int,
     *     username: string,
     *     password: ?string,
     *     encryption: string,
     *     from_address: string,
     *     from_name: string
     * } $data
     */
    public function saveMailConfig(array $data): void
    {
        $pairs = [
            'mail_host' => trim($data['host']),
            'mail_port' => (string) max(1, min(65535, $data['port'])),
            'mail_username' => trim($data['username']),
            'mail_encryption' => in_array($data['encryption'], ['tls', 'ssl', 'none'], true) ? $data['encryption'] : 'tls',
            'mail_from_address' => trim($data['from_address']),
            'mail_from_name' => trim($data['from_name']),
        ];

        if ($data['password'] !== null && $data['password'] !== '') {
            $pairs['mail_password'] = $data['password'];
        }

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO app_settings (setting_key, setting_value)
             VALUES (:key, :val)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );

        foreach ($pairs as $key => $value) {
            $stmt->execute(['key' => $key, 'val' => $value]);
        }
    }

    /**
     * @param list<string> $keys
     * @return array<string, string>
     */
    private function getMany(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        $stmt = $this->db->pdo()->prepare(
            "SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ($placeholders)"
        );
        $stmt->execute($keys);

        /** @var array<string, string> $result */
        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (is_string($row['setting_key'] ?? null) && is_string($row['setting_value'] ?? null)) {
                $result[$row['setting_key']] = $row['setting_value'];
            }
        }

        return $result;
    }
}
