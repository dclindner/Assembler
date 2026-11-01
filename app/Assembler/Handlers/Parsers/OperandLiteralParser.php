<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Parsers;

use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterType;
use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Engine\Lexer;
use App\Interpreter\Engine\Parser as InterpreterParser;
use App\Services\LabelService;
use Exception;

/**
 * Operand Literal Parser
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final readonly class OperandLiteralParser
{
    public function __construct(
        private LabelService $labelService,
    ) {}

    public function parseImmediate(string $token): Operand
    {
        $token = mb_trim($token);

        if ($token === '') {
            return new Operand(OperandType::Unknown, 0, AddressMode::Immediate);
        }

        if (str_starts_with($token, '(') && str_ends_with($token, ')')) {
            return $this->parseExpression($token);
        }

        $number = $this->parseNumberValue($token);

        if ($number !== null) {
            return new Operand(OperandType::Number, $number, AddressMode::Immediate);
        }

        if (RegisterType::validRegisterString($token)) {
            return new Operand(OperandType::Unknown, 0, AddressMode::Immediate);
        }

        $label = $this->parseReference($token);

        if ($label === null) {
            return new Operand(OperandType::Unknown, 0, AddressMode::Immediate);
        }

        $newLabel = $this->labelService->makeCurrentLabelReference($label);

        return new Operand(OperandType::Label, $newLabel, AddressMode::Immediate);
    }

    public function parseExpression(string $expression): Operand
    {
        try {
            $lexer = new Lexer($expression);
            $tokens = $lexer->generate_tokens();

            $parser = new InterpreterParser($tokens);
            $node = $parser->parse();
        } catch (Exception) {
            return new Operand(OperandType::Unknown, 0, AddressMode::Immediate);
        }

        try {
            $interpreter = new Interpreter($node, $this->labelService);
            $node->value = $interpreter->interpret()->value;

        } catch (Exception) {
            // This means that it can't resolve the label.  Handle it anyway.
        }

        return new Operand(OperandType::Expression, $node, AddressMode::Immediate);
    }

    public function parseNumberValue(string $token): ?int
    {
        if (str_starts_with($token, '0x')) {
            return preg_match('/^0x[0-9a-fA-F]+$/', $token) ? (int) hexdec($token) : null;
        }

        if (str_starts_with($token, '0b')) {
            return preg_match('/^0b[0-1]+$/', $token) ? (int) bindec($token) : null;
        }

        if (str_starts_with($token, '0o')) {
            return preg_match('/^0o[0-7]+$/', $token) ? (int) octdec($token) : null;
        }

        return is_numeric($token) ? (int) $token : null;
    }

    public function parseReference(string $label): ?string
    {
        $label = mb_trim($label);

        if ($label === '' || ! $this->labelService->validateLabelString($label)) {
            return null;
        }

        return $label;
    }
}
