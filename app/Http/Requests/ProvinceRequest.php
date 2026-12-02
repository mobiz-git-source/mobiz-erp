<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\Province;

class ProvinceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the province ID from route parameter for update
        $provinceId = $this->route('province') ? $this->route('province')->id : null;
        
        return [
            'name' => [
                'required', 
                'string', 
                'max:255',
                // Unique rule: ignore current province during update
               Rule::unique('province', 'name')
    ->where(function ($query) {
        $query->where('store_id', Auth::user()->store_id)
              ->whereNull('deleted_at');
    })
    ->ignore($provinceId),

            ],
            'country_id' => ['required', 'integer'],
            'status' => ['required', 'integer', 'in:0,1'],
        ];
    }
    
    public function messages()
    {
        return [
            'name.required' => 'Name is required',
            'name.unique' => 'This province name already exists in your store',
            'country_id.required' => 'Country is required',
            'status.required' => 'Status is required',
        ];
    }
}