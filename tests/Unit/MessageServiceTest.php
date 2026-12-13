<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\UserError;
use App\Services\MessageService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Who may write in which conversation, and what a message may be. Each case is refused before the database. */
final class MessageServiceTest extends TestCase
{
    public static function refused(): array
    {
        $customer = ['user_id' => 2, 'role' => 'customer', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz'];
        $other    = ['user_id' => 7, 'role' => 'customer', 'first_name' => 'Carlo', 'last_name' => 'Mendoza'];
        $staff    = ['user_id' => 6, 'role' => 'shop_staff', 'first_name' => 'Ana', 'last_name' => 'Lopez'];
        $admin    = ['user_id' => 1, 'role' => 'admin', 'first_name' => 'Admin', 'last_name' => 'Office'];
        return [
            'another customer writes in it' => [$customer, $other, 'Hi', 'You cannot write in this conversation.'],
            'shop staff have no conversation' => [$staff, $staff, 'Hi', 'You cannot write in this conversation.'],
            'admins have no conversation'   => [$admin, $admin, 'Hi', 'You cannot write in this conversation.'],
            'blank'                         => [$customer, $customer, "  \n ", 'Write a message first.'],
            'too long'                      => [$customer, $admin, str_repeat('a', MessageService::MAX_LENGTH + 1), 'Keep the message under 1000 characters.'],
        ];
    }

    #[DataProvider('refused')]
    public function testRefused(array $owner, array $sender, string $body, string $error): void
    {
        $this->expectException(UserError::class);
        $this->expectExceptionMessage($error);
        (new MessageService())->send($owner, $sender, $body);
    }

    public static function refusedOnOrder(): array
    {
        $order    = ['order_id' => 1, 'customer_user_id' => 2, 'shop_id' => 1, 'order_number' => 'EPS-20261206-000001'];
        $customer = ['user_id' => 2, 'role' => 'customer'];
        return [
            'another customer'       => [$order, ['user_id' => 7, 'role' => 'customer'], 'Hi', 'You cannot write about this order.'],
            'an admin'               => [$order, ['user_id' => 1, 'role' => 'admin'], 'Hi', 'You cannot write about this order.'],
            'blank from the customer' => [$order, $customer, ' ', 'Write a message first.'],
            'too long from the shop' => [$order, ['user_id' => 6, 'role' => 'shop_staff'], str_repeat('a', MessageService::MAX_LENGTH + 1), 'Keep the message under 1000 characters.'],
        ];
    }

    #[DataProvider('refusedOnOrder')]
    public function testRefusedOnOrder(array $order, array $sender, string $body, string $error): void
    {
        $this->expectException(UserError::class);
        $this->expectExceptionMessage($error);
        (new MessageService())->sendOnOrder($order, $sender, $body);
    }
}
