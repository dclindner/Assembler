<?php

declare(strict_types=1);

use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Types\AddNode;
use App\Interpreter\Types\AndNode;
use App\Interpreter\Types\DivideNode;
use App\Interpreter\Types\ExponentNode;
use App\Interpreter\Types\Expression;
use App\Interpreter\Types\IdentifierNode;
use App\Interpreter\Types\MinusNode;
use App\Interpreter\Types\ModuloNode;
use App\Interpreter\Types\MultiplyNode;
use App\Interpreter\Types\Node;
use App\Interpreter\Types\Number;
use App\Interpreter\Types\NumberNode;
use App\Interpreter\Types\OrNode;
use App\Interpreter\Types\PlusNode;
use App\Interpreter\Types\SubtractNode;
use App\Interpreter\Types\XorNode;

test('Throws fault when Node does not have corresponding visitor method', function (): void {
    $expression = new Expression(new DummyNode(new NumberNode(51)));
    new Interpreter($expression)->interpret();
})->throws(Exception::class);

test('Ensure can handle a single number', function (): void {
    $expression = new Expression(new NumberNode(51));
    $result = new Interpreter($expression)->interpret();

    $number = new Number(51);
    expect($result->value)->toBe($number->value);
    expect($expression->__toString())->toBe('51');
    expect($number->__toString())->toBe('51');
});

test('Test single AddNode operation', function (): void {
    $expression = new Expression(new AddNode(new NumberNode(27), new NumberNode(14)));
    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(41);
    expect($expression->__toString())->toBe('(27 + 14)');
});

test('Test single SubtractNode operation', function (): void {
    $expression = new Expression(new SubtractNode(new NumberNode(27), new NumberNode(14)));
    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(13);
    expect($expression->__toString())->toBe('(27 - 14)');
});

test('Test single MultiplyNode operation', function (): void {
    $expression = new Expression(new MultiplyNode(new NumberNode(27), new NumberNode(14)));
    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(378);
    expect($expression->__toString())->toBe('(27 * 14)');
});

test('Test single integer DivideNode operation', function (): void {
    $expression = new Expression(new DivideNode(new NumberNode(27), new NumberNode(14)));
    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(1);
    expect($expression->__toString())->toBe('(27 / 14)');
});

test('Test divide by zero operation', function (): void {
    $expression = new Expression(new DivideNode(new NumberNode(27), new NumberNode(0)));
    new Interpreter($expression)->interpret();
})->throws(Exception::class);

test('Test full expression given an AST (27 + (((43 / 36) - 48) * 51))', function (): void {
    $expression = new Expression(new AddNode(
        new NumberNode(27),
        new MultiplyNode(
            new SubtractNode(
                new DivideNode(
                    new NumberNode(43),
                    new NumberNode(36)
                ),
                new NumberNode(48)
            ),
            new NumberNode(51)
        )
    )
    );

    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(-2370);
    expect($expression->__toString())->toBe('(27 + (((43 / 36) - 48) * 51))');
});

test('Test modulo by zero operation', function (): void {
    $expression = new Expression(new ModuloNode(new NumberNode(27), new NumberNode(0)));

    new Interpreter($expression)->interpret();
})->throws(Exception::class);

test('Test exponentiation with positive integers', function (): void {
    $expression = new Expression(new ExponentNode(new NumberNode(2), new NumberNode(10)));

    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(1024);
    expect($expression->__toString())->toBe('(2 ** 10)');
});

test('Test exponentiation with negative exponent throws', function (): void {
    $expression = new Expression(new ExponentNode(new NumberNode(2), new NumberNode(-1)));

    new Interpreter($expression)->interpret();
})->throws(Exception::class);

test('Test integer division truncates toward zero for negatives', function (): void {
    $expression = new Expression(new DivideNode(new NumberNode(-3), new NumberNode(2)));

    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(-1);
    expect($expression->__toString())->toBe('(-3 / 2)');
});

test('Test modulo keeps PHP-compatible negative semantics', function (): void {
    $expression = new Expression(new ModuloNode(new NumberNode(-3), new NumberNode(2)));

    $result = new Interpreter($expression)->interpret();
    expect($result->value)->toBe(-1);
    expect($expression->__toString())->toBe('(-3 % 2)');
});

test('Test identifier without label handler throws', function (): void {
    $expression = new Expression(new IdentifierNode('symbol'));

    new Interpreter($expression)->interpret();
})->throws(Exception::class);

test('Test bitwise and/or/xor operations', function (): void {
    $and = new Expression(new AndNode(new NumberNode(12), new NumberNode(10)));
    $or = new Expression(new OrNode(new NumberNode(12), new NumberNode(10)));
    $xor = new Expression(new XorNode(new NumberNode(12), new NumberNode(10)));

    expect(new Interpreter($and)->interpret()->value)->toBe(8)
        ->and($and->__toString())->toBe('(12 & 10)')
        ->and(new Interpreter($or)->interpret()->value)->toBe(14)
        ->and($or->__toString())->toBe('(12 | 10)')
        ->and(new Interpreter($xor)->interpret()->value)->toBe(6)
        ->and($xor->__toString())->toBe('(12 ^ 10)');
});

test('Test unary plus and minus nodes', function (): void {
    $plus = new Expression(new PlusNode(new NumberNode(9)));
    $minus = new Expression(new MinusNode(new NumberNode(9)));

    expect(new Interpreter($plus)->interpret()->value)->toBe(9)
        ->and($plus->__toString())->toBe('(+9)')
        ->and(new Interpreter($minus)->interpret()->value)->toBe(-9)
        ->and($minus->__toString())->toBe('(-9)');
});

class DummyNode extends Node
{
    public function __construct(public Node $node_a) {}

    #[Override]
    public function __toString(): string
    {
        return "{$this->node_a}";
    }
}
