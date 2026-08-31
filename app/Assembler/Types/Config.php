<?php

namespace App\Assembler\Types;

/**
 * Config
 * Contains foundational settings/parameters needed to execute the assembly process.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Config
{
    public string $inputFile;

    public string $outputFileName;
    
    public string $workingDirectory;
    
    public bool $debug;
    
    public bool $hexdump;
    
    public bool $output;
    
    public bool $printResults;
    
    public bool $printout;
    
    public bool $raw;
    
    public bool $srcListing;
}