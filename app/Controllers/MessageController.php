<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Messages;
use App\Services\MessageService;

/** A customer's or merchant's conversation with the admins. */
final class MessageController extends Controller
{
    public function index(): void
    {
        $this->render('messages/thread', [
            'title'    => 'Messages',
            'intro'    => 'Ask the PrintMo admin about your account, your shop or an order. You get a notification when they reply.',
            'messages' => (new Messages())->thread(Auth::id()),
            'action'   => '/messages',
            'back'     => null,
        ]);
    }

    public function send(): void
    {
        try {
            (new MessageService())->send(Auth::user(), Auth::user(), Request::input('body'));
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/messages');
        }
        $this->redirect('/messages', 'success', 'Message sent.');
    }
}
