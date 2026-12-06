<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\UserError;
use App\Core\Validator;
use App\Models\ActivityLogs;
use App\Models\CustomerProfiles;
use App\Services\AccountService;
use App\Services\AuthService;

/**
 * Profile page for every role (name, phone, password). Customers also see
 * their school ID status here (M1-04, M1-05, M1-06, M1-08, M1-10).
 * Merchant profile management (M4-02) uses the same page.
 */
final class ProfileController extends Controller
{
    public function show(): void
    {
        $profile = Auth::role() === 'customer' ? (new CustomerProfiles())->find(Auth::id()) : null;
        $this->render('profile/show', [
            'title'   => 'Profile',
            'user'    => Auth::user(),
            'profile' => $profile,
            'types'   => AuthController::CUSTOMER_TYPES,
        ]);
    }

    public function update(): void
    {
        $v = new Validator(Request::all());
        $v->required('first_name', 'First name')->maxLength('first_name', 50, 'First name')
          ->required('last_name', 'Last name')->maxLength('last_name', 50, 'Last name')
          ->phone('phone');
        if ($v->fails()) {
            $this->back($v->errors(), null, '/profile');
        }
        (new AccountService())->updateProfile(Auth::id(), $v->value('first_name'), $v->value('last_name'), Validator::normalizePhone($v->value('phone')));
        $this->redirect('/profile', 'success', 'Profile saved.');
    }

    public function password(): void
    {
        $v = (new Validator(Request::all()))->password('password', 'password_confirm');
        $current = $_POST['current_password'] ?? '';
        if ($v->fails() || !is_string($current)) {
            $this->back($v->errors(), null, '/profile');
        }
        try {
            (new AuthService())->changePassword(Auth::id(), $current, (string) $_POST['password']);
        } catch (UserError $e) {
            $this->back(['current_password' => $e->getMessage()], null, '/profile');
        }
        Session::regenerate();
        $this->redirect('/profile', 'success', 'Password changed.');
    }

    /** Customer sends a new school ID photo (and type/number). */
    public function schoolId(): void
    {
        $this->requireCustomer();
        $v = new Validator(Request::all());
        $v->in('customer_type', AuthController::CUSTOMER_TYPES, 'Customer type')
          ->required('school_id_number', 'School ID number')->maxLength('school_id_number', 20, 'School ID number');
        $photos = Request::files('id_photo');
        if (count($photos) !== 1) {
            $v->add('id_photo', 'Upload one photo of your school ID (JPG or PNG).');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/profile');
        }
        try {
            (new AccountService())->resubmitSchoolId(Auth::id(), $v->value('customer_type'), $v->value('school_id_number'), $photos[0]);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/profile');
        }
        $this->redirect('/profile', 'success', 'School ID sent. The admin will review it.');
    }

    /** Account history (M1-10). */
    public function history(): void
    {
        $this->render('profile/history', [
            'title' => 'Account history',
            'logs'  => (new ActivityLogs())->forUser(Auth::id()),
        ]);
    }

    private function requireCustomer(): void
    {
        if (Auth::role() !== 'customer') {
            $this->redirect('/profile', 'warning', 'Only customer accounts have a school ID.');
        }
    }
}
