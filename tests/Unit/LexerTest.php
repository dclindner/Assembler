<?php

use App\Interpreter\Engine\Lexer;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;

test("Test empty string", function() {
	$tokens = (new Lexer(""))->generate_tokens();
	expect($tokens)->toBeEmpty();
});
	
test("Test whitespace handling", function() {
	$tokens = (new Lexer(" \t\n  \t\t\n\n"))->generate_tokens();
	expect($tokens)->toBeEmpty();

});

test("Test number handling", function() {
	$tokens = (new Lexer("123 124 0xfefe 0b011"))->generate_tokens();
	expect($tokens)->toMatchArray([
		new Token(TokenType::NUMBER, 123, 1),
		new Token(TokenType::NUMBER, 124, 5),
		new Token(TokenType::NUMBER, 65278, 9),
		new Token(TokenType::NUMBER, 3, 16),
	]);
});
	
test("Test operators", function() {
	$tokens = (new Lexer("+-*/"))->generate_tokens();
	expect($tokens)->toMatchArray([
		new Token(TokenType::PLUS, null, 1),
		new Token(TokenType::MINUS, null, 2),
		new Token(TokenType::MULTIPLY, null, 3),
		new Token(TokenType::DIVIDE, null, 4),
	]);
});

test("Test parenthesis",function() {
	$tokens = (new Lexer("()"))->generate_tokens();
	expect($tokens)->toMatchArray([
		new Token(TokenType::LPAREN, null, 1),
		new Token(TokenType::RPAREN, null, 2),
	]);
});

test("Test expression", function() {
	$tokens = (new Lexer("27 + (43 / 36 - 48) * 51"))->generate_tokens();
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
