<?php

declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Controllers\ShopRegistrationController;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Core\Validator;
use App\Models\Shops;
use App\Services\ShopService;

/** The merchant's own shop: status, details, address, discounts, hours (M4-02 to M4-05). */
final class ShopController extends Controller
{
    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** Verification status. The only shop page while the shop is pending, rejected or deactivated. */
    public function status(): void
    {
        $this->render('shop/status', ['title' => 'Shop status', 'shop' => Auth::shop(), 'isOwner' => Auth::role() === 'merchant']);
    }

    public function resubmit(): void
    {
        $shop = Auth::shop();
        if (Auth::role() !== 'merchant' || $shop === null || $shop['verification_status'] !== 'rejected') {
            $this->redirect('/shop/status');
        }
        $v = (new Validator(Request::all()))->required('permit_number', 'Business permit number')->maxLength('permit_number', 50, 'Business permit number');
        $permits = Request::files('permit_photo');
        if (count($permits) !== 1) {
            $v->add('permit_photo', 'Upload one photo of your business permit (JPG or PNG).');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/status');
        }
        try {
            (new ShopService())->resubmitPermit((int) $shop['shop_id'], Auth::id(), $v->value('permit_number'), $permits[0]);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/status');
        }
        $this->redirect('/shop/status', 'success', 'New permit sent. The admin will review your shop again.');
    }

    public function details(): void
    {
        $this->render('shop/details', ['title' => 'Shop settings', 'shop' => Auth::shop()]);
    }

    public function updateDetails(): void
    {
        $shopId = Auth::shopId();
        $v = ShopRegistrationController::shopRules(new Validator(Request::all()));
        $v->percent('student_discount_pct', 'Student discount')
          ->percent('faculty_staff_discount_pct', 'Faculty and staff discount')
          ->percent('gcash_fee_pct', 'GCash fee')
          ->intRange('prep_minutes', 0, 600, 'Preparation time')
          ->intRange('minutes_per_100_pages', 1, 600, 'Printing speed');
        if (!isset($v->errors()['gcash_fee_pct']) && (float) $v->value('gcash_fee_pct') > 10) {
            $v->add('gcash_fee_pct', 'GCash fee can be at most 10%.');
        }
        if (!$v->fails() && (new Shops())->nameExists($v->value('shop_name'), $shopId)) {
            $v->add('shop_name', 'A shop with this name already exists.');
        }
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/details');
        }
        (new Shops())->updateDetails($shopId, ShopRegistrationController::shopData($v) + [
            'is_temporarily_closed'      => Request::input('is_temporarily_closed') === '1' ? 1 : 0,
            'student_discount_pct'       => $v->value('student_discount_pct'),
            'faculty_staff_discount_pct' => $v->value('faculty_staff_discount_pct'),
            'gcash_fee_pct'              => $v->value('gcash_fee_pct'),
            'prep_minutes'               => (int) $v->value('prep_minutes'),
            'minutes_per_100_pages'      => (int) $v->value('minutes_per_100_pages'),
        ]);
        $this->redirect('/shop/details', 'success', 'Shop details saved.');
    }

    public function hours(): void
    {
        $this->render('shop/hours', [
            'title'    => 'Opening hours',
            'hours'    => (new Shops())->hours(Auth::shopId()),
            'weekdays' => self::WEEKDAYS,
        ]);
    }

    public function saveHours(): void
    {
        $hours = [];
        $errors = [];
        foreach (array_keys(self::WEEKDAYS) as $day) {
            if (Request::input('open_' . $day) !== '1') {
                continue;
            }
            $v = (new Validator(Request::all()))->time('opens_' . $day, 'Opening time')->time('closes_' . $day, 'Closing time');
            if ($v->fails()) {
                $errors += $v->errors();
                continue;
            }
            $hours[$day] = [$v->value('opens_' . $day), $v->value('closes_' . $day)];
        }
        if ($errors !== []) {
            $this->back($errors, null, '/shop/hours');
        }
        try {
            (new ShopService())->saveHours(Auth::shopId(), $hours);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/hours');
        }
        $this->redirect('/shop/hours', 'success', 'Opening hours saved.');
    }
}
