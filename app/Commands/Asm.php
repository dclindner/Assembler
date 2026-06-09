<?php

namespace App\Commands;

use App\Assembler\Engine\Output;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use LaravelZero\Framework\Commands\Command;
use App\Assembler\Engine\Parser;
use App\Assembler\Engine\Printer;
use App\Assembler\Engine\Resolver;

class Asm extends Command implements PromptsForMissingInput
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'asm {filename} {--O|output=} {--P|printout} {--H|hexdump} {--W|raw} {--D|debug} {--R|print_results}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initiate the assembly process';

    protected bool $printout = false;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Test for file existence.
        if (!file_exists($this->argument('filename'))) {
            $this->error('File not found.');
            return 1;
        }
        // If the file exists, we can proceed with the assembly process.
        $this->info('File found. Starting assembly process...');

        if ($this->option('printout')) {
            $this->info('Printout option enabled.');
            $this->printout = true;
        }

        if ($this->option('hexdump')) {
            $this->info('Hexdump option enabled.');
            $this->printout = true;
        }

        // Open the file and read its contents.
        $fileContents = file_get_contents($this->argument('filename'));

        // Instantiate and Run the Parser
        $parser = new Parser($this->option('debug'), $this->option('print_results'));
        $results = $parser->parse($fileContents);
        $this->info('Parsing process completed. ' . ($results->errors > 0 ? 'With Errors.' : ''));

        // 
        
        $loader = new Resolver('tests\\Files\\asm.o', $results, debug: $this->option('debug'), print_results: $this->option('print_results'));
        $results = $loader->resolver();

        if ($this->option('printout')) {
            $printer = new Printer($results, debug: $this->option('debug'));
            $printer->print();
        }

        if ($this->option("hexdump")) {
            $output = new Output($results, $this->option("output"), $this->option('debug'), $this->option("raw"));
            $output->output();
        }

        $this->info('Assembly process completed.');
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
