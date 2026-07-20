<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddAvailabilityRequest;
use App\Http\Requests\UpdateProviderProfileRequest;
use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Services\ProviderService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderController extends Controller
{
    use HasPagination;

    protected ProviderService $service;

    public function __construct(ProviderService $service)
    {
        $this->service = $service;
    }

    /**
     * List all providers.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Provider::class);

        $providers = $this->service->getAll(
            $request->only(['category_id', 'min_price', 'max_price', 'search', 'sort_by', 'sort_dir']),
            $this->perPage($request)
        );

        return $this->success(
            $providers,
            trans('messages.list_retrieved', ['model' => trans('models.provider')])
        );
    }

    /**
     * Show a single provider.
     */
    public function show(Provider $provider): JsonResponse
    {
        $this->authorize('view', $provider);

        $provider->load(['user', 'country', 'categories']);

        return $this->success(
            $provider,
            trans('messages.retrieved', ['model' => trans('models.provider')])
        );
    }

    /**
     * List availability slots for a given provider (student view).
     */
    public function availabilityIndex(Provider $provider): JsonResponse
    {
        $this->authorize('view', $provider);

        $availabilities = $this->service->getAllAvailabilities($provider->id);

        return $this->success(
            $availabilities,
            trans('messages.list_retrieved', ['model' => trans('models.provider_availability')])
        );
    }

    /**
     * Update the currently authenticated provider's own profile.
     */
    public function updateProfile(UpdateProviderProfileRequest $request): JsonResponse
    {
        $provider = $request->user()->provider;

        if (! $provider) {
            abort(403, trans('messages.no_provider_profile'));
        }

        $this->authorize('update', $provider);

        $this->service->update($provider, $request->validated());

        return $this->success(
            $provider->fresh(),
            trans('messages.updated', ['model' => trans('models.provider')])
        );
    }

    /**
     * Create a new availability slot (provider's own).
     */
    public function availabilityStore(AddAvailabilityRequest $request): JsonResponse
    {
        $provider = $request->user()->provider;

        if (! $provider) {
            abort(403, trans('messages.no_provider_profile'));
        }

        $this->authorize('create', [ProviderAvailability::class, $provider]);

        $data = $request->validated();
        $data['provider_id'] = $provider->id;

        $availability = $this->service->createAvailability($data);

        return $this->created(
            $availability,
            trans('messages.created', ['model' => trans('models.provider_availability')])
        );
    }

    /**
     * Delete an availability slot (provider's own).
     */
    public function availabilityDestroy(ProviderAvailability $availability): JsonResponse
    {
        $this->authorize('delete', $availability);

        $this->service->deleteAvailability($availability);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.provider_availability')])
        );
    }
}
