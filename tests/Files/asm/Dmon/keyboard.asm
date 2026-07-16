// *----------------------------
// * Keyboard Interrupt Handler
// *----------------------------
.extern rdkbdst, rdkbd, wrtty

// I/O Address Locations
.define     rdkbd		= 0x7000
.define		rdkbdst		= 0x7001
.define		GIEBit		= 0xFFFE

irq0Service::
	// Save Ax, as it's the scratch register for this routine.
	push Ax
	// Disable GIE
	lcr Ax
	and Ax, GIEBit
	scr Ax

chkKbd:
	load Ax, #0
	loadb Al, [rdkbdst]
	and Ax, #0x01
	jz skipRead
	load Ax, [rdkbd]
	// Write to TTY
	store [wrtty], Ax

skipRead:
	inc Ex

	// Enable GIE
	lcr Ax
	or	Ax, #1
	scr Ax
	pop Ax
	rti