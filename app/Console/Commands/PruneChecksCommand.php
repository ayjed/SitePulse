<?php

namespace App\Console\Commands;

use App\Support\Console\CliOption;
use App\Support\Monitoring\CheckHistoryPruner;
use Illuminate\Console\Command;

/**
 * Prunes raw check_results older than the configured retention window while keeping incident audit history.
 */
class PruneChecksCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitepulse:prune-checks
        {--days= : Override check-history retention window in days (1-36500)}
        {--chunk= : Override chunk batch size for portable deletion (1-5000)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete aged check_results records in bounded chunks while preserving incident history.';

    public function handle(CheckHistoryPruner $pruner): int
    {
        $daysOption = $this->option('days');
        $chunkOption = $this->option('chunk');

        $days = null;
        if ($daysOption !== null) {
            $requestedDays = CliOption::parsePositiveInt($daysOption);
            if ($requestedDays === null) {
                $this->error('Option --days must be a positive integer between 1 and 36500.');

                return self::INVALID;
            }

            if ($requestedDays > CheckHistoryPruner::MAX_RETENTION_DAYS) {
                $this->warn(sprintf(
                    'Requested retention window (%d days) exceeds safety ceiling (%d days); clamping to %d.',
                    $requestedDays,
                    CheckHistoryPruner::MAX_RETENTION_DAYS,
                    CheckHistoryPruner::MAX_RETENTION_DAYS,
                ));
            }

            $days = min(CheckHistoryPruner::MAX_RETENTION_DAYS, $requestedDays);
        }

        $chunk = null;
        if ($chunkOption !== null) {
            $requestedChunk = CliOption::parsePositiveInt($chunkOption);
            if ($requestedChunk === null) {
                $this->error('Option --chunk must be a positive integer between 1 and 5000.');

                return self::INVALID;
            }

            if ($requestedChunk > CheckHistoryPruner::MAX_CHUNK_SIZE) {
                $this->warn(sprintf(
                    'Requested chunk size (%d) exceeds safety ceiling (%d); clamping to %d.',
                    $requestedChunk,
                    CheckHistoryPruner::MAX_CHUNK_SIZE,
                    CheckHistoryPruner::MAX_CHUNK_SIZE,
                ));
            }

            $chunk = min(CheckHistoryPruner::MAX_CHUNK_SIZE, $requestedChunk);
        }

        $report = $pruner->prune(
            retentionDays: $days,
            chunkSize: $chunk,
        );

        if (! $report['lockAcquired']) {
            $this->warn('Skipped history pruning pass: pruning overlap lock is currently held.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Pruned check history: deleted=%d batches=%d retention_days=%d cutoff_utc=%s',
            $report['deletedCount'],
            $report['batchesProcessed'],
            $report['retentionDays'],
            $report['cutoff']->format('Y-m-d H:i:s'),
        ));

        return self::SUCCESS;
    }
}
