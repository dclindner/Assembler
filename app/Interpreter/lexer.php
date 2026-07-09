<?php

require_once __DIR__ . '/tokens.php';

class Lexer
{
    private int $pos;
    private ?string $current_char;

    const WHITESPACE = " \n\t";
    const DIGITS = "0123456789";

    public function __construct(private string $text)
    {
        $this->pos = 0;
        $this->current_char = ($this->text === "") ? null : $this->text[0];
    }

    private function advance()
    {
        $this->pos += 1;
        if ($this->pos >= strlen($this->text)) {
            $this->current_char = null;
        } else {
            $this->current_char = $this->text[$this->pos];
        }
    }

    public function generate_tokens()
    {
        $tokens = [];

        while ($this->current_char !== null) {
            if (strpos(self::WHITESPACE, $this->current_char) !== false) {
                $this->advance();
            } elseif (strpos(self::DIGITS, $this->current_char) !== false) {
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

    private function generate_number()
    {
        $number_str = $this->current_char;
        $this->advance();

        while ($this->current_char !== null && strpos(self::DIGITS, $this->current_char) !== false) {
            $number_str .= $this->current_char;
            $this->advance();
        }

        return new Token(TokenType::NUMBER, intval($number_str));
    }
}
