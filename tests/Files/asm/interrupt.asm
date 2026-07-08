// *---------------------------------------------------*
// BASE: Base program to validate Virtual CPU Operation
// *---------------------------------------------------*

.origin 0x0000

.code 0x0000
	jmp init

// Variable Address Definitions - Define Word values
// Considered Global
.define		stack		= 0x9100
.define 	ram_start 	= 0x9200
.define		irq0		= 0xFFF0
.define     rdkbd		= 0x7000
.define		rdkbdst		= 0x7001

// Boot Base Registers
.code 0x0020
init:
	load SP, stack
	// Set Interrupt Service Routine for IRQ0
	load Cx, irq0Service
	store [irq0], Cx
	// Enable GIE
	load Ax, #1
	scr Ax
	jsr clear_registers
	jmp start

// Program Begins Here
.code 0x0200
start:
    load Ax, #0
    load Bx, #1
continue:
    inc TD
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
	push Ax
	// Disable GIE
	lcr Ax
	and Ax, #0xFFFE
	scr Ax

chkKbd:
	load Ax, #0
	loadb Al, [rdkbdst]
	and Ax, #0x01
	jz skipRead
	load Ax, [rdkbd]
	load Ix, Ax

skipRead:
	inc Dx

	// Enable GIE
	lcr Ax
	or	Ax, #1
	scr Ax
	pop Ax
	// Return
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
