<?php

declare(strict_types=1);

/*
 * Scheduled tasks (design 1 and 6). Run every 15 minutes from Windows Task Scheduler:
 *     C:\xampp\php\php.exe C:\xampp\eprinting\scripts\scheduled_tasks.php
 *
 * 1. Pickup reminder: 24 hours before the pickup deadline, once per order.
 * 2. Unclaimed: ready orders past their deadline. Nothing is restored.
 * 3. File expiry: files 30 days after their orders ended; files never ordered after 7 days.
 *
 * Safe to run more than once, even two at a time: every step changes a row only
 * from the expected state, so a reminder is never sent twice.
 * Exit code 0 = all tasks ran; 1 = a task failed (details in storage/logs/app.log).
 */

use App\Core\ErrorHandler;
use App\Models\Orders;
use App\Services\DocumentService;
use App\Services\OrderService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

const REMINDER_HOURS = 24;
const FILE_DAYS_AFTER_ORDER = 30;
const FILE_DAYS_UNATTACHED = 7;

$failed = false;
$run = static function (string $name, callable $task) use (&$failed): void {
    try {
        echo date('Y-m-d H:i:s'), ' ', $name, ': ', $task(), PHP_EOL;
    } catch (\Throwable $e) {
        $reference = strtoupper(bin2hex(random_bytes(4)));
        ErrorHandler::log($reference, $e);
        fwrite(STDERR, date('Y-m-d H:i:s') . ' ' . $name . ' FAILED, reference ' . $reference . ': ' . $e->getMessage() . PHP_EOL);
        $failed = true;
    }
};

$orders = new Orders();
$service = new OrderService();

$run('pickup reminders', function () use ($orders, $service): string {
    $sent = 0;
    foreach ($orders->dueForReminder(REMINDER_HOURS) as $row) {
        $sent += (int) $service->sendPickupReminder((int) $row['order_id']);
    }
    return $sent . ' sent';
});

$run('unclaimed orders', function () use ($orders, $service): string {
    $marked = 0;
    foreach ($orders->pastDeadline() as $row) {
        $marked += (int) $service->markUnclaimed((int) $row['order_id']);
    }
    return $marked . ' marked unclaimed';
});

$run('file expiry', function (): string {
    [$afterOrders, $unattached] = (new DocumentService())->expire(FILE_DAYS_AFTER_ORDER, FILE_DAYS_UNATTACHED);
    return $afterOrders . ' files of finished orders deleted, ' . $unattached . ' never-ordered files deleted';
});

exit($failed ? 1 : 0);
