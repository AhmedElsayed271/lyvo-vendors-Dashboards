<?php

namespace App\Http\Requests\vendors;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;

class editRequest extends FormRequest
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
        $vendor = Vendor::find($this->route('id'));
        $userId = $vendor ? $vendor->user_id : 'NULL';

        return [
            'name'                => 'required|string|max:255',
            'email'               => 'required|email|max:255|unique:users,email,' . $userId,
            'password'            => 'nullable|string|min:6',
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
