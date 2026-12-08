<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;

final class AuthController
{
    public function showRegister(array $p = []): void
    {
        echo view('auth/register', ['title' => 'Register', 'errors' => [], 'old' => []]);
    }

    public function register(array $p = []): void
    {
        [$errors, $id] = Auth::register($_POST);
        if ($errors) {
            http_response_code(422);
            echo view('auth/register', ['title' => 'Register', 'errors' => $errors, 'old' => $_POST]);
            return;
        }
        flash('success', 'Account created — please log in.');
        redirect('/login');
    }

    public function showLogin(array $p = []): void
    {
        echo view('auth/login', ['title' => 'Log in', 'error' => null, 'old' => []]);
    }

    public function login(array $p = []): void
    {
        if (Auth::attempt((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) {
            flash('success', 'Welcome back!');
            redirect('/dashboard');
        }
        http_response_code(422);
        echo view('auth/login', ['title' => 'Log in', 'error' => 'Invalid email or password.', 'old' => $_POST]);
    }

    public function logout(array $p = []): void
    {
        Auth::logout();
        session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
        flash('success', 'You have been logged out.');
        redirect('/');
    }
}
