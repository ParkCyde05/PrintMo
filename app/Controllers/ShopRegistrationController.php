<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\AuthService;
use App\Services\ShopService;

/** Printing shop registration (M4-01): a merchant account and a pending shop. */
final class ShopRegistrationController extends Controller
{
    public function show(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('shop/register', ['title' => 'Register your printing shop']);
    }

    public function store(): void
    {
        $v = new Validator(Request::all());
        $v->required('first_name', 'First name')->maxLength('first_name', 50, 'First name')
          ->required('last_name', 'Last name')->maxLength('last_name', 50, 'Last name')
          ->required('email', 'Email')->email('email')
          ->phone('phone')
          ->password('password', 'password_confirm')
          ->required('permit_number', 'Business permit number')->maxLength('permit_number', 50, 'Business permit number');
        self::shopRules($v);
        $permits = Request::files('permit_photo');
        if (count($permits) !== 1) {
            $v->add('permit_photo', 'Upload one photo of your business permit (JPG or PNG).');
        }
        if (Request::input('accept_terms') !== '1') {
            $v->add('accept_terms', 'Accept the Terms and Conditions and the Privacy Policy to create an account.');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop-register');
        }
        $email = strtolower($v->value('email'));
        try {
            (new ShopService())->register(
                [
                    'first_name' => $v->value('first_name'),
                    'last_name'  => $v->value('last_name'),
                    'email'      => $email,
                    'phone'      => Validator::normalizePhone($v->value('phone')),
                    'password'   => (string) $_POST['password'],
                ],
                self::shopData($v) + ['permit_number' => $v->value('permit_number')],
                $permits[0]
            );
            (new AuthService())->login($email, (string) $_POST['password']);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop-register');
        }
        $this->redirect('/shop/status', 'success', 'Your shop is registered. The admin will check your business permit.');
    }

    /** Rules shared by the sign-up form and the shop details form. */
    public static function shopRules(Validator $v): Validator
    {
        return $v->required('shop_name', 'Shop name')->maxLength('shop_name', 100, 'Shop name')
            ->maxLength('description', 500, 'Description')
            ->required('contact_number', 'Contact number')->phone('contact_number')
            ->required('address_line', 'Street address')->maxLength('address_line', 150, 'Street address')
            ->required('barangay', 'Barangay')->maxLength('barangay', 100, 'Barangay')
            ->required('city', 'City')->maxLength('city', 100, 'City')
            ->maxLength('landmark', 150, 'Landmark')
            ->url('maps_url', 'Map link')->maxLength('maps_url', 500, 'Map link');
    }

    /** The checked shop fields, with empty optional fields as NULL. */
    public static function shopData(Validator $v): array
    {
        $optional = static fn (string $field): ?string => $v->value($field) === '' ? null : $v->value($field);
        return [
            'shop_name'      => $v->value('shop_name'),
            'description'    => $optional('description'),
            'contact_number' => Validator::normalizePhone($v->value('contact_number')),
            'address_line'   => $v->value('address_line'),
            'barangay'       => $v->value('barangay'),
            'city'           => $v->value('city'),
            'landmark'       => $optional('landmark'),
            'maps_url'       => $optional('maps_url'),
        ];
    }
}
