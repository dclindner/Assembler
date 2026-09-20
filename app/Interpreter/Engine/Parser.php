<?php

declare(strict_types=1);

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
 * Grammar Rules:
 *
 * program         = { mode-prefix }, expression, EOF ;
 *                 // Parses the full input: optional mode flags, then one expression,
 *                 // and then requires the end of input.
 *
 * mode-prefix     = HEXNUMBER
 *                 | BINARYNUMBER
 *                 | OCTALNUMBER
 *                 | INTEGERNUMBER
 *                 | PRINTTREE
 *                 | EXPRESSION ;
 *                 // Optional directives that set the numeric base or enable output modes.
 *
 * expression      = additive ;
 *                 // The top-level expression rule.
 *
 * additive        = bitwise_or, { ("+" | "-"), bitwise_or } ;
 *                 // Adds or subtracts one or more bitwise-or expressions.
 *
 * bitwise_or      = bitwise_xor, { "|", bitwise_xor } ;
 *                 // Combines terms with bitwise OR.
 *
 * bitwise_xor     = bitwise_and, { "⊕", bitwise_and } ;
 *                 // Combines terms with bitwise XOR.
 *
 * bitwise_and     = multiplicative, { "&", multiplicative } ;
 *                 // Combines terms with bitwise AND.
 *
 * multiplicative  = unary, { ("*" | "/" | "%"), unary } ;
 *                 // Multiplies, divides, or takes modulo of unary expressions.
 *
 * unary           = ("+" | "-"), unary
 *                 | power ;
 *                 // Applies unary plus/minus before evaluating the next power.
 *
 * power           = primary, [ EXPONENT, unary ] ;
 *                 // Evaluates exponentiation, using a right-associative structure.
 *
 * primary         = NUMBER
 *                 | IDENTIFIER
 *                 | "(", expression, ")" ;
 *                 // The atomic values: numeric literals, identifiers, or grouped expressions.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class Parser {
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

    private function raise_error(string $message = ""): never {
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

    private const MODETOKENS = [
        TokenType::HEXNUMBER,
        TokenType::BINARYNUMBER,
        TokenType::OCTALNUMBER,
        TokenType::INTEGERNUMBER,
        TokenType::PRINTTREE,
        TokenType::EXPRESSION,
    ];

    private function setModes(): void
    {
        $numberModeSet = false;

        while (
            $this->current_token !== null &&
            in_array($this->current_token->type, self::MODETOKENS, true)
        ) {
            $token = $this->current_token;

            $newMode = match ($token->type) {
                TokenType::HEXNUMBER => NumberType::HEX,
                TokenType::BINARYNUMBER => NumberType::BINARY,
                TokenType::OCTALNUMBER => NumberType::OCTAL,
                TokenType::INTEGERNUMBER => NumberType::INT,
                default => null,
            };

            if ($newMode !== null) {
                if ($numberModeSet && $this->mode !== $newMode) {
                    $this->raise_error("Multiple number modes are not allowed.");
                }

                $this->mode = $newMode;
                $numberModeSet = true;
            }

            if ($token->type === TokenType::PRINTTREE) {
                $this->printTree = true;
            }

            if ($token->type === TokenType::EXPRESSION) {
                $this->printExpression = true;
            }

            $this->advance();
        }
    }

    private function expression(): Node
    {
        return $this->additive();
    }

    private function additive(): Node
    {
        $result = $this->bitwiseOr();

        while ($this->current_token !== null) {
            if ($this->current_token->type === TokenType::PLUS) {
                $this->advance();
                $result = new AddNode($result, $this->bitwiseOr());
            } elseif ($this->current_token->type === TokenType::MINUS) {
                $this->advance();
                $result = new SubtractNode($result, $this->bitwiseOr());
            } else {
                break;
            }
        }

        return $result;
    }

    private function bitwiseOr(): Node
    {
        $result = $this->bitwiseXor();

        while ($this->current_token?->type === TokenType::OR) {
            $this->advance();
            $result = new OrNode($result, $this->bitwiseXor());
        }

        return $result;
    }

    private function bitwiseXor(): Node
    {
        $result = $this->bitwiseAnd();

        while ($this->current_token?->type === TokenType::XOR) {
            $this->advance();
            $result = new XorNode($result, $this->bitwiseAnd());
        }

        return $result;
    }

    private function bitwiseAnd(): Node
    {
        $result = $this->multiplicative();

        while ($this->current_token?->type === TokenType::AND) {
            $this->advance();
            $result = new AndNode($result, $this->multiplicative());
        }

        return $result;
    }

    private function multiplicative(): Node
    {
        $result = $this->unary();

        while ($this->current_token !== null) {
            $result = match ($this->current_token->type) {
                TokenType::MULTIPLY => $this->binaryOperation(
                    $result,
                    fn(Node $left, Node $right): Node => new MultiplyNode($left, $right)
                ),
                TokenType::DIVIDE => $this->binaryOperation(
                    $result,
                    fn(Node $left, Node $right): Node => new DivideNode($left, $right)
                ),
                TokenType::MODULO => $this->binaryOperation(
                    $result,
                    fn(Node $left, Node $right): Node => new ModuloNode($left, $right)
                ),
                default => $result,
            };

            if (
                !in_array($this->current_token->type, [
                    TokenType::MULTIPLY,
                    TokenType::DIVIDE,
                    TokenType::MODULO,
                ], true)
            ) {
                break;
            }
        }

        return $result;
    }
    
    /**
     * Binary Operation
     *
     * @param Node $left
     * @param callable(Node, Node): Node $constructor
     * @return Node
     */
    private function binaryOperation(Node $left, callable $constructor): Node
    {
        $this->advance();

        if ($this->current_token === null) {
            $this->raise_error("Expecting an operand.");
        }

        return $constructor($left, $this->unary());
    }

    private function unary(): Node
    {
        if ($this->current_token?->type === TokenType::PLUS) {
            $this->advance();
            return new PlusNode($this->unary());
        }

        if ($this->current_token?->type === TokenType::MINUS) {
            $this->advance();
            return new MinusNode($this->unary());
        }

        return $this->power();
    }

    private function power(): Node
    {
        $result = $this->primary();

        if ($this->current_token?->type === TokenType::EXPONENT) {
            $this->advance();
            $result = new ExponentNode($result, $this->unary());
        }

        return $result;
    }

    /**
     * Primary
     *
     * @return Node
     * @throws Exception
     */
    private function primary(): Node
    {
        $token = $this->current_token;

        if ($token === null) {
            $this->raise_error("Expecting an operand.");
        }

        if ($token->type === TokenType::LPAREN) {
            $this->advance();
            $result = $this->expression();

            if ($this->current_token?->type !== TokenType::RPAREN) {
                $this->raise_error("Expecting closing parenthesis.");
            }

            $this->advance();
            return $result;
        }

        if ($token->type === TokenType::NUMBER) {
            $this->advance();
            return new NumberNode((int) $token->value);
        }

        if ($token->type === TokenType::IDENTIFIER) {
            $this->advance();
            return new IdentifierNode((string) $token->value);
        }

        $this->raise_error(
            "Unexpected token at character {$token->position}."
        );
    }
}
