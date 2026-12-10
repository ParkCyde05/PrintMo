<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Catalog;
use App\Models\Shops;

final class HomeController extends Controller
{
    public function index(): void
    {
        // Shop people and the admin have their own start page.
        match (Auth::role()) {
            'merchant', 'shop_staff' => $this->redirect('/shop/dashboard'),
            'admin'                  => $this->redirect('/admin/overview'),
            default                  => null,
        };
        $this->render('home/index', [
            'title'      => '',
            'shops'      => array_slice((new Shops())->listForCustomers(), 0, 6),
            'categories' => (new Catalog())->categories(),
        ]);
    }

    public function terms(): void
    {
        $this->render('pages/terms', ['title' => 'Terms and Conditions']);
    }

    public function privacy(): void
    {
        $this->render('pages/privacy', ['title' => 'Privacy Policy']);
    }
}
