<?php

declare(strict_types=1);

namespace App\Commands;

use App\Documentor\Engine\Builder;
use App\Microcode\Engine\ObjectGenerator;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use LaravelZero\Framework\Commands\Command;


/**
 * Class Doc
 * This class is builds the Document Definitions.
 * 
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Doc extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'doc';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initiate the documentation build process';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $builder = new Builder();
        $builder->build();
        
        $this->info('Build completed.');
        return 0;
    }
    
}
