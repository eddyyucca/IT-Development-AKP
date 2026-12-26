<?php

namespace App\Console\Commands;

use App\Support\ApiDocs;
use Illuminate\Console\Command;

class DevflowDocs extends Command
{
    protected $signature = 'devflow:docs';

    protected $description = 'Tulis docs/API.md (endpoint, port, teknologi) dari app/Support/ApiDocs.php';

    public function handle(): int
    {
        @mkdir(base_path('docs'), 0775, true);
        file_put_contents(base_path('docs/API.md'), ApiDocs::markdown());
        $this->info('docs/API.md diperbarui.');

        return self::SUCCESS;
    }
}
