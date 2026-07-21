//
// Command Processor
//
.extern comProMsg, outStr, outChar, printWord, printByte
.extern clearKbdBuffer

.include ./tests/Files/asm/Dmon/definitions.asm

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
    jsr buffChar
    cmp Bx, #0
    jeq return
    jsr outChar
    xor Ax, Ax                 // Sent Character to TTY
    jmp return

gotLF:
gotCR:
    load Ax, comProMsg
    jsr outStr
    jsr outComBuff
    xor Ax, Ax
    load Al, LF
    jsr outChar
    jsr parseCommand
    xor Ax, Ax
    store [comCount], Ax
    load Ax, #1                 // Return "Command Processed" = true
    jmp return

gotBS:
    jsr handleBS
    xor Ax, Ax

return:
    pop Bx
    rsr

//
// FUNCTION: Handle a Back Space
//
handleBS:
	load Bx, [comCount] 		// Assess Current Buffer use
	cmp Bx, #0					// Compare to empty.
    jeq endHandleBS				// Skip if empty
	dec Bx						// Decrement Count
	store [comCount], Bx
outBS:
    load Ax, BS
    jsr outChar
endHandleBS:
	rsr

buffChar:
    push Ix
    load Ix, [comCount]
    cmp Ix, comBuffSize
    jeq comBuffFull
    load Bx, comBuff
    storei [Bx + Ix], Al
    inc Ix
    store [comCount], Ix
    pop Ix
    rsr
comBuffFull:
    xor Bx, Bx
    pop Ix
    rsr

outComBuff:
    push Ix
    push Cx
    load Cx, [comCount]
    cmp Cx, #0
    jeq finishOutComBuff
    load Bx, comBuff
    xor Ix, Ix
    xor Ax, Ax
outComBuffChar:
    loadi Al, [Bx + Ix]
    jsr outChar
    cmp Ix, Cx
    jeq finishOutComBuff
    inc Ix
    jmp outComBuffChar
finishOutComBuff:
    pop Cx
    pop Ix
    rsr

parseCommand:
    push Ix
    push Cx
    push Dx
    load Cx, [comCount]
    cmp Cx, #0
    load Dx, Cx
    jeq finishParseCommand
    load Bx, comBuff
    // xor Ix, Ix
    xor Ax, Ax
    load Al, [Bx]
    cmp Ax, #0x6D       // 'm'
    jne syntaxError
    // cmp Cx, Dx
    // jeq finishParseCommand
    // For now, show 256 bytes of RAM, then Wait for more
    load Bx, #0x8000        // Start of Memory
    xor Ix, Ix
    load Dx, #16
printMemAddress:
    cmp Dx, #0
    jeq finishParseCommand
    load Ax, Bx
    jsr printWord
    load Al, #0x3A
    jsr outChar
    load Al, #0x20
    jsr outChar
    load Cx, #16
    dec Dx
printMemLoop:
    loadi Al, [Bx + Ix]
    jsr printByte
    load Al, #0x20
    jsr outChar
    dec Cx
    jz nextLine
    inc Ix
    jmp printMemLoop
nextLine:
    add Bx, #16
    load Al, LF
    jsr outChar
    jmp printMemAddress
syntaxError:
finishParseCommand:
    pop Dx
    pop Cx
    pop Ix
    rsr
