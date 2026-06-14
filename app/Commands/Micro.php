<?php

namespace App\Commands;

use App\Microcode\Types\ControlWords;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use LaravelZero\Framework\Commands\Command;


/**
 * Class Micro
 * This class is the CLI command to build the microcode.
 * 
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Micro extends Command implements PromptsForMissingInput
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'micro {--O|output=""} {--P|printout} {--H|hexdump} {--W|raw} {--D|debug}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initiate the microcode bui ld process';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // If the file exists, we can proceed with the assembly process.
        $this->info("Starting microcode build:");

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

        // $micro = new Micro( $this->option("printout"), $this->option("hexdump"), $this->option("raw"), $this->option("debug"));
        $cw = new ControlWords( $this->option("printout"), $this->option("hexdump"), $this->option("raw"), $this->option("debug"));
        $cw->build();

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
            'filename' => 'Specify the filename of the file to assemble.',
        ];
    }
}
