//
// DMON - Basic Monitor
//
.extern irq0Service, outStr
.extern processCommandInput, clearKbdBuffer

.origin 0x0000

.code 0x0000
	jmp init

// Variable Address Definitions - Define Word values
// Considered Global
.define		stack		= 0x9100
.define 	ram_start 	= 0x9200
.define		irq0		= 0xFFF0

// Variables
.define		kbdBuffer	= 0x8000	// 256 Byte Buffer
.define		kbdWrIndex	= 0x8100	// Buffer Write Index
.define		kbdRdIndex	= 0x8102	// Buffer Read Index

// Boot Base Registers
.code 0x0020
init:
	load SP, stack					// Set-up Stack Pointers
	load SBP, stack
	load Cx, irq0Service			// Set Interrupt Service Routine for IRQ0
	store [irq0], Cx
	scr #0x0001						// Enable GIE
	jsr clearKbdBuffer
	jsr clear_registers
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
	load Cx, [kbdWrIndex]
	load Ix, [kbdRdIndex]
	cmp Cx, Ix						// Check Keyboard buffer Indexes
	jgt gotKbdData					// If Read is behind Write, got data in buffer
	jmp waitForKbdInput

gotKbdData:
	load Dx, kbdBuffer
	loadi Ax, [Dx + Ix]
	inc Ix
	store [kbdRdIndex], Ix
	jsr processCommandInput
	cmp Ax, #1						// Command Processed
	jeq outPrompt
	jmp waitForKbdInput

error::
	halt

// Subroutine to clear working registers.
clear_registers:
	load Ax, #0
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

.data 0x0100
	bootMsg		DS	"*----------------", 0x0a, "* DMON v0.0.1", 0x0a, "*----------------", 0x0a, 0x00
	prompt		DS	"> ", 0x00
	kbdOVFMsg	DS	"Kbd Buffer Overflow...", 0x0a, 0x00
	comProMsg	DS	0x0a, "Received CR", 0x0a, 0x00
.end