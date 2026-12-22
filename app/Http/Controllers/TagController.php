<?php

namespace App\Http\Controllers;

use App\Http\Requests\Taxonomy\StoreTagRequest;
use App\Http\Requests\Taxonomy\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TagController extends Controller
{
    public function store(StoreTagRequest $request): RedirectResponse|JsonResponse
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        $group->tags()->create([
            'created_by_user_id' => $request->user()->id,
            'name' => $request->validated('name'),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tag criada com sucesso!',
                'redirect' => route('taxonomies.index'),
            ], 201);
        }

        return redirect()->route('taxonomies.index')->with('status', 'Tag criada com sucesso!');
    }

    public function update(UpdateTagRequest $request, Tag $tag): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $tag);

        $tag->update([
            'name' => $request->validated('name'),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tag atualizada com sucesso!',
                'redirect' => route('taxonomies.index'),
            ]);
        }

        return redirect()->route('taxonomies.index')->with('status', 'Tag atualizada com sucesso!');
    }

    public function destroy(Request $request, Tag $tag): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $tag);

        $tag->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tag excluída com sucesso!',
                'redirect' => route('taxonomies.index'),
            ]);
        }

        return redirect()->route('taxonomies.index')->with('status', 'Tag excluída com sucesso!');
    }
}
