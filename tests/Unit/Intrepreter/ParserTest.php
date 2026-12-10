<?php

declare(strict_types=1);

use App\Interpreter\Engine\Parser;
use App\Interpreter\Types\AddNode;
use App\Interpreter\Types\AndNode;
use App\Interpreter\Types\DivideNode;
use App\Interpreter\Types\ExponentNode;
use App\Interpreter\Types\Expression;
use App\Interpreter\Types\IdentifierNode;
use App\Interpreter\Types\MinusNode;
use App\Interpreter\Types\ModuloNode;
use App\Interpreter\Types\MultiplyNode;
use App\Interpreter\Types\NumberNode;
use App\Interpreter\Types\NumberType;
use App\Interpreter\Types\OrNode;
use App\Interpreter\Types\PlusNode;
use App\Interpreter\Types\SubtractNode;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;
use App\Interpreter\Types\XorNode;

// ...existing code...

test('Test arithmetic and modulo operations', function (): void {
    $operations = [
        [TokenType::PLUS, AddNode::class],
        [TokenType::MINUS, SubtractNode::class],
        [TokenType::MULTIPLY, MultiplyNode::class],
        [TokenType::DIVIDE, DivideNode::class],
        [TokenType::MODULO, ModuloNode::class],
    ];

    foreach ($operations as [$operator, $nodeType]) {
        $node = new Parser([
            new Token(TokenType::NUMBER, 27),
            new Token($operator),
            new Token(TokenType::NUMBER, 14),
        ])->parse();

        expect($node)
            ->toBeInstanceOf(Expression::class)
            ->and($node->node)
            ->toBeInstanceOf($nodeType)
            ->toEqual(new $nodeType(
                new NumberNode(27),
                new NumberNode(14),
            ));
    }
});

test('Test unary plus and minus', function (): void {
    $tests = [
        [
            'tokens' => [
                new Token(TokenType::MINUS),
                new Token(TokenType::NUMBER, 5),
            ],
            'expected' => new Expression(
                new MinusNode(new NumberNode(5)),
                NumberType::INT,
            ),
        ],
        [
            'tokens' => [
                new Token(TokenType::PLUS),
                new Token(TokenType::NUMBER, 9),
            ],
            'expected' => new Expression(
                new PlusNode(new NumberNode(9)),
                NumberType::INT,
            ),
        ],
        [
            'tokens' => [
                new Token(TokenType::MINUS),
                new Token(TokenType::LPAREN),
                new Token(TokenType::NUMBER, 3),
                new Token(TokenType::PLUS),
                new Token(TokenType::NUMBER, 4),
                new Token(TokenType::RPAREN),
            ],
            'expected' => new Expression(
                new MinusNode(
                    new AddNode(
                        new NumberNode(3),
                        new NumberNode(4),
                    ),
                ),
                NumberType::INT,
            ),
        ],
    ];

    foreach ($tests as $test) {
        $node = new Parser($test['tokens'])->parse();

        expect($node)->toEqual($test['expected']);
    }
});

test('Test exponentiation is right-associative', function (): void {
    $node = new Parser([
        new Token(TokenType::NUMBER, 2),
        new Token(TokenType::EXPONENT),
        new Token(TokenType::NUMBER, 3),
        new Token(TokenType::EXPONENT),
        new Token(TokenType::NUMBER, 2),
    ])->parse();

    expect($node)->toEqual(new Expression(
        new ExponentNode(
            new NumberNode(2),
            new ExponentNode(
                new NumberNode(3),
                new NumberNode(2),
            ),
        ),
        NumberType::INT,
    ));
});

test('Test bitwise operations and precedence', function (): void {
    $node = new Parser([
        new Token(TokenType::NUMBER, 4),
        new Token(TokenType::AND),
        new Token(TokenType::NUMBER, 3),
        new Token(TokenType::XOR),
        new Token(TokenType::NUMBER, 1),
        new Token(TokenType::OR),
        new Token(TokenType::NUMBER, 2),
    ])->parse();

    expect($node)->toEqual(new Expression(
        new OrNode(
            new XorNode(
                new AndNode(
                    new NumberNode(4),
                    new NumberNode(3),
                ),
                new NumberNode(1),
            ),
            new NumberNode(2),
        ),
        NumberType::INT,
    ));
});

test('Test identifiers and grouped expressions', function (): void {
    $node = new Parser([
        new Token(TokenType::IDENTIFIER, 'x'),
        new Token(TokenType::PLUS),
        new Token(TokenType::LPAREN),
        new Token(TokenType::NUMBER, 2),
        new Token(TokenType::MULTIPLY),
        new Token(TokenType::IDENTIFIER, 'y'),
        new Token(TokenType::RPAREN),
    ])->parse();

    expect($node)->toEqual(new Expression(
        new AddNode(
            new IdentifierNode('x'),
            new MultiplyNode(
                new NumberNode(2),
                new IdentifierNode('y'),
            ),
        ),
        NumberType::INT,
    ));
});

test('Test parser mode prefixes', function (): void {
    $modeTests = [
        [
            'tokens' => [
                new Token(TokenType::MODE_HEX),
                new Token(TokenType::NUMBER, 255),
            ],
            'expectedMode' => NumberType::HEX,
        ],
        [
            'tokens' => [
                new Token(TokenType::MODE_BINARY),
                new Token(TokenType::NUMBER, 10),
            ],
            'expectedMode' => NumberType::BINARY,
        ],
        [
            'tokens' => [
                new Token(TokenType::MODE_OCTAL),
                new Token(TokenType::NUMBER, 77),
            ],
            'expectedMode' => NumberType::OCTAL,
        ],
        [
            'tokens' => [
                new Token(TokenType::MODE_INTEGER),
                new Token(TokenType::NUMBER, 42),
            ],
            'expectedMode' => NumberType::INT,
        ],
    ];

    foreach ($modeTests as $test) {
        $node = new Parser($test['tokens'])->parse();

        expect($node)
            ->toBeInstanceOf(Expression::class)
            ->and($node->mode)
            ->toBe($test['expectedMode']);
    }
});

test('Test output mode flags are accepted', function (): void {
    $node = new Parser([
        new Token(TokenType::TREE),
        new Token(TokenType::EXPRESSION),
        new Token(TokenType::NUMBER, 7),
        new Token(TokenType::PLUS),
        new Token(TokenType::NUMBER, 3),
    ])->parse();

    expect($node)->toEqual(new Expression(
        new AddNode(
            new NumberNode(7),
            new NumberNode(3),
        ),
        NumberType::INT,
        printExpression: true,
        printTree: true
    ));
});

test('Test full expression with precedence rules', function (): void {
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

    $node = new Parser($tokens)->parse();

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
        ),
        NumberType::INT,
    ));
});

// ...existing code...

test('Test empty token list', function (): void {
    $tokens = [];
    $node = new Parser($tokens)->parse();
})->throws(Exception::class);

test('Test numbers', function (): void {
    $node = new Parser([
        new Token(TokenType::NUMBER, 51),
    ])->parse();

    expect($node)->toEqual(new Expression(new NumberNode(51), NumberType::INT));
});

test('Test single operations', function (): void {
    $operations = [
        [TokenType::PLUS, AddNode::class],
        [TokenType::MINUS, SubtractNode::class],
        [TokenType::MULTIPLY, MultiplyNode::class],
        [TokenType::DIVIDE, DivideNode::class],
    ];

    foreach ($operations as [$operator, $nodeType]) {
        $node = new Parser([
            new Token(TokenType::NUMBER, 27),
            new Token($operator),
            new Token(TokenType::NUMBER, 14),
        ])->parse();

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

test('Test full expression', function (): void {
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

    $node = new Parser($tokens)->parse();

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

test('throws on empty input', function (): void {
    new Parser([])->parse();
})->throws(Exception::class);

test('throws on unexpected token', function (): void {
    new Parser([
        new Token(TokenType::PLUS),
    ])->parse();
})->throws(Exception::class);

test('throws on missing operand after operator', function (): void {
    new Parser([
        new Token(TokenType::NUMBER, 12),
        new Token(TokenType::PLUS),
    ])->parse();
})->throws(Exception::class);

test('throws on missing closing parenthesis', function (): void {
    new Parser([
        new Token(TokenType::LPAREN),
        new Token(TokenType::NUMBER, 10),
        new Token(TokenType::PLUS),
        new Token(TokenType::NUMBER, 5),
    ])->parse();
})->throws(Exception::class);

test('throws on conflicting numeric modes', function (): void {
    new Parser([
        new Token(TokenType::MODE_HEX),
        new Token(TokenType::MODE_BINARY),
        new Token(TokenType::NUMBER, 10),
    ])->parse();
})->throws(Exception::class);

test('throws on invalid token sequence', function (): void {
    new Parser([
        new Token(TokenType::NUMBER, 5),
        new Token(TokenType::NUMBER, 7),
    ])->parse();
})->throws(Exception::class);

// ...existing code...
