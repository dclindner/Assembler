<?php

namespace App\Assembler\Types;

/**
 * Register Definitions Enum
 */
enum RegisterType: String
{
    case Ax = 'Ax';
    case Bx = 'Bx';
    case Cx = 'Cx';
    case Dx = 'Dx';
    case Ah = 'Ah';
    case Al = 'Al';
    case Bh = 'Bh';
    case Bl = 'Bl';
    case Ex = 'Ex';
    case Fx = 'Fx';
    case Unused = 'unused';
    case SBP = 'SBP';
    case Ix = 'Ix';
    case TD = 'TD';
    case SP = 'SP';
    case PC = 'PC';

    public function id(): int
    {
        return match($this) {
            self::Ax => 0,  // 0000
            self::Bx => 1,  // 0001
            self::Cx => 2,  // 0010
            self::Dx => 3,  // 0011
            self::Ah => 4,  // 0100
            self::Al => 5,  // 0101
            self::Bh => 6,  // 0110
            self::Bl => 7,  // 0111
            self::Ex => 8,  // 1000
            self::Fx => 9,
            self::Unused => 10,
            self::SBP => 11,
            self::Ix => 12,
            self::TD => 13,
            self::SP => 14,
            self::PC => 15,
        };
    }

    public static function getIdFromString(string $register): ?int
    {
        return self::tryFrom($register)?->id();
    }

    public static function validRegisterString(string $register): bool
    {
        return self::tryFrom($register) !== null;
    }

    public static function validRegisterStringForType(string $register, RegisterGroupType $type): bool
    {
        $registerCase = self::tryFrom($register);

        $validWordRegisters = [
            self::Ax,
            self::Bx,
            self::Cx,
            self::Dx,
            self::Ex,
            self::Fx,
            self::SBP,
            self::TD,
            self::Ix,
            self::SP,
        ];

        $validByteRegisters = [
            self::Ah,
            self::Al,
            self::Bh,
            self::Bl,
        ];

        return match ($type) {
            RegisterGroupType::BYTE => \in_array($registerCase, $validByteRegisters, true),
            RegisterGroupType::WORD => \in_array($registerCase, $validWordRegisters, true),
            RegisterGroupType::BYTEWORD => \in_array($registerCase, [...$validByteRegisters, ...$validWordRegisters], true),
            RegisterGroupType::SPECIAL => false,
        };
    }

    public static function validWordRegisterString(string $register): bool
    {
        $registerCase = self::tryFrom($register);

        $validWordRegisters = [
            self::Ax,
            self::Bx,
            self::Cx,
            self::Dx,
            self::Ex,
            self::Fx,
            self::SBP,
            self::TD,
            self::Ix,
            self::SP,
        ];

        return \in_array($registerCase, $validWordRegisters, true);
    }

    public static function validByteRegisterString(string $register): bool
    {
        $registerCase = self::tryFrom($register);

        $validByteRegisters = [
            self::Ah,
            self::Al,
            self::Bh,
            self::Bl,
        ];

        return \in_array($registerCase, $validByteRegisters, true);
    }

    public static function validSpecialRegisterString(string $register): bool
    {
        $registerCase = self::tryFrom($register);

        $validWordRegisters = [
            self::PC,
        ];

        return \in_array($registerCase, $validWordRegisters, true);
    }
} 