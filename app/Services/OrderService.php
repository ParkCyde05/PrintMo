<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Money;
use App\Core\UserError;
use App\Models\Carts;
use App\Models\CustomerProfiles;
use App\Models\Finishings;
use App\Models\Orders;
use App\Models\Services;
use App\Models\Shops;

/**
 * Checkout and the order lifecycle (design 6 and 7). Every change runs in one
 * transaction with the order row locked, moves the status only from the
 * expected value, writes the history row and sends the notifications.
 */
final class OrderService
{
    /** The shop's forward steps. Cancelling and "unclaimed" are separate. */
    public const NEXT = [
        'pending'          => 'confirmed',
        'confirmed'        => 'printing',
        'printing'         => 'ready_for_pickup',
        'ready_for_pickup' => 'completed',
    ];

    public const PICKUP_DAYS = 3;
    public const MAX_PAGES = 65535;   // order_items.selected_pages SMALLINT UNSIGNED
    public const CUSTOMER_CANCEL_NOTE = 'Cancelled by customer';

    private Orders $orders;
    private NotificationService $notify;

    public function __construct()
    {
        $this->orders = new Orders();
        $this->notify = new NotificationService();
    }

    // ----- rules (pure, unit-tested) ------------------------------------------------

    /** Customer: while pending or confirmed. Shop: any time before ready for pickup (design 5). */
    public static function canCancel(string $status, string $by): bool
    {
        return match ($by) {
            'customer' => in_array($status, ['pending', 'confirmed'], true),
            'shop'     => in_array($status, ['pending', 'confirmed', 'printing'], true),
            default    => false,
        };
    }

    /** Paper goes back only when a confirmed order is cancelled; during printing it may be used already. */
    public static function restoresPaper(string $status): bool
    {
        return $status === 'confirmed';
    }

    // ----- checkout (design 7) ---------------------------------------------------------

    /**
     * Turns the cart into an order. $expectedTotalCents and $expectedFeePct: the total
     * (before any GCash fee) and the GCash fee rate the customer saw on the review page;
     * if either changed since, nothing is ordered. Returns the new order row.
     */
    public function checkout(int $customerId, ?int $expectedTotalCents, ?string $paymentMethod, ?string $expectedFeePct = null): array
    {
        if (!isset(PaymentService::METHODS[(string) $paymentMethod])) {
            throw new UserError('Choose how you will pay at pickup: cash or GCash.');
        }
        $orderId = Database::transaction(function () use ($customerId, $expectedTotalCents, $paymentMethod, $expectedFeePct): int {
            $carts = new Carts();
            $cart = $carts->forCustomer($customerId, true) ?? throw new UserError('Your cart is empty.');
            $profile = (new CustomerProfiles())->find($customerId) ?? throw new UserError('Only customers can check out.');
            $quote = (new CartService())->quote($cart, $profile);
            if ($quote['items'] === []) {
                throw new UserError('Your cart is empty.');
            }
            if ($quote['problems'] !== []) {
                throw new UserError(implode(' ', $quote['problems']));
            }
            $totals = $quote['totals'];
            if (($expectedTotalCents !== null && $expectedTotalCents !== $totals['total_cents'])
                || ($expectedFeePct !== null && $expectedFeePct !== $quote['gcash_fee_pct'])) {
                throw new UserError('The shop changed a price or option while you were checking out. Check the new total, then place the order again.');
            }
            $feeCents = $paymentMethod === 'gcash' ? $quote['gcash_fee_cents'] : 0;

            $orderId = $this->orders->create([
                'customer_user_id'   => $customerId,
                'shop_id'            => (int) $cart['shop_id'],
                'customer_type'      => $quote['customer_type'],
                'discount_pct'       => $quote['discount_pct'],
                'commission_pct'     => (string) Config::get('orders.commission_pct', '0.00'),
                'gcash_fee_pct'      => $quote['gcash_fee_pct'],
                'subtotal'           => Money::toDecimal($totals['subtotal_cents']),
                'discount_amount'    => Money::toDecimal($totals['discount_cents']),
                'gcash_fee_amount'   => Money::toDecimal($feeCents),
                'total_amount'       => Money::toDecimal($totals['total_cents'] + $feeCents),
                'estimated_ready_at' => $quote['ready_at']->format('Y-m-d H:i:s'),
                'payment_method'     => $paymentMethod,
            ]);
            foreach ($quote['items'] as $item) {
                $price = $item['price'];
                $itemId = $this->orders->addItem($orderId, [
                    'service_id'      => (int) $item['service_id'],
                    'service_name'    => $item['service_name'],
                    'document_id'     => $item['document_id'] === null ? null : (int) $item['document_id'],
                    'paper_size_id'   => (int) $item['paper_size_id'],
                    'paper_type_id'   => (int) $item['paper_type_id'],
                    'color_mode'      => $item['color_mode'],
                    'sides'           => $item['sides'],
                    'page_selection'  => $item['page_selection'],
                    'selected_pages'  => $item['selected_pages'],
                    'pages_verified'  => $item['pages_verified'],
                    'copies'          => (int) $item['copies'],
                    'printed_pages'   => $price['printed_pages'],
                    'sheets_used'     => $price['sheets_used'],
                    'price_per_page'  => $item['price_per_page'],
                    'finishing_total' => Money::toDecimal($price['finishing_cents']),
                    'line_total'      => Money::toDecimal($price['line_cents']),
                ]);
                foreach ($price['finishings'] as $f) {
                    $this->orders->addItemFinishing($itemId, $f + ['amount' => Money::toDecimal($f['amount_cents'])]);
                }
            }
            $number = OrderNumber::format($orderId, new \DateTimeImmutable());
            $this->orders->setNumber($orderId, $number);
            $this->orders->addHistory($orderId, null, 'pending', $customerId, null);
            $carts->delete((int) $cart['cart_id']);

            $total = peso(Money::toDecimal($totals['total_cents']));
            $this->notify->notify($customerId, 'order_placed', 'Order ' . $number . ' placed',
                'Your order at ' . $cart['shop_name'] . ' was sent. Total ' . $total . ', paid at pickup. Ready at about '
                . when($quote['ready_at']->format('Y-m-d H:i:s')) . '. The shop will confirm it soon.', $orderId);
            $this->notify->notifyShop((int) $cart['shop_id'], 'new_order', 'New order ' . $number,
                count($quote['items']) . ' item(s), total ' . $total . '. Check the page counts, then confirm it.', $orderId);
            return $orderId;
        });
        return $this->orders->forCustomer($orderId, $customerId);
    }

    // ----- shop: status steps (design 6) -----------------------------------------------

    public function advance(int $orderId, int $shopId, int $userId, string $to, string $note = ''): void
    {
        Database::transaction(function () use ($orderId, $shopId, $userId, $to, $note): void {
            $order = $this->orders->forShop($orderId, $shopId, true) ?? throw new UserError('Order not found.');
            $from = $order['status'];
            if ((self::NEXT[$from] ?? null) !== $to) {
                throw new UserError('This order is "' . label($from) . '" now, so it can\'t move to "' . label($to) . '". Reload the page.');
            }
            $deadline = null;
            if ($to === 'confirmed') {
                $unverified = array_filter($this->orders->items($orderId), fn (array $i): bool => (int) $i['pages_verified'] !== 1);
                if ($unverified !== []) {
                    throw new UserError('Confirm or correct the page count of every item marked "unverified" first.');
                }
                (new StockService())->deductForOrder($order, $userId);
            } elseif ($to === 'ready_for_pickup') {
                $deadline = (new \DateTimeImmutable('+' . self::PICKUP_DAYS . ' days'))->format('Y-m-d H:i:s');
            } elseif ($to === 'completed' && $order['payment_status'] !== 'paid') {
                throw new UserError('Mark the order paid first: customers pay at pickup.');
            }
            $this->move($order, $to, $userId, $note, $deadline);

            $number = $order['order_number'];
            [$type, $title, $message] = match ($to) {
                'confirmed'        => ['order_confirmed', 'Order ' . $number . ' confirmed', $order['shop_name'] . ' confirmed your order and will print it soon.'],
                'printing'         => ['printing_progress', 'Order ' . $number . ' is printing', $order['shop_name'] . ' started printing your order.' . ($note !== '' ? ' Note: ' . $note : '')],
                'ready_for_pickup' => ['ready_for_pickup', 'Order ' . $number . ' is ready', $this->readyMessage($order, $deadline)],
                'completed'        => ['order_status', 'Order ' . $number . ' completed', 'Thank you! You picked up your order from ' . $order['shop_name'] . '.'],
            };
            $this->notify->notify((int) $order['customer_user_id'], $type, $title, $message, $orderId);
        });
    }

    // ----- cancelling ------------------------------------------------------------------

    public function cancelByCustomer(int $orderId, int $customerId, string $reason): void
    {
        Database::transaction(function () use ($orderId, $customerId, $reason): void {
            $order = $this->orders->forCustomer($orderId, $customerId, true) ?? throw new UserError('Order not found.');
            if (!self::canCancel($order['status'], 'customer')) {
                throw new UserError('You can cancel only while the order is pending or confirmed. Contact the shop.');
            }
            $note = $reason === '' ? self::CUSTOMER_CANCEL_NOTE : self::CUSTOMER_CANCEL_NOTE . ': ' . $reason;
            $this->cancel($order, $customerId, $note);
            $this->notify->notifyShop((int) $order['shop_id'], 'order_cancelled', 'Order ' . $order['order_number'] . ' cancelled',
                'The customer cancelled the order. Reason: ' . $note . '.', $orderId);
        });
    }

    public function cancelByShop(int $orderId, int $shopId, int $userId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new UserError('Write a reason, so the customer knows why the order was cancelled.');
        }
        Database::transaction(function () use ($orderId, $shopId, $userId, $reason): void {
            $order = $this->orders->forShop($orderId, $shopId, true) ?? throw new UserError('Order not found.');
            if (!self::canCancel($order['status'], 'shop')) {
                throw new UserError('An order can be cancelled only before it is ready for pickup.');
            }
            $this->cancel($order, $userId, $reason);
            $this->notify->notify((int) $order['customer_user_id'], 'order_cancelled', 'Order ' . $order['order_number'] . ' cancelled',
                $order['shop_name'] . ' cancelled your order. Reason: ' . $reason
                . ($order['payment_status'] === 'paid' ? '. Your payment is marked refunded: ask the shop for your money.' : '.'), $orderId);
        });
    }

    /** Shared part: status, paper back if it was confirmed, a paid order becomes refunded (a record only). */
    private function cancel(array $order, int $userId, string $reason): void
    {
        $this->move($order, 'cancelled', $userId, $reason, null);
        if (self::restoresPaper($order['status'])) {
            (new StockService())->restoreForOrder($order, $userId);
        }
        if ($order['payment_status'] === 'paid') {
            (new PaymentService())->mark($order, 'refunded');
        }
    }

    // ----- payment -------------------------------------------------------------------

    public function setPayment(int $orderId, int $shopId, string $to, ?string $method = null, ?string $reference = null): void
    {
        Database::transaction(function () use ($orderId, $shopId, $to, $method, $reference): void {
            $order = $this->orders->forShop($orderId, $shopId, true) ?? throw new UserError('Order not found.');
            if (!in_array($order['status'], Orders::ACTIVE, true)) {
                throw new UserError('The payment of a ' . strtolower(label($order['status'])) . ' order can\'t change.');
            }
            if (!PaymentService::canMark($order['payment_status'], $to)) {
                throw new UserError('This payment is "' . label($order['payment_status']) . '", so it can\'t be marked "' . label($to) . '".');
            }
            $total = (new PaymentService())->mark($order, $to, $method, $reference);
            $paid = $to === 'paid';
            $this->notify->notify((int) $order['customer_user_id'], $paid ? 'payment_confirmed' : 'payment_failed',
                'Order ' . $order['order_number'] . ($paid ? ': payment received' : ': payment failed'),
                $paid ? $order['shop_name'] . ' received your payment of ' . peso($total) . ' by ' . PaymentService::METHODS[$method] . '.'
                      : $order['shop_name'] . ' marked your payment as failed. Please pay ' . peso($total) . ' at the shop.', $orderId);
        });
    }

    // ----- page count confirmation or correction (Q13) --------------------------------

    /** Sets the pages per copy of one item, reprices it and the order, and audits it. Returns the order id. */
    public function correctPages(int $itemId, int $shopId, int $userId, int $newPages): int
    {
        if ($newPages < 1 || $newPages > self::MAX_PAGES) {
            throw new UserError('Enter the pages per copy, 1 to ' . self::MAX_PAGES . '.');
        }
        return Database::transaction(function () use ($itemId, $shopId, $userId, $newPages): int {
            $item = $this->orders->itemForShop($itemId, $shopId) ?? throw new UserError('Order item not found.');
            if ($item['status'] !== 'pending') {
                throw new UserError('Page counts can be changed only while the order is pending.');
            }
            $orderId = (int) $item['order_id'];
            $price = PricingService::item($newPages, (int) $item['copies'], $item['sides'], $item['price_per_page'], $this->orders->itemFinishings($itemId));
            foreach ($price['finishings'] as $f) {
                $this->orders->updateItemFinishing($itemId, (int) $f['finishing_option_id'], $f['quantity'], Money::toDecimal($f['amount_cents']));
            }
            $this->orders->updateItemCounts($itemId, [
                'selected_pages'  => $newPages,
                'printed_pages'   => $price['printed_pages'],
                'sheets_used'     => $price['sheets_used'],
                'finishing_total' => Money::toDecimal($price['finishing_cents']),
                'line_total'      => Money::toDecimal($price['line_cents']),
            ]);
            $this->orders->addCorrection($itemId, (int) $item['selected_pages'], $newPages, $userId);
            $lines = array_map(fn (string $t): int => Money::toCents($t), $this->orders->lineTotals($orderId));
            $totals = PricingService::totals($lines, $item['discount_pct']);
            $feeCents = $item['payment_method'] === 'gcash' ? PricingService::gcashFee($totals['total_cents'], $item['gcash_fee_pct']) : 0;
            $totals['total_cents'] += $feeCents;
            $this->orders->updateTotals($orderId, Money::toDecimal($totals['subtotal_cents']), Money::toDecimal($totals['discount_cents']),
                Money::toDecimal($feeCents), Money::toDecimal($totals['total_cents']));

            if ($newPages !== (int) $item['selected_pages']) {
                $this->notify->notify((int) $item['customer_user_id'], 'page_count_changed', 'Order ' . $item['order_number'] . ': page count changed',
                    sprintf('%s: the shop counted %d pages per copy (you had %d). New total %s. If you don\'t agree, you can cancel while the order is pending.',
                        $item['service_name'], $newPages, (int) $item['selected_pages'], peso(Money::toDecimal($totals['total_cents']))), $orderId);
            }
            return $orderId;
        });
    }

    // ----- quick reorder (M2) ------------------------------------------------------------

    /**
     * Puts the items of an old order back in the cart with today's prices.
     * Returns [added count, list of "item: why it was skipped"].
     */
    public function reorder(int $orderId, int $customerId): array
    {
        $order = $this->orders->forCustomer($orderId, $customerId) ?? throw new UserError('Order not found.');
        $cart = (new Carts())->forCustomer($customerId);
        if ($cart !== null && (int) $cart['shop_id'] !== (int) $order['shop_id']) {
            throw new UserError('Your cart has items from ' . $cart['shop_name'] . '. A cart holds one shop: check out or empty your cart first.');
        }
        $finishings = $this->orders->finishings($orderId);
        $carts = new CartService();
        $added = 0;
        $skipped = [];
        foreach ($this->orders->items($orderId) as $item) {
            $name = $item['service_name'] . ($item['original_name'] !== null ? ' (' . $item['original_name'] . ')' : '');
            if ($item['document_id'] !== null && $item['file_deleted_at'] !== null) {
                $skipped[] = $name . ': the file expired and was deleted. Upload it again.';
                continue;
            }
            $option = (new Services())->orderableMatch((int) $item['service_id'], (int) $item['paper_size_id'], (int) $item['paper_type_id'], $item['color_mode'], $item['sides']);
            if ($option === null) {
                $skipped[] = $name . ': this option can\'t be ordered right now.';
                continue;
            }
            $wanted = array_map('intval', array_column($finishings[(int) $item['order_item_id']] ?? [], 'finishing_option_id'));
            $available = array_map('intval', array_column((new Finishings())->availableByIds((int) $order['shop_id'], $wanted), 'finishing_option_id'));
            try {
                $carts->add($customerId, [
                    'service_price_id' => (int) $option['service_price_id'],
                    'document_id'      => $item['document_id'] === null ? null : (int) $item['document_id'],
                    'typed_pages'      => $item['document_id'] === null ? (int) $item['selected_pages'] : null,
                    'page_selection'   => $item['page_selection'],
                    'copies'           => (int) $item['copies'],
                    'finishing'        => $available,
                ]);
                $added++;
                if (count($available) < count($wanted)) {
                    $skipped[] = $name . ': added without a finishing option the shop no longer offers.';
                }
            } catch (UserError $e) {
                $skipped[] = $name . ': ' . $e->getMessage();
            }
        }
        return [$added, $skipped];
    }

    // ----- scheduled job (scripts/scheduled_tasks.php) --------------------------------

    /** The 24-hour pickup reminder, sent once per order. */
    public function sendPickupReminder(int $orderId): bool
    {
        return Database::transaction(function () use ($orderId): bool {
            $order = $this->orders->find($orderId, true);
            if ($order === null || $order['status'] !== 'ready_for_pickup' || !$this->orders->markReminderSent($orderId)) {
                return false;
            }
            $this->notify->notify((int) $order['customer_user_id'], 'pickup_reminder', 'Reminder: pick up order ' . $order['order_number'],
                'Your order at ' . $order['shop_name'] . ' is waiting. Please pick it up by ' . when($order['pickup_deadline']) . ', or it will be marked unclaimed.', $orderId);
            return true;
        });
    }

    /** After the deadline: unclaimed. Nothing is restored (design 6). */
    public function markUnclaimed(int $orderId): bool
    {
        return Database::transaction(function () use ($orderId): bool {
            $order = $this->orders->find($orderId, true);
            if ($order === null || $order['status'] !== 'ready_for_pickup' || strtotime((string) $order['pickup_deadline']) > time()) {
                return false;
            }
            $this->move($order, 'unclaimed', null, 'Not picked up by the deadline', null);
            $title = 'Order ' . $order['order_number'] . ' unclaimed';
            $this->notify->notify((int) $order['customer_user_id'], 'order_unclaimed', $title,
                'You did not pick up your order from ' . $order['shop_name'] . ' by ' . when($order['pickup_deadline']) . '. Contact the shop if you still want it.', $orderId);
            $this->notify->notifyShop((int) $order['shop_id'], 'order_unclaimed', $title,
                'The customer did not pick up the order by the deadline.', $orderId);
            return true;
        });
    }

    // ----- helpers -----------------------------------------------------------------------

    /** The conditional status update plus its history row. */
    private function move(array $order, string $to, ?int $userId, string $note, ?string $deadline): void
    {
        if (!$this->orders->moveStatus((int) $order['order_id'], (int) $order['shop_id'], $order['status'], $to, $deadline)) {
            throw new UserError('Someone else changed this order meanwhile. Reload the page.');
        }
        $this->orders->addHistory((int) $order['order_id'], $order['status'], $to, $userId, $note);
    }

    private function readyMessage(array $order, string $deadline): string
    {
        $address = $order['address_line'] . ', ' . $order['barangay'] . ', ' . $order['city'] . ($order['landmark'] ? ' (' . $order['landmark'] . ')' : '');
        return 'Pick it up at ' . $order['shop_name'] . ', ' . $address . '. Open: ' . self::hoursText((new Shops())->hours((int) $order['shop_id']))
            . '. Please pick up by ' . when($deadline) . ' and pay ' . peso($order['total_amount']) . ' at the shop.';
    }

    /** "Mon 8:00 AM-6:00 PM, Tue ..." from Shops::hours(). */
    public static function hoursText(array $hours): string
    {
        if ($hours === []) {
            return 'ask the shop';
        }
        $days = [1 => 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $parts = [];
        foreach ($hours as $day => [$opens, $closes]) {
            $parts[] = $days[$day] . ' ' . date('g:i A', strtotime($opens)) . '-' . date('g:i A', strtotime($closes));
        }
        return implode(', ', $parts);
    }
}
