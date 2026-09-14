<?php

namespace App\Assembler\Handlers;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterType;
use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Engine\Lexer;
use App\Interpreter\Engine\Parser as InterpreterParser;
use Exception;

final class OperandLiteralParser
{
    public function __construct(
        private LabelHandler $labelHandler,
    )
    {
    }

    public function parseImmediate(string $token): Operand
    {
        $token = trim($token);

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

        $newLabel = $this->labelHandler->makeCurrentLabelReference($label);
        // $resolved = $this->labelHandler->findLabelByString($label, [\App\Assembler\Types\LabelType::Local, \App\Assembler\Types\LabelType::Extern], 1);

        // if ($resolved) {
        //     $newLabel = $this->labelHandler->makeLabelReference($label, 1);
        // } else {
        //     $newLabel = $this->labelHandler->makeUnresolvedLabel($label, 0, 1);
        // }

        return new Operand(OperandType::Label, $newLabel, AddressMode::Immediate);
    }

    public function parseExpression(string $expression): Operand
    {
        try {
            $lexer = new Lexer($expression);
            $tokens = $lexer->generate_tokens();

            $parser = new InterpreterParser($tokens);
            $node = $parser->parse();
        } catch (Exception $e) {
            return new Operand(OperandType::Unknown, 0, AddressMode::Immediate);
        }

        try {
            $interpreter = new Interpreter($node, $this->labelHandler);
            $node->value = $interpreter->interpret()->value;

        } catch (Exception $e) {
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
        $label = trim($label);

        if ($label === '' || !$this->labelHandler->validateLabelString($label)) {
            return null;
        }

        return $label;
    }
}