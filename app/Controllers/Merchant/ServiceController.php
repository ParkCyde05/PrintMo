<?php

declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Catalog;
use App\Models\Services;
use App\Models\Stock;

/**
 * Service registration and pricing (M5-01, M5-16): a service has one price
 * per paper size + paper type + color + sides.
 */
final class ServiceController extends Controller
{
    public function index(): void
    {
        $this->render('shop/services', [
            'title'      => 'Services & pricing',
            'services'   => (new Services())->forShop(Auth::shopId()),
            'categories' => (new Catalog())->categories(),
        ]);
    }

    public function store(): void
    {
        $shopId = Auth::shopId();
        $v = $this->serviceRules();
        $categoryId = Request::int('category_id');
        if ($categoryId === null || !(new Catalog())->categoryExists($categoryId)) {
            $v->add('category_id', 'Choose a category.');
        }
        if (!$v->fails() && (new Services())->nameExists($shopId, $v->value('service_name'))) {
            $v->add('service_name', 'You already have a service with this name.');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/services');
        }
        $id = (new Services())->create($shopId, $categoryId, $v->value('service_name'), $v->value('description') ?: null);
        $this->redirect('/shop/services/' . $id, 'success', 'Service added. Now add its prices.');
    }

    public function show(int $serviceId): void
    {
        $services = new Services();
        $service = $services->findForShop($serviceId, Auth::shopId()) ?? throw HttpException::notFound();
        $catalog = new Catalog();
        $this->render('shop/service', [
            'title'   => $service['service_name'],
            'service' => $service,
            'prices'  => $services->prices($serviceId),
            'sizes'   => $catalog->sizes(),
            'types'   => $catalog->types(),
        ]);
    }

    public function update(int $serviceId): void
    {
        $shopId = Auth::shopId();
        $services = new Services();
        $services->findForShop($serviceId, $shopId) ?? throw HttpException::notFound();
        $v = $this->serviceRules();
        if (!$v->fails() && $services->nameExists($shopId, $v->value('service_name'), $serviceId)) {
            $v->add('service_name', 'You already have a service with this name.');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/services/' . $serviceId);
        }
        $services->update($serviceId, $shopId, $v->value('service_name'), $v->value('description') ?: null, Request::input('is_available') === '1');
        $this->redirect('/shop/services/' . $serviceId, 'success', 'Service saved.');
    }

    /** New price option. Its paper gets a stock row (0 sheets) so it shows on the stock page. */
    public function addPrice(int $serviceId): void
    {
        $shopId = Auth::shopId();
        $services = new Services();
        $services->findForShop($serviceId, $shopId) ?? throw HttpException::notFound();
        $v = (new Validator(Request::all()))
            ->in('color_mode', ['bw', 'color'], 'Color mode')
            ->in('sides', ['single', 'double'], 'Sides')
            ->money('price_per_page', 'Price per page');
        $sizeId = Request::int('paper_size_id');
        $typeId = Request::int('paper_type_id');
        if ($sizeId === null || $typeId === null || !(new Catalog())->paperExists($sizeId, $typeId)) {
            $v->add('paper_size_id', 'Choose a paper size and type.');
        }
        if (!$v->fails() && $services->priceExists($serviceId, $sizeId, $typeId, $v->value('color_mode'), $v->value('sides'))) {
            $v->add('paper_size_id', 'This service already has a price for that paper, color and sides. Edit it in the table.');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/services/' . $serviceId);
        }
        Database::transaction(function () use ($services, $serviceId, $sizeId, $typeId, $v, $shopId): void {
            $services->addPrice($serviceId, $sizeId, $typeId, $v->value('color_mode'), $v->value('sides'), $v->value('price_per_page'));
            (new Stock())->ensureRow($shopId, $sizeId, $typeId);
        });
        $this->redirect('/shop/services/' . $serviceId, 'success', 'Price added. Make sure you have stock for this paper.');
    }

    public function updatePrice(int $priceId): void
    {
        $v = (new Validator(Request::all()))->money('price_per_page', 'Price per page');
        $serviceId = Request::int('service_id') ?? 0;
        if ($v->fails()) {
            $this->back($v->errors(), $v->errors()['price_per_page'], '/shop/services/' . $serviceId);
        }
        $matched = (new Services())->updatePrice($priceId, Auth::shopId(), $v->value('price_per_page'), Request::input('is_available') === '1');
        if ($matched === 0) {
            throw HttpException::notFound();
        }
        $this->redirect('/shop/services/' . $serviceId, 'success', 'Price saved.');
    }

    private function serviceRules(): Validator
    {
        return (new Validator(Request::all()))
            ->required('service_name', 'Service name')->maxLength('service_name', 100, 'Service name')
            ->maxLength('description', 500, 'Description');
    }
}
