//
// DMON - Basic Monitor
//
.extern irq0Service, outStr
.extern processCommandInput, clearKbdBuffer, getChar, clearComBuffer, clearScreen

.origin 0x0000						// Sets base address for origin of program section.

.rodata auto						// Sets base address for READ ONLY DATA section.

.code 0x0000						// Sets address for this code block. The CPU default PC address.
	jmp init


// Boot Base Registers
.code 0x0020						// Sets address for this code block.
init:
	load SP, stack					// Set-up Stack Pointers
	load SBP, stack
	load Cx, irq0Service			// Set Interrupt Service Routine for IRQ0
	store [irq0], Cx
	jsr clearKbdBuffer
	jsr clearComBuffer
	jsr clearRegisters
	jsr clearScreen
	scr #0x0001						// Enable GIE
	jmp start

// Program Begins Here
.code 0x0200						// Sets address for this code block.
start:
	load Ax, bootMsg
	jsr outStr

outPrompt:
	load Ax, prompt
	jsr outStr

waitForKbdInput:
	jsr getChar
	cmp Ax, #0						// 0 = no character, otherwise character available
	jeq waitForKbdInput

gotKbdData:
	jsr processCommandInput
	cmp Ax, #1						// Command Processed
	jeq outPrompt
	jmp waitForKbdInput

error::
	halt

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

.section .rodata					// The following block is placed in .rodata.
	bootMsg		DS	"*----------------", 0x0a, "* DMON v0.0.1", 0x0a, "*----------------", 0x0a, 0x00
	prompt		DS	"> ", 0x00
	kbdOVFMsg	DS	"Kbd Buffer Full...", 0x0a, 0x00
	comProMsg	DS	0x0a, "Executing Command: ", 0x00
.end