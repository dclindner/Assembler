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

use function print_r;

/**
 * Parser - Constructs Recursive Descent Tree
 *
 * EBNF Grammar Rules:
 *
 * program         = { mode-prefix }, expression, EOF ;
 *                 // Parses the full input: optional mode flags, then one expression,
 *                 // and then requires the end of input.
 *
 * mode-prefix     = MODE_HEX | MODE_BINARY | MODE_OCTAL | MODE_INTEGER | TREE | EXPRESSION ;
 *                 // Optional directives that set the numeric base or enable output modes.
 *
 * primary         = NUMBER | IDENTIFIER | "(", expression, ")" ;
 *                 // The atomic values: numeric literals, identifiers, or grouped expressions.
 *
 * power           = primary, [ EXPONENT, unary ] ;
 *                 // Evaluates exponentiation, using a right-associative structure.
 *
 * unary           = ("+" | "-"), unary | power ;
 *                 // Applies unary plus/minus before evaluating the next power.
 *
 * multiplicative  = unary, { ("*" | "/" | "%"), unary } ;
 *                 // Multiplies, divides, or takes modulo of unary expressions.
 *
 * additive        = multiplicative, { ("+" | "-"), multiplicative } ;
 *                 // Adds or subtracts one or more multiplicative expressions.
 *
 * bitwise_and     = additive, { "&", additive } ;
 *                 // Combines terms with bitwise AND.
 *
 * bitwise_xor     = bitwise_and, { "⊕", bitwise_and } ;
 *                 // Combines terms with bitwise XOR.
 *
 * bitwise_or      = bitwise_xor, { "|", bitwise_xor } ;
 *                 // Combines terms with bitwise OR.
 *
 * expression      = bitwise_or ;
 *                 // The lowest priority expression rule.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class Parser
{
    /** @var array<TokenType> */
    private const array MODETOKENS = [
        TokenType::MODE_HEX,
        TokenType::MODE_BINARY,
        TokenType::MODE_OCTAL,
        TokenType::MODE_INTEGER,
        TokenType::TREE,
        TokenType::EXPRESSION,
    ];

    /** @var Token[] */
    private array $tokens;

    private int $pos;

    private ?Token $current_token;

    private NumberType $mode;

    private bool $printTree;

    private bool $printExpression;

    /** @param Token[] $tokens */
    public function __construct(array $tokens)
    {
        $this->tokens = array_values($tokens);
        $this->pos = 0;
        $this->current_token = $this->tokens[0] ?? null;
        $this->mode = NumberType::INT;
        $this->printTree = false;
        $this->printExpression = false;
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
            echo $this->compact_print_r($result);
        }

        if ($this->printExpression) {
            echo $result.' = ';
        }

        return $result;
    }

    private function compact_print_r(Expression $var): string
    {
        $output = print_r($var, true);

        $output = preg_replace('/\R\s*\(/', ' (', $output) ?? '';
        $output = preg_replace('/\R+/', "\n", $output) ?? '';

        return $output;
    }

    private function raise_error(string $message = ''): never
    {
        throw new Exception('Invalid syntax. '.$message);
    }

    private function advance(): void
    {
        $this->pos += 1;
        $this->current_token = $this->tokens[$this->pos] ?? null;
    }

    private function setModes(): void
    {
        $numberModeSet = false;

        while (
            $this->current_token !== null &&
            in_array($this->current_token->type, self::MODETOKENS, true)
        ) {
            $token = $this->current_token;

            $newMode = match ($token->type) {
                TokenType::MODE_HEX => NumberType::HEX,
                TokenType::MODE_BINARY => NumberType::BINARY,
                TokenType::MODE_OCTAL => NumberType::OCTAL,
                TokenType::MODE_INTEGER => NumberType::INT,
                default => null,
            };

            if ($newMode !== null) {
                if ($numberModeSet && $this->mode !== $newMode) {
                    $this->raise_error('Multiple number modes are not allowed.');
                }

                $this->mode = $newMode;
                $numberModeSet = true;
            }

            if ($token->type === TokenType::TREE) {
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
        return $this->bitwiseOr();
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
        $result = $this->additive();

        while ($this->current_token?->type === TokenType::AND) {
            $this->advance();
            $result = new AndNode($result, $this->additive());
        }

        return $result;
    }

    private function additive(): Node
    {
        $result = $this->multiplicative();

        while ($this->current_token !== null) {
            if ($this->current_token->type === TokenType::PLUS) {
                $this->advance();
                $result = new AddNode($result, $this->multiplicative());
            } elseif ($this->current_token->type === TokenType::MINUS) {
                $this->advance();
                $result = new SubtractNode($result, $this->multiplicative());
            } else {
                break;
            }
        }

        return $result;
    }

    private function multiplicative(): Node
    {
        $result = $this->unary();

        while ($this->current_token !== null) {
            $operator = $this->current_token->type;

            if (! in_array($operator, [
                TokenType::MULTIPLY,
                TokenType::DIVIDE,
                TokenType::MODULO,
            ], true)) {
                break;
            }

            $result = match ($operator) {
                TokenType::MULTIPLY => $this->binaryOperation(
                    $result,
                    fn (Node $left, Node $right): Node => new MultiplyNode($left, $right)
                ),
                TokenType::DIVIDE => $this->binaryOperation(
                    $result,
                    fn (Node $left, Node $right): Node => new DivideNode($left, $right)
                ),
                TokenType::MODULO => $this->binaryOperation(
                    $result,
                    fn (Node $left, Node $right): Node => new ModuloNode($left, $right)
                ),
            };
        }

        return $result;
    }

    /**
     * Binary Operation
     *
     * @param  callable(Node, Node): Node  $constructor
     */
    private function binaryOperation(Node $left, callable $constructor): Node
    {
        $this->advance();

        if ($this->current_token === null) {
            $this->raise_error('Expecting an operand.');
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
     * @throws Exception
     */
    private function primary(): Node
    {
        $token = $this->current_token;

        if ($token === null) {
            $this->raise_error('Expecting an operand.');
        }

        if ($token->type === TokenType::LPAREN) {
            $this->advance();
            $result = $this->expression();

            if ($this->current_token?->type !== TokenType::RPAREN) {
                $this->raise_error('Expecting closing parenthesis.');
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
