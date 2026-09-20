<?php

namespace App\Assembler\Handlers;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\DataType;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;

final class DataHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        if (! $this->services->labelHandler->validateLabelString($tokens[0])) {
            $this->services->context->error("The text label for this .data segment contains invalid characters.\n");
            return DirectiveEffect::unchanged();
        }

        $newLabel = $this->services->labelHandler->makeGlobalLabel($tokens[0], 0, LabelState::Unresolved, $this->services->context->currentLocalId());

        $dataType = DataType::tryFrom($tokens[1]);

        if (! $dataType) {
            $this->services->context->debug(fn() => "Token List: " . implode("|", $tokens) . "\n");
            $this->services->context->error("Invalid .data segment type definition. Expected DS, DW or DB.\n");
            return DirectiveEffect::unchanged();
        }

        $values = [];
        $size = 0;

        /** @var Operand[] $operands */
        $operands = [];
        $operands[] = new Operand(OperandType::DataLabel, $newLabel);

        if ($dataType->isData()) {

            $dataFields = \array_slice($tokens, 2);
            $values = [];
            $this->services->context->debug(fn() => "Data Values: " . \implode("|", $dataFields) . "\n");

            foreach($dataFields as $data) {
                if (\str_starts_with($data, "'") && \str_ends_with($data, "'")) {
                    $data = trim($data, "'");
                    $regex = '/^[a-zA-Z0-9]$/';
                    // Handle single quoted characters.

                    if (! preg_match($regex, $data)) {
                        $this->services->context->error("Invalid {$dataType->value} character value ({$data}).\n");
                        return DirectiveEffect::unchanged();
                    }

                    $data = "0x" . \dechex(ord($data));

                } else {
                    if (! (\str_starts_with($data, "(") && \str_ends_with($data, ")"))) {
                        $data = trim($data, "'");
                        // Handle single data values.
                        $regex = $dataType->validFormat();
    
                        if (! preg_match($regex, $data)) {
                            $this->services->context->error("Invalid {$dataType->value} data value ({$data}).\n");
                            return DirectiveEffect::unchanged();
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

            $operands = \array_merge($operands, array_map(fn($value) => $this->parseDataValue($value, $dataType === DataType::DW), $values));

        } else {
            $num_nulls_needed = 0;
            $tokens = \array_slice($tokens, 2);
            $regex = $dataType->validFormat();
            $lastByteValue = null;

            $this->services->context->debug(fn() => "String Values: " . implode("|", $tokens) . "\n");

            foreach($tokens as $token) {
                if (\is_null($this->services->operandParser->parseNumberValue($token))) {
                    $token = trim($token, "\"'");
                    if (!\preg_match($regex, $token)) {
                        $this->services->context->error("Invalid {$dataType->value} string value ({$token}).\n");
                        return DirectiveEffect::unchanged();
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

            $size += $num_nulls_needed;

            for ($n = $num_nulls_needed; $n > 0; $n--) {
                $operands[] = new Operand(OperandType::DataByte, 0, AddressMode::Immediate);
            }
        }

        $this->services->context->addInstruction( InstructionFactory::data(
            $directive,
            $operands,
            null,
            $this->services->context->currentRow(),
            $size
        ));

        return DirectiveEffect::unchanged();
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