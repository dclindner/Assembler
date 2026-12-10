<?php

declare(strict_types=1);

namespace App\Commands;

use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Engine\Lexer;
use App\Interpreter\Engine\Parser;
use App\Interpreter\Types\Expression;
use App\Interpreter\Types\NumberType;
use Exception;
use LaravelZero\Framework\Commands\Command;
use Override;

/**
 * Class Calc
 * This class is the CLI command to interpret math expressions.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Calc extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    #[Override]
    protected $signature = 'calc';

    /**
     * The console command description.
     *
     * @var string
     */
    #[Override]
    protected $description = 'Initiate the math interpreter.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        while (true) {
            try {
                $stringToProcess = readline('calc> ');

                if ($stringToProcess === false) {
                    break;
                }

                if ($stringToProcess === 'q') {
                    break;
                }

                if (empty($stringToProcess)) {
                    continue;
                }

                $lexer = new Lexer($stringToProcess);
                $tokens = $lexer->generate_tokens();

                $parser = new Parser($tokens);
                $expression = $parser->parse();

                $interpreter = new Interpreter($expression);
                $value = $interpreter->interpret();
                
                $expression->value = $value->value;

                if ($expression->printTree) {
                    echo $this->compact_print_r($expression);
                }

                if ($expression->printExpression) {
                    echo $expression.' = ';
                }

                switch ($expression->mode) {
                    case NumberType::INT:
                        echo $value->__toString().PHP_EOL;
                        break;
                    case NumberType::HEX:
                        echo sprintf('0x%04x', $value->value).PHP_EOL;
                        break;
                    case NumberType::OCTAL:
                        echo sprintf('0o%03o', $value->value).PHP_EOL;
                        break;
                    case NumberType::BINARY:
                        echo sprintf('0b%08b', $value->value).PHP_EOL;
                        break;
                    default:
                        echo $value->__toString().PHP_EOL;
                }
            } catch (Exception $e) {
                echo $e->getMessage().PHP_EOL;
            }
        }

        return 0;
    }

    private function compact_print_r(Expression $var): string
    {
        $output = print_r($var, true);

        $output = preg_replace('/\R\s*\(/', ' (', $output) ?? '';
        $output = preg_replace('/\R+/', "\n", $output) ?? '';

        return $output;
    }
}
