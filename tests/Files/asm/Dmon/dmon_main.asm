//
// DMON - Basic Monitor
//
.extern irq0Service, outStr
.extern processCommandInput, clearKbdBuffer, getChar, clearComBuffer, clearScreen

.origin 0x0000

.code 0x0000
	load Ax, #(4+4)
	load Ax, [(64 | 32)]
	load Ax, (4-4)
	load Ax, (ram_start + 4)
	store [(ram_start + 100)], Ax
	store [array_3], Ax
	jmp init


// Boot Base Registers
.code 0x0020
init:
	load SP, stack					// Set-up Stack Pointers
	load SBP, stack
	load Cx, irq0Service			// Set Interrupt Service Routine for IRQ0
	store [irq0], Cx
	scr #0x0001						// Enable GIE
	jsr clearKbdBuffer
	jsr clearComBuffer
	jsr clearRegisters
	jsr clearScreen
	jmp start

// Program Begins Here
.code 0x0200
start:
	load Ax, bootMsg
	jsr outStr

outPrompt:
	load Ax, prompt
	jsr outStr

waitForKbdInput:
	jsr getChar
	cmp Ax, #0						// 0 = no character, otherwise character value
	jeq waitForKbdInput

gotKbdData:
	jsr processCommandInput
	cmp Ax, #1						// Command Processed
	jeq outPrompt
	jmp waitForKbdInput

error::
	halt

// Subroutine to clear working registers.
clearRegisters:
	xor Ax, Ax
	load Bx, Ax
	load Cx, Bx
	load Dx, Cx
	load Ex, Dx
	load Fx, Ex
	load TD, Fx
	load Ix, TD
	rsr

.include ./tests/Files/asm/Dmon/keyboard.asm
.include ./tests/Files/asm/Dmon/tty.asm
.include ./tests/Files/asm/Dmon/command.asm
.include ./tests/Files/asm/Dmon/definitions.asm

.rodata 0x0100
	bootMsg		DS	"*----------------", 0x0a, "* DMON v0.0.1", 0x0a, "*----------------", 0x0a, 0x00
	prompt		DS	"> ", 0x00
	kbdOVFMsg	DS	"Kbd Buffer Full...", 0x0a, 0x00
	comProMsg	DS	0x0a, "Executing Command: ", 0x00
	testData	DW	(7 + 0x4123)
.end