<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['first_name', 'last_name'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field));
            }
        }

        if ($this->has('email') && is_string($this->input('email'))) {
            $merge['email'] = strtolower(trim($this->input('email')));
        }

        if ($this->has('phone') && is_string($this->input('phone'))) {
            $phone = trim($this->input('phone'));
            $merge['phone'] = $phone === '' ? null : $phone;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Este campo é obrigatório.',
            'last_name.required' => 'Este campo é obrigatório.',
            'email.required' => 'Este campo é obrigatório.',
            'email.email' => 'Introduza um email válido.',
            'email.unique' => 'Este email já está registado.',
            'phone.max' => 'Introduza um número de telefone válido.',
            'password.required' => 'Este campo é obrigatório.',
            'password.min' => 'A password não cumpre os requisitos mínimos.',
            'password.confirmed' => 'As passwords não coincidem.',
        ];
    }
}
