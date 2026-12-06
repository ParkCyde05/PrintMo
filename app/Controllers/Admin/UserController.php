<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Users;
use App\Services\AccountService;
use App\Services\AuthService;

/** Admin: all accounts, activation/deactivation (M1-07) and reset links (Q10). */
final class UserController extends Controller
{
    private const ROLES = ['customer', 'merchant', 'shop_staff', 'admin'];

    public function index(): void
    {
        $role = Request::input('role');
        $role = in_array($role, self::ROLES, true) ? $role : '';
        $query = mb_substr(Request::input('q'), 0, 100);
        $this->render('admin/users', [
            'title' => 'Users',
            'role'  => $role,
            'roles' => self::ROLES,
            'query' => $query,
            'users' => (new Users())->search($role, $query),
        ]);
    }

    public function toggle(int $userId): void
    {
        $user = (new Users())->find($userId) ?? throw HttpException::notFound();
        $activate = (int) $user['is_active'] !== 1;
        try {
            (new AccountService())->setActive($userId, $activate, Auth::id());
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/admin/users');
        }
        $this->redirect(Request::backPath('/admin/users'), 'success', ($activate ? 'Activated ' : 'Deactivated ') . $user['email'] . '.');
    }

    /** Creates a one-hour, single-use link and shows it once (it is never stored in plain text). */
    public function resetLink(int $userId): void
    {
        $user = (new Users())->find($userId) ?? throw HttpException::notFound();
        $token = (new AuthService())->createResetToken($userId, Auth::id());
        $scheme = Request::isHttps() ? 'https' : 'http';
        $link = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('/reset-password?token=' . $token);
        $this->render('admin/reset_link', ['title' => 'Reset link', 'user' => $user, 'link' => $link]);
    }
}
