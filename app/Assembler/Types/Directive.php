<?php

namespace App\Assembler\Types;

enum Directive: string
{
    case BSS = '.bss';
    case CODE = '.code';
    // case DATA = '.data';
    case DEFINE = '.define';
    case END = '.end';
    case EXTERNAL = '.extern';
    case GLOBAL = '.global';
    case IMPORT = '.import';
    case INCLUDE = '.include';
    case INCLUDE_BEGIN = '.include_begin';
    case INCLUDE_END = '.include_end';
    case LABEL = '.label';
    case ORIGIN = '.origin';
    case RODATA = '.rodata';
    case TEXT = '.text';

    public function handler(): string
    {
        return match($this) {
            self::BSS => 'handleBssDirective',
            self::CODE => 'handleCodeDirective',
            // self::DATA => 'handleDataDirective',
            self::DEFINE => 'handleDefineDirective',
            self::END => 'handleEndDirective',
            self::EXTERNAL => 'handleExternDirective',
            self::GLOBAL => 'handleGlobalDirective',
            self::IMPORT => 'handleImportDirective',
            self::INCLUDE => 'handleIncludeDirective',
            self::INCLUDE_BEGIN => 'handleIncludeBeginDirective',
            self::INCLUDE_END => 'handleIncludeEndDirective',
            self::LABEL => 'handleLabelDirective',
            self::ORIGIN => 'handleOriginDirective',
            self::RODATA => 'handleDataDirective',
            self::TEXT => 'handleTextDirective',
        };
    }
}