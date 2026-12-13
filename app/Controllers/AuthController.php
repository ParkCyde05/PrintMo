<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\UserError;
use App\Core\Validator;
use App\Models\Users;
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
        $this->render('auth/login', ['title' => 'Sign in', 'bodyClass' => 'ep-portal ep-signin ep-glass', 'demo' => (new Users())->demoSignIns()]);
    }

    /** Portal sign-in pages (Figma "Admin Log-in" layout): name, lead line, and the sign-up link under the form. */
    private const PORTALS = [
        'customer' => ['Customer', 'Enter your credentials to order prints and track your orders.', ['New customer?', 'Create an account', '/register']],
        'merchant' => ['Merchant', 'Enter your credentials to manage your shop and its orders.', ['Own a print shop?', 'Register your shop', '/shop-register']],
        'admin' => ['Admin', 'Enter your credentials to access the admin dashboard.', null],
    ];

    /** /login/customer, opened by "As Customer" on /login. */
    public function showCustomerLogin(): void
    {
        $this->portal('customer');
    }

    /** /login/merchant, opened by "As Merchant" on /login (shop staff sign in here too). */
    public function showMerchantLogin(): void
    {
        $this->portal('merchant');
    }

    /** /admin/login (no link to it on /login). */
    public function showAdminLogin(): void
    {
        $this->portal('admin');
    }

    /** Each portal posts to login() with its as= value, so the wrong kind of account is turned away. */
    private function portal(string $as): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        [$name, $lead, $signup] = self::PORTALS[$as];
        $this->render('auth/portal', ['title' => $name . ' sign in', 'bodyClass' => 'ep-portal ep-glass', 'as' => $as, 'name' => $name, 'lead' => $lead, 'signup' => $signup]);
    }

    public function login(): void
    {
        $email = Request::input('email');
        $password = $_POST['password'] ?? '';
        if ($email === '' || !is_string($password) || $password === '') {
            $this->back([], 'Enter your email and password.', Request::backPath('/login'));
        }
        $as = Request::input('as');
        try {
            $user = (new AuthService())->login($email, $password, isset(AuthService::BUTTON_ROLES[$as]) ? $as : null);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), Request::backPath('/login'));
        }
        if (Request::input('remember') === '1') {
            Session::remember();
        }
        $this->redirect('/', 'success', 'Welcome back, ' . $user['first_name'] . '!');
    }

    /** "Forgot password?": the app sends no email, so the request goes to the admins, who make a reset code. */
    public function showForgot(): void
    {
        $this->render('auth/forgot', ['title' => 'Forgot password', 'bodyClass' => 'ep-portal ep-signin']);
    }

    /** Same answer for every email, so the page never shows which emails have an account. */
    public function forgot(): void
    {
        $account = self::account();
        if ($account === null) {
            $this->back(['account' => self::ACCOUNT_ERROR], null, '/forgot-password');
        }
        (new AuthService())->requestReset($account);
        Session::flash('old', ['account' => Request::input('account')]);   // fills the code page's first field
        $this->redirect('/reset-password', 'success', 'If an account uses that email or number, we sent its 6-digit code by email, and by text if it has a mobile number. Enter it here.');
    }

    private const ACCOUNT_ERROR = 'Enter your email, or a mobile number like 09171234567.';

    /** The typed email, or the mobile number as +639XXXXXXXXX; null if it is neither. */
    private static function account(): ?string
    {
        $account = trim(Request::input('account'));
        $phone = Validator::normalizePhone($account);
        return $phone ?? (filter_var($account, FILTER_VALIDATE_EMAIL) !== false && strlen($account) <= 255 ? $account : null);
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
        if (Request::input('accept_terms') !== '1') {
            $v->add('accept_terms', 'Accept the Terms and Conditions and the Privacy Policy to create an account.');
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
        $this->render('auth/reset', ['title' => 'Reset password', 'bodyClass' => 'ep-portal ep-signin']);
    }

    /** A malformed code is a field error and costs no try; only a well-formed wrong code counts. */
    public function reset(): void
    {
        $account = self::account();
        $code = preg_replace('/\s/', '', Request::input('code'));
        $v = (new Validator(Request::all()))->password('password', 'password_confirm');
        if ($account === null) {
            $v->add('account', self::ACCOUNT_ERROR);
        }
        if (!preg_match('/^\d{6}$/', $code)) {
            $v->add('code', 'Enter the 6-digit code we sent you.');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/reset-password');
        }
        try {
            (new AuthService())->resetWithCode($account, $code, (string) $_POST['password']);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/reset-password');
        }
        $this->redirect('/login', 'success', 'Your password is changed. Log in with the new password.');
    }
}
