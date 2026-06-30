<?php

namespace App\Assembler\Types;

enum Directive: string
{
    case DATA = '.data';
    case RODATA = '.rodata';
    case TEXT = '.text';
    case BSS = '.bss';
    case DEFINE = '.define';
    case EXTERNAL = '.extern';
    case GLOBAL = '.global';
    case ORIGIN = '.origin';
    case INCLUDE = '.include';
    case INCLUDE_BEGIN = '.include_begin';
    case INCLUDE_END = '.include_end';
    case CODE = '.code';
    case END = '.end';
    case LABEL = '.label';

    public function handler(): string
    {
        return match($this) {
            self::DATA => 'handleDataDirective',
            self::RODATA => 'handleDataDirective',
            self::TEXT => 'handleTextDirective',
            self::BSS => 'handleBssDirective',
            self::DEFINE => 'handleDefineDirective',
            self::EXTERNAL => 'handleExternDirective',
            self::GLOBAL => 'handleGlobalDirective',
            self::ORIGIN => 'handleOriginDirective',
            self::INCLUDE => 'handleIncludeDirective',
            self::INCLUDE_BEGIN => 'handleIncludeBeginDirective',
            self::INCLUDE_END => 'handleIncludeEndDirective',
            self::CODE => 'handleCodeDirective',
            self::END => 'handleEndDirective',
            self::LABEL => 'handleLabelDirective',
        };
    }
}