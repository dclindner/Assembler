<?php

require_once __DIR__ . '/tokens.php';
require_once __DIR__ . '/nodes.php';

class Parser {
    private array $tokens;
    private int $pos;
    private ?Token $current_token;

    public function __construct(array $tokens) {
        $this->tokens = array_values($tokens);
        $this->pos = 0;
        $this->current_token = isset($this->tokens[0]) ? $this->tokens[0] : null;
    }

    private function raise_error() {
        throw new Exception("Invalid syntax");
    }

    private function advance() {
        $this->pos += 1;
        $this->current_token = isset($this->tokens[$this->pos]) ? $this->tokens[$this->pos] : null;
    }

    public function parse(): ?Node
    {
        if ($this->current_token === null) {
            return null;
        }

        $result = $this->expr();

        if ($this->current_token !== null) {
            $this->raise_error();
        }

        return $result;
    }

    private function expr(): Node
    {
        $result = $this->term();

        while ($this->current_token !== null && in_array($this->current_token->type, [TokenType::PLUS, TokenType::MINUS], true)) {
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

    private function term(): Node
    {
        $result = $this->factor();

        while ($this->current_token !== null && in_array($this->current_token->type, [TokenType::MULTIPLY, TokenType::DIVIDE, TokenType::MODULO], true)) {
            if ($this->current_token->type === TokenType::MULTIPLY) {
                $this->advance();
                $result = new MultiplyNode($result, $this->factor());
            } elseif ($this->current_token->type === TokenType::DIVIDE) {
                $this->advance();
                $result = new DivideNode($result, $this->factor());
            } elseif ($this->current_token->type === TokenType::MODULO) {
                $this->advance();
                $result = new ModuloNode($result, $this->factor());
            }
        }

        return $result;
    }

    private function factor(): Node
    {
        $token = $this->current_token;

        if ($token->type === TokenType::LPAREN) {
            $this->advance();
            $result = $this->expr();

            if ($this->current_token === null || $this->current_token->type !== TokenType::RPAREN) {
                $this->raise_error();
            }

            $this->advance();
            return $result;
        } elseif ($token->type === TokenType::NUMBER) {
            $this->advance();
            return new NumberNode($token->value);
        } elseif ($token->type === TokenType::PLUS) {
            $this->advance();
            return new PlusNode($this->factor());
        } elseif ($token->type === TokenType::MINUS) {
            $this->advance();
            return new MinusNode($this->factor());
        }

        $this->raise_error();
    }
}
