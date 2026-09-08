<?php

use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Types\AddNode;
use App\Interpreter\Types\DivideNode;
use App\Interpreter\Types\Expression;
use App\Interpreter\Types\MultiplyNode;
use App\Interpreter\Types\Number;
use App\Interpreter\Types\NumberNode;
use App\Interpreter\Types\SubtractNode;

test("Ensure can handle a single number", function () {
	$expression = new Expression(new NumberNode(51));

	$result = (new Interpreter($expression))->interpret();
	expect($result->value)->toBe((new Number(51))->value);
});

test("Test single AddNode operation", function() {
	$expression = new Expression(new AddNode(new NumberNode(27), new NumberNode(14)));
	$result = (new Interpreter($expression))->interpret();
	expect($result->value)->toBe(41);
});

test("Test single SubtractNode operation", function() {
	$expression = new Expression(new SubtractNode(new NumberNode(27), new NumberNode(14)));
	$result = (new Interpreter($expression))->interpret();
	expect($result->value)->toBe(13);
});

test("Test single MultiplyNode operation", function() {
	$expression = new Expression(new MultiplyNode(new NumberNode(27), new NumberNode(14)));
	$result = (new Interpreter($expression))->interpret();
	expect($result->value)->toBe(378);
});

test("Test single integer DivideNode operation", function() {
	$expression = new Expression(new DivideNode(new NumberNode(27), new NumberNode(14)));
	$result = (new Interpreter($expression))->interpret();
	expect($result->value)->toBe(1);
});

test("Test divide by zero operation", function() {
	$expression = new Expression(new DivideNode(new NumberNode(27), new NumberNode(0)));
	(new Interpreter($expression))->interpret();
})->throws(Exception::class);

	
test("Test full expression given an AST (27 + (((43 / 36) - 48) * 51)", function() {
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

	$result = (new Interpreter($expression))->interpret();
	expect($result->value)->toBe(-2370);
});
