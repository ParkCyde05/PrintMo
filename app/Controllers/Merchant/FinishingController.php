<?php

declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Finishings;

/** Binding, lamination and other finishing options (M5-09, M5-10). */
final class FinishingController extends Controller
{
    public const KINDS = ['binding', 'lamination', 'other'];
    public const UNITS = ['per_copy' => 'per copy', 'per_sheet' => 'per sheet'];

    public function index(): void
    {
        $this->render('shop/finishing', [
            'title'   => 'Finishing options',
            'options' => (new Finishings())->forShop(Auth::shopId()),
            'kinds'   => self::KINDS,
            'units'   => self::UNITS,
        ]);
    }

    public function store(): void
    {
        $shopId = Auth::shopId();
        $v = $this->rules();
        if (!$v->fails() && (new Finishings())->nameExists($shopId, $v->value('option_name'))) {
            $v->add('option_name', 'You already have an option with this name.');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/finishing');
        }
        (new Finishings())->create($shopId, $this->data($v));
        $this->redirect('/shop/finishing', 'success', 'Finishing option added.');
    }

    public function update(int $optionId): void
    {
        $shopId = Auth::shopId();
        $v = $this->rules();
        if (!$v->fails() && (new Finishings())->nameExists($shopId, $v->value('option_name'), $optionId)) {
            $v->add('option_name', 'You already have an option with this name.');
        }
        if ($v->fails()) {
            $this->back([], implode(' ', $v->errors()), '/shop/finishing');
        }
        $data = $this->data($v) + ['is_available' => Request::input('is_available') === '1' ? 1 : 0];
        if ((new Finishings())->update($optionId, $shopId, $data) === 0) {
            throw HttpException::notFound();
        }
        $this->redirect('/shop/finishing', 'success', 'Finishing option saved.');
    }

    private function rules(): Validator
    {
        return (new Validator(Request::all()))
            ->required('option_name', 'Name')->maxLength('option_name', 60, 'Name')
            ->in('kind', self::KINDS, 'Kind')
            ->in('price_unit', array_keys(self::UNITS), 'Price unit')
            ->money('unit_price', 'Price')
            ->intRange('extra_minutes', 0, 1440, 'Extra minutes');
    }

    private function data(Validator $v): array
    {
        return [
            'option_name'   => $v->value('option_name'),
            'kind'          => $v->value('kind'),
            'price_unit'    => $v->value('price_unit'),
            'unit_price'    => $v->value('unit_price'),
            'extra_minutes' => (int) $v->value('extra_minutes'),
        ];
    }
}
