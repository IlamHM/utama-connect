<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeedsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string',
            'content' => 'required|string',
            'media' => 'required|mimes:png,jpg,jpeg,gif,mp4,mov,avi|max:10240|min:1',
        ];
    }
}
