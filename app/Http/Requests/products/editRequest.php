<?php

namespace App\Http\Requests\products;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        return [
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string',
            'price'         => 'required|numeric|min:0',
            'quantity'      => 'required|integer|min:0',
            'vendor_id'     => [
                'nullable',
                'exists:vendors,id',
                Rule::requiredIf(function () {
                    return !auth('user')->user()->isVendor();
                }),
            ],
            'images'        => 'nullable|array',
            'images.*'      => 'image|max:4096',
            'gallery_order' => 'nullable|array',
            'primary_key'   => 'nullable|string',
            'remove_images' => 'nullable|array',
        ];
    }
}
