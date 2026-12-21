<?php

namespace App\Http\Requests\vendors;

use Illuminate\Foundation\Http\FormRequest;

class createRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name'                => 'required|string|max:255',
            'email'               => 'required|email|max:255|unique:users,email',
            'password'            => 'required|string|min:6',
            'phone'               => 'nullable|string|max:50',
            'description'         => 'nullable|string',
            'status'              => 'required|in:active,suspended',
            'logo'                => 'nullable|image|max:4096',
            'can_create_products' => 'nullable|boolean',
            'can_edit_products'   => 'nullable|boolean',
            'can_delete_products' => 'nullable|boolean',
            'can_edit_store'              => 'nullable|boolean',
            'can_edit_store_logo'         => 'nullable|boolean',
            'can_edit_store_phone'        => 'nullable|boolean',
            'can_edit_store_description'  => 'nullable|boolean',
        ];
    }
}
