<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Http\Requests\Taxonomy\StoreCategoryRequest;
use App\Http\Requests\Taxonomy\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        $defaultCategories = Category::query()
            ->where('type', CategoryType::DEFAULT)
            ->orderBy('name')
            ->get();

        $customCategories = $group->categories()
            ->where('type', CategoryType::CUSTOM)
            ->withCount('restaurants')
            ->orderBy('name')
            ->get();

        $tags = $group->tags()
            ->withCount('visits')
            ->orderBy('name')
            ->get();

        return view('taxonomies.index', [
            'defaultCategories' => $defaultCategories,
            'customCategories' => $customCategories,
            'tags' => $tags,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse|JsonResponse
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        $group->categories()->create([
            'created_by_user_id' => $request->user()->id,
            'name' => $request->validated('name'),
            'type' => CategoryType::CUSTOM,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Categoria criada com sucesso!',
                'redirect' => route('taxonomies.index'),
            ], 201);
        }

        return redirect()->route('taxonomies.index')->with('status', 'Categoria criada com sucesso!');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $category);

        $category->update([
            'name' => $request->validated('name'),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Categoria atualizada com sucesso!',
                'redirect' => route('taxonomies.index'),
            ]);
        }

        return redirect()->route('taxonomies.index')->with('status', 'Categoria atualizada com sucesso!');
    }

    public function destroy(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $category);

        if ($category->restaurants()->exists()) {
            $message = 'Não é possível excluir uma categoria que já está vinculada a restaurantes.';

            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['status' => [$message]],
                ], 422);
            }

            return back()->withErrors(['status' => $message]);
        }

        $category->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Categoria excluída com sucesso!',
                'redirect' => route('taxonomies.index'),
            ]);
        }

        return redirect()->route('taxonomies.index')->with('status', 'Categoria excluída com sucesso!');
    }
}
