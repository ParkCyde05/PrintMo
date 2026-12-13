<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Models\Notifications;
use App\Models\Shops;
use App\Models\Users;

/**
 * The one way to send a notification (Module 3). Every event writes a row
 * to notifications; the navbar badge and the notification page read them.
 * With config mail.mode on, each one is also emailed (MailService). SMS is not built.
 */
final class NotificationService
{
    private Notifications $notifications;
    /** This request's notification ids to email when the request ends. */
    private static array $outbox = [];

    public function __construct()
    {
        $this->notifications = new Notifications();
    }

    public function notify(int $userId, string $type, string $title, string $message, ?int $orderId = null): void
    {
        $id = $this->notifications->create($userId, $type, mb_substr($title, 0, 100), mb_substr($message, 0, 500), $orderId);
        if (MailService::enabled()) {
            if (self::$outbox === []) {
                register_shutdown_function([self::class, 'sendEmails']);
            }
            self::$outbox[] = $id;
        }
    }

    /**
     * Runs when the request ends, after every transaction: a notification whose
     * transaction rolled back is no longer in the table, so it is never emailed.
     */
    public static function sendEmails(): void
    {
        $ids = self::$outbox;
        self::$outbox = [];
        try {
            if (Database::pdo()->inTransaction()) {
                return;   // the request died mid-transaction: nothing in it was saved
            }
            $rows = (new Notifications())->forEmail($ids);
        } catch (\Throwable $e) {
            error_log('Notification emails skipped: ' . $e->getMessage());
            return;
        }
        $link = rtrim((string) Config::get('app.url', ''), '/');
        foreach ($rows as $n) {
            MailService::send($n['email'], $n['title'], 'Hi ' . $n['first_name'] . ",\n\n" . $n['message'] . "\n\n"
                . ($link !== '' ? 'Open PrintMo: ' . $link . "/notifications\n\n" : '')
                . "You get this email because you have a PrintMo account.\n");
        }
    }

    /** Sends the same notification to the shop owner and every active staff member. */
    public function notifyShop(int $shopId, string $type, string $title, string $message, ?int $orderId = null): void
    {
        foreach ((new Shops())->memberIds($shopId) as $userId) {
            $this->notify($userId, $type, $title, $message, $orderId);
        }
    }

    public function notifyAdmins(string $type, string $title, string $message): void
    {
        foreach ((new Users())->activeAdminIds() as $userId) {
            $this->notify($userId, $type, $title, $message);
        }
    }
}
