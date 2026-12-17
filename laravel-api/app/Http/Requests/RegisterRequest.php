<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'regex:/(?=.*[a-zA-Z])(?=.*[0-9])/'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.regex' => 'Password harus mengandung minimal 1 huruf dan 1 angka.',
            'password.min'   => 'Password minimal 8 karakter.',
            'email.unique'   => 'Email sudah terdaftar.',
        ];
    }
}
