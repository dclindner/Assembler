<?php

namespace App\Commands;

use Illuminate\Contracts\Console\PromptsForMissingInput;
use LaravelZero\Framework\Commands\Command;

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

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Instantiate and Run the Parser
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
