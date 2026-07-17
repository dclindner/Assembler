// *----------------------------
// * Keyboard Interrupt Handler
// *----------------------------
.extern error, rdkbdst, rdkbd, wrtty, BS
.extern kbdBuffer, kbdWrIndex, kbdRdIndex, kbdOVFMsg, outStr
.extern printWord

// I/O Address Locations
.define     rdkbd		= 0x7000
.define		rdkbdst		= 0x7001
.define		GIEBitMask	= 0xFFFE

irq0Service::
	push Ax
	// Disable GIE
	lcr Ax
	and Ax, GIEBitMask
	scr Ax
	push Bx
	push Ix
chkKbd:
	loadb Al, [rdkbdst]			// Load Keyboard Status
	and Ax, #0x01				// Keyboard Data Ready Indicator
	jz skipRead					// Skip if no char available
	load Ax, [rdkbd]			// Get Character
	load Ix, [kbdWrIndex]		// Retrieve current Write Index
	cmp Ix, #0x00ff				// Test for Buffer OVF
	jge buffOverflow
	load Bx, kbdBuffer			// Buffer Base Address
	storei [Bx + Ix], Ax		// Store Character to current Write Position
	inc Ix						// Increment Write Index
	store [kbdWrIndex], Ix		// Store new Write Index
skipRead:
	// Enable GIE
	lcr Ax
	or	Ax, #1
	scr Ax
	pop Ix
	pop Bx
	pop Ax
	rti
buffOverflow:
	load Ax, kbdOVFMsg
	jsr outStr
	jmp skipRead

handleBS::
    load Ax, [kbdWrIndex]		// Retrieve Current Write Index
    cmp Ax, #0					// Is it empty?
    jeq endHandleBS				// Skip if empty
    dec Ax						// Decrement Write Index
	jsr printWord				// Print current Write Index
    store [kbdWrIndex], Ax		// Store new Write Index
    load Bx, [kbdRdIndex]		// Retrieve current Read Index
    cmp Ax, Bx					// If the Write Index is ahead of the Read Index
    jge outBS					// Output BS
    store [kbdRdIndex], Ax		// Otherwise Set Read to Write
	jsr printWord				// Print Read Index
outBS:
    load Ax, BS
    jsr outChar
endHandleBS:
	rsr

clearKbdBuffer::
	push Ax
    load Ax, #0x00              // Clear Read and Write Indexes
    store [kbdWrIndex], Ax
    store [kbdRdIndex], Ax
	pop Ax
	rsr

