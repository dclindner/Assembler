<?php

declare(strict_types=1);

namespace App\Commands;

use App\Microcode\Engine\ObjectGenerator;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use LaravelZero\Framework\Commands\Command;
use Override;

/**
 * Class Micro
 * This class is the CLI command to build the microcode.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Micro extends Command implements PromptsForMissingInput
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    #[Override]
    protected $signature = 'micro {output} {romsize=256} {romwidth=32} {--P|printout} {--H|hexdump} {--W|raw} {--D|debug}';

    /**
     * The console command description.
     *
     * @var string
     */
    #[Override]
    protected $description = 'Initiate the microcode build process';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $romSize = (int) ($this->argument('romsize'));
        $romWidth = (int) ($this->argument('romwidth'));

        if (! is_dir($this->argument('output'))) {
            $this->error('The output directory does not exist.');

            return 1;
        }

        if (($romSize % 256) !== 0) {
            $this->error('The ROM block size must be a multiple of 256.');

            return 1;
        }

        if (($romWidth !== 16) && ($romWidth !== 32)) {
            $this->error("The ROM block width must be either 16 or 32. Found {$this->argument('romwidth')}");

            return 1;
        }

        $this->info("Directory located [{$this->argument('output')}]");

        // If the output directory exists, we can proceed with the assembly process.
        $this->info('Starting microcode build:');

        if ($this->option('printout')) {
            $this->info('Printout option enabled.');
        }

        if ($this->option('hexdump')) {
            $this->info('Hexdump option enabled.');
        }

        if ($this->option('raw')) {
            $this->info('Raw hex output option enabled.');
        }

        if ($this->option('debug')) {
            $this->info('Debug option enabled.');
        }

        $cw = new ObjectGenerator($this->argument('output'), $romSize, $romWidth, $this->option('debug'));
        $cw->generate();

        $this->info('Build completed.');

        return 0;
    }

    /**
     * Prompt for missing input arguments using the returned questions.
     *
     * @return array<string, string>
     */
    protected function promptForMissingArgumentsUsing(): array
    {
        return [
            'output' => 'Specify the directory for the ROM file output.',
        ];
    }
}
