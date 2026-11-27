<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $body,
        public readonly int $status = 200,
        public readonly array $headers = ['Content-Type' => 'text/html; charset=UTF-8'],
        public readonly ?string $filePath = null,
    ) {
    }

    public static function html(string $html, int $status = 200, array $extraHeaders = []): self
    {
        return new self(
            $html,
            $status,
            array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $extraHeaders),
        );
    }

    /**
     * @param array<mixed> $data
     */
    public static function json(array $data, int $status = 200): self
    {
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new self(
            is_string($encoded) ? $encoded : '{}',
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public static function pdfFile(string $absolutePath, string $filename, bool $download = false): self
    {
        $safeFilename = preg_replace('/[^a-zA-Z0-9._\- ]+/', '_', $filename) ?? 'faktura.pdf';
        if (!str_ends_with(strtolower($safeFilename), '.pdf')) {
            $safeFilename .= '.pdf';
        }
        $disposition = $download ? 'attachment' : 'inline';

        return new self(
            '',
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('%s; filename="%s"', $disposition, $safeFilename),
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=300',
            ],
            $absolutePath,
        );
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($this->filePath !== null && is_file($this->filePath)) {
            $size = filesize($this->filePath);
            if ($size !== false) {
                header('Content-Length: ' . $size);
            }
            readfile($this->filePath);
            return;
        }

        echo $this->body;
    }
}
