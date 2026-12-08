<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegisterRequest extends FormRequest
{
    public function authorize()
    {
        return false;
    }

    public function rules()
    {
        return [
            'username' => 'required|max:255',
            'name' => 'required|max:255',
            'email' => 'required|email',
            'password' => 'required|max:255',
            'status' => 'required|max:255',
        ];
    }
}
