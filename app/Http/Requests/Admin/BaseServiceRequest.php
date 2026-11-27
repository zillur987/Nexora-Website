<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseServiceRequest extends FormRequest
{
    abstract protected function ignoreId(): ?int;

    /** Authorization is enforced by the `permission:*` route middleware. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'             => ['required', 'string', 'max:120'],
            'slug'              => ['nullable', 'string', 'max:140', 'alpha_dash',
                                    Rule::unique('services', 'slug')->ignore($this->ignoreId())],
            'eyebrow'           => ['nullable', 'string', 'max:60'],
            'short_description' => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string', 'max:20000'],
            'icon'              => ['nullable', 'string', 'max:50'],
            'image'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'features'          => ['nullable', 'array', 'max:12'],
            'features.*'        => ['string', 'max:120'],
            'is_featured'       => ['boolean'],
            'is_active'         => ['boolean'],
            'meta_title'        => ['nullable', 'string', 'max:70'],
            'meta_description'  => ['nullable', 'string', 'max:160'],
        ];
    }

    /** Validated data without the uploaded file (handled by the service layer). */
    public function payload(): array
    {
        return collect($this->validated())->except('image')->all();
    }
}
