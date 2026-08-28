<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LanguageOptionResource;
use App\Services\LanguageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function __construct(
        private readonly LanguageService $service
    ) {}

    public function index(Request $request): JsonResponse
    {
        $languages = $this->service->getLatestActive()
            ->map(fn ($language) => LanguageOptionResource::make($language)
                ->resolve($request));

        return $this->success(
            $languages,
            trans('messages.list_retrieved', ['model' => trans('models.language')])
        );
    }
}
