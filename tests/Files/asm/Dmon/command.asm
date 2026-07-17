//
// Command Processor
//
.extern comProMsg, outStr, outChar
.extern kbdWrIndex, kbdRdIndex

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
    load Ax, #0x00              // Clear Read and Write Indexes
    store [kbdWrIndex], Ax
    store [kbdRdIndex], Ax
    load Ax, #1                 // Return "Command Processed" = true
    jmp return

gotBS:
    load Ax, [kbdWrIndex]
    cmp Ax, #0
    jeq return
    dec Ax
    store [kbdWrIndex], Ax
    load Bx, [kbdRdIndex]
    cmp Ax, Bx
    jge outBS
    store [kbdRdIndex], Ax

outBS:
    load Ax, BS
    jsr outChar
return:
    pop Bx
    rsr
