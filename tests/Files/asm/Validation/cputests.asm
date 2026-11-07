// *---------------------------------------------------*
// BASE: Base program to validate Virtual CPU Operation
// *---------------------------------------------------*

.origin 0x0000

.code 0x0000
	jmp init

//
// static data DB, DW, DS
// Considered Global
//
.rodata 0x0100

.section .rodata
	my-array	DW 	0x0001, 0x0002, 0x000f
	test-data	DW 	0xfefe, 0x1111
	my_string	DS 	"Hello, World!", 0x00
	my_string2	DS 	"Hello,", 0x20, "World!!", 0x00
	help_data	DW 	0x1111
	byte-list	DB 	0x01, 0x02, 0x03, 0x04, 0x05, 'A', 'B'
	map-word	DW 	0x0101

// Variable Address Definitions - Define Word values
// Considered Global
.define		stack		= 0x9100
.define 	ram_start 	= 0x9200
.define 	temp 		= 0x9210
.define 	buffer 		= 0x9220

// Boot Base Registers
.code 0x0020
init:
	load SP, stack
	jsr clear_registers
	jmp start

// Program Begins Here
.code 0x0200
start:

.include ./tests/Files/asm/Validation/addTests.asm

.include ./tests/Files/asm/Validation/subTests.asm

.include ./tests/Files/asm/Validation/loadStoreTests.asm

.include ./tests/Files/asm/Validation/logicTests.asm

.include ./tests/Files/asm/Validation/jmpTests.asm

.include ./tests/Files/asm/Validation/flagTests.asm

.include ./tests/Files/asm/Validation/multdivTests.asm

// Push a Register, Pop to a Register
testPushPop:
	inc Dx
	load Cx, #0x2145
	load Ax, #0xFE87
	push Ax
	push Cx
	pop Bx
	cmp Cx, Bx
	jeq testPushPop2
	load Ix, testPushPop
	jmp error

testPushPop2:
	pop Bx
	cmp Ax, Bx
	jeq testNops
	load Ix, testPushPop2
	jmp error

// Test NOP
testNops:
	inc Dx
	nop
	nop
	nop
	nop

finish:
	load Ix, #0x1111	// Life is good!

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
