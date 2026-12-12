<?php

declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Core\Validator;
use App\Models\Catalog;
use App\Models\Stock;
use App\Services\StockService;

/** Inventory availability monitoring (M5-17). Staff may look; only the merchant changes stock. */
final class StockController extends Controller
{
    public function index(): void
    {
        $shopId = Auth::shopId();
        $stock = new Stock();
        $catalog = new Catalog();
        $this->render('shop/stock', [
            'title'    => 'Inventory',
            'rows'     => $stock->forShop($shopId),
            'ledger'   => $stock->ledger($shopId),
            'sizes'    => $catalog->sizes(),
            'types'    => array_filter($catalog->types(), static fn (array $t): bool => (int) $t['is_paper'] === 1),
            'canEdit'  => Auth::role() === 'merchant',
        ]);
    }

    public function adjust(): void
    {
        $v = (new Validator(Request::all()))
            ->intRange('change_sheets', -StockService::MAX_CHANGE, StockService::MAX_CHANGE, 'Change')
            ->required('reason', 'Reason')->maxLength('reason', 255, 'Reason');
        [$sizeId, $typeId] = $this->paper($v);
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/stock');
        }
        try {
            (new StockService())->adjust(Auth::shopId(), $sizeId, $typeId, (int) $v->value('change_sheets'), $v->value('reason'), Auth::id());
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/stock');
        }
        $this->redirect('/shop/stock', 'success', 'Stock updated.');
    }

    public function threshold(): void
    {
        $v = (new Validator(Request::all()))->intRange('low_stock_threshold', 0, 1000000, 'Low-stock warning');
        [$sizeId, $typeId] = $this->paper($v);
        if ($v->fails()) {
            $this->back([], implode(' ', $v->errors()), '/shop/stock');
        }
        (new Stock())->setThreshold(Auth::shopId(), $sizeId, $typeId, (int) $v->value('low_stock_threshold'));
        $this->redirect('/shop/stock', 'success', 'Low-stock warning level saved.');
    }

    /** The paper size + type from the form, checked against the fixed lists. */
    private function paper(Validator $v): array
    {
        $sizeId = Request::int('paper_size_id');
        $typeId = Request::int('paper_type_id');
        if ($sizeId === null || $typeId === null || !(new Catalog())->paperExists($sizeId, $typeId)) {
            $v->add('paper_size_id', 'Choose a paper size and type.');
        }
        return [(int) $sizeId, (int) $typeId];
    }
}
