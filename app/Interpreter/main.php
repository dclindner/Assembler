<?php

declare(strict_types=1);

namespace App\Interpreter;

use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Engine\Lexer;
use App\Interpreter\Engine\Parser;
use Exception;

while (true) {
    try {
        if (function_exists('readline')) {
            $expression = readline('calc> ');

            if ($expression === false) {
                break;
            }

        } else {
            echo 'calc > ';
            $expression = fgets(STDIN);

            if ($expression === false) {
                break;
            }
            $expression = mb_rtrim($expression, "\r\n");
        }

        if (empty($expression)) {
            continue;
        }

        $lexer = new Lexer($expression);
        $tokens = $lexer->generate_tokens();

        $parser = new Parser($tokens);
        $tree = $parser->parse();

        $interpreter = new Interpreter($tree);
        $value = $interpreter->interpret();

        echo $value->__toString().PHP_EOL;
    } catch (Exception $e) {
        echo $e->getMessage().PHP_EOL;
    }
}
