<?php

require_once __DIR__ . '/lexer.php';
require_once __DIR__ . '/parser.php';
require_once __DIR__ . '/interpreter.php';

while (true) {
    try {
        if (function_exists('readline')) {
            $text = readline('calc > ');
            if ($text === false) break;
        } else {
            echo 'calc > ';
            $text = rtrim(fgets(STDIN), "\r\n");
            if ($text === false) break;
        }

        if ($text === null || $text === '') {
            continue;
        }

        $lexer = new Lexer($text);
        $tokens = $lexer->generate_tokens();

        $parser = new Parser($tokens);
        $tree = $parser->parse();

        if ($tree === null) continue;

        // var_dump($tree);

        $interpreter = new Interpreter();
        $value = $interpreter->visit($tree);

        echo $value->__toString() . PHP_EOL;
    } catch (Exception $e) {
        echo $e->getMessage() . PHP_EOL;
    }
}

