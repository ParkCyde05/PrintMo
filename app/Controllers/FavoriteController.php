<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Models\Favorites;
use App\Models\Services;

/** Favorite printing services (M2-05). */
final class FavoriteController extends Controller
{
    public function index(): void
    {
        $this->render('activity/favorites', ['title' => 'Favorite services', 'favorites' => (new Favorites())->forCustomer(Auth::id())]);
    }

    public function toggle(int $serviceId): void
    {
        (new Services())->find($serviceId) ?? throw HttpException::notFound();
        $isFavorite = (new Favorites())->toggle(Auth::id(), $serviceId);
        $this->redirect(Request::backPath('/favorites'), 'success', $isFavorite ? 'Added to your favorites.' : 'Removed from your favorites.');
    }
}
