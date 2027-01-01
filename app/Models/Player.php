<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $steam_id
 * @property string|null $name
 */
#[Fillable(['steam_id', 'name'])]
class Player extends Model {}
