<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\YearPlanItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Fills in the plan for the year (årshjulet). The club's plan lives outside the repository, since it is public: pass a
 * JSON array of {title, category, starts_on, ends_on?, description?, repeats_yearly?, approximate?, remind_days_before?,
 * dates?}, where dates is what is decided for single years, as {year, starts_on, ends_on?}.
 */
class ImportYearPlan extends Command
{
    protected $signature = 'gkk:import-year-plan
        {source : A path to a JSON file, an https URL to one, or the JSON itself}
        {--replace : Remove the current plan first}';

    protected $description = 'Fill in the plan for the year (årshjulet) from a JSON list';

    public function handle(): int
    {
        $items = \json_decode($this->read($this->argument('source')), true);

        if (! \is_array($items) || ! \array_is_list($items) || $items === []) {
            $this->error('The source must be a non-empty JSON array.');

            return self::FAILURE;
        }

        try {
            $items = Validator::make(['items' => $items], [
                'items.*.title' => ['required', 'string', 'max:255'],
                'items.*.category' => ['required', Rule::in(YearPlanItem::CATEGORIES)],
                'items.*.description' => ['nullable', 'string', 'max:5000'],
                'items.*.starts_on' => ['required', 'date_format:Y-m-d'],
                'items.*.ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:items.*.starts_on'],
                'items.*.repeats_yearly' => ['nullable', 'boolean'],
                'items.*.approximate' => ['nullable', 'boolean'],
                'items.*.remind_days_before' => ['nullable', 'integer', 'between:1,60'],
                'items.*.dates' => ['nullable', 'array'],
                'items.*.dates.*.year' => ['required', 'integer', 'between:2000,2099'],
                'items.*.dates.*.starts_on' => ['required', 'date_format:Y-m-d'],
                'items.*.dates.*.ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:items.*.dates.*.starts_on'],
            ])->validate()['items'];
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->error($messages[0]);
            }

            return self::FAILURE;
        }

        if (YearPlanItem::exists() && ! $this->option('replace')) {
            $this->error('There is already a plan. Run with --replace to remove it first.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($items) {
            $removed = YearPlanItem::all()->map(fn (YearPlanItem $item) => $item->snapshot());
            YearPlanItem::query()->delete();

            foreach ($items as $item) {
                $created = YearPlanItem::create([
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'description' => $item['description'] ?? null,
                    'starts_on' => $item['starts_on'],
                    'ends_on' => $item['ends_on'] ?? $item['starts_on'],
                    'repeats_yearly' => $item['repeats_yearly'] ?? true,
                    'approximate' => $item['approximate'] ?? true,
                    'remind_days_before' => $item['remind_days_before'] ?? null,
                ]);

                foreach ($item['dates'] ?? [] as $date) {
                    $created->dates()->create([
                        'year' => $date['year'],
                        'starts_on' => $date['starts_on'],
                        'ends_on' => $date['ends_on'] ?? $date['starts_on'],
                    ]);
                }
            }

            ActivityLog::create([
                'performed_by' => 0,
                'action' => 'year-plan-imported',
                'data' => \json_encode(['imported' => \count($items), 'removed' => $removed]),
            ]);
        });

        $this->info('Imported '.\count($items).' items.');

        return self::SUCCESS;
    }

    private function read(string $source): string
    {
        $trimmed = \ltrim($source);

        if (\str_starts_with($trimmed, '[')) {
            return $source;
        }

        if (\str_starts_with($trimmed, 'https://')) {
            return Http::get($trimmed)->throw()->body();
        }

        return \is_file($source) ? (string) \file_get_contents($source) : '';
    }
}
