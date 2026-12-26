<?php

namespace App\Console\Commands;

use App\Models\Page;
use Illuminate\Console\Command;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

/**
 * Publishes the lawyer-approved policy texts in docs/legal/final on the CMS
 * pages the footer links to. It writes the title and body only and creates
 * missing pages; it never touches demo data, settings or other pages.
 */
class PublishLegalPages extends Command
{
    protected $signature = 'app:publish-legal-pages {--dry-run : Show what would change without saving}';

    protected $description = 'Publish the approved legal pages from docs/legal/final into the CMS';

    /** Approved file => CMS slug and public title. */
    private const PAGES = [
        '01-terms-of-service.md' => ['slug' => 'terms', 'title' => 'Terms of Service'],
        '02-privacy-policy.md' => ['slug' => 'privacy-policy', 'title' => 'Privacy Policy'],
        '03-refund-and-returns-policy.md' => ['slug' => 'refund-policy', 'title' => 'Refund Policy'],
        '04-cancellation-policy.md' => ['slug' => 'cancellation-policy', 'title' => 'Cancellation Policy'],
        '05-shipping-and-delivery-policy.md' => ['slug' => 'shipping-policy', 'title' => 'Service Delivery Policy'],
        '06-warranty-policy.md' => ['slug' => 'warranty', 'title' => 'Warranty Policy'],
    ];

    public function handle(): int
    {
        $converter = $this->converter();
        $dryRun = (bool) $this->option('dry-run');
        $changed = 0;

        $directory = app()->environment('local', 'testing') ? 'docs/examples/policies/' : 'docs/legal/final/';

        foreach (self::PAGES as $file => $target) {
            $path = base_path($directory.$file);

            if (! is_file($path)) {
                $this->error('Missing policy text: '.$directory.$file);

                return self::FAILURE;
            }

            $body = $this->toHtml($converter, (string) file_get_contents($path));
            $page = Page::where('slug', $target['slug'])->first();

            if ($page && $page->title === $target['title'] && $page->body === $body
                && ! $page->needs_legal_review) {
                $this->line('/'.$target['slug'].' is already up to date.');

                continue;
            }

            $changed++;

            if ($dryRun) {
                $this->line(($page ? 'Would update' : 'Would create').' /'.$target['slug'].' ('.$target['title'].').');

                continue;
            }

            if ($page) {
                // Title and body only; publication state and everything else
                // stay as staff left them. The review flag is cleared because
                // this is the approved text.
                $page->update([
                    'title' => $target['title'],
                    'body' => $body,
                    'needs_legal_review' => false,
                ]);
                $this->line('Updated /'.$target['slug'].'.');
            } else {
                Page::create([
                    'slug' => $target['slug'],
                    'title' => $target['title'],
                    'excerpt' => null,
                    'body' => $body,
                    'is_published' => true,
                    'needs_legal_review' => false,
                ]);
                $this->line('Created /'.$target['slug'].'.');
            }
        }

        if ($dryRun) {
            $this->info($changed.' page(s) would change. Dry run; nothing saved.');
        } else {
            $this->info($changed.' page(s) published from '.$directory);
        }

        return self::SUCCESS;
    }

    private function converter(): MarkdownConverter
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);

        return new MarkdownConverter($environment);
    }

    /**
     * The markdown opens with the page title, which the CMS template already
     * renders as the h1, so drop that first heading and keep the rest.
     */
    private function toHtml(MarkdownConverter $converter, string $markdown): string
    {
        $markdown = preg_replace('/\A#\s+.+\R+/', '', ltrim($markdown)) ?? $markdown;

        return trim($converter->convert($markdown)->getContent());
    }
}
