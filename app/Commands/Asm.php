<?php

declare(strict_types=1);

namespace App\Commands;

use const PATHINFO_DIRNAME;
use const PATHINFO_FILENAME;

use App\Assembler\Engine\Assembler;
use App\Assembler\Types\Config;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use LaravelZero\Framework\Commands\Command;
use Override;

use function getcwd;

/**
 * Class Asm
 * This class is the CLI command to instantiate the assembler.
 *
 * @copyright 2026 All Rights Reserved.>
 */
final class Asm extends Command implements PromptsForMissingInput
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    #[Override]
    protected $signature = 'asm {filename} {--O|output} {--P|printout} {--H|hexdump} {--W|raw} {--D|debug} {--R|print_results} {--S|source}';

    /**
     * The console command description.
     *
     * @var string
     */
    #[Override]
    protected $description = 'Initiate the assembly process';

    private float $startTime;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->startTime = microtime(true);

        $outputFilename = '';

        $workingDirectory = pathinfo($this->argument('filename'), PATHINFO_DIRNAME);

        if ($workingDirectory === '.') {
            if (($tempDir = getcwd()) !== false) {
                $workingDirectory = $tempDir;
            }
        }

        $outputFilename = pathinfo($this->argument('filename'), PATHINFO_FILENAME);

        // Test for file existence.
        if (! file_exists($this->argument('filename'))) {
            $this->error('File not found.');

            return 1;
        }

        // If the file exists, we can proceed with the assembly process.
        $this->info("File found.\nStarting assembly:");

        if ($this->option('printout')) {
            $this->info('Printout option enabled.');
        }

        if ($this->option('output')) {
            $this->info('Output option enabled.');
        }

        if ($this->option('hexdump')) {
            $this->info(($this->option('raw') ? 'Raw h' : 'H').'exdump option enabled.');
        }

        if ($this->option('debug')) {
            $this->info('Debug option enabled.');
        }

        if ($this->option('print_results')) {
            $this->info('Print Results option enabled.');
        }

        if ($this->option('source')) {
            $this->info('Source Listing option enabled.');
        }

        // Open the file and read its contents.
        $fileContents = file_get_contents($this->argument('filename'));

        if ($fileContents) {

            $config = new Config;
            $config->inputFile = $this->argument('filename');
            $config->outputFileName = $outputFilename;
            $config->workingDirectory = $workingDirectory;
            $config->debug = $this->option('debug');
            $config->hexdump = $this->option('hexdump');
            $config->output = $this->option('output');
            $config->showResults = $this->option('print_results');
            $config->printout = $this->option('printout');
            $config->raw = $this->option('raw');
            $config->srcListing = $this->option('source');

            dump($config);

            $assembler = new Assembler($fileContents, $config);
            $assembler->assemble();
        } else {
            $this->error("Unable to retrieve the contents of file {$this->argument('filename')}.");
        }

        $this->info('Assembly completed.');
        $this->info('Total assembly time: '.round(microtime(true) - $this->startTime, 4).' seconds.');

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
            'filename' => 'Specify the filename of the file to assemble.',
        ];
    }
}
