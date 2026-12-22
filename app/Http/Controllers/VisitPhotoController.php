<?php

namespace App\Http\Controllers;

use App\Http\Requests\Visit\StoreVisitPhotoRequest;
use App\Models\Visit;
use App\Models\VisitPhoto;
use App\Services\VisitService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VisitPhotoController extends Controller
{
    public function __construct(private VisitService $visitService) {}

    public function store(StoreVisitPhotoRequest $request, Visit $visit): RedirectResponse|JsonResponse
    {
        try {
            $createdPhotos = $this->visitService->addPhotos(
                $visit,
                $request->user(),
                $request->file('photos', [])
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['photos' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['photos' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            $serialized = $createdPhotos->map(function (VisitPhoto $photo) use ($visit) {
                $firstName = $photo->uploadedBy
                    ? explode(' ', trim($photo->uploadedBy->name))[0]
                    : 'Membro';

                return [
                    'id' => $photo->id,
                    'url' => $photo->photoUrl(),
                    'uploader_name' => $firstName,
                    'delete_url' => route('visits.photos.destroy', ['visit' => $visit->id, 'photo' => $photo->id]),
                ];
            })->values()->all();

            return response()->json([
                'message' => count($serialized) === 1 ? 'Foto adicionada à visita!' : 'Fotos adicionadas à visita!',
                'photos' => $serialized,
                'photos_count' => $visit->photos()->count(),
            ], 201);
        }

        return redirect()->route('visits.show', $visit)->with('status', 'Foto adicionada à visita!');
    }

    public function destroy(Request $request, Visit $visit, VisitPhoto $photo): RedirectResponse|JsonResponse
    {
        Gate::authorize('deletePhoto', $visit);
        abort_unless($photo->visit_id === $visit->id, 404);

        $deletedId = $photo->id;
        $this->visitService->deletePhoto($photo);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Foto removida com sucesso.',
                'deleted_id' => $deletedId,
                'photos_count' => $visit->photos()->count(),
            ]);
        }

        return redirect()->route('visits.show', $visit)->with('status', 'Foto removida com sucesso.');
    }
}
