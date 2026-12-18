<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Repositories\SettingsRepository;

final class ZoomService
{
    private string $accountId;
    private string $clientId;
    private string $clientSecret;
    private string $hostEmail;

    public function __construct()
    {
        $settings = (new SettingsRepository())->allMap();
        $this->accountId = Env::get('ZOOM_ACCOUNT_ID', $settings['zoom_account_id'] ?? '');
        $this->clientId = Env::get('ZOOM_CLIENT_ID', $settings['zoom_client_id'] ?? '');
        $this->clientSecret = Env::get('ZOOM_CLIENT_SECRET', $settings['zoom_client_secret'] ?? '');
        $this->hostEmail = Env::get('ZOOM_HOST_EMAIL', $settings['zoom_host_email'] ?? 'me');
        if ($this->hostEmail === '') {
            $this->hostEmail = 'me';
        }
    }

    public function isConfigured(): bool
    {
        return $this->accountId !== '' && $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function credentialsSource(): string
    {
        if (Env::get('ZOOM_ACCOUNT_ID') !== '') {
            return 'Environment (.env / Vercel Env)';
        }
        return $this->isConfigured() ? 'Pengaturan Aplikasi (Database)' : 'Belum Dikonfigurasi';
    }

    /**
     * Exchanges Zoom Server-to-Server OAuth credentials for a short-lived Bearer token.
     *
     * @return array{ok: bool, token?: string, expires_in?: int, error?: string}
     */
    public function getAccessToken(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Kredensial Zoom Server-to-Server OAuth belum diisi.'];
        }

        $url = 'https://zoom.us/oauth/token?grant_type=account_credentials&account_id=' . rawurlencode($this->accountId);
        $basic = base64_encode($this->clientId . ':' . $this->clientSecret);

        $response = $this->httpRequest('POST', $url, [
            'Authorization: Basic ' . $basic,
            'Content-Type: application/x-www-form-urlencoded',
        ]);

        if (!$response['ok']) {
            return ['ok' => false, 'error' => $response['error'] ?? 'Gagal meminta token OAuth Zoom.'];
        }

        $body = $response['data'] ?? [];
        if (empty($body['access_token'])) {
            $reason = $body['reason'] ?? $body['error_description'] ?? $body['message'] ?? 'Respons token Zoom tidak valid.';
            return ['ok' => false, 'error' => (string) $reason];
        }

        return [
            'ok' => true,
            'token' => (string) $body['access_token'],
            'expires_in' => (int) ($body['expires_in'] ?? 3600),
        ];
    }

    /**
     * Creates a scheduled Zoom meeting via Zoom REST API v2.
     *
     * @return array{ok: bool, meeting?: array, error?: string}
     */
    public function createMeeting(string $topic, string $startTimeIso, int $durationMinutes, string $passcode = ''): array
    {
        $tokenResult = $this->getAccessToken();
        if (!$tokenResult['ok']) {
            return ['ok' => false, 'error' => $tokenResult['error'] ?? 'Token Zoom gagal diperoleh.'];
        }

        $payload = [
            'topic' => $topic,
            'type' => 2,
            'start_time' => $this->toZoomIso($startTimeIso),
            'duration' => max(15, $durationMinutes),
            'timezone' => 'Asia/Jakarta',
            'settings' => [
                'host_video' => true,
                'participant_video' => true,
                'join_before_host' => true,
                'waiting_room' => false,
                'mute_upon_entry' => true,
            ],
        ];

        if ($passcode !== '') {
            $payload['password'] = substr($passcode, 0, 10);
        }

        $url = 'https://api.zoom.us/v2/users/' . rawurlencode($this->hostEmail) . '/meetings';
        $res = $this->httpRequest('POST', $url, [
            'Authorization: Bearer ' . $tokenResult['token'],
            'Content-Type: application/json',
        ], json_encode($payload, JSON_UNESCAPED_UNICODE));

        if (!$res['ok']) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Gagal membuat meeting di Zoom API.'];
        }

        $data = $res['data'] ?? [];
        if (empty($data['id']) || empty($data['join_url'])) {
            return ['ok' => false, 'error' => (string) ($data['message'] ?? 'Zoom API tidak mengembalikan join_url.')];
        }

        return [
            'ok' => true,
            'meeting' => [
                'zoom_id' => (string) $data['id'],
                'topic' => (string) ($data['topic'] ?? $topic),
                'start_time' => (string) ($data['start_time'] ?? $startTimeIso),
                'duration_minutes' => (int) ($data['duration'] ?? $durationMinutes),
                'join_url' => (string) $data['join_url'],
                'start_url' => (string) ($data['start_url'] ?? ''),
                'passcode' => (string) ($data['password'] ?? $passcode),
            ],
        ];
    }

    /**
     * Fetches upcoming meetings from Zoom API v2 so admins can import existing rooms.
     *
     * @return array{ok: bool, meetings?: array<int, array>, error?: string}
     */
    public function listRemoteMeetings(): array
    {
        $tokenResult = $this->getAccessToken();
        if (!$tokenResult['ok']) {
            return ['ok' => false, 'error' => $tokenResult['error'] ?? 'Token Zoom gagal diperoleh.'];
        }

        $url = 'https://api.zoom.us/v2/users/' . rawurlencode($this->hostEmail) . '/meetings?type=upcoming&page_size=25';
        $res = $this->httpRequest('GET', $url, [
            'Authorization: Bearer ' . $tokenResult['token'],
        ]);

        if (!$res['ok']) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Gagal mengambil daftar meeting dari Zoom API.'];
        }

        $meetings = $res['data']['meetings'] ?? [];
        return ['ok' => true, 'meetings' => is_array($meetings) ? $meetings : []];
    }

    public function deleteRemoteMeeting(string $zoomId): array
    {
        if (!$this->isConfigured() || $zoomId === '') {
            return ['ok' => false, 'error' => 'Tidak terhubung ke Zoom API.'];
        }

        $tokenResult = $this->getAccessToken();
        if (!$tokenResult['ok']) {
            return ['ok' => false, 'error' => $tokenResult['error'] ?? 'Token Zoom gagal diperoleh.'];
        }

        $url = 'https://api.zoom.us/v2/meetings/' . rawurlencode($zoomId);
        return $this->httpRequest('DELETE', $url, [
            'Authorization: Bearer ' . $tokenResult['token'],
        ]);
    }

    private function toZoomIso(string $dateTime): string
    {
        $ts = strtotime($dateTime);
        if ($ts === false) {
            return gmdate('Y-m-d\TH:i:s\Z');
        }
        return date('Y-m-d\TH:i:s', $ts);
    }

    /**
     * @return array{ok: bool, status?: int, data?: array, error?: string}
     */
    private function httpRequest(string $method, string $url, array $headers, ?string $body = null): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            return ['ok' => false, 'error' => 'Koneksi ke Zoom API gagal: ' . $err];
        }

        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if ($status >= 400) {
            $msg = is_array($decoded) ? ($decoded['message'] ?? $decoded['reason'] ?? "HTTP {$status}") : "HTTP {$status}";
            return ['ok' => false, 'status' => $status, 'data' => is_array($decoded) ? $decoded : [], 'error' => (string) $msg];
        }

        return [
            'ok' => true,
            'status' => $status,
            'data' => is_array($decoded) ? $decoded : [],
        ];
    }
}
