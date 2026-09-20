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
    private int $pos;
    private ?string $current_char;

    /** @var array<int,Token> */
    private array $tokens;

    const WHITESPACE = " \n\t";
    const INTDIGITS = "0123456789";
    const OCTALDIGITS = "01234567";
    const HEXDIGITS = "0123456789ABCDEFabcdef";
    const BINARYDIGITS = "01";
    const NUMFORMAT = "xbo";
    const MODES = "TEXBOI";

    private const MODE_MAP = [
        'T' => TokenType::PRINTTREE,
        'E' => TokenType::EXPRESSION,
        'X' => TokenType::HEXNUMBER,
        'B' => TokenType::BINARYNUMBER,
        'O' => TokenType::OCTALNUMBER,
        'I' => TokenType::INTEGERNUMBER,
    ];

    private const OPERATOR_MAP = [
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

    private const FORMAT_MAP = [
        'x' => NumberType::HEX,
        'b' => NumberType::BINARY,
        'o' => NumberType::OCTAL,
    ];

    public function __construct(private string $expression)
    {
        $this->pos = 0;
        $this->current_char = ($this->expression === "") ? null : $this->expression[0];
        $this->tokens = [];
    }

    private function advance(): void
    {
        $this->pos += 1;

        if ($this->pos >= strlen($this->expression)) {
            $this->current_char = null;
        } else {
            $this->current_char = $this->expression[$this->pos];
        }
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

            if (strpos(self::WHITESPACE, $current) !== false) {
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

            throw new Exception("Illegal character in expression '{$current}' at position " . ($this->pos + 1) . ".");
        }

        return $this->tokens;
    }

    private function peekChar(): ?string
    {
        $nextPos = $this->pos + 1;

        if ($nextPos >= strlen($this->expression)) {
            return null;
        }

        return $this->expression[$nextPos];
    }

    /**
     * Generate Number: Generate a valid number from a given string.
     *
     * @return Token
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
            NumberType::INT    => [self::INTDIGITS, 'intval'],
            NumberType::HEX    => [self::HEXDIGITS, 'hexdec'],
            NumberType::BINARY => [self::BINARYDIGITS, 'bindec'],
            NumberType::OCTAL  => [self::OCTALDIGITS, 'octdec'],
        };

        while ($this->current_char !== null && strpos($digitsConstant, $this->current_char) !== false) {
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
            throw new Exception("Unsupported operator '{$op}' at position " . ($start + 1) . ".");
        }

        $this->advance();

        return new Token(self::OPERATOR_MAP[$op], position: $start + 1);
    }

    /**
     * Generate Number: Generate a valid number from a given string.
     *
     * @return Token
     */
    private function generate_identifier(): Token
    {
        $identifier_str = $this->current_char;
        $this->advance();
        $starting_position = $this->pos;

        while ($this->current_char !== null && ! empty($identifier_str) && $this->validateIdentifierString($identifier_str . $this->current_char)) {
            $identifier_str .= $this->current_char;
            $this->advance();
        }

        return new Token(TokenType::IDENTIFIER, $identifier_str, $starting_position);
    }

    /**
     * Validate Identifier String
     *
     * @param string $identifier
     * @return boolean
     */
    public function validateIdentifierString(string $identifier): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier) === 1;
    }
}
