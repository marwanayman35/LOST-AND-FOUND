<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;
use App\Services\AuthException;
use App\Services\AuthService;

/**
 * Login, register and logout.
 *
 * This is the TEMPLATE for the other controllers:
 *   1. protect the page (requireGuest / requireLogin / requireRole)
 *   2. read the input from $request
 *   3. validate it with the Validator
 *   4. call a model or service to do the work
 *   5. show a view, or flash a message and redirect
 */
final class AuthController extends Controller
{
    private const REGISTER_RULES = [
        'full_name'        => 'required|max:100',
        'student_id'       => 'max:30',
        'email'            => 'required|email|max:150|unique:users,email',
        'phone'            => 'max:30',
        'password'         => 'required|min:6',
        'password_confirm' => 'required|same:password',
    ];

    private const REGISTER_LABELS = [
        'full_name'        => 'Full name',
        'student_id'       => 'Student ID',
        'email'            => 'Email',
        'phone'            => 'Phone',
        'password'         => 'Password',
        'password_confirm' => 'Password confirmation',
    ];

    private const REGISTER_MESSAGES = [
        'email.unique'          => 'This email is already registered. Please log in instead.',
        'password_confirm.same' => 'The two passwords do not match.',
    ];

    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService(new User());
    }

    // GET /login
    public function showLogin(Request $request): void
    {
        $this->requireGuest();
        $this->view('auth/login', ['pageTitle' => 'Log in', 'errors' => []]);
    }

    // POST /login
    public function login(Request $request): void
    {
        $this->requireGuest();

        $data = $request->only(['email', 'password']);
        $validator = new Validator();

        if (!$validator->validate($data, ['email' => 'required|email', 'password' => 'required'])) {
            $this->view('auth/login', ['pageTitle' => 'Log in', 'errors' => $validator->errors()]);
            return;
        }

        try {
            // The password is not trimmed: spaces can be part of a password
            $user = $this->auth->attempt($data['email'], (string) $request->input('password', ''));
        } catch (AuthException $error) {
            $this->view('auth/login', ['pageTitle' => 'Log in', 'errors' => [$error->getMessage()]]);
            return;
        }

        Auth::login($user);
        Session::flash('success', 'Welcome back, ' . $user['full_name'] . '!');

        // Admins go to the admin panel, students go home
        $this->redirect(Auth::isAdmin() ? 'admin/dashboard' : '');
    }

    // GET /register
    public function showRegister(Request $request): void
    {
        $this->requireGuest();
        $this->view('auth/register', ['pageTitle' => 'Register', 'errors' => []]);
    }

    // POST /register
    public function register(Request $request): void
    {
        $this->requireGuest();

        $data = $request->only(array_keys(self::REGISTER_RULES));
        $data['password']         = (string) $request->input('password', '');
        $data['password_confirm'] = (string) $request->input('password_confirm', '');

        $validator = new Validator(Database::getInstance()->pdo());
        if (!$validator->validate($data, self::REGISTER_RULES, self::REGISTER_LABELS, self::REGISTER_MESSAGES)) {
            $this->view('auth/register', ['pageTitle' => 'Register', 'errors' => $validator->errors()]);
            return;
        }

        $this->auth->register($data);

        Session::flash('success', 'Account created. You can log in now.');
        $this->redirect('login');
    }

    // POST /logout
    public function logout(Request $request): void
    {
        Auth::logout();
        Session::flash('info', 'You have logged out.');
        $this->redirect('');
    }
}
