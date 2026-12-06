<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Carts;
use App\Models\CustomerProfiles;
use App\Models\Documents;
use App\Models\Finishings;
use App\Models\Services;
use App\Services\CartService;
use App\Services\DocumentService;

/** Configure an item, and the cart itself (Module 8). */
final class CartController extends Controller
{
    /** M8-03: choose the file, pages, option, copies and finishing for one service. */
    public function configure(int $serviceId): void
    {
        $options = (new Services())->orderableOptions($serviceId);
        if ($options === []) {
            throw HttpException::notFound();   // unknown, or can't be ordered right now
        }
        $service = $options[0];
        $cart = (new Carts())->forCustomer(Auth::id());
        $this->render('cart/configure', [
            'title'     => $service['service_name'],
            'service'   => $service,
            'options'   => $options,
            'documents' => $service['input_mode'] === 'no_file' ? [] : (new Documents())->printableForOwner(Auth::id(), $service['input_mode'] === 'image_only'),
            'finishing' => (new Finishings())->forShop((int) $service['shop_id'], true),
            'otherShop' => $cart !== null && (int) $cart['shop_id'] !== (int) $service['shop_id'] ? $cart['shop_name'] : null,
            'maxMb'     => intdiv((int) Config::get('uploads.max_file_bytes', 20 * 1024 * 1024), 1024 * 1024),
        ]);
    }

    public function add(): void
    {
        $back = '/services/' . (Request::int('service_id') ?? 0);
        $input = $this->input();
        $uploadedId = null;
        try {
            $uploadedId = $this->uploadedDocument();
            $input['document_id'] = $uploadedId ?? $input['document_id'];
            (new CartService())->add(Auth::id(), $input);
        } catch (UserError $e) {
            $this->back([], $e->getMessage() . ($uploadedId !== null ? ' Your file was saved in My files: choose it from the list.' : ''), $back);
        }
        $this->redirect('/cart', 'success', 'Added to your cart.');
    }

    public function index(): void
    {
        $profile = (new CustomerProfiles())->find(Auth::id());
        $summary = (new CartService())->summary(Auth::id(), $profile);
        $options = [];
        foreach ($summary['items'] ?? [] as $item) {
            $options[$item['service_id']] ??= (new Services())->orderableOptions((int) $item['service_id']);
        }
        $this->render('cart/index', [
            'title'     => 'Cart',
            'summary'   => $summary,
            'options'   => $options,
            'finishing' => $summary === null ? [] : (new Finishings())->forShop((int) $summary['cart']['shop_id'], true),
            'documents' => $summary === null ? [] : (new Documents())->printableForOwner(Auth::id(), false),
        ]);
    }

    public function update(int $itemId): void
    {
        try {
            (new CartService())->update(Auth::id(), $itemId, $this->input());
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/cart');
        }
        $this->redirect('/cart', 'success', 'Item updated.');
    }

    public function file(int $itemId): void
    {
        try {
            $documentId = $this->uploadedDocument() ?? Request::int('document_id');
            (new CartService())->replaceFile(Auth::id(), $itemId, $documentId);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/cart');
        }
        $this->redirect('/cart', 'success', 'File replaced. The item now prints all pages of the new file.');
    }

    public function delete(int $itemId): void
    {
        try {
            (new CartService())->remove(Auth::id(), $itemId);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/cart');
        }
        $this->redirect('/cart', 'success', 'Item removed.');
    }

    public function clear(): void
    {
        (new CartService())->clear(Auth::id());
        $this->redirect('/cart', 'success', 'Your cart is empty.');
    }

    private function input(): array
    {
        return [
            'service_price_id' => Request::int('service_price_id'),
            'document_id'      => Request::int('document_id'),
            'typed_pages'      => Request::int('typed_pages'),
            'page_selection'   => Request::input('page_selection'),
            'copies'           => Request::int('copies'),
            'finishing'        => Request::intList('finishing'),
        ];
    }

    /** A new file sent with the form ("file" field) is saved to My files first; returns its id, or null. */
    private function uploadedDocument(): ?int
    {
        $upload = Request::files('file');
        if ($upload === []) {
            return null;
        }
        return (int) (new DocumentService())->saveOne($upload[0], Auth::id())['document_id'];
    }
}
