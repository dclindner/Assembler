// *------------------
// * Keyboard Handler
// *------------------
.extern wrtty, outStr
// .extern kbdBuffer, kbdWrIndex, kbdRdIndex, kbdOVFMsg
// .extern bufferSize, bufferMask, bufferCount
.include ./tests/Files/asm/Dmon/definitions.asm

//
// IRQ SERVICE - Handle keyboard input.
//
irq0Service::
	push Ax
	lcr Ax
	and Ax, GIEBitMask
	scr Ax						// Disable GIE
	push Bx
	push Ix
	//
	// CHECK KEYBOARD - Check status for character waiting
	//
	loadb Al, [rdkbdst]			// Load Keyboard Status
	and Ax, #0x01				// Keyboard Data Ready Indicator
	jz skipRead					// Skip if no char available
	//
	// STORE CHAR - Write to circular buffer.
	//
	load Bx, [bufferCount]		// Assess Current Buffer use
	cmp Bx, bufferSize			// Compare to buffer size.
	jeq bufferFull				// Already Full
	load Ix, [kbdWrIndex]		// Retrieve current Write Index
	load Bx, kbdBuffer			// Buffer Base Address
	load Ax, [rdkbd]			// Get Character
	storei [Bx + Ix], Ax		// Store Character to current Write Position
	inc Ix						// Increment Write Index
	and Ix, bufferMask			// Manage Buffer Wrap
	store [kbdWrIndex], Ix		// Store new Write Index
	load Bx, [bufferCount]		// Increment Buffer Count
	inc Bx
	store [bufferCount], Bx
	//
	// FINISH UP
	//
skipRead:
	pop Ix
	pop Bx
	lcr Ax
	or	Ax, #1					// Enable GIE
	scr Ax
	pop Ax
	rti

bufferFull:
	load Ax, kbdOVFMsg
	jsr outStr
	jmp skipRead

// Function: Retrieve one character from buffer.
// PARAM: None
// RETURN: Character in Ax, null if no character.
getChar::
	push Bx
	push Ix
	load Ax, [bufferCount]		// Get current buffer count.
	cmp Ax, #0					// Check if empty
	jeq bufferEmpty
	dec Bx						// Reduce Count
	store [bufferCount], Bx		// Store updated count
	load Bx, kbdBuffer
	load Ix, [kbdRdIndex]
	loadi Ax, [Bx + Ix]			// Retrieve character
	inc Ix
	and Ix, bufferMask			// Wrap Index
	store [kbdRdIndex], Ix		// Save new Read Index
	pop Ix
	pop Bx
	rsr							// Return Character 
bufferEmpty:
	xor Ax, Ax					// Return null.
	pop Ix
	pop Bx
	rsr
//
// Function: Handle a Back Space
//
handleBS::
	load Bx, [bufferCount]		// Assess Current Buffer use
	cmp Bx, #0					// Compare to empty.
    jeq endHandleBS				// Skip if empty
	dec Bx						// Decrement Count
	store [bufferCount], Bx
	load Ax, [kbdWrIndex]		// Retrieve Write Index
    dec Ax						// Decrement Write Index
	and Ax, bufferMask
    store [kbdWrIndex], Ax		// Store new Write Index
outBS:
    load Ax, BS
    jsr outChar
endHandleBS:
	rsr

clearKbdBuffer::
	push Ax
    xor Ax, Ax					// Clear Read, Write and Count Variables
    store [kbdWrIndex], Ax
    store [kbdRdIndex], Ax
	store [bufferCount], Ax
	pop Ax
	rsr

