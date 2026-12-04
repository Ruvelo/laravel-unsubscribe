<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Console;

use Illuminate\Console\Command;
use Ruvelo\Unsubscribe\Models\Suppression;
use Ruvelo\Unsubscribe\Recipient;

final class ListSuppressions extends Command
{
    protected $signature = 'unsubscribe:list
        {--topic= : Only this topic ("*" for unsubscribed from all)}
        {--email= : Only this address}
        {--limit=50 : How many, newest first}';

    protected $description = 'List who unsubscribed, from what, and how';

    public function handle(): int
    {
        $query = Suppression::query()->latest('id');
        $topic = $this->option('topic');
        $email = $this->option('email');

        if (is_string($topic) && $topic !== '') {
            $query->where('topic', $topic);
        }

        if (is_string($email) && $email !== '') {
            $query->where('email_hash', Recipient::hash($email));
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->components->info('Nobody has unsubscribed'.(is_string($topic) && $topic !== '' ? " from [{$topic}]" : '').'.');

            return self::SUCCESS;
        }

        $rows = $query->limit(max(1, (int) $this->option('limit')))->get()->map(fn (Suppression $row): array => [
            $row->topic === Suppression::ALL ? '* (all)' : $row->topic,
            $row->notifiable_type !== null ? "{$row->notifiable_type} #{$row->notifiable_id}" : '',
            $row->email_hash !== null ? substr($row->email_hash, 0, 12).'…' : '',
            $row->source,
            (string) $row->created_at?->toDateTimeString(),
        ]);

        $this->table(['Topic', 'Notifiable', 'Email hash', 'Source', 'When'], $rows->all());
        $this->line("  {$rows->count()} of {$total}.");

        return self::SUCCESS;
    }
}
