<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Models\Translation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TranslationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min((int) $request->input('per_page', 25), 100);

        $query = Translation::with('tags:id,name')
            ->select(['id', 'locale_code', 'key', 'value', 'created_at', 'updated_at']);

        if ($request->filled('locale')) {
            $query->where('locale_code', $request->input('locale'));
        }

        if ($request->filled('key')) {
            $query->where('key', 'like', $request->input('key') . '%');
        }

        if ($request->filled('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.name', $request->input('tag')));
        }

        return TranslationResource::collection($query->paginate($perPage));
    }

    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translation = Translation::create($request->safe()->only(['locale_code', 'key', 'value']));

        if ($request->filled('tags')) {
            $translation->tags()->sync($request->validated('tags'));
        }

        $translation->load('tags:id,name');

        return (new TranslationResource($translation))
            ->response()
            ->setStatusCode(201);
    }


    public function show(Translation $translation): TranslationResource
    {
        $translation->load('tags:id,name');
        return new TranslationResource($translation);
    }


    public function update(UpdateTranslationRequest $request, Translation $translation): TranslationResource
    {
        $translation->update($request->safe()->only(['locale_code', 'key', 'value']));

        if ($request->has('tags')) {
            $translation->tags()->sync($request->validated('tags'));
        }

        $translation->load('tags:id,name');

        return new TranslationResource($translation);
    }

    public function destroy(Translation $translation): JsonResponse
    {
        $translation->delete();

        return response()->json(['message' => 'Translation deleted.']);
    }
}
