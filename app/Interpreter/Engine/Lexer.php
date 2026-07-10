<?php

namespace App\Interpreter\Engine;

use App\Interpreter\Types\NumberType;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;
use Exception;

/**
 * Lexer - Produce Tokens from a String Expression
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Lexer
{
    private int $pos;
    private ?string $current_char;

    const WHITESPACE = " \n\t";
    const INTDIGITS = "0123456789";
    const OCTALDIGITS = "01234567";
    const HEXDIGITS = "0123456789ABCDEFabcdef";
    const BINARYDIGITS = "01";
    const NUMFORMAT = "xbo";
    const MODES = "DXBO";

    public function __construct(private string $expression)
    {
        $this->pos = 0;
        $this->current_char = ($this->expression === "") ? null : $this->expression[0];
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
     * @return array
     */
    public function generate_tokens(): array
    {
        $tokens = [];

        while ($this->current_char !== null) {
            if (strpos(self::WHITESPACE, $this->current_char) !== false) {
                $this->advance();
            } elseif (strpos(self::MODES, $this->current_char) !== false) {
                if ($this->current_char === 'D') {
                    $this->advance();
                    $tokens[] = new Token(TokenType::PRINTTREE);
                } elseif ($this->current_char === 'X') {
                    $this->advance();
                    $tokens[] = new Token(TokenType::HEXNUMBER);
                } elseif ($this->current_char === 'B') {
                    $this->advance();
                    $tokens[] = new Token(TokenType::BINARYNUMBER);
                } elseif ($this->current_char === 'O') {
                    $this->advance();
                    $tokens[] = new Token(TokenType::OCTALNUMBER);
                }             
            } elseif (strpos(self::INTDIGITS, $this->current_char) !== false) {
                $tokens[] = $this->generate_number();
            } elseif ($this->current_char === '+') {
                $this->advance();
                $tokens[] = new Token(TokenType::PLUS);
            } elseif ($this->current_char === '-') {
                $this->advance();
                $tokens[] = new Token(TokenType::MINUS);
            } elseif ($this->current_char === '*') {
                $this->advance();
                $tokens[] = new Token(TokenType::MULTIPLY);
            } elseif ($this->current_char === '%') {
                $this->advance();
                $tokens[] = new Token(TokenType::MODULO);
            } elseif ($this->current_char === '/') {
                $this->advance();
                $tokens[] = new Token(TokenType::DIVIDE);
            } elseif ($this->current_char === '(') {
                $this->advance();
                $tokens[] = new Token(TokenType::LPAREN);
            } elseif ($this->current_char === ')') {
                $this->advance();
                $tokens[] = new Token(TokenType::RPAREN);
            } else {
                throw new Exception("Illegal character '" . $this->current_char . "'");
            }
        }

        return $tokens;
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

        if ($this->current_char === '0') {
            $this->advance();

            if ($this->current_char !== null && strpos(self::NUMFORMAT, $this->current_char) !== false) {
                // Number Format Present
                if ($this->current_char === 'x') {
                    $numberFormat = NumberType::HEX;
                } elseif ($this->current_char === 'o') {
                    $numberFormat = NumberType::OCTAL;
                } elseif ($this->current_char === 'b') {
                    $numberFormat = NumberType::BINARY;
                }

                $this->advance();
            }
        } else {
            $this->advance();
        }
        

        if ($numberFormat === NumberType::INT) {
            while ($this->current_char !== null && strpos(self::INTDIGITS, $this->current_char) !== false) {
                $number_str .= $this->current_char;
                $this->advance();
            }
            return new Token(TokenType::NUMBER, intval($number_str));

        } elseif ($numberFormat === NumberType::HEX) {
            while ($this->current_char !== null && strpos(self::HEXDIGITS, $this->current_char) !== false) {
                $number_str .= $this->current_char;
                $this->advance();
            }
            return new Token(TokenType::NUMBER, hexdec($number_str));

        } elseif ($numberFormat === NumberType::BINARY) {
            while ($this->current_char !== null && strpos(self::BINARYDIGITS, $this->current_char) !== false) {
                $number_str .= $this->current_char;
                $this->advance();
            }
            return new Token(TokenType::NUMBER, bindec($number_str));

        } elseif ($numberFormat === NumberType::OCTAL) {
            while ($this->current_char !== null && strpos(self::OCTALDIGITS, $this->current_char) !== false) {
                $number_str .= $this->current_char;
                $this->advance();
            }
            return new Token(TokenType::NUMBER, octdec($number_str));
        }

        throw new Exception("Invalid Character for Number '" . $this->current_char . "'");
    }
}
