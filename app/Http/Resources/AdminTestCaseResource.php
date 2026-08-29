<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminTestCaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'input' => $this->input,
            'expected_output' => $this->expected_output,
            'expected_result' => $this->expected_result,
            'is_sample' => (bool) $this->is_sample,
        ];
    }
}
