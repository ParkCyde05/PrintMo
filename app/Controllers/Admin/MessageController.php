<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Messages;
use App\Models\Users;
use App\Services\MessageService;

/** The admins' inbox: every customer's and merchant's conversation, and the replies. */
final class MessageController extends Controller
{
    public function index(): void
    {
        $this->render('admin/messages', [
            'title'   => 'Messages',
            'threads' => (new Messages())->inbox(),
        ]);
    }

    public function show(int $userId): void
    {
        $owner = $this->owner($userId);
        $this->render('messages/thread', [
            'title'    => $owner['first_name'] . ' ' . $owner['last_name'],
            'intro'    => label($owner['role']) . ' · ' . $owner['email'],
            'messages' => (new Messages())->thread($userId),
            'action'   => '/admin/messages/' . $userId,
            'back'     => '/admin/messages',
        ]);
    }

    public function reply(int $userId): void
    {
        try {
            (new MessageService())->send($this->owner($userId), Auth::user(), Request::input('body'));
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/admin/messages/' . $userId);
        }
        $this->redirect('/admin/messages/' . $userId, 'success', 'Reply sent.');
    }

    /** Only customers and merchants have a conversation; anyone else is "not found". */
    private function owner(int $userId): array
    {
        $user = (new Users())->find($userId);
        return $user !== null && in_array($user['role'], MessageService::ROLES, true) ? $user : throw HttpException::notFound();
    }
}
