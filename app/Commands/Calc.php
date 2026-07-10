<?php

namespace App\Commands;

use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Engine\Lexer;
use App\Interpreter\Engine\Parser;
use App\Interpreter\Types\NumberType;
use Exception;
use LaravelZero\Framework\Commands\Command;


/**
 * Class Calc
 * This class is the CLI command to interpret math expressions.
 * 
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Calc extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'calc';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initiate the math interpreter.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        while (true) {
            try {
                $expression = readline('calc> ');

                if ($expression === false) break;

                if ($expression === 'q') break;

                if ($expression === null || $expression === '') {
                    continue;
                }

                $lexer = new Lexer($expression);
                $tokens = $lexer->generate_tokens();

                $parser = new Parser($tokens);
                [$mode, $tree] = $parser->parse();

                if ($tree === null) continue;

                $interpreter = new Interpreter();
                $value = $interpreter->visit($tree);

                dump ($mode);
                
                if ($mode === NumberType::INT) {
                    echo $value->__toString() . PHP_EOL;
                } elseif ($mode === NumberType::BINARY) {
                    echo '0b' . \decbin($value->value) . PHP_EOL;
                } elseif ($mode === NumberType::HEX) {
                    echo '0x' . \dechex($value->value) . PHP_EOL;
                } elseif ($mode === NumberType::OCTAL) {
                    echo '0o' . \decoct($value->value) . PHP_EOL;
                }
            } catch (Exception $e) {
                echo $e->getMessage() . PHP_EOL;
            }
        }

        return 0;
    }
}
