<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class usersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'department_id'=>'exists:departments,id',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'role'=>'required|string|max:10',
            'shift'=>'required|string|max:7',
            'name'=>'required|string|max:25',
            'birth_date'=>'required|date',
            'number'=>'required|string|max:10',
            'sallary'=>'integer',
            'certificates' => 'required|array',
            'certificates.*.name' => 'required|string|max:100'
                        //
        ];
    }
}
