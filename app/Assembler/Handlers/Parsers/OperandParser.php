<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Parsers;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterGroupType;

/**
 * Operand Parser
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class OperandParser
{
    private OperandLiteralParser $literalParser;
    private OperandAddressingParser $addressingParser;
    private OperandValidator $validator;

    public function __construct(private LabelHandler $labelHandler){
        $this->literalParser = new OperandLiteralParser($this->labelHandler);
        $this->addressingParser = new OperandAddressingParser();
        $this->validator = new OperandValidator();
    }

    /**
     * Parse Source
     *
     * @param string $token
     * @param AddressMode[] $validModes
     * @param RegisterGroupType $registerGroup
     * @return Operand
     */
    public function parseSource(string $token, array $validModes, RegisterGroupType $registerGroup = RegisterGroupType::WORD): Operand
    {
        $token = trim($token);

        if ($token === '') {
            return $this->unknown();
        }

        if ($this->addressingParser->isIndirect($token)) {
            return $this->addressingParser->parseIndirect($token, $validModes, $registerGroup, $this->literalParser, $this->validator);
        }

        if ($this->addressingParser->isExpression($token)) {
            return $this->literalParser->parseExpression($token);
        }

        if ($this->addressingParser->isImmediatePrefix($token)) {
            $inner = ltrim($token, '#');
            $operand = $this->literalParser->parseImmediate($inner);

            if ($operand->type !== OperandType::Unknown && $this->validator->allowsMode($operand, [AddressMode::Immediate], $validModes)) {
                return $operand;
            }

            return $this->unknown("Invalid immediate operand: {$inner}");
        }

        $immediate = $this->literalParser->parseImmediate($token);

        if ($immediate->type === OperandType::Label || $immediate->type === OperandType::Number) {
            if ($this->validator->allowsMode($immediate, [AddressMode::Immediate], $validModes)) {
                return $immediate;
            }
        }

        $register = $this->parseRegister($token, $registerGroup);

        if ($register->type === OperandType::Register && $this->validator->allowsMode($register, [AddressMode::Register], $validModes)) {
            return $register;
        }

        return $this->unknown("Invalid source operand: {$token}");
    }

    /**
     * Parse Destination
     *
     * @param string $token
     * @param AddressMode[] $validModes
     * @param RegisterGroupType $registerGroup
     * @return Operand
     */
    public function parseDestination(string $token, array $validModes, RegisterGroupType $registerGroup = RegisterGroupType::WORD): Operand
    {
        $token = trim($token);

        if ($token === '') {
            return $this->unknown();
        }

        if ($this->addressingParser->isIndirect($token)) {
            return $this->addressingParser->parseIndirect($token, $validModes, $registerGroup, $this->literalParser, $this->validator);
        }

        $register = $this->parseRegister($token, $registerGroup);

        if ($register->type === OperandType::Register && $this->validator->allowsMode($register, [AddressMode::Register], $validModes)) {
            return $register;
        }

        return $this->unknown("Invalid destination operand: {$token}");
    }

    public function parseImmediate(string $token): Operand
    {
        return $this->literalParser->parseImmediate($token);
    }

    public function parseRegister(string $token, RegisterGroupType $registerGroup): Operand
    {
        return $this->validator->parseRegister($token, $registerGroup);
    }

    /**
     * Parse Indexed Register
     *
     * @param string $token
     * @param RegisterGroupType $registerGroup
     * @return Operand|Operand[]
     */
    public function parseIndexedRegister(string $token, RegisterGroupType $registerGroup): Operand|array
    {
        return $this->addressingParser->parseIndexedRegister($token, $registerGroup, $this->validator);
    }

    /**
     * Parse Indirect
     *
     * @param string $token
     * @param AddressMode[] $validModes
     * @param RegisterGroupType $registerGroup
     * @return Operand
     */
    public function parseIndirect(string $token, array $validModes, RegisterGroupType $registerGroup): Operand
    {
        return $this->addressingParser->parseIndirect($token, $validModes, $registerGroup, $this->literalParser, $this->validator);
    }

    public function parseNumberValue(string $token): ?int
    {
        return $this->literalParser->parseNumberValue($token);
    }

    private function unknown(string $message = ''): Operand
    {
        return new Operand(OperandType::Unknown, 0);
    }
}