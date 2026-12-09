<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'weight' => (float) $this->weight,
            'volume' => $this->volume !== null ? (float) $this->volume : null,
            'declared_value' => $this->declared_value !== null ? (float) $this->declared_value : null,
            'hs_code' => $this->hs_code,
        ];
    }
}
