//
// Command Processor
//
.extern comProMsg, outStr, outChar
.extern clearKbdBuffer, handleBS

// Function Process Command Input
// PARAM: Ax contains character to process.
processCommandInput::
    push Bx
    cmp Ax, CR
    jeq gotCR
    cmp Ax, LF
    jeq gotLF
    cmp Ax, BS
    jeq gotBS
    jsr outChar
    xor Ax, Ax                 // Sent Character to TTY
    jmp return

gotLF:
gotCR:
    load Ax, comProMsg
    jsr outStr
    jsr clearKbdBuffer
    load Ax, #1                 // Return "Command Processed" = true
    jmp return

gotBS:
    jsr handleBS
    xor Ax, Ax

return:
    pop Bx
    rsr

.include ./tests/Files/asm/Dmon/definitions.asm