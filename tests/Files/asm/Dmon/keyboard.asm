// *------------------
// * Keyboard Handler
// *------------------
.extern wrtty, outStr, outChar
.extern kbdOVFMsg
.include ./tests/Files/asm/Dmon/definitions.asm

//
// IRQ SERVICE - Handle keyboard input.
//
irq0Service::
	push Ax
	lcr Ax
	and Ax, GIEBitClear
	scr Ax						// Disable GIE
	push Bx
	push Ix
	//
	// CHECK KEYBOARD - Check status for character waiting
	//
	load Al, [rdkbdst]			// Load Keyboard Status
	and Ax, #0x01				// Keyboard Data Ready Indicator
	jz skipRead					// Skip if no char available
	//
	// STORE CHAR - Write to circular buffer.
	//
	load Bx, [kbdCount]			// Assess Current Buffer use
	cmp Bx, kbdBuffSize			// Compare to buffer size.
	jeq bufferFull				// Already Full
	load Ix, [kbdWrIndex]		// Retrieve current Write Index
	load Bx, kbdBuffer			// Buffer Base Address
	load Al, [rdkbd]			// Get Character
	storei [Bx + Ix], Al		// Store Character to current Write Position
	inc Ix						// Increment Write Index
	and Ix, kbdBuffMask			// Manage Buffer Wrap
	store [kbdWrIndex], Ix		// Store new Write Index
	load Bx, [kbdCount]			// Increment Buffer Count
	inc Bx
	store [kbdCount], Bx
	//
	// FINISH UP
	//
skipRead:
	pop Ix
	pop Bx
	lcr Ax
	or	Ax, GIEBitSet			// Enable GIE
	scr Ax
	pop Ax
	rti

bufferFull:
	load Ax, kbdOVFMsg
	jsr outStr
	jmp skipRead

// FUNCTION - getChar
//	Retrieve one character from buffer.
// PARAM - None
// RETURN - Character in Ax, null if no character.
getChar::
	push Bx
	push Ix	
	load Bx, [kbdCount]			// Get current buffer count.
	cmp Bx, #0					// Check if empty
	jeq bufferEmpty
	dec Bx						// Reduce Count
	store [kbdCount], Bx		// Store updated count
	load Bx, kbdBuffer
	load Ix, [kbdRdIndex]
	xor Ax, Ax					// Clear Ax
	loadi Al, [Bx + Ix]			// Retrieve character
	inc Ix
	and Ix, kbdBuffMask			// Wrap Index
	store [kbdRdIndex], Ix		// Save new Read Index
	pop Ix
	pop Bx
	rsr							// Return Character 
bufferEmpty:
	xor Ax, Ax					// Return null.
	pop Ix
	pop Bx
	rsr

clearKbdBuffer::
	push Ax
    xor Ax, Ax					// Clear Read, Write and Count Variables
    store [kbdWrIndex], Ax
    store [kbdRdIndex], Ax
	store [kbdCount], Ax
	pop Ax
	rsr

.section .rodata
	kbdInit	DW	0x0123


