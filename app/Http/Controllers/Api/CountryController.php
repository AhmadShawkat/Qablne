<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListCountriesRequest;
use App\Http\Requests\StoreCountryRequest;
use App\Http\Requests\UpdateCountryRequest;
use App\Http\Resources\CountryResource;
use App\Models\Country;
use App\Services\CountryService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;

class CountryController extends Controller
{
    use HasPagination;

    public function __construct(protected CountryService $service) {}

    public function index(ListCountriesRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Country::class);

        $countries = $this->service->getAll(
            $request->validated(),
            $this->perPage($request)
        );

        $countries->through(
            fn (Country $country) => CountryResource::make($country)
                ->resolve($request)
        );

        return $this->success(
            $countries,
            trans('messages.list_retrieved', ['model' => trans('models.country')])
        );
    }

    public function store(StoreCountryRequest $request): JsonResponse
    {
        $this->authorize('create', Country::class);

        $country = $this->service->create($request->validated());

        return $this->created(
            CountryResource::make($country)->resolve($request),
            trans('messages.created', ['model' => trans('models.country')])
        );
    }

    public function update(
        UpdateCountryRequest $request,
        Country $country
    ): JsonResponse {
        $this->authorize('update', $country);

        $country = $this->service->update($country, $request->validated());

        return $this->success(
            CountryResource::make($country)->resolve($request),
            trans('messages.updated', ['model' => trans('models.country')])
        );
    }

    public function destroy(Country $country): JsonResponse
    {
        $this->authorize('delete', $country);

        $this->service->delete($country);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.country')])
        );
    }
}
