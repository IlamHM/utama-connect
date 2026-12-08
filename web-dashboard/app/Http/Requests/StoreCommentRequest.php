<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
            'content_id' => 'required',
            'user_id' => 'required',
            'comment' => 'required|string',
        ];
    }
}
