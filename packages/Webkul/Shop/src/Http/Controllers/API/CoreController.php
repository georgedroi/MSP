<?php

namespace Webkul\Shop\Http\Controllers\API;

use App\Support\DeliveryCountries;
use Illuminate\Http\JsonResponse;

class CoreController extends APIController
{
    /**
     * Get the countries the store delivers to.
     *
     * @return JsonResponse
     */
    public function getCountries()
    {
        return response()->json([
            'data' => DeliveryCountries::all()->map(fn ($country) => [
                'id' => $country->id,
                'code' => $country->code,
                'name' => $country->name,
            ]),
        ]);
    }

    /**
     * Get states.
     *
     * @return JsonResponse
     */
    public function getStates()
    {
        return response()->json([
            'data' => core()->groupedStatesByCountries(),
        ]);
    }
}
