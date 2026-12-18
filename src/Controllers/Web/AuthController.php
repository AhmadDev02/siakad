<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;

final class AuthController
{
    public function showLogin(Request $request): void
    {
        if (Auth::webUser() !== null) {
            Response::redirect('/dashboard');
        }

        $settings = (new SettingsRepository())->allMap();
        Response::html(View::render('public/login', [
            'title' => 'Masuk Portal Peserta',
            'settings' => $settings,
            'flash' => Session::pullFlash(),
        ], 'public'));
    }

    public function login(Request $request): void
    {
        if (!Session::verifyCsrf((string) $request->input('_csrf', ''))) {
            Session::flash('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.');
            Response::redirect('/login');
        }

        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            Session::flash('error', 'Email dan kata sandi wajib diisi.');
            Response::redirect('/login');
        }

        $user = (new UserRepository())->findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            Session::flash('error', 'Email atau kata sandi tidak sesuai.');
            Response::redirect('/login');
        }

        if (!(bool) $user['is_active']) {
            Session::flash('error', 'Akun Anda sedang dinonaktifkan oleh pengelola.');
            Response::redirect('/login');
        }

        if ($user['role'] !== 'user') {
            Session::flash('error', 'Akun administrator masuk melalui halaman khusus /admin.');
            Response::redirect('/admin');
        }

        Session::set('user_id', (int) $user['id']);
        Session::flash('success', 'Selamat datang kembali, ' . $user['full_name'] . '.');
        Response::redirect('/dashboard');
    }

    public function showRegister(Request $request): void
    {
        if (Auth::webUser() !== null) {
            Response::redirect('/dashboard');
        }

        $settings = (new SettingsRepository())->allMap();
        Response::html(View::render('public/register', [
            'title' => 'Registrasi Akun Akademik',
            'settings' => $settings,
            'flash' => Session::pullFlash(),
        ], 'public'));
    }

    public function register(Request $request): void
    {
        if (!Session::verifyCsrf((string) $request->input('_csrf', ''))) {
            Session::flash('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
            Response::redirect('/register');
        }

        $fullName = trim((string) $request->input('full_name', ''));
        $email = trim((string) $request->input('email', ''));
        $nimNidn = trim((string) $request->input('nim_nidn', ''));
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirm', '');

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Nama lengkap dan alamat email yang valid wajib diisi.');
            Response::redirect('/register');
        }

        if (strlen($password) < 8) {
            Session::flash('error', 'Kata sandi minimal 8 karakter.');
            Response::redirect('/register');
        }

        if ($password !== $confirm) {
            Session::flash('error', 'Konfirmasi kata sandi tidak cocok.');
            Response::redirect('/register');
        }

        $repo = new UserRepository();
        if ($repo->findByEmail($email) !== null) {
            Session::flash('error', 'Email sudah terdaftar. Silakan masuk menggunakan akun tersebut.');
            Response::redirect('/register');
        }

        $userId = $repo->createUser([
            'full_name' => $fullName,
            'email' => $email,
            'nim_nidn' => $nimNidn,
            'password' => $password,
            'role' => 'user',
        ]);

        Session::set('user_id', $userId);
        Session::flash('success', 'Registrasi berhasil. Akun Anda siap digunakan.');
        Response::redirect('/dashboard');
    }

    public function logout(Request $request): void
    {
        if (Session::verifyCsrf((string) $request->input('_csrf', ''))) {
            Session::forget('user_id');
        }
        Response::redirect('/');
    }
}
