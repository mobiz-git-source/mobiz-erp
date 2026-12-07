<?php

namespace App\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Admin\Models\Country;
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
        return [
            //
            // (2026-12-07) unique within Mobiz's own list only (the companies have their own countries)
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('country', 'name')
                ->where(fn ($q) => $q->where(fn ($w) => $w->whereNull('store_id')->orWhere('store_id', 0))->whereNull('deleted_at'))
                ->ignore(optional($this->route('country'))->id)],
        ];
    }
    public function messages()
    {
        return [

            'name.required' => 'Name is required',

        ];
    }
}
