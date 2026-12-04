<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Ruvelo\Unsubscribe\Models\Suppression;
use Ruvelo\Unsubscribe\Recipient;

/**
 * For tests in host apps:
 *
 *     Suppression::factory()->of('maya@example.com')->topic('newsletter')->create();
 *     Suppression::factory()->of($user)->create();   // unsubscribed from all
 *
 * @extends Factory<Suppression>
 */
class SuppressionFactory extends Factory
{
    protected $model = Suppression::class;

    public function definition(): array
    {
        return [
            'topic' => Suppression::ALL,
            'email_hash' => Recipient::hash($this->faker->unique()->safeEmail()),
            'notifiable_type' => null,
            'notifiable_id' => null,
            'source' => 'api',
        ];
    }

    public function of(Model|Recipient|string $who): static
    {
        $recipient = Recipient::from($who);

        return $this->state([
            'email_hash' => $recipient->emailHash,
            'notifiable_type' => $recipient->notifiableType,
            'notifiable_id' => $recipient->notifiableId,
        ]);
    }

    public function topic(string $topic): static
    {
        return $this->state(['topic' => $topic]);
    }
}
