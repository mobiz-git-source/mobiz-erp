<?php

namespace App\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Admin\Models\Store;
use App\Admin\Models\User;
use Illuminate\Validation\Rule;
class StoreRequest extends FormRequest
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
          $storeId = $this->route('store');
        return [
            //
            'code' => ['required', 'string', 'max:255'],
            // 'code' => ['required', 'string',  'max:255', 'unique:'.Store::class],
            'code' => ['required','string', Rule::unique('store')->ignore($storeId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string',  'max:255', 'unique:'.Store::class],
            'name' => ['required','string', Rule::unique('store')->ignore($storeId),
            ],
            'comapny_id' => ['required', 'integer'],
            'contact_number' => ['required', 'string'],
            'email' => ['required', 'email'],
            // 'username' => ['required', 'email'],
            // 'username' => ['required', 'string',  'max:255', 'unique:'.User::class],
            // 'username'     => 'required|unique:users,email,'.$this->username,
            // (2026-11-25) the admin login: an e-mail address (the login page asks for one), not used by any user yet
            'username' => ['required', 'email', Rule::unique('store')->ignore($storeId), Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'suscription_end_date' => ['required'],
            'no_of_users' => ['required', 'integer'],
        ];
    }
    public function messages()
    {
        return [

            'code.required' => 'Code is required',
            'name.required' => 'Name is required',
            'comapny_id.required' => 'Company is required',
            'contact_number.required' => 'Contact Number is required',
            'email.required' => 'Email is required ',
            'username.required' => 'User Name (Using Email Format) is required',
            'password.required' => 'Password is required',
            'password.min' => 'The password needs at least 8 characters.',
            'username.email' => 'The admin username must be an e-mail address (it is what the user types on the login page).',
            'username.unique' => 'This admin username is already used by a company or a user.',
            'suscription_end_date.required' => 'Suscription End Date is required',
            'no_of_users.required' => 'No of User is required',

        ];
    }
}
