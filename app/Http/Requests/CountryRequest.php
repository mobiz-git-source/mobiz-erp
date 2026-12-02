<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\Country;
use Illuminate\Validation\Rule;

class CountryRequest extends FormRequest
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
    $countryId = $this->route('country')?->id;

    return [
        'name' => [
            'required',
            Rule::unique('country')
                ->where(function ($q) {
                    return $q->where('store_id', auth()->user()->store_id)
                             ->whereNull('deleted_at'); 
                })
                ->ignore($countryId),
        ],
         'description' => 'nullable|string',  
         'time_frame' => 'nullable|string|max:500',
        
    ];
}
    public function messages()
    {
        return [

            'name.required' => 'Name is required',

        ];
    }
}
