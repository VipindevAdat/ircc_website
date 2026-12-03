<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * One-off: give older landing content an event year. Content with a blank year shows in every year.
 * Prints a preview unless --apply is given. Only rows whose year is blank are ever changed.
 */
class BackfillContentYear extends Command
{
    protected $signature = 'ircc:backfill-year
        {--team-year=2026 : Year for team members that have no year}
        {--apply : Write the changes. Without this option nothing is changed}';

    protected $description = 'Preview or apply event years for team members, gallery items and award graphics with a blank year';

    /** Matches "IRCC 2024", "IRCC2025" and "IRCC'26". */
    private const YEAR_IN_TEXT = '/\bIRCC\s*(?:[\'’]\s*(\d{2})|(20\d{2}))\b/iu';

    public function handle(): int
    {
        $teamYear = (string) $this->option('team-year');
        if (!preg_match('/^20\d{2}$/', $teamYear)) {
            $this->error('--team-year must be a four-digit year, for example 2026.');

            return self::FAILURE;
        }

        $plan = $this->buildPlan((int) $teamYear);
        $this->showPlan($plan);

        $changes = array_values(array_filter($plan, fn (array $row) => $row['new_year'] !== null));

        if (!$this->option('apply')) {
            $this->newLine();
            $this->info('PREVIEW ONLY. Nothing was changed. ' . count($changes) . ' row(s) would be updated.');
            $this->line('Back up the database, then run the same command with --apply.');

            return self::SUCCESS;
        }

        if ($changes === []) {
            $this->info('Nothing to update.');

            return self::SUCCESS;
        }

        $this->apply($changes);

        return self::SUCCESS;
    }

    /**
     * One entry per row with a blank year. new_year is null when the row is left unchanged.
     */
    private function buildPlan(int $teamYear): array
    {
        $plan = [];

        $teams = DB::table('teams')
            ->leftJoin('team_categories', 'team_categories.id', '=', 'teams.team_category_id')
            ->whereNull('teams.year')
            ->orderBy('teams.id')
            ->get(['teams.id', 'teams.name', 'team_categories.name as category']);
        foreach ($teams as $team) {
            $plan[] = ['table' => 'teams', 'id' => $team->id, 'label' => $team->name, 'group' => $team->category ?? '-', 'new_year' => $teamYear];
        }

        foreach (['galleries' => 'name', 'award_graphics' => 'alt_text'] as $table => $column) {
            foreach (DB::table($table)->whereNull('year')->orderBy('id')->get(['id', $column]) as $row) {
                $label = (string) $row->{$column};
                $plan[] = ['table' => $table, 'id' => $row->id, 'label' => $label, 'group' => null, 'new_year' => $this->yearFromText($label)];
            }
        }

        // Reviews are only reported: nothing in a review says which year it belongs to.
        foreach (DB::table('reviews')->whereNull('year')->orderBy('id')->get(['id', 'author']) as $review) {
            $plan[] = ['table' => 'reviews', 'id' => $review->id, 'label' => (string) $review->author, 'group' => null, 'new_year' => null];
        }

        return $plan;
    }

    private function yearFromText(string $text): ?int
    {
        if (!preg_match(self::YEAR_IN_TEXT, $text, $match)) {
            return null;
        }

        return (int) (!empty($match[2]) ? $match[2] : '20' . $match[1]);
    }

    private function showPlan(array $plan): void
    {
        if ($plan === []) {
            $this->info('No rows with a blank year.');

            return;
        }

        $this->table(
            ['Table', 'ID', 'Name', 'Team category', 'New year'],
            array_map(fn (array $row) => [
                $row['table'],
                $row['id'],
                mb_strimwidth($row['label'], 0, 60, '...'),
                $row['group'] ?? '',
                $row['new_year'] ?? 'unchanged (stays blank)',
            ], $plan)
        );
    }

    private function apply(array $changes): void
    {
        $groups = [];
        foreach ($changes as $row) {
            $groups[$row['table']][$row['new_year']][] = $row['id'];
        }

        DB::transaction(function () use ($groups) {
            foreach ($groups as $table => $years) {
                foreach ($years as $year => $ids) {
                    // Query builder on purpose: updated_at keeps its old value.
                    $updated = DB::table($table)->whereIn('id', $ids)->whereNull('year')->update(['year' => $year]);

                    if ($updated !== count($ids)) {
                        throw new RuntimeException("{$table}: expected " . count($ids) . " rows, updated {$updated}. All changes were rolled back.");
                    }
                }
            }
        });

        $this->info(count($changes) . ' row(s) updated.');
        $this->line('To undo just these changes:');
        foreach ($groups as $table => $years) {
            $ids = array_merge(...array_values($years));
            $this->line("  UPDATE {$table} SET year = NULL WHERE id IN (" . implode(',', $ids) . ');');
        }
        Log::info('ircc:backfill-year applied', ['changes' => $groups]);
    }
}
