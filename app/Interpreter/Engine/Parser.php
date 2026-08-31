<?php

namespace App\Interpreter\Engine;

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
use App\Interpreter\Types\NumberNode;
use App\Interpreter\Types\NumberType;
use App\Interpreter\Types\OrNode;
use App\Interpreter\Types\PlusNode;
use App\Interpreter\Types\SubtractNode;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;
use App\Interpreter\Types\XorNode;
use Exception;

/**
 * Parser - Constructs Recursive Descent Tree
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
class Parser {
    /** @var array<int,Token> */
    private array $tokens;
    private int $pos;
    private ?Token $current_token;
    private NumberType $mode;
    private bool $printTree;
    private bool $printExpression;

    /**
     * Constructor
     *
     * @param Token[] $tokens
     */
    public function __construct(array $tokens)
    {
        $this->tokens = array_values($tokens);
        $this->pos = 0;
        $this->current_token = isset($this->tokens[0]) ? $this->tokens[0] : null;
        $this->mode = NumberType::INT;
        $this->printTree = false;
        $this->printExpression = false;
    }

    private function raise_error(string $message = ""): void {
        throw new Exception("Invalid syntax. " . $message);
    }

    private function advance(): void
    {
        $this->pos += 1;
        $this->current_token = isset($this->tokens[$this->pos]) ? $this->tokens[$this->pos] : null;
    }

    public function parse(): Expression
    {
        if ($this->current_token === null) {
            $this->raise_error();
        }

        $this->setModes();

        $result = new Expression($this->expression(), $this->mode);

        if ($this->current_token !== null) {
            $this->raise_error();
        }

        if ($this->printTree) {
            dump($result);
        }

        if ($this->printExpression) {
            echo $result . " = ";
        }

        return $result;
    }

    const MODETOKENS = [
        TokenType::HEXNUMBER,
        TokenType::BINARYNUMBER,
        TokenType::OCTALNUMBER,
        TokenType::INTEGERNUMBER,
        TokenType::PRINTTREE,
        TokenType::EXPRESSION,
    ];

    private function setModes(): void
    {
        while ($this->current_token !== null && in_array($this->current_token->type, self::MODETOKENS, true)) {
            match($this->current_token->type) {
                TokenType::HEXNUMBER => $this->mode = NumberType::HEX,
                TokenType::BINARYNUMBER => $this->mode = NumberType::BINARY,
                TokenType::OCTALNUMBER => $this->mode = NumberType::OCTAL,
                TokenType::INTEGERNUMBER => $this->mode = NumberType::INT,
                TokenType::PRINTTREE => $this->printTree = true,
                TokenType::EXPRESSION => $this->printExpression = true,
            };

            $this->advance();
        }
    }

    const EXPRESSIONTOKENS = [
        TokenType::PLUS,
        TokenType::MINUS,
    ];

    private function expression(): Node
    {
        $result = $this->term();

        while ($this->current_token !== null && in_array($this->current_token->type, self::EXPRESSIONTOKENS, true)) {
            if ($this->current_token->type === TokenType::PLUS) {
                $this->advance();
                $result = new AddNode($result, $this->term());
            } elseif ($this->current_token->type === TokenType::MINUS) {
                $this->advance();
                $result = new SubtractNode($result, $this->term());
            }
        }

        return $result;
    }

    const TERMTOKENS = [
        TokenType::MULTIPLY,
        TokenType::DIVIDE,
        TokenType::MODULO,
        TokenType::EXPONENT,
        TokenType::AND,
        TokenType::OR,
        TokenType::XOR,
    ];

    private function term(): Node
    {
        $result = $this->factor();

        while ($this->current_token !== null && in_array($this->current_token->type, self::TERMTOKENS, true)) {
            $result = match ($this->current_token->type) {
                TokenType::MULTIPLY => (function(Node $result): MultiplyNode {
                    $this->advance();
                    return new MultiplyNode($result, $this->factor());
                })($result),

                TokenType::DIVIDE => (function(Node $result): DivideNode   {
                    $this->advance();
                    return new DivideNode($result, $this->factor());
                })($result),

                TokenType::MODULO => (function(Node $result): ModuloNode {
                    $this->advance();
                    return new ModuloNode($result, $this->factor());
                })($result),

                TokenType::EXPONENT => (function(Node $result): ExponentNode {
                    $this->advance();
                    return new ExponentNode($result, $this->factor());
                })($result),

                TokenType::AND => (function(Node $result): AndNode {
                    $this->advance();
                    return new AndNode($result, $this->factor());
                })($result),

                TokenType::OR => (function(Node $result): OrNode {
                    $this->advance();
                    return new OrNode($result, $this->factor());
                })($result),

                TokenType::XOR => (function(Node $result): XorNode {
                    $this->advance();
                    return new XorNode($result, $this->factor());
                })($result),
            };
        }

        return $result;
    }

    /**
     * Factor
     *
     * @return Node
     * @throws Exception
     */
    private function factor(): Node
    {
        $token = $this->current_token;

        if (is_null($token)) {
            throw new Exception("Invalid syntax. Expecting a factor.");
        }

        if ($token->type === TokenType::LPAREN) {
            $this->advance();
            $result = $this->expression();

            if ($this->current_token === null || $this->current_token->type !== TokenType::RPAREN) {
                $this->raise_error("Expecting closing parenthesis.");
            }

            $this->advance();
            return $result;

        } elseif ($token->type === TokenType::NUMBER) {
            $this->advance();
            return new NumberNode((int) $token->value);

        } elseif ($token->type === TokenType::IDENTIFIER) {
            $this->advance();
            return new IdentifierNode((string) $token->value);

        } elseif ($token->type === TokenType::PLUS) {
            $this->advance();
            return new PlusNode($this->factor());

        } elseif ($token->type === TokenType::MINUS) {
            $this->advance();
            return new MinusNode($this->factor());
        }

        throw new Exception("Invalid syntax at character {$token->position}.");
    }
}
