<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Models\Translation;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TranslationController extends Controller
{
    public function __construct(
        private readonly TranslationService $translations,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return TranslationResource::collection(
            $this->translations->search($request->only(['locale', 'tag', 'key', 'q', 'per_page'])),
        );
    }

    public function store(StoreTranslationRequest $request): TranslationResource
    {
        return TranslationResource::make($this->translations->create($request->validated()));
    }

    public function show(Translation $translation): TranslationResource
    {
        return TranslationResource::make($translation->load(['locale:id,code', 'tags:id,name']));
    }

    public function update(UpdateTranslationRequest $request, Translation $translation): TranslationResource
    {
        return TranslationResource::make(
            $this->translations->update($translation, $request->validated()),
        );
    }

    public function export(Request $request, string $locale): JsonResponse
    {
        $page = max((int) $request->query('page', 1), 1);
        $perPage = min(max((int) $request->query('per_page', 1000), 1), 5000);

        return response()->json($this->translations->export($locale, $page, $perPage));
    }
}
