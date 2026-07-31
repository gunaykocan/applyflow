<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\User;
use Throwable;

final class AuthController extends Controller
{
    public function showRegister(): void
    {
        $this->redirectAuthenticatedUser();
        $this->view('auth/register', ['pageTitle' => 'Hesap oluştur']);
    }

    public function register(): void
    {
        $this->verifyCsrf('/register');

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

        Session::flash('old_input', ['name' => $name, 'email' => $email]);
        $errors = $this->registrationErrors($name, $email, $password, $passwordConfirmation);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            redirect('/register');
        }

        try {
            $users = new User();

            if ($users->findByEmail($email) !== null) {
                Session::flash('errors', ['email' => 'Bu e-posta adresiyle daha önce hesap oluşturulmuş.']);
                redirect('/register');
            }

            $userId = $users->create($name, $email, $password);
            Session::regenerate();
            Session::put('user', ['id' => $userId, 'name' => $name, 'email' => $email]);
            Session::forget('old_input');
            Session::flash('success', 'Hesabın oluşturuldu. Başvuru akışın hazır.');

            redirect('/dashboard');
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            Session::flash('error', 'Hesap oluşturulamadı. MySQL servisinin ve .env ayarlarının hazır olduğunu kontrol et.');
            redirect('/register');
        }
    }

    public function showLogin(): void
    {
        $this->redirectAuthenticatedUser();
        $this->view('auth/login', ['pageTitle' => 'Giriş yap']);
    }

    public function login(): void
    {
        $this->verifyCsrf('/login');

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        Session::flash('old_input', ['email' => $email]);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            Session::flash('errors', ['credentials' => 'E-posta adresini ve şifreni eksiksiz gir.']);
            redirect('/login');
        }

        try {
            $users = new User();
            $user = $users->findByEmail($email);

            if ($user === null || ! password_verify($password, $user['password_hash'])) {
                Session::flash('errors', ['credentials' => 'E-posta adresi veya şifre eşleşmedi.']);
                redirect('/login');
            }

            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $users->updatePassword($user['id'], $password);
            }

            Session::regenerate();
            Session::put('user', [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
            ]);
            Session::forget('old_input');
            Session::flash('success', 'Tekrar hoş geldin, ' . $user['name'] . '.');

            redirect('/dashboard');
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            Session::flash('error', 'Giriş yapılamadı. MySQL servisinin ve .env ayarlarının hazır olduğunu kontrol et.');
            redirect('/login');
        }
    }

    public function logout(): void
    {
        $this->verifyCsrf('/');
        Session::forget('user');
        Session::regenerate();
        Session::flash('success', 'Oturumun güvenli biçimde kapatıldı.');

        redirect('/');
    }

    /** @return array<string, string> */
    private function registrationErrors(
        string $name,
        string $email,
        string $password,
        string $passwordConfirmation
    ): array {
        $errors = [];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'Ad soyad 2 ile 120 karakter arasında olmalı.';
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors['email'] = 'Geçerli bir e-posta adresi gir.';
        }

        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Şifre en az 8 karakter olmalı.';
        }

        if ($password !== $passwordConfirmation) {
            $errors['password_confirmation'] = 'Şifre tekrarı eşleşmiyor.';
        }

        return $errors;
    }

    private function verifyCsrf(string $redirectPath): void
    {
        if (Csrf::validate($_POST['_token'] ?? null)) {
            return;
        }

        Session::flash('error', 'Formun süresi doldu. Bilgilerini yeniden kontrol edip tekrar dene.');
        redirect($redirectPath);
    }

    private function redirectAuthenticatedUser(): void
    {
        if (auth_user() !== null) {
            redirect('/dashboard');
        }
    }
}
