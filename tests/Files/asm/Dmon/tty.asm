// *------------------------------
// * TTY  Handler - Providing I/O
// * support to write to TTY.
// *------------------------------

.define		wrtty		= 0x7002
.define     FF          = 12        // Clear Screen

// FUNCTION: Output a single charater to TTY.
// PARAM: Character in Register Ax
outChar::
    store [wrtty], Ax
    rsr

// FUNCTION: Output a null-terminated string to TTY.
// PARAM: Pointer to message in Register Ax
outStr::
    push Ix
    push Bx
    load Ix, #0
    load Bx, Ix
nextChar:
    loadi Bl, [Ax + Ix]     // Load character from string (indexed by Ix)
    cmp Bx, #0              // Check for Terminating Character in String
    jeq endOutStr           // No more to do
    store [wrtty], Bx       // Write Character to TTY
    inc Ix                  // Move to the next character in string.
    jmp nextChar
endOutStr:
    pop Bx
    pop Ix
    rsr

// FUNCTION: Clear TTY Screen.
clearScreen::
    push Ax
    load Ax, FF
    store [wrtty], Ax
    pop Ax
    rsr

// FUNCTION: Print HEX Word
// PARAM: Ax = Word to print
printWord::
    push Bx
    load Bx, Ax             // Copy Ax
    load Ax, #0x30          // '0'
    jsr outChar
    load Ax, #0x78          // 'x'
    jsr outChar
    load Ax, Bx
    shr Ax, #12
    jsr printNibble         // First digit
    load Ax, Bx
    shr Ax, #8
    jsr printNibble         // Second digit
    load Ax, Bx
    shr Ax, #4
    jsr printNibble         // Third digit
    load Ax, Bx
    jsr printNibble         // Last digit
    pop Bx
    rsr

    
// FUNCTION: Print HEX Byte
// PARAM: Ax = Word to print
printByte::
    push Bx
    load Bx, Ax             // Copy Ax
    shr Ax, #4
    jsr printNibble         // Third digit
    load Ax, Bx
    jsr printNibble         // Last digit
    pop Bx
    rsr

// FUNCTION: Print HEX Digit
// PARAM: Ax = Nibble to print
printNibble::
    and Ax, #0x0f
    add Ax, #0x30           // Add Ascii Number Offset
    cmp Ax, #0x3a           // Is it a HEX digit or letter
    jlt printDigit
    add Ax, #0x07           // Letter offset
printDigit:
    jsr outChar
    rsr
