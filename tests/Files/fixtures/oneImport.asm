// *---------------------------------------------------*
// BASE: Base program to validate Virtual CPU Operation
// *---------------------------------------------------*

.include ./tests/Files/fixtures/simpleDefinition.asm

.origin 0x0000

.code 0x0000
	jmp init

// Variable Address Definitions - Define Word values
// Considered Global
.define		stack		= 0x9100
.define 	ram_start 	= 0x9200
.define		irq0		= 0xFFF0
// I/O Address Locations
.define     rdkbd		= 0x7000
.define		rdkbdst		= 0x7001
.define		wrtty		= 0x7002

// Boot Base Registers
.code 0x0020
init:
	load SP, stack
	load SBP, stack
	// Set Interrupt Service Routine for IRQ0
	load Cx, irq0Service
	store [irq0], Cx
	// Enable GIE
	scr #0x0001
	jsr clear_registers
	jmp start

// Program Begins Here
.code 0x0200
start:
    load Ax, #0
    load Bx, #1
continue:
	// Continually calculate the Fibonacci Sequence.
    inc Dx
    load Cx, Ax
    add Cx, Bx
    load Ax, Bx
    load Bx, Cx
    jc finish
    jmp continue
finish:
    load Ax, Bx
	jmp start

irq0Service:
	// Save Ax, as it's the scratch register for this routine.
	push Ax
	// Disable GIE
	lcr Ax
	and Ax, #0xFFFE
	scr Ax

chkKbd:
	load Ax, #0
	load Al, [rdkbdst]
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

error::
	halt

// Subroutine to clear working registers.
clear_registers::
	load Ax, #0
	load Bx, Ax
	load Cx, Bx
	load Dx, Cx
	load TD, Dx
	load Ix, TD
	rsr
.end
