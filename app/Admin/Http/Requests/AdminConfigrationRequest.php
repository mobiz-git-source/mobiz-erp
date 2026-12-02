<?php

namespace App\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Auth;
use App\Admin\Models\ConfigCode;
use Illuminate\Validation\Rule;
class AdminConfigrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // return false;
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
          $codeId = $this->route('config_code');
        return [
            //
           
            'config_type_id' => ['required', 'integer'],
            'config_code_id' => ['required', 'integer'],
           
        ];
    }
    // public function failedValidation(Validator $validator)
    // {
    //     throw new HttpResponseException(response()->json([
    //         'success'   => false,
    //         'message'   => 'Validation errors',
    //         'data'      => $validator->errors()
    //     ]));
    // }
    public function messages()
    {
        return [

            'config_code_id.required' => 'Select a Code',
             'config_type_id.required' => 'Select a Type',

        ];
    }
}
