<?php

namespace App\Http\Requests\Property;

class StorePropertyRequest extends PropertyRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return array_merge($this->propertyRules(), $this->optionalImageRules());
    }
}
