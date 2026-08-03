<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class OwnProviderProfileResource extends ProviderProfileResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'country' => $this->country_id === null ? null : [
                'id' => (int) $this->country->id,
                'name' => (string) $this->country->name,
                'iso_code' => (string) $this->country->iso_code,
                'dial_code' => (string) $this->country->dial_code,
            ],
            'phone_number' => (string) $this->phone_number,
        ];
    }
}
