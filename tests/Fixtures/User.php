<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property bool $marketing_emails
 */
class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $guarded = [];

    protected $casts = ['marketing_emails' => 'boolean'];
}
