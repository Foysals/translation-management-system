<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocaleRequest;
use App\Models\Locale;
use Illuminate\Http\JsonResponse;

class LocaleController extends Controller
{
    public function index(): JsonResponse
    {
        $locales = Locale::select(['id', 'code', 'name'])
            ->orderBy('code')
            ->get();

        return response()->json(['data' => $locales]);
    }

    public function store(StoreLocaleRequest $request): JsonResponse
    {
        $locale = Locale::create($request->validated());

        return response()->json(['data' => $locale], 201);
    }
}
