//
// Command Processor
//
.extern comProMsg, outStr, outChar, printWord
.extern clearKbdBuffer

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
	jsr	printWord
    xor Ax, Ax                 // Sent Character to TTY
    jmp return

gotLF:
gotCR:
    load Ax, comProMsg
    jsr outStr
    load Ax, #1                 // Return "Command Processed" = true
    jmp return

gotBS:
    jsr handleBS
    xor Ax, Ax

return:
    pop Bx
    rsr

//
// FUNCTION: Handle a Back Space - TODO MUST UPDATE FOR COMMAND BUFFER
//
handleBS::
	load Bx, [kbdCount]		// Assess Current Buffer use
	cmp Bx, #0					// Compare to empty.
    jeq endHandleBS				// Skip if empty
	dec Bx						// Decrement Count
	store [kbdCount], Bx
	load Ax, [kbdWrIndex]		// Retrieve Write Index
    dec Ax, #2					// Decrement Write Index
	and Ax, kbdBuffMask
    store [kbdWrIndex], Ax		// Store new Write Index
outBS:
    load Ax, BS
    jsr outChar
endHandleBS:
	rsr

.include ./tests/Files/asm/Dmon/definitions.asm