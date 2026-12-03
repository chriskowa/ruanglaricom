<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Services\StaticEventExportService;
use Illuminate\Console\Command;

class ExportStaticEventPages extends Command
{
    protected $signature = 'event:export-static
        {event : Event ID or slug (e.g. 916 or tanjung-penyu-run)}
        {--type=all : Which pages to generate: all, report, or bib-check}
        {--publish : Save into public/static-exports/<slug>/ so it can be served directly by LiteSpeed/Nginx with 0 PHP}
        {--output= : Optional custom output directory path}';

    protected $description = 'Generate standalone static HTML + JSON files for Event Report and BIB Check (0 live DB / 0 PHP dependency)';

    public function handle(StaticEventExportService $service): int
    {
        $identifier = trim((string) $this->argument('event'));
        $type = strtolower(trim((string) $this->option('type')));
        if (! in_array($type, ['all', 'report', 'bib-check'], true)) {
            $this->error("Invalid --type '{$type}'. Allowed: all, report, bib-check.");

            return self::FAILURE;
        }

        $event = Event::query()
            ->where(function ($q) use ($identifier) {
                if (is_numeric($identifier)) {
                    $q->where('id', (int) $identifier);
                } else {
                    $q->where('slug', $identifier);
                }
            })
            ->first();

        if (! $event) {
            $this->error("Event '{$identifier}' tidak ditemukan.");

            return self::FAILURE;
        }

        $publish = (bool) $this->option('publish');
        $customDir = $this->option('output') ? (string) $this->option('output') : null;

        $this->info("Generating static HTML + JSON for [{$event->id}] {$event->name} ({$event->slug})...");
        $results = $service->exportToDisk($event, $type, $publish, $customDir);

        foreach ($results as $key => $info) {
            $this->line('');
            $this->info(strtoupper($key) . " ({$info['total']} peserta):");
            $this->line('  HTML : ' . $info['html_path']);
            $this->line('  JSON : ' . $info['json_path']);
            if (! empty($info['bg_path'])) {
                $this->line('  BG   : ' . $info['bg_path']);
            }
            if (! empty($info['public_url'])) {
                $this->line('  URL  : ' . $info['public_url']);
            }
        }

        $this->line('');
        $this->info('Selesai. File HTML dapat langsung dibuka offline (file://) atau diakses langsung tanpa PHP/MySQL.');

        return self::SUCCESS;
    }
}
