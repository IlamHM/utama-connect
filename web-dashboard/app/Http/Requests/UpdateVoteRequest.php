<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVoteRequest extends FormRequest
{
    public function authorize():bool
    {
        return true;
    }

    public function rules()
    {
        return [
            'vote' => 'required',
        ];
    }
}
