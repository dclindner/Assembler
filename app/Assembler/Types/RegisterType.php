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
            self::Ax => 0,
            self::Bx => 1,
            self::Cx => 2,
            self::Dx => 3,
            self::Ah => 4,
            self::Al => 5,
            self::Bh => 6,
            self::Bl => 7,
            self::Ex => 8,
            self::Fx => 9,
            self::Unused => 10,
            self::SBP => 11,
            self::Ix => 12,
            self::TD => 13,
            self::SP => 14,
            self::PC => 15,
        };
    }

    public static function getIdFromString(string $register): int
    {
        return self::tryFrom($register)?->id();
    }

    public static function validRegisterString(string $register): bool
    {
        return self::tryFrom($register) !== null;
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

        $validWordRegisters = [
            self::Ah,
            self::Al,
            self::Bh,
            self::Bl,
        ];

        return \in_array($registerCase, $validWordRegisters, true);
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