<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;
use App\Models\Carts;
use App\Models\Documents;
use App\Models\Finishings;
use App\Models\Services;
use App\Models\Shops;

/**
 * The cart (Module 8): one cart per customer and shop, each checked out as
 * its own order. Items are priced again on every view with today's prices
 * (PricingService).
 */
final class CartService
{
    public const MAX_COPIES = 100;

    private Carts $carts;

    public function __construct()
    {
        $this->carts = new Carts();
    }

    /**
     * Adds one configured item. $input: service_price_id, document_id,
     * typed_pages, page_selection, copies, finishing (ids), all from the request.
     */
    public function add(int $customerId, array $input): void
    {
        $option = $this->option($input['service_price_id']);
        Database::transaction(function () use ($customerId, $input, $option): void {
            $cart = $this->carts->open($customerId, (int) $option['shop_id']);
            $itemId = $this->carts->addItem((int) $cart['cart_id'], $this->itemFields($customerId, $option, $input));
            $this->carts->setFinishings($itemId, $this->finishingIds((int) $option['shop_id'], $input['finishing']));
            $this->checkPaper($cart, $option);
        });
    }

    /** Changes the option (same service), pages, copies and finishing of an item. The file stays. */
    public function update(int $customerId, int $itemId, array $input): void
    {
        Database::transaction(function () use ($customerId, $itemId, $input): void {
            [$cart, $item] = $this->lockedItem($customerId, $itemId);
            $option = $this->option($input['service_price_id']);
            if ((int) $option['service_id'] !== (int) $item['service_id']) {
                throw new UserError('Choose an option of the same service.');
            }
            $input['document_id'] = $item['document_id'] === null ? null : (int) $item['document_id'];
            $this->carts->updateItem($itemId, $this->itemFields($customerId, $option, $input));
            $this->carts->setFinishings($itemId, $this->finishingIds((int) $option['shop_id'], $input['finishing']));
            $this->checkPaper($cart, $option);
        });
    }

    /** Puts another of the customer's files in an item. The page selection goes back to all pages. */
    public function replaceFile(int $customerId, int $itemId, ?int $documentId): void
    {
        Database::transaction(function () use ($customerId, $itemId, $documentId): void {
            [$cart, $item] = $this->lockedItem($customerId, $itemId);
            if ($item['input_mode'] === 'no_file') {
                throw new UserError('This service has no file: you bring the original to the shop.');
            }
            $document = $this->document($customerId, $documentId, $item['input_mode']);
            $this->carts->updateItem($itemId, [
                'service_price_id' => $item['service_price_id'],
                'document_id'      => (int) $document['document_id'],
                'page_selection'   => null,
                'typed_pages'      => null,
                'copies'           => $item['copies'],
            ]);
            $this->checkPaper($cart, $item);
        });
    }

    public function remove(int $customerId, int $itemId): void
    {
        $item = $this->carts->findItem($itemId, $customerId) ?? throw new UserError('Cart item not found.');
        $this->carts->deleteItem($itemId, (int) $item['cart_id']);
    }

    /** Removes the customer's cart at one shop; the other shops' carts stay. */
    public function clear(int $customerId, int $shopId): void
    {
        $cart = $this->carts->forShop($customerId, $shopId);
        if ($cart !== null) {
            $this->carts->delete((int) $cart['cart_id']);
        }
    }

    /** The cart page: one quote per shop the customer has items from. */
    public function summaries(int $customerId, array $profile): array
    {
        return array_map(fn (array $cart): array => $this->quote($cart, $profile), $this->carts->allForCustomer($customerId));
    }

    /** One shop's cart for checkout: priced items, totals with the customer's discount, estimate, and what blocks checkout. */
    public function summary(int $customerId, int $shopId, array $profile): ?array
    {
        $cart = $this->carts->forShop($customerId, $shopId);
        return $cart === null ? null : $this->quote($cart, $profile);
    }

    /**
     * Prices a cart with today's prices. Used by the cart page and, under the
     * cart lock, by checkout. 'problems' lists everything that blocks checkout.
     */
    public function quote(array $cart, array $profile): array
    {
        $items = $this->carts->items((int) $cart['cart_id']);
        $finishings = $this->carts->finishings((int) $cart['cart_id']);
        $paper = [];
        $lineCents = [];
        $printed = 0;
        $extraMinutes = 0;
        foreach ($items as &$item) {
            $item['finishings'] = $finishings[(int) $item['cart_item_id']] ?? [];
            $item['problems'] = [];
            if ($item['typed_pages'] !== null) {
                $selected = (int) $item['typed_pages'];
            } else {
                try {
                    $selected = PageRange::count($item['page_selection'], (int) $item['page_count']);
                } catch (UserError) {
                    $selected = (int) $item['page_count'];
                    $item['problems'][] = 'The page selection does not fit this file any more. Edit the item.';
                }
            }
            if ((int) $item['orderable'] !== 1) {
                $item['problems'][] = 'This option can\'t be ordered right now. Choose another option or remove the item.';
            }
            if ($item['file_deleted_at'] !== null) {
                $item['problems'][] = 'The file was deleted. Replace it with another file.';
            }
            foreach ($item['finishings'] as $f) {
                if ((int) $f['is_available'] !== 1) {
                    $item['problems'][] = $f['option_name'] . ' is no longer offered. Edit the item.';
                }
            }
            $item['selected_pages'] = $selected;
            $item['pages_verified'] = $item['typed_pages'] === null && (int) $item['page_count_verified'] === 1;   // photocopies and scans: never
            $item['price'] = PricingService::item($selected, (int) $item['copies'], $item['sides'], $item['price_per_page'], $item['finishings']);
            $lineCents[] = $item['price']['line_cents'];
            $printed += $item['price']['printed_pages'];
            $extraMinutes += array_sum(array_map('intval', array_column($item['finishings'], 'extra_minutes')));
            if ((int) $item['is_paper'] === 1) {   // a scan's PDF file takes no paper
                $key = $item['paper_size_id'] . '-' . $item['paper_type_id'];
                $paper[$key] ??= ['name' => $item['size_name'] . ' ' . $item['type_name'], 'needed' => 0, 'on_hand' => (int) $item['sheets_on_hand']];
                $paper[$key]['needed'] += $item['price']['sheets_used'];
            }
        }
        unset($item);

        $problems = [];
        foreach ($paper as $p) {
            if ($p['needed'] > $p['on_hand']) {
                $problems[] = sprintf('Not enough paper: your cart needs %d sheets of %s, the shop has %d.', $p['needed'], $p['name'], $p['on_hand']);
            }
        }
        if (array_filter($items, fn (array $i): bool => $i['problems'] !== []) !== []) {
            $problems[] = 'Fix the items marked in red.';
        }
        if ($profile['verification_status'] !== 'verified') {
            $problems[] = 'Your school ID is not verified yet. You can fill your cart, but you can check out only after the admin verifies it.';
        }
        $discountPct = PricingService::discountPct($cart, $profile['customer_type']);
        $minutes = EstimateService::minutes($cart, $printed, $extraMinutes);
        $totals = PricingService::totals($lineCents, $discountPct);
        return [
            'cart'          => $cart,
            'items'         => $items,
            'paper'         => $paper,
            'problems'      => $problems,
            'customer_type' => $profile['customer_type'],
            'discount_pct'  => $discountPct,
            'totals'        => $totals,
            'gcash_fee_pct'   => $cart['gcash_fee_pct'],   // added at checkout only if the customer pays by GCash
            'gcash_fee_cents' => PricingService::gcashFee($totals['total_cents'], $cart['gcash_fee_pct']),
            'ready_at'      => EstimateService::readyAt($minutes, (new Shops())->hours((int) $cart['shop_id']), new \DateTimeImmutable()),
        ];
    }

    // ----- checks ---------------------------------------------------------------

    /** [the item's cart locked FOR UPDATE, the item]: the lock keeps an edit and that shop's checkout apart. */
    private function lockedItem(int $customerId, int $itemId): array
    {
        $item = $this->carts->findItem($itemId, $customerId) ?? throw new UserError('Cart item not found.');
        $cart = $this->carts->forShop($customerId, (int) $item['shop_id'], true) ?? throw new UserError('Cart item not found.');
        return [$cart, $this->carts->findItem($itemId, $customerId) ?? throw new UserError('Cart item not found.')];   // read again under the lock
    }

    private function option(?int $servicePriceId): array
    {
        if ($servicePriceId === null) {
            throw new UserError('Choose the paper size, type, color and sides.');
        }
        return (new Services())->orderableOption($servicePriceId)
            ?? throw new UserError('This option can\'t be ordered right now. Choose another one.');
    }

    /** The cart_items columns, checked against the option's input mode. */
    private function itemFields(int $customerId, array $option, array $input): array
    {
        $copies = $input['copies'];
        if ($copies === null || $copies < 1 || $copies > self::MAX_COPIES) {
            throw new UserError('Copies: enter 1 to ' . self::MAX_COPIES . '.');
        }
        $fields = ['service_price_id' => (int) $option['service_price_id'], 'copies' => $copies, 'document_id' => null, 'typed_pages' => null, 'page_selection' => null];
        if ($option['input_mode'] === 'no_file') {
            $typed = $input['typed_pages'];
            if ($typed === null || $typed < 1 || $typed > DocumentService::MAX_TYPED_PAGES) {
                throw new UserError('Enter the number of pages of your original, 1 to ' . DocumentService::MAX_TYPED_PAGES . '.');
            }
            return ['typed_pages' => $typed] + $fields;
        }
        $document = $this->document($customerId, $input['document_id'], $option['input_mode']);
        $selection = $option['input_mode'] === 'image_only' ? null : PageRange::normalize($input['page_selection']);
        PageRange::count($selection, (int) $document['page_count']);   // throws if it does not fit the file
        return ['document_id' => (int) $document['document_id'], 'page_selection' => $selection] + $fields;
    }

    /** A file of this customer that still exists, and a photo for photo printing. */
    private function document(int $customerId, ?int $documentId, string $inputMode): array
    {
        $document = $documentId === null ? null : (new Documents())->findOwned($documentId, $customerId);
        if ($document === null || $document['file_deleted_at'] !== null) {
            throw new UserError('Choose one of your files, or upload a new one.');
        }
        if ($inputMode === 'image_only' && !in_array($document['file_type'], ['jpg', 'png'], true)) {
            throw new UserError('Photo printing needs a JPG or PNG photo.');
        }
        return $document;
    }

    /** Every chosen finishing option must be an available option of this shop. */
    private function finishingIds(int $shopId, array $ids): array
    {
        if (count((new Finishings())->availableByIds($shopId, $ids)) !== count($ids)) {
            throw new UserError('A finishing option you chose is not offered any more.');
        }
        return $ids;
    }

    /** After a change: the cart must not need more of this paper than the shop has. */
    private function checkPaper(array $cart, array $option): void
    {
        $items = $this->carts->items((int) $cart['cart_id']);
        $needed = 0;
        $onHand = 0;
        $name = '';
        foreach ($items as $item) {
            if ((int) $item['paper_size_id'] !== (int) $option['paper_size_id'] || (int) $item['paper_type_id'] !== (int) $option['paper_type_id']
                || (int) $item['is_paper'] !== 1) {
                continue;
            }
            $pages = $item['typed_pages'] ?? PageRange::count($item['page_selection'], (int) $item['page_count']);
            $needed += PricingService::item((int) $pages, (int) $item['copies'], $item['sides'], $item['price_per_page'], [])['sheets_used'];
            $onHand = (int) $item['sheets_on_hand'];
            $name = $item['size_name'] . ' ' . $item['type_name'];
        }
        if ($needed > $onHand) {
            throw new UserError(sprintf('Not enough paper: your cart would need %d sheets of %s, the shop has %d.', $needed, $name, $onHand));
        }
    }
}
