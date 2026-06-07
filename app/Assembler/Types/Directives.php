<?php

namespace App\Assembler\Types;

enum Directives: string
{
    case DATA = '.data';
    case TEXT = '.text';
    case BSS = '.bss';
    case GLOBAL = '.global';
    case ORIGIN = '.origin';
    case INCLUDE = '.include';
    case CODE = '.code';
    case END = '.end';
    case LABEL = '.label';

    public function handler(): string
    {
        return match($this) {
            self::DATA => 'handleDataDirective',
            self::TEXT => 'handleTextDirective',
            self::BSS => 'handleBssDirective',
            self::GLOBAL => 'handleGlobalDirective',
            self::ORIGIN => 'handleOriginDirective',
            self::INCLUDE => 'handleIncludeDirective',
            self::CODE => 'handleCodeDirective',
            self::END => 'handleEndDirective',
            self::LABEL => 'handleLabelDirective',
        };
    }
}