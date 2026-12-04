<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Ruvelo\Unsubscribe\Exceptions\UnsubscribeException;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Unsubscribe;
use SplFileObject;

/**
 * Bring a suppression list over from another tool: one address (or SHA-256
 * hash of a lowercased address) per line, or the first column of a CSV.
 */
final class ImportSuppressions extends Command
{
    protected $signature = 'unsubscribe:import
        {file : A text or CSV file, one address or hash per line}
        {--topic=* : Topics to unsubscribe them from (default: all)}
        {--dry-run : Count, but change nothing}';

    protected $description = 'Import a suppression list of email addresses or hashes';

    public function handle(): int
    {
        $path = $this->argument('file');
        $path = is_string($path) ? $path : '';

        if (! is_file($path) || ! is_readable($path)) {
            $this->components->error("Can't read [{$path}].");

            return self::FAILURE;
        }

        $topics = array_values(array_filter((array) $this->option('topic'), fn (mixed $topic): bool => is_string($topic) && $topic !== ''));
        $topics = $topics === [] ? [Unsubscribe::ALL] : $topics;

        try {
            foreach ($topics as $topic) {
                if ($topic !== Unsubscribe::ALL && Unsubscribe::topic($topic)->required) {
                    $this->components->error("[{$topic}] is a required topic: nobody can unsubscribe from it.");

                    return self::FAILURE;
                }
            }
        } catch (UnsubscribeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $added = $known = $skipped = 0;
        $file = new SplFileObject($path);

        while (! $file->eof()) {
            $row = $file->fgetcsv(escape: '\\');
            $value = is_array($row) && is_string($row[0] ?? null) ? trim($row[0], " \t\n\r\0\x0B\"'") : '';

            if ($value === '') {
                continue;
            }

            try {
                $recipient = preg_match('/\A[0-9a-fA-F]{64}\z/', $value) === 1
                    ? Recipient::forHash(strtolower($value))
                    : Recipient::forEmail($value);
            } catch (InvalidArgumentException) {
                $skipped++;

                continue;
            }

            foreach ($topics as $topic) {
                if ($this->option('dry-run')) {
                    Unsubscribe::isUnsubscribed($recipient, $topic) ? $known++ : $added++;
                } else {
                    Unsubscribe::unsubscribe($recipient, $topic, 'import') ? $added++ : $known++;
                }
            }
        }

        $what = implode(', ', array_map(fn (string $topic): string => $topic === Unsubscribe::ALL ? 'all' : $topic, $topics));
        $verb = $this->option('dry-run') ? 'Would unsubscribe' : 'Unsubscribed';

        $this->components->info("{$verb} {$added} from {$what}. {$known} already were; {$skipped} lines weren't an address or hash.");

        return self::SUCCESS;
    }
}
