<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\LookupController;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use LogicException;

class LookupNameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $controller = $this->route()?->getController();

        if (! $controller instanceof LookupController) {
            throw new LogicException('LookupNameRequest must be used by a lookup controller.');
        }

        $modelClass = $controller->modelClass();
        $model = new $modelClass;
        $uniqueName = Rule::unique($model->getTable(), 'name');
        $boundLookup = $this->boundLookup($modelClass);

        if ($boundLookup !== null) {
            $uniqueName->ignore($boundLookup);
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(['errors' => $validator->errors()], 422),
        );
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function boundLookup(string $modelClass): ?Model
    {
        foreach ($this->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof $modelClass) {
                return $parameter;
            }
        }

        return null;
    }
}
