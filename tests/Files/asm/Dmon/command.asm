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

clearComBuffer::
    push Ax
    xor Ax, Ax
    store [comCount], Ax
    pop Ax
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
    inc Ix
    cmp Ix, Cx
    jeq finishOutComBuff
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
    jeq finishParseCommand
    load Dx, Cx
    load Bx, comBuff
    xor Ax, Ax
    xor Ix, Ix
    loadi Al, [Bx + Ix]
    cmp Ax, #0x6D           // 'm' - Start Memory Display
    jne checkN              // Check for 'n'
    dec Dx
    jz setBaseAddress
    inc Ix
    loadi Al, [Bx + Ix]      // Get next character
    cmp Ax, COLON           // Indicates start of address
    jeq getAddress          // Ingest and set address
    jmp syntaxError
setBaseAddress:
    load Bx, #0x8000        // Start of Memory
    store [lastMemAddr], Bx // Save current address

startMemDisplay:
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
    inc Ix
    dec Cx
    jz printAscii
    jmp printMemLoop

printAscii:
    sub Ix, #16
    load Cx, #16
printAsciiLoop:
    loadi Al, [Bx + Ix]
    cmp Ax, ASCPRS
    jlt printDot
    cmp Ax, ASCPRE
    jgt printDot
    jsr outChar
    inc Ix
    dec Cx
    jz nextLine
    jmp printAsciiLoop
printDot:
    load Ax, DOT
    jsr outChar
    inc Ix
    dec Cx
    jz nextLine
    jmp printAsciiLoop

nextLine:
    add Bx, #16
    xor Ix, Ix
    load Al, LF
    jsr outChar
    jmp printMemAddress

checkN:
    cmp Ax, #0x6E           // 'n'
    jne checkQ              // Check for 'q'
    load Bx, [lastMemAddr]  // Retrieve last address
    add Bx, #256
    store [lastMemAddr], Bx
    jmp startMemDisplay

getAddress:
    xor Ex, Ex
    dec Dx
    load Cx, #4
    cmp Dx, Cx
    jne syntaxError
getAddressNextDigit:
    inc Ix
    shl Ex, #4
    loadi Al, [Bx + Ix]
    cmp Ax, #0x30
    jlt syntaxError
    cmp Ax, #0x39
    jgt checkForA2F
    sub Ax, #0x30
    add Ex, Ax
    dec Cx
    jz setFinalAddress
    jmp getAddressNextDigit
checkForA2F:
    and Ax, #0xDF
    cmp Ax, #0x41
    jlt syntaxError
    cmp Ax, #0x46
    jgt syntaxError
    sub Ax, #0x37
    add Ex, Ax
    dec Cx
    jz setFinalAddress
    jmp getAddressNextDigit

setFinalAddress:
    store [lastMemAddr], Ex
    load Bx, Ex
    jmp startMemDisplay

checkQ:
    cmp Ax, #0x71           // 'q'
    jne syntaxError
    halt
    
syntaxError:
finishParseCommand:         // Finish up and return.
    pop Dx
    pop Cx
    pop Ix
    rsr
