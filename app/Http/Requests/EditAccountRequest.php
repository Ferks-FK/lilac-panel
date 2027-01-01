<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Changes the account of somebody else. It always keeps one way to log in. */
class EditAccountRequest extends AccountRequest
{
    protected function account(): User
    {
        /** @var User */
        return $this->route('user');
    }

    /** Nobody changes the owner, and the own account has its page, which asks for the password. */
    public function authorize(): bool
    {
        return $this->account()->role !== Role::Owner && ! $this->account()->is($this->user());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $hasPassword = $this->account()->password !== null;
        $free = Rule::unique('users')->ignore($this->account());

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [$hasPassword ? 'required' : 'required_with:password', 'nullable', 'string', 'email', 'max:255', $free],
            'password' => ['nullable', 'string', Password::min(10), 'max:72'],
            'steam_id' => [$hasPassword ? 'nullable' : 'required_without:password', 'nullable', 'string', 'regex:/\A76561\d{12}\z/', $free],
        ];
    }

    /**
     * An empty password keeps the one of the account.
     *
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        return Arr::except($this->validated(), ['current_password', ...$this->filled('password') ? [] : ['password']]);
    }
}
