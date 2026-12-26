<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Services\InventoryAccess;
use App\Services\Audit\ActionLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController
{
    public function index(InventoryAccess $access)
    {
        $access->labIds();

        return Category::orderBy('name')->get();
    }

    public function store(Request $request, InventoryAccess $access)
    {
        $access->labIds();
        $category = Category::create($request->validate([
            'type' => ['required', Rule::enum(CategoryType::class)],
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('type', $request->input('type'))],
        ]));
        app(ActionLogger::class)->record('create', 'inventory', $category, null, $category->toArray());

        return response()->json($category, 201);
    }

    public function update(Request $request, Category $category, InventoryAccess $access)
    {
        $access->labIds();
        $old = $category->toArray();
        $category->update($request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('type', $category->type->value)->ignore($category->id)],
        ]));
        app(ActionLogger::class)->record('update', 'inventory', $category, $old, $category->toArray());

        return $category;
    }

    // Une catégorie est désactivée, jamais supprimée.
    public function destroy(Category $category, InventoryAccess $access)
    {
        $access->labIds();
        $old = $category->toArray();
        $category->update(['is_active' => false]);
        app(ActionLogger::class)->record('deactivate', 'inventory', $category, $old, $category->toArray());

        return $category;
    }
}
