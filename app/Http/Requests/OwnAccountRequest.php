<?php

namespace App\Http\Requests;

use App\Models\User;

/** Someone changes the own account. */
class OwnAccountRequest extends EditAccountRequest
{
    protected function account(): User
    {
        /** @var User */
        return $this->user();
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // An open session is not enough to take the account over.
            'current_password' => $this->account()->password !== null ? ['required', 'string', 'current_password'] : [],
        ];
    }
}
