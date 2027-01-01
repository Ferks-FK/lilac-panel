<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id
 * @property string $name
 * @property ?string $email
 * @property ?string $password Null when the account only logs in with Steam
 * @property ?string $steam_id
 * @property Role $role
 * @property list<string>|null $hidden_cheats Cheats that this account does not want to see
 */
#[Fillable(['name', 'email', 'password', 'steam_id', 'role', 'hidden_cheats'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => Role::class, 'hidden_cheats' => 'array'];
    }

    /** Laravel only keeps the browser logged in when this is a string. An empty one never logs in. */
    public function getAuthPassword(): string
    {
        return $this->password ?? '';
    }
}
