<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Ruvelo\Unsubscribe\Database\Factories\SuppressionFactory;
use Ruvelo\Unsubscribe\Recipient;

/**
 * One unsubscribe: a recipient (by model, email hash, or both) and a topic,
 * where `*` means every topic that isn't required.
 *
 * @property int $id
 * @property string $topic
 * @property string|null $email_hash
 * @property string|null $notifiable_type
 * @property string|null $notifiable_id
 * @property string $source
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Suppression extends Model
{
    /** @use HasFactory<SuppressionFactory> */
    use HasFactory;

    public const ALL = '*';

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return self::tableName();
    }

    public static function tableName(): string
    {
        $prefix = config('unsubscribe.table_prefix', 'unsubscribe_');

        return (is_string($prefix) ? $prefix : 'unsubscribe_').'suppressions';
    }

    /**
     * Rows about this recipient: the same email hash, or the same model.
     *
     * @param  Builder<self>  $query
     */
    public function scopeFor(Builder $query, Recipient $recipient): void
    {
        $query->where(function (Builder $query) use ($recipient): void {
            if ($recipient->emailHash !== null) {
                $query->orWhere('email_hash', $recipient->emailHash);
            }

            if ($recipient->notifiableType !== null && $recipient->notifiableId !== null) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('notifiable_type', $recipient->notifiableType)
                    ->where('notifiable_id', $recipient->notifiableId));
            }
        });
    }

    protected static function newFactory(): SuppressionFactory
    {
        return SuppressionFactory::new();
    }
}
