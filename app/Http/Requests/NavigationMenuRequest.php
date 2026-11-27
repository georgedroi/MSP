<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NavigationMenuRequest extends FormRequest
{
    /**
     * Require the menu permission as well as the route check.
     */
    public function authorize(): bool
    {
        return bouncer()->hasPermission('catalog.categories.menu');
    }

    /**
     * Accept bounded menu text, which may be empty to go back to the automatic menu, and when applying the revision it was reviewed against.
     */
    public function rules(): array
    {
        return [
            'menu' => ['nullable', 'string', 'max:5000'],
            'revision' => [$this->routeIs('admin.catalog.categories.menu.apply') ? 'required' : 'nullable', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }
}
