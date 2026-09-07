<?php

use App\Interpreter\Engine\Parser;
use App\Interpreter\Types\AddNode;
use App\Interpreter\Types\DivideNode;
use App\Interpreter\Types\Expression;
use App\Interpreter\Types\MultiplyNode;
use App\Interpreter\Types\NumberNode;
use App\Interpreter\Types\NumberType;
use App\Interpreter\Types\SubtractNode;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;

test("Test empty token list", function() {
	$tokens = [];
	$node = (new Parser($tokens))->parse();
})->throws(Exception::class);

test('Test numbers', function () {
    $node = (new Parser([
        new Token(TokenType::NUMBER, 51),
    ]))->parse();

    expect($node)->toEqual(new Expression(new NumberNode(51), NumberType::INT));
});

test('Test single operations', function () {
    $operations = [
        [TokenType::PLUS, AddNode::class],
        [TokenType::MINUS, SubtractNode::class],
        [TokenType::MULTIPLY, MultiplyNode::class],
        [TokenType::DIVIDE, DivideNode::class],
    ];

    foreach ($operations as [$operator, $nodeType]) {
        $node = (new Parser([
            new Token(TokenType::NUMBER, 27),
            new Token($operator),
            new Token(TokenType::NUMBER, 14),
        ]))->parse();

        expect($node)
            ->toBeInstanceOf(Expression::class);

		expect($node->node)
            ->toBeInstanceOf($nodeType)
            ->toEqual(new $nodeType(
                new NumberNode(27),
                new NumberNode(14),
			));
    }
});

test('Test full expression', function () {
    $tokens = [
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
    ];

    $node = (new Parser($tokens))->parse();

    expect($node)->toEqual(new Expression(
        new AddNode(
            new NumberNode(27),
            new MultiplyNode(
                new SubtractNode(
                    new DivideNode(
                        new NumberNode(43),
                        new NumberNode(36),
                    ),
                    new NumberNode(48),
                ),
                new NumberNode(51),
            ),
        ), NumberType::INT,
    ));
});