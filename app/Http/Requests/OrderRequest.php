<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // المستخدم ما بيبعت شي — الـ controller يبني الطلب من الـ auth والـ cart
        ];
    }
}