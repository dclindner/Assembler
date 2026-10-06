<?php

declare(strict_types=1);

namespace App\Assembler\Types;

/**
 * Config
 * 
 * Contains foundational settings/parameters needed to execute the assembly process.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Config
{
    public string $inputFile = '';

    public string $outputFileName = '';
    
    public string $workingDirectory = '';
    
    public bool $debug = false;
    
    public bool $hexdump = false;
    
    public bool $output = false;
    
    public bool $printout = false;
    
    public bool $raw = false;
    
    public bool $showResults = false;
    
    public bool $srcListing = false;
}