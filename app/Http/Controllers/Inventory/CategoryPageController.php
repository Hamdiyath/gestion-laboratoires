<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Services\InventoryAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryPageController
{
    public function index(InventoryAccess $access): View
    {
        $access->forRead()->labIds();

        return view('inventory.categories.index', [
            'categories' => Category::query()->orderBy('type')->orderBy('name')->get(),
            'types' => CategoryType::cases(),
            'canWrite' => $access->canWrite(),
        ]);
    }

    public function store(Request $request, CategoryController $categoryApi, InventoryAccess $access): RedirectResponse
    {
        $categoryApi->store($request, $access->forWrite());

        return redirect()->route('inventory.categories.index')->with('status', 'Catégorie ajoutée.');
    }

    public function update(Request $request, Category $category, CategoryController $categoryApi, InventoryAccess $access): RedirectResponse
    {
        $categoryApi->update($request, $category, $access->forWrite());

        return redirect()->route('inventory.categories.index')->with('status', 'Catégorie mise à jour.');
    }

    public function deactivate(Category $category, CategoryController $categoryApi, InventoryAccess $access): RedirectResponse
    {
        $categoryApi->destroy($category, $access->forWrite());

        return redirect()->route('inventory.categories.index')->with('status', 'Catégorie désactivée.');
    }
}
