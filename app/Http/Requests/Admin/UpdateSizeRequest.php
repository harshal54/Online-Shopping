<?php

namespace App\Http\Requests\Admin;

use App\Models\Size;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSizeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin() && $this->user()->isActive();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Size|int|string|null $size */
        $size = $this->route('size');
        $sizeId = $size instanceof Size ? $size->id : $size;

        return [
            'name' => ['required', 'string', 'max:20', Rule::unique('sizes', 'name')->ignore($sizeId)],
            'status' => ['required', 'in:active,inactive'],
        ];
    }
}
