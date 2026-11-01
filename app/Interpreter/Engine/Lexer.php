<?php

declare(strict_types=1);

namespace App\Interpreter\Engine;

use App\Interpreter\Types\NumberType;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;
use Exception;

/**
 * Lexer - Produce Tokens from a String Expression
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class Lexer
{
    public const string WHITESPACE = " \n\t";

    public const string INTDIGITS = '0123456789';

    public const string OCTALDIGITS = '01234567';

    public const string HEXDIGITS = '0123456789ABCDEFabcdef';

    public const string BINARYDIGITS = '01';

    public const string NUMFORMAT = 'xbo';

    public const string MODES = 'TEXBOI';

    /** @var array<string, TokenType> */
    private const array MODE_MAP = [
        'T' => TokenType::TREE,
        'E' => TokenType::EXPRESSION,
        'X' => TokenType::MODE_HEX,
        'B' => TokenType::MODE_BINARY,
        'O' => TokenType::MODE_OCTAL,
        'I' => TokenType::MODE_INTEGER,
    ];

    /** @var array<string, TokenType> */
    private const array OPERATOR_MAP = [
        '+' => TokenType::PLUS,
        '-' => TokenType::MINUS,
        '*' => TokenType::MULTIPLY,
        '%' => TokenType::MODULO,
        '/' => TokenType::DIVIDE,
        '(' => TokenType::LPAREN,
        ')' => TokenType::RPAREN,
        '**' => TokenType::EXPONENT,
        '|' => TokenType::OR,
        '&' => TokenType::AND,
        '^' => TokenType::XOR,
    ];

    /** @var array<string, NumberType> */
    private const array FORMAT_MAP = [
        'x' => NumberType::HEX,
        'b' => NumberType::BINARY,
        'o' => NumberType::OCTAL,
    ];

    private int $pos;

    private ?string $current_char;

    /** @var array<int,Token> */
    private array $tokens;

    public function __construct(private string $expression)
    {
        $this->pos = 0;
        $this->current_char = ($this->expression === '') ? null : $this->expression[0];
        $this->tokens = [];
    }

    /**
     * Generate Tokens - Constructs an array of tokens representing the expression
     * from the given expression string.
     *
     * @return array<int,Token>
     */
    public function generate_tokens(): array
    {
        while ($this->current_char !== null) {
            $current = $this->current_char;

            if (mb_strpos(self::WHITESPACE, $current) !== false) {
                $this->advance();

                continue;
            }

            if (ctype_digit($current)) {
                $this->tokens[] = $this->generate_number();

                continue;
            }

            if (array_key_exists($current, self::MODE_MAP)) {
                $this->advance();
                $start = $this->pos;
                $this->tokens[] = new Token(self::MODE_MAP[$current], position: $start);

                continue;
            }

            if (
                $this->current_char === '*' && $this->peekChar() === '*' ||
                $this->current_char === '*' ||
                $this->current_char === '+' ||
                $this->current_char === '-' ||
                $this->current_char === '/' ||
                $this->current_char === '%' ||
                $this->current_char === '(' ||
                $this->current_char === ')' ||
                $this->current_char === '|' ||
                $this->current_char === '&' ||
                $this->current_char === '^'
            ) {
                $this->tokens[] = $this->generate_operator_token();

                continue;
            }

            if ($this->validateIdentifierString($current)) {
                $this->tokens[] = $this->generate_identifier();

                continue;
            }

            throw new Exception("Illegal character in expression '{$current}' at position ".($this->pos + 1).'.');
        }

        return $this->tokens;
    }

    /**
     * Validate Identifier String
     */
    public function validateIdentifierString(string $identifier): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier) === 1;
    }

    private function advance(): void
    {
        $this->pos += 1;

        if ($this->pos >= mb_strlen($this->expression)) {
            $this->current_char = null;
        } else {
            $this->current_char = $this->expression[$this->pos];
        }
    }

    private function peekChar(): ?string
    {
        $nextPos = $this->pos + 1;

        if ($nextPos >= mb_strlen($this->expression)) {
            return null;
        }

        return $this->expression[$nextPos];
    }

    /**
     * Generate Number: Generate a valid number from a given string.
     */
    private function generate_number(): Token
    {
        $numberFormat = NumberType::INT;
        $number_str = $this->current_char;
        $this->advance();
        $current_pos = $this->pos;

        if ($number_str === '0' && $this->current_char !== null) {
            if (isset(self::FORMAT_MAP[$this->current_char])) {
                $numberFormat = self::FORMAT_MAP[$this->current_char];
                $this->advance();
            }
        }

        [$digitsConstant, $conversionFunc] = match ($numberFormat) {
            NumberType::INT => [self::INTDIGITS, 'intval'],
            NumberType::HEX => [self::HEXDIGITS, 'hexdec'],
            NumberType::BINARY => [self::BINARYDIGITS, 'bindec'],
            NumberType::OCTAL => [self::OCTALDIGITS, 'octdec'],
        };

        while ($this->current_char !== null && mb_strpos($digitsConstant, $this->current_char) !== false) {
            $number_str .= $this->current_char;
            $this->advance();
        }

        return new Token(TokenType::NUMBER, (int) $conversionFunc($number_str), $current_pos);
    }

    /**
     * Generate Token: Generate a valid token from a series of characters.
     */
    private function generate_operator_token(): Token
    {
        $start = $this->pos;

        if ($this->current_char === '*' && $this->peekChar() === '*') {
            $this->advance();
            $this->advance();

            return new Token(TokenType::EXPONENT, position: $start + 1);
        }

        $op = $this->current_char;

        if (is_null($op) || ! array_key_exists($op, self::OPERATOR_MAP)) {
            throw new Exception("Unsupported operator '{$op}' at position ".($start + 1).'.');
        }

        $this->advance();

        return new Token(self::OPERATOR_MAP[$op], position: $start + 1);
    }

    /**
     * Generate Number: Generate a valid number from a given string.
     */
    private function generate_identifier(): Token
    {
        $identifier_str = $this->current_char;
        $this->advance();
        $starting_position = $this->pos;

        while ($this->current_char !== null && ! empty($identifier_str) && $this->validateIdentifierString($identifier_str.$this->current_char)) {
            $identifier_str .= $this->current_char;
            $this->advance();
        }

        return new Token(TokenType::IDENTIFIER, $identifier_str, $starting_position);
    }
}
