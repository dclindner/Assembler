<?php

declare(strict_types=1);

use App\Interpreter\Engine\Lexer;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;

test('Test empty string', function (): void {
    $tokens = (new Lexer(''))->generate_tokens();
    expect($tokens)->toBeEmpty();
});

test('Test whitespace handling', function (): void {
    $tokens = (new Lexer(" \t\n  \t\t\n\n"))->generate_tokens();
    expect($tokens)->toBeEmpty();

});

test('Test number handling', function (): void {
    $tokens = (new Lexer('123 124 0xfefe 0b011'))->generate_tokens();
    expect($tokens)->toMatchArray([
        new Token(TokenType::NUMBER, 123, 1),
        new Token(TokenType::NUMBER, 124, 5),
        new Token(TokenType::NUMBER, 65278, 9),
        new Token(TokenType::NUMBER, 3, 16),
    ]);
});

test('Test operators', function (): void {
    $tokens = (new Lexer('+-*/'))->generate_tokens();
    expect($tokens)->toMatchArray([
        new Token(TokenType::PLUS, null, 1),
        new Token(TokenType::MINUS, null, 2),
        new Token(TokenType::MULTIPLY, null, 3),
        new Token(TokenType::DIVIDE, null, 4),
    ]);
});

test('Test parenthesis', function (): void {
    $tokens = (new Lexer('()'))->generate_tokens();
    expect($tokens)->toMatchArray([
        new Token(TokenType::LPAREN, null, 1),
        new Token(TokenType::RPAREN, null, 2),
    ]);
});

test('Test expression', function (): void {
    $tokens = (new Lexer('27 + (43 / 36 - 48) * 51'))->generate_tokens();
    expect($tokens)->toMatchArray([
        new Token(TokenType::NUMBER, 27, 1),
        new Token(TokenType::PLUS, null, 4),
        new Token(TokenType::LPAREN, null, 6),
        new Token(TokenType::NUMBER, 43, 7),
        new Token(TokenType::DIVIDE, null, 10),
        new Token(TokenType::NUMBER, 36, 12),
        new Token(TokenType::MINUS, null, 15),
        new Token(TokenType::NUMBER, 48, 17),
        new Token(TokenType::RPAREN, null, 19),
        new Token(TokenType::MULTIPLY, null, 21),
        new Token(TokenType::NUMBER, 51, 23),
    ]);
});

test('Test exponent and bitwise operators', function (): void {
    $tokens = (new Lexer('2 ** 3 & 4 | 5 ^ 6'))->generate_tokens();

    expect($tokens)->toMatchArray([
        new Token(TokenType::NUMBER, 2, 1),
        new Token(TokenType::EXPONENT, null, 3),
        new Token(TokenType::NUMBER, 3, 6),
        new Token(TokenType::AND, null, 8),
        new Token(TokenType::NUMBER, 4, 10),
        new Token(TokenType::OR, null, 12),
        new Token(TokenType::NUMBER, 5, 14),
        new Token(TokenType::XOR, null, 16),
        new Token(TokenType::NUMBER, 6, 18),
    ]);
});

test('Test mode prefixes are tokenized', function (): void {
    $tokens = (new Lexer('T E X B O I 42'))->generate_tokens();

    expect($tokens)->toMatchArray([
        new Token(TokenType::TREE, null, 1),
        new Token(TokenType::EXPRESSION, null, 3),
        new Token(TokenType::MODE_HEX, null, 5),
        new Token(TokenType::MODE_BINARY, null, 7),
        new Token(TokenType::MODE_OCTAL, null, 9),
        new Token(TokenType::MODE_INTEGER, null, 11),
        new Token(TokenType::NUMBER, 42, 13),
    ]);
});

test('Test identifiers', function (): void {
    $tokens = (new Lexer('alpha beta_2'))->generate_tokens();

    expect($tokens)->toMatchArray([
        new Token(TokenType::IDENTIFIER, 'alpha', 1),
        new Token(TokenType::IDENTIFIER, 'beta_2', 7),
    ]);
});

test('Test invalid characters throw', function (): void {
    (new Lexer('2 @ 3'))->generate_tokens();
})->throws(Exception::class);

test('Test invalid operator sequence throws', function (): void {
    (new Lexer('2 ?? 3'))->generate_tokens();
})->throws(Exception::class);
