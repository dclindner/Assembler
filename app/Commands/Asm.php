<?php

namespace App\Commands;

use Illuminate\Contracts\Console\PromptsForMissingInput;
use LaravelZero\Framework\Commands\Command;
use App\Assembler\Engine\Parser;

class Asm extends Command implements PromptsForMissingInput
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'asm {filename} {--O|output=} {--P|printout} {--D|hexdump}';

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
            $this->printout = true;}

        // Open the file and read its contents.
        $fileContents = file_get_contents($this->argument('filename'));

        // Output the file contents to the console for demonstration purposes.
        // $this->line($fileContents);

        // Instantiate and Run the Parser
        $parser = new Parser();
        $parser->parse($fileContents);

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
