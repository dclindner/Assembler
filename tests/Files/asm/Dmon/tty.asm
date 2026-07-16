// *------------------------------
// * TTY  Handler - Providing I/O
// * support to write to TTY.
// *------------------------------

.define		wrtty		= 0x7002
.define     FF          = 12        // Clear Screen
.define     LF          = 10        // Advance Line
.define     CR          = 13        // Advance Line
.define     BS          = 8         // Backspace

// Function: Output a single charater to TTY.
// PARAM: Character in Register Ax
outChar::
    rsr

// Function: Output a null-terminated string to TTY.
// PARAM: Pointer to message in Register Ax
outStr::
    push Ix
    push Bx
    load Ix, #0
    load Bx, Ix
nextChar:
    loadbi Bl, [Ax + Ix]    // Load character from string (indexed by Ix)
    cmp Bx, #0              // Check for Terminating Character in String
    jeq endOutStr           // No more to do
    store [wrtty], Bx       // Write Character to TTY
    inc Ix                  // Move to the next character in string.
    jmp nextChar
endOutStr:
    pop Bx
    pop Ix
    rsr

// Function: Clear TTY Screen.
clrScr::
    push Ax
    load Ax, FF
    store [wrtty], Ax
    pop Ax
    rsr