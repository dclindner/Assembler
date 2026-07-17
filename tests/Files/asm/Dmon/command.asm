//
// Command Processor
//
.extern comProMsg, outStr, outChar
.extern kbdWrIndex, kbdRdIndex, clearKbdBuffer, handleBS

.define     LF          = 10        // Advance Line
.define     CR          = 13        // Advance Line
.define     BS          = 8         // Backspace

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
    load Ax, #0                 // Sent Character to TTY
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

return:
    pop Bx
    rsr
