<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddAvailabilityRequest;
use App\Http\Requests\CreateProviderReviewRequest;
use App\Http\Requests\ListAvailableSlotsRequest;
use App\Http\Requests\ListProviderReviewsRequest;
use App\Http\Requests\ListProvidersRequest;
use App\Http\Requests\StoreProviderProfileRequest;
use App\Http\Requests\UpdateProviderProfileRequest;
use App\Http\Resources\OwnProviderProfileResource;
use App\Http\Resources\ProviderAvailabilityResource;
use App\Http\Resources\ProviderProfileResource;
use App\Http\Resources\ProviderReviewResource;
use App\Http\Resources\ProviderSummaryResource;
use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\ProviderReview;
use App\Services\ProviderAvailabilityService;
use App\Services\ProviderReviewService;
use App\Services\ProviderService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderController extends Controller
{
    use HasPagination;

    public function __construct(
        protected ProviderService $service,
        protected ProviderAvailabilityService $availabilityService,
        protected ProviderReviewService $reviewService
    ) {}

    public function index(ListProvidersRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Provider::class);

        $providers = $this->service->getAll(
            $request->validated(),
            $this->perPage($request)
        );

        $providers->through(
            fn (Provider $provider) => ProviderSummaryResource::make($provider)
                ->resolve($request)
        );

        return $this->success(
            $providers,
            trans('messages.list_retrieved', ['model' => trans('models.provider')])
        );
    }

    public function show(Request $request, Provider $provider): JsonResponse
    {
        $this->authorize('view', $provider);

        return $this->success(
            ProviderProfileResource::make($this->service->getProfile($provider))->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.provider')])
        );
    }

    /**
     * POST /api/providers/{provider}/reviews — upsert the caller's review.
     * Only a regular user who completed a session with the provider may review
     * (enforced by ProviderReviewPolicy::create). Re-posting updates the
     * existing review; 201 on create, 200 on update.
     */
    public function reviewStore(CreateProviderReviewRequest $request, Provider $provider): JsonResponse
    {
        $this->authorize('create', [ProviderReview::class, $provider]);

        ['review' => $review, 'created' => $created] = $this->reviewService->upsertFor(
            $provider,
            (int) $request->user()->getKey(),
            $request->validated()
        );

        $payload = ProviderReviewResource::make($review)->resolve($request);
        $message = trans(
            $created ? 'messages.created' : 'messages.updated',
            ['model' => trans('models.provider_review')]
        );

        return $created
            ? $this->created($payload, $message)
            : $this->success($payload, $message);
    }

    public function reviewIndex(ListProviderReviewsRequest $request, Provider $provider): JsonResponse
    {
        $this->authorize('view', $provider);

        $reviews = $this->reviewService->listFor($provider, $this->perPage($request));
        $reviews->through(
            fn (ProviderReview $review) => ProviderReviewResource::make($review)->resolve($request)
        );

        return $this->success(
            $reviews,
            trans('messages.list_retrieved', ['model' => trans('models.provider_review')])
        );
    }

    public function reviewDestroy(Request $request, Provider $provider): JsonResponse
    {
        $review = $this->reviewService->forUser($provider, (int) $request->user()->getKey());

        if (! $review) {
            return $this->notFound(trans('providers.review_not_found'));
        }

        $this->authorize('delete', $review);
        $this->reviewService->delete($review);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.provider_review')])
        );
    }

    public function availabilityIndex(
        ListAvailableSlotsRequest $request,
        Provider $provider
    ): JsonResponse {
        $this->authorize('view', $provider);

        $slots = $this->availabilityService->getAvailableSlots(
            $provider,
            $request->validated('from_date'),
            $request->validated('to_date')
        );

        return $this->success($slots, trans('availability.available_slots_retrieved'));
    }

    public function availabilityManageIndex(Request $request): JsonResponse
    {
        $this->authorize('updateOwn', Provider::class);
        $provider = $request->user()->provider;

        if (! $provider) {
            return $this->notFound(trans('providers.no_provider_profile'));
        }

        $rules = $this->availabilityService
            ->getRules($provider)
            ->map(fn (ProviderAvailability $availability) => ProviderAvailabilityResource::make($availability)
                ->resolve($request))
            ->all();

        return $this->success(
            $rules,
            trans('messages.list_retrieved', ['model' => trans('models.provider_availability')])
        );
    }

    public function updateProfile(UpdateProviderProfileRequest $request): JsonResponse
    {
        $this->authorize('updateOwn', Provider::class);
        $provider = $request->user()->provider;

        if (! $provider) {
            return $this->notFound(trans('providers.no_provider_profile'));
        }

        $provider = $this->service->updateMarketplaceProfile($provider, $request->validated());

        return $this->success(
            OwnProviderProfileResource::make($provider)->resolve($request),
            trans('messages.updated', ['model' => trans('models.provider')])
        );
    }

    public function availabilityStore(AddAvailabilityRequest $request): JsonResponse
    {
        $this->authorize('updateOwn', Provider::class);
        $provider = $request->user()->provider;

        if (! $provider) {
            return $this->notFound(trans('providers.no_provider_profile'));
        }

        $this->authorize('create', [ProviderAvailability::class, $provider]);
        $availability = $this->availabilityService->create($provider, $request->validated());

        return $this->created(
            ProviderAvailabilityResource::make($availability)->resolve($request),
            trans('messages.created', ['model' => trans('models.provider_availability')])
        );
    }

    public function availabilityDestroy(ProviderAvailability $availability): JsonResponse
    {
        $this->authorize('delete', $availability);
        $this->availabilityService->delete($availability);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.provider_availability')])
        );
    }

    public function getProfile(Request $request): JsonResponse
    {
        $this->authorize('viewOwn', Provider::class);
        $provider = $request->user()->provider;

        if (! $provider) {
            return $this->notFound(trans('providers.no_provider_profile'));
        }

        return $this->success(
            OwnProviderProfileResource::make($this->service->getProfile($provider))->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.provider')])
        );
    }

    public function storeProfile(StoreProviderProfileRequest $request): JsonResponse
    {
        $this->authorize('createOwn', Provider::class);
        $provider = $this->service->createMarketplaceProfile(
            $request->user(),
            $request->validated()
        );

        return $this->created(
            OwnProviderProfileResource::make($provider)->resolve($request),
            trans('messages.created', ['model' => trans('models.provider')])
        );
    }
}
