<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

use Igniter\Cart\Models\Category;
use Igniter\Cart\Models\Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RossiniPaolo\GiftCards\Models\Settings;

/**
 * Maintains the hidden backing TastyIgniter Menu & disabled Category so Gift Cards
 * flow seamlessly through CartManager, OrderManager, Checkout, Invoices, and Orders.
 */
class GiftCardSystemMenuService
{
    public static function getOrCreateMenu(): ?Menu
    {
        if (!Schema::hasTable('menus') || !Schema::hasTable('categories')) {
            return null;
        }

        $configuredId = Settings::systemMenuId();
        if ($configuredId && ($existing = Menu::query()->whereIsEnabled()->find($configuredId))) {
            self::ensureHiddenCategory($existing);

            return $existing;
        }

        return DB::transaction(function (): Menu {
            $marker = (string) config('giftcards.system_menu_marker', '[SYSTEM_GIFT_CARD_ITEM]');

            $menu = Menu::query()
                ->where('menu_description', $marker)
                ->first();

            if (!$menu) {
                $menu = new Menu;
                $menu->menu_name = 'Gift Card';
                $menu->menu_description = $marker;
                $menu->menu_price = 0;
                $menu->minimum_qty = 1;
                $menu->menu_status = true;
                $menu->menu_priority = 9999;
                $menu->order_restriction = null;
                $menu->save();
            } elseif (!$menu->menu_status) {
                $menu->menu_status = true;
                $menu->save();
            }

            self::ensureHiddenCategory($menu);

            Settings::setSystemMenuId((int) $menu->getKey());

            return $menu;
        });
    }

    public static function getMenuId(): ?int
    {
        $configuredId = Settings::systemMenuId();
        if ($configuredId) {
            return $configuredId;
        }

        return self::getOrCreateMenu()?->getKey();
    }

    public static function isSystemMenuId(mixed $menuId): bool
    {
        if (!is_numeric($menuId)) {
            return false;
        }

        $configuredId = Settings::systemMenuId();
        if ($configuredId && (int) $menuId === $configuredId) {
            return true;
        }

        $marker = (string) config('giftcards.system_menu_marker', '[SYSTEM_GIFT_CARD_ITEM]');

        return Menu::query()
            ->whereKey((int) $menuId)
            ->where('menu_description', $marker)
            ->exists();
    }

    private static function ensureHiddenCategory(Menu $menu): void
    {
        $permalink = (string) config('giftcards.system_category_permalink', '_gift-cards-system');

        $category = Category::query()->where('permalink_slug', $permalink)->first();
        if (!$category) {
            $category = new Category;
            $category->name = 'System Gift Cards';
            $category->permalink_slug = $permalink;
            $category->description = 'Hidden system category for Gift Card cart items';
            $category->priority = 9999;
            $category->status = false; // Disabled so ListMenuItems never renders it in food menus
            $category->save();
        } elseif ($category->status) {
            $category->status = false;
            $category->save();
        }

        if (!$menu->categories()->where('categories.category_id', $category->getKey())->exists()) {
            $menu->categories()->sync([$category->getKey()]);
        }
    }
}
