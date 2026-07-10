<?php

namespace App\Interpreter\Engine;

use App\Interpreter\Types\AddNode;
use App\Interpreter\Types\DivideNode;
use App\Interpreter\Types\MinusNode;
use App\Interpreter\Types\ModuloNode;
use App\Interpreter\Types\MultiplyNode;
use App\Interpreter\Types\Node;
use App\Interpreter\Types\NumberNode;
use App\Interpreter\Types\NumberType;
use App\Interpreter\Types\PlusNode;
use App\Interpreter\Types\SubtractNode;
use App\Interpreter\Types\Token;
use App\Interpreter\Types\TokenType;
use Exception;

/**
 * Parser - Constructs Recursive Descent Tree
 * 
 * <expression>
 *      <number>*</number>
 *      <term>
 *          <factor>
 *              <number>*</number>
 *          </factor>
 *          <expression>
 *              <term>
 *                  <factor>
 *                      <number>*</number>
 *                      <number>*</number>
 *                  </factor>
 *              </term>
 *              <term>
 *                  <number>*</number>
 *                  <number>*</number>
 *              </term>
 *          </expression
 *      </term>
 *      <expression
 * </expression>
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Parser {
    /** @var array<int,Token> */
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

    public function parse(): array
    {
        $mode = NumberType::INT;
        $printTree = false;

        // if ($this->current_token === null) {
        //     return [null, null];
        // }

        while ($this->current_token !== null && in_array($this->current_token->type, [TokenType::HEXNUMBER, TokenType::BINARYNUMBER, TokenType::OCTALNUMBER, TokenType::PRINTTREE])) {
            if ($this->current_token->type === TokenType::HEXNUMBER) {
                $mode = NumberType::HEX;
            } elseif ($this->current_token->type === TokenType::BINARYNUMBER) {
                $mode = NumberType::BINARY;
            } elseif ($this->current_token->type === TokenType::OCTALNUMBER) {
                $mode = NumberType::OCTAL;
            } elseif ($this->current_token->type === TokenType::PRINTTREE) {
                $printTree = true;
            }

            $this->advance();
        }

        if ($this->current_token === null) {
            return [null, null];
        }

        $result = $this->expression();

        if ($this->current_token !== null) {
            $this->raise_error();
        }

        if ($printTree) {
            dump($result);
        }

        return [$mode, $result];
    }

    private function expression(): Node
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
            $result = $this->expression();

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
