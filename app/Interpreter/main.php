<?php

namespace App\Interpreter;

use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Engine\Lexer;
use App\Interpreter\Engine\Parser;
use Exception;

while (true) {
    try {
        if (function_exists('readline')) {
            $expression = readline('calc> ');

            if ($expression === false) break;

        } else {
            echo 'calc > ';
            $expression = rtrim(fgets(STDIN), "\r\n");

            if ($expression === false) break;

        }

        if ($expression === null || $expression === '') {
            continue;
        }

        $lexer = new Lexer($expression);
        $tokens = $lexer->generate_tokens();

        $parser = new Parser($tokens);
        $tree = $parser->parse();

        if ($tree === null) continue;

        $interpreter = new Interpreter();
        $interpreter->printTree($tree);
        $value = $interpreter->visit($tree);

        echo $value->__toString() . PHP_EOL;
    } catch (Exception $e) {
        echo $e->getMessage() . PHP_EOL;
    }
}

