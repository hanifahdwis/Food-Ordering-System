<?php

namespace App\Services;

use App\Models\FoodCategory;
use App\Models\FoodMenu;
use Illuminate\Database\Eloquent\Collection;

class MenuService
{
    /**
     * All menu items, with their category eager loaded (avoids N+1 in the view).
     */
    public function getMenus(): Collection
    {
        return FoodMenu::with('foodCategory')->get();
    }

    public function getCategories(): Collection
    {
        return FoodCategory::all();
    }

    /**
     * Search menu by name, price or category name.
     */
    public function search(?string $keyword): Collection
    {
        $keyword = trim((string) $keyword);

        return FoodMenu::with('foodCategory')
            ->where(function ($query) use ($keyword) {
                $query->where('name', 'like', "%{$keyword}%")
                    ->orWhere('price', 'like', "%{$keyword}%")
                    ->orWhereHas('foodCategory', function ($query) use ($keyword) {
                        $query->where('name', 'like', "%{$keyword}%");
                    });
            })
            ->get();
    }

    /**
     * Menu items priced above the given amount (used by the promotion page).
     */
    public function getPremiumMenus(float $minPrice = 27.00): Collection
    {
        return FoodMenu::where('price', '>', $minPrice)->get();
    }
}
