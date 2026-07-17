// *----------------------------
// * Keyboard Interrupt Handler
// *----------------------------
.extern error, rdkbdst, rdkbd, wrtty
.extern kbdBuffer, kbdWrIndex, kbdOVFMsg, outStr

// I/O Address Locations
.define     rdkbd		= 0x7000
.define		rdkbdst		= 0x7001
.define		GIEBitMask	= 0xFFFE

irq0Service::
	push Ax
	lcr Ax
	and Ax, GIEBitMask
	scr Ax
	push Bx
	push Ix
	// Disable GIE

chkKbd:
	load Ax, #0
	loadb Al, [rdkbdst]
	and Ax, #0x01		// Keyboard Data Ready Indicator 
	jz skipRead
	load Ax, [rdkbd]	// Get Character
	// Write to kbdBuffer
	load Ix, [kbdWrIndex]
	cmp Ix, #0x80ff
	jgt buffOverflow
	load Bx, kbdBuffer
	storei [Bx + Ix], Ax
	inc Ix
	store [kbdWrIndex], Ix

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
