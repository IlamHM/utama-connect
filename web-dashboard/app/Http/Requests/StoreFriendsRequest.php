<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFriendsRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'user_id_1' => 'required',
            'user_id_2' => 'required',
            'status' => 'required|string',
        ];
    }
}
