<?php

declare(strict_types=1);

namespace App\Assembler\Handlers;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\DataType;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\Label;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;

/**
 * Data Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class DataHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        if (count($tokens) < 2) {
            $this->services->context->error(
                "The .data directive requires a label and data type.\n"
            );

            return DirectiveEffect::unchanged();
        }

        $label = $this->parseLabel($tokens[0]);

        if ($label === null) {
            return DirectiveEffect::unchanged();
        }

        $dataType = $this->parseDataType($tokens[1]);

        if ($dataType === null) {
            $this->services->context->debug(fn() => "Token List: " . implode("|", $tokens) . "\n");
            
            return DirectiveEffect::unchanged();
        }

        $result = $dataType->isData()
            ? $this->parseNumericData(array_slice($tokens, 2), $dataType)
            : $this->parseStringData(array_slice($tokens, 2), $dataType);

        if ($result === null) {
            return DirectiveEffect::unchanged();
        }

        [$operands, $size] = $result;

        array_unshift(
            $operands,
            new Operand(OperandType::DataLabel, $label)
        );

        $this->services->context->addInstruction(
            InstructionFactory::data(
                $directive,
                $operands,
                null,
                $this->services->context->currentRow(),
                $size
            )
        );

        return DirectiveEffect::unchanged();
    }

    /**
     * Parse Numeric Data
     *
     * @param string[] $tokens
     * @param DataType $dataType
     * @return array{Operand[],integer}|null
     */
    private function parseNumericData(array $tokens, DataType $dataType): ?array
    {
        $size = 0;
        $values = [];

        $this->services->context->debug(fn() => "Data Values: " . \implode("|", $tokens) . "\n");

        foreach($tokens as $data) {
            if (\str_starts_with($data, "'") && \str_ends_with($data, "'")) {
                // Handle single quoted character.
                $data = trim($data, "'");
                $regex = '/^[a-zA-Z0-9]$/';

                if (! preg_match($regex, $data)) {
                    $this->services->context->error("Invalid {$dataType->value} character value ({$data}).\n");

                    return null;
                }

                $data = "0x" . \dechex(ord($data));

            } else {
                if (! (\str_starts_with($data, "(") && \str_ends_with($data, ")"))) {
                    $data = trim($data, "'");
                    // Handle single data values.
                    $regex = $dataType->validFormat();

                    if (! preg_match($regex, $data)) {
                        $this->services->context->error("Invalid {$dataType->value} data value ({$data}).\n");

                        return null;
                    }
                }
            }

            $values[] = $data;
            $size += $dataType === DataType::DB ? 1 : 2;
        }

        if ($size % 2 !== 0) {
            $values[] = "0x00";
            $size += 1;
        }

        $operands = array_map(fn($value) => $this->parseDataValue($value, $dataType === DataType::DW), $values);

        return [$operands, $size];
    }

    /**
     * Parse String Data
     *
     * @param string[] $tokens
     * @param DataType $dataType
     * @return array{Operand[],integer}|null
     */
    private function parseStringData(array $tokens, DataType $dataType): ?array
    {
        $size = 0;
        $operands = [];
        $num_nulls_needed = 0;

        $regex = $dataType->validFormat();
        $lastByteValue = null;

        $this->services->context->debug(fn() => "String Values: " . implode("|", $tokens) . "\n");

        foreach($tokens as $token) {
            if (\is_null($this->services->operandParser->parseNumberValue($token))) {
                $token = trim($token, "\"'");
                if (!\preg_match($regex, $token)) {
                    $this->services->context->error("Invalid {$dataType->value} string value ({$token}).\n");

                    return null;
                }

                $operands[] = new Operand(OperandType::DataString, $token, AddressMode::Immediate);
                $size += strlen($token);
                $lastByteValue = ord(substr($token, -1));
            } else {
                $byteOperand = $this->parseDataValue($token, false);
                $lastByteValue = $byteOperand->value;
                $operands[] = $byteOperand;
                $size += 1;
            }
        }

        if ($lastByteValue !== 0) {
            $num_nulls_needed = 1;
        }

        if (($size + $num_nulls_needed) % 2 !== 0) {
            $num_nulls_needed += 1;
        }

        $padding = $this->padToWordBoundary($num_nulls_needed);

        $size += $num_nulls_needed;

        $operands = \array_merge($operands, $padding);

        return [$operands, $size];
    }

    /**
     * Pad To Word Boundary
     *
     * @param integer $numPadBytes
     * @return Operand[]
     */
    private function padToWordBoundary(int $numPadBytes): array
    {
        $operands = [];

        for ($n = $numPadBytes; $n > 0; $n--) {
            $operands[] = new Operand(OperandType::DataByte, 0, AddressMode::Immediate);
        }

        return $operands;
    }

    /**
     * Parse Label
     *
     * @param string $token
     * @return Label|null
     */
    private function parseLabel(string $token): ?Label
    {
        if (! $this->services->labelHandler->validateLabelString($token)) {
            $this->services->context->error(
                "The text label for this .data segment contains invalid characters.\n"
            );

            return null;
        }

        return $this->services->labelHandler->makeGlobalLabel(
            $token,
            0,
            LabelState::Unresolved,
            $this->services->context->currentLocalId()
        );
    }

    /**
     * Parse Data Type
     *
     * @param string $token
     * @return DataType|null
     */
    private function parseDataType(string $token): ?DataType
    {
        $dataType = DataType::tryFrom($token);

        if ($dataType === null) {
            $this->services->context->error(
                "Invalid .data segment type definition. Expected DS, DW or DB.\n"
            );
        }

        return $dataType;
    }

    /**
     * Parse a Data Value
     *
     * @param string $token
     * @param bool $word
     * @return Operand
     */
    private function parseDataValue(string $token, bool $word = true ): Operand
    {
        if (\str_starts_with($token, "(") && \str_ends_with($token, ")")) {
            // Handle Expression
            
            return $this->services->operandParser->parseImmediate($token);
        }

        $number = $this->services->operandParser->parseNumberValue($token);

        if (!is_null($number)) {
            if ($word) {
                if ($number > 65535) {
                    $this->services->context->error("Data Word value exceeds maximum word value (65535): {$token}\n");
                    return new Operand(OperandType::Unknown, 0);
                }

                return new Operand(OperandType::DataWord, $number, AddressMode::Immediate);
            } else {
                if ($number > 255) {
                    $this->services->context->error("Data Byte value exceeds maximum byte value (255): {$token}\n");
                    return new Operand(OperandType::Unknown, 0);
                }

                return new Operand(OperandType::DataByte, $number, AddressMode::Immediate);
            }
        }

        $this->services->context->error("Invalid data value: {$token}\n");

        return new Operand(OperandType::Unknown, 0);
    }
}