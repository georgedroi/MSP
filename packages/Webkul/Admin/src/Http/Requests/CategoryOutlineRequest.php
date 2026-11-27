<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryOutlineRequest extends FormRequest
{
    /**
     * Require the same permission as moving and editing categories.
     */
    public function authorize(): bool
    {
        return bouncer()->hasPermission('catalog.categories.edit');
    }

    /**
     * Accept bounded outline text and, when applying, the revision it was reviewed against.
     */
    public function rules(): array
    {
        return [
            'outline' => ['required', 'string', 'max:20000'],
            'revision' => [$this->routeIs('admin.catalog.categories.outline.apply') ? 'required' : 'nullable', 'string', 'regex:/\\A[a-f0-9]{64}\\z/'],
        ];
    }
}
