<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreForumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => ($this->isMethod('put') ? 'sometimes' : 'required') . '|string',
            'content' => ($this->isMethod('put') ? 'sometimes' : 'required') . '|string',
            'media' => ($this->isMethod('put') ? 'sometimes' : 'nullable') . '|mimes:png,jpg,jpeg|max:10240|min:1',
        ];
    }
}
