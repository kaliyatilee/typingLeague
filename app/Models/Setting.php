<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value Encrypted when is_secret is true.
 * @property bool $is_secret
 * @property int|null $updated_by
 */
class Setting extends Model
{
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = ['value' => null, 'is_secret' => false, 'updated_by' => null];

    protected function casts(): array
    {
        return ['is_secret' => 'boolean'];
    }
}
