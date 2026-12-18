<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Jwt;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;
use App\Services\AuditLogger;

final class ApiAuthController
{
    public function register(Request $request): void
    {
        $fullName = trim((string) $request->input('full_name', ''));
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $nimNidn = trim((string) $request->input('nim_nidn', ''));

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Nama lengkap dan email yang valid wajib diisi.', 422);
        }

        if (strlen($password) < 8) {
            Response::error('Kata sandi minimal 8 karakter.', 422);
        }

        $repo = new UserRepository();
        if ($repo->findByEmail($email) !== null) {
            Response::error('Email sudah terdaftar.', 409);
        }

        $id = $repo->createUser([
            'full_name' => $fullName,
            'email' => $email,
            'nim_nidn' => $nimNidn,
            'password' => $password,
            'role' => 'user',
        ]);

        $user = $repo->findById($id);
        $token = Jwt::encode([
            'sub' => $id,
            'role' => $user['role'],
            'bureau_id' => $user['bureau_id'],
        ]);

        Response::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 604800,
            'user' => $this->sanitizeUser($user),
        ], 'Registrasi berhasil.', 201);
    }

    public function login(Request $request): void
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            Response::error('Email dan kata sandi wajib diisi.', 422);
        }

        $user = (new UserRepository())->findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            Response::error('Email atau kata sandi tidak sesuai.', 401);
        }

        if (!(bool) $user['is_active']) {
            Response::error('Akun Anda dinonaktifkan.', 403);
        }

        if (Auth::isAdmin($user)) {
            AuditLogger::log($user, 'LOGIN', 'api_session', $user['id'], 'Login API mobile oleh ' . $user['role'], null, null, null, $request);
        }

        $token = Jwt::encode([
            'sub' => (int) $user['id'],
            'role' => $user['role'],
            'bureau_id' => $user['bureau_id'],
        ]);

        Response::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 604800,
            'user' => $this->sanitizeUser($user),
        ], 'Login berhasil.');
    }

    public function me(Request $request): void
    {
        $user = Auth::apiUser($request);
        if ($user === null) {
            Response::error('Token autentikasi tidak valid atau kedaluwarsa.', 401);
        }

        Response::success($this->sanitizeUser($user), 'Profil pengguna.');
    }

    private function sanitizeUser(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'bureau_id' => $user['bureau_id'] !== null ? (int) $user['bureau_id'] : null,
            'bureau_name' => $user['bureau_name'] ?? null,
            'nim_nidn' => $user['nim_nidn'] ?? null,
            'permissions' => [
                'can_create' => Auth::isSuperAdmin($user) || (bool) $user['can_create'],
                'can_update' => Auth::isSuperAdmin($user) || (bool) $user['can_update'],
                'can_delete' => Auth::isSuperAdmin($user) || (bool) $user['can_delete'],
            ],
        ];
    }
}
