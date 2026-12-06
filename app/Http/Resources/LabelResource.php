<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabelResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'carrier' => $this->carrier,
            'service' => $this->service,
            'rate' => $this->rate,
            'currency' => $this->currency,
            'tracking_code' => $this->tracking_code,
            'label_url' => $this->label_url,
            'from_address' => $this->from_address,
            'to_address' => $this->to_address,
            'parcel' => $this->parcel,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
