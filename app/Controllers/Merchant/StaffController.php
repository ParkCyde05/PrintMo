<?php

declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Core\Validator;
use App\Models\Shops;
use App\Services\ShopService;

/** Shop staff accounts (M4-08). Staff process orders; they can't change the catalog or see earnings. */
final class StaffController extends Controller
{
    public function index(): void
    {
        $this->render('shop/staff', ['title' => 'Staff', 'staff' => (new Shops())->staff(Auth::shopId())]);
    }

    public function store(): void
    {
        $v = new Validator(Request::all());
        $v->required('first_name', 'First name')->maxLength('first_name', 50, 'First name')
          ->required('last_name', 'Last name')->maxLength('last_name', 50, 'Last name')
          ->required('email', 'Email')->email('email')
          ->phone('phone')
          ->password('password', 'password_confirm');
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/staff');
        }
        try {
            (new ShopService())->addStaff(Auth::shopId(), Auth::id(), [
                'first_name' => $v->value('first_name'),
                'last_name'  => $v->value('last_name'),
                'email'      => strtolower($v->value('email')),
                'phone'      => Validator::normalizePhone($v->value('phone')),
                'password'   => (string) $_POST['password'],
            ]);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/staff');
        }
        $this->redirect('/shop/staff', 'success', 'Staff account created. Give them the email and password you set.');
    }

    public function toggle(int $userId): void
    {
        try {
            $active = (new ShopService())->toggleStaff(Auth::shopId(), $userId);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/staff');
        }
        $this->redirect('/shop/staff', 'success', $active ? 'Staff account activated.' : 'Staff account deactivated.');
    }
}
