<?php

namespace App\Http\Requests\Property;

class UploadPropertyImagesRequest extends PropertyRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => $this->imageFileRules(),
        ];
    }
}
