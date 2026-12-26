<?php

namespace App\Console\Commands;

use App\Models\Faq;
use Illuminate\Console\Command;

/**
 * Loads the approved repair FAQ entries from docs/FAQ-DRAFT.md. The owner must
 * approve the text first, so the command refuses to run in production.
 */
class PublishFaq extends Command
{
    protected $signature = 'app:publish-faq {--dry-run : Show what would change without saving}';

    protected $description = 'Publish the approved repair FAQ entries from docs/FAQ-DRAFT.md';

    public function handle(): int
    {
        if ($this->laravel->environment('production')) {
            $this->error('This command does not run in production. The owner must approve the text first.');

            return self::FAILURE;
        }

        $entries = $this->entries();

        if ($entries === null) {
            $this->error('Could not read the JSON block in docs/FAQ-DRAFT.md.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $created = 0;
        $updated = 0;
        $unchanged = 0;

        foreach ($entries as $entry) {
            $question = trim((string) ($entry['question'] ?? ''));
            $answer = trim((string) ($entry['answer'] ?? ''));

            if ($question === '' || $answer === '') {
                continue;
            }

            $attributes = [
                'answer' => $answer,
                'category' => $entry['category'] ?? 'repair',
                'page' => $entry['page'] ?? 'repair',
                'sort_order' => (int) ($entry['sort_order'] ?? 0),
                'is_active' => (bool) ($entry['is_active'] ?? true),
            ];

            $faq = Faq::where('question', $question)->first();

            if ($faq && $faq->only(array_keys($attributes)) === $attributes) {
                $unchanged++;

                continue;
            }

            if ($dryRun) {
                $faq ? $updated++ : $created++;
                $this->line(($faq ? 'Would update: ' : 'Would create: ').$question);

                continue;
            }

            if ($faq) {
                $faq->update($attributes);
                $updated++;
            } else {
                Faq::create(['question' => $question] + $attributes);
                $created++;
            }
        }

        $this->line(($dryRun ? 'Dry run: ' : '')."{$created} created, {$updated} updated, {$unchanged} unchanged.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function entries(): ?array
    {
        $path = base_path(app()->environment('local', 'testing') ? 'docs/examples/faq.md' : 'docs/FAQ-DRAFT.md');

        if (! is_file($path)) {
            return null;
        }

        if (! preg_match('/```json\s*(.*?)```/s', (string) file_get_contents($path), $matches)) {
            return null;
        }

        $decoded = json_decode($matches[1], true);

        return is_array($decoded) ? $decoded : null;
    }
}
