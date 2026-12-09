<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\AccountService;
use App\Services\AuthService;

/** Login, logout, customer sign-up and password reset (Module 1). */
final class AuthController extends Controller
{
    public const CUSTOMER_TYPES = ['student', 'faculty', 'staff'];

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('auth/login', ['title' => 'Log in']);
    }

    /** The admin's own sign-in page. It posts to the same login handler. */
    public function showAdminLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('auth/admin_login', ['title' => 'Admin sign in', 'bodyClass' => 'ep-portal']);
    }

    public function login(): void
    {
        $email = Request::input('email');
        $password = $_POST['password'] ?? '';
        if ($email === '' || !is_string($password) || $password === '') {
            $this->back([], 'Enter your email and password.', Request::backPath('/login'));
        }
        try {
            $user = (new AuthService())->login($email, $password);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), Request::backPath('/login'));
        }
        $this->redirect('/', 'success', 'Welcome back, ' . $user['first_name'] . '!');
    }

    public function logout(): void
    {
        (new AuthService())->logout();
        $this->redirect('/login', 'success', 'You are logged out.');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('auth/register', ['title' => 'Create an account', 'types' => self::CUSTOMER_TYPES]);
    }

    /** Student, faculty and staff sign-up (M1-01, M1-02) with a school ID photo (M1-05). */
    public function register(): void
    {
        $v = new Validator(Request::all());
        $v->required('first_name', 'First name')->maxLength('first_name', 50, 'First name')
          ->required('last_name', 'Last name')->maxLength('last_name', 50, 'Last name')
          ->required('email', 'Email')->email('email')
          ->phone('phone')
          ->in('customer_type', self::CUSTOMER_TYPES, 'Customer type')
          ->required('school_id_number', 'School ID number')->maxLength('school_id_number', 20, 'School ID number')
          ->password('password', 'password_confirm');
        $photos = Request::files('id_photo');
        if (count($photos) !== 1) {
            $v->add('id_photo', 'Upload one photo of your school ID (JPG or PNG).');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/register');
        }
        try {
            (new AccountService())->registerCustomer([
                'first_name'       => $v->value('first_name'),
                'last_name'        => $v->value('last_name'),
                'email'            => strtolower($v->value('email')),
                'phone'            => Validator::normalizePhone($v->value('phone')),
                'customer_type'    => $v->value('customer_type'),
                'school_id_number' => $v->value('school_id_number'),
                'password'         => (string) $_POST['password'],
            ], $photos[0]);
            (new AuthService())->login(strtolower($v->value('email')), (string) $_POST['password']);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/register');
        }
        $this->redirect('/', 'success', 'Your account is created. You can browse shops and fill your cart now; you can place orders once the admin verifies your school ID.');
    }

    public function showReset(): void
    {
        $token = Request::input('token');
        $user = (new AuthService())->userForToken($token);
        $this->render('auth/reset', ['title' => 'Set a new password', 'token' => $token, 'user' => $user]);
    }

    public function reset(): void
    {
        $token = Request::input('token');
        $v = (new Validator(Request::all()))->password('password', 'password_confirm');
        if ($v->fails()) {
            $this->back($v->errors(), null, '/reset-password?token=' . rawurlencode($token));
        }
        try {
            (new AuthService())->resetPassword($token, (string) $_POST['password']);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/reset-password?token=' . rawurlencode($token));
        }
        $this->redirect('/login', 'success', 'Your password is changed. Log in with the new password.');
    }
}
