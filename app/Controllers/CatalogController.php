<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Models\Catalog;
use App\Models\Favorites;
use App\Models\Finishings;
use App\Models\Services;
use App\Models\Shops;

/** What customers browse: shops, a shop's services, one service's options (Module 5 + M8-03). */
final class CatalogController extends Controller
{
    public function shops(): void
    {
        $search = mb_substr(Request::input('q'), 0, 100);
        $categoryId = Request::int('category');
        $shops = (new Shops())->listForCustomers($search);
        if ($categoryId !== null) {
            $withCategory = (new Services())->shopIdsWithCategory($categoryId);
            $shops = array_values(array_filter($shops, fn (array $s): bool => in_array((int) $s['shop_id'], $withCategory, true)));
        }
        $this->render('catalog/shops', [
            'title'      => 'Printing shops',
            'shops'      => $shops,
            'search'     => $search,
            'categoryId' => $categoryId,
            'categories' => (new Catalog())->categories(),
        ]);
    }

    public function shop(int $shopId): void
    {
        $shop = (new Shops())->findVisible($shopId) ?? throw HttpException::notFound();
        $this->render('catalog/shop', [
            'title'     => $shop['shop_name'],
            'shop'      => $shop,
            'hours'     => (new Shops())->hours($shopId),
            'services'  => (int) $shop['is_temporarily_closed'] === 1 ? [] : (new Services())->orderableForShop($shopId),
            'finishing' => (new Finishings())->forShop($shopId, true),
            'favorites' => Auth::role() === 'customer' ? (new Favorites())->serviceIds(Auth::id()) : [],
        ]);
    }
}
