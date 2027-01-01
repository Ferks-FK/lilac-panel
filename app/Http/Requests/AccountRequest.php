<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AccountRequest extends FormRequest
{
    /** Without a login only the first account can be made. This runs before the rules, they tell if an email exists. */
    public function authorize(): bool
    {
        return $this->user() !== null || User::doesntExist();
    }

    protected function prepareForValidation(): void
    {
        // Not every database ignores the case when it looks for an email.
        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            // The password hash ignores what comes after 72 bytes.
            'password' => ['required', 'string', Password::min(10), 'max:72'],
            'steam_id' => ['nullable', 'string', 'regex:/\A76561\d{12}\z/', 'unique:users'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['steam_id.regex' => __('A SteamID64 has 17 numbers and starts with 76561.')];
    }
}
