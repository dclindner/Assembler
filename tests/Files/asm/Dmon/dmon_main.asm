//
// First Step in creating a monitor.
//
.extern irq0Service, outStr

.origin 0x0000

.code 0x0000
	jmp init

// Variable Address Definitions - Define Word values
// Considered Global
.define		stack		= 0x9100
.define 	ram_start 	= 0x9200
.define		irq0		= 0xFFF0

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
	load Ax, boot_msg
	jsr outStr
    nop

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

.include ./tests/Files/asm/Dmon/keyboard.asm
.include ./tests/Files/asm/Dmon/tty.asm

.data 0x0100
	boot_msg	DS	"*------", 0x0a, "* Booting DMON v0.0.1", 0x0a, "*------", 0x00
.end