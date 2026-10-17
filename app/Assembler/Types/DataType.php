<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum DataType: string
{
    case DB = 'DB';    // Byte
    case DW = 'DW';    // Word
    case DS = 'DS';    // String

    public static function validDataTypeString(string $dataType): bool
    {
        return self::tryFrom($dataType) !== null;
    }

    public function validFormat(): string
    {
        return match ($this) {
            self::DB => '/^0x[0-9a-fA-F]{1,2}$/',
            self::DW => '/^0x[0-9a-fA-F]{3,4}$/',
            self::DS => '/^[\s\S]*$/',
        };
    }

    public function isData(): bool
    {
        return $this === self::DB || $this === self::DW;
    }

    public function isString(): bool
    {
        return $this === self::DS;
    }
}
