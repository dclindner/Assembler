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
	my-array	DW 	0x0001, 0x0002, 0x000f
	test-data	DW 	0xfefe, 0x1111
	my_string	DS 	"Hello, World!"
	help_data	DW 	0x1111
	byte-list	DB 	0x01, 0x02, 0x03, 0x04, 0x05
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

.include ./tests/Files/addTests.asm

.include ./tests/Files/subTests.asm

.include ./tests/Files/loadStoreTests.asm

.include ./tests/Files/logicTests.asm

.include ./tests/Files/jmpTests.asm

// Test Carry Control Setting/Clearing
testSetCarry:
	inc Dx
	jc clearCarryFirst
	stc
	jc testClearCarry
	load Ix, testSetCarry
	jmp error

clearCarryFirst:
	clc
	jnc testSetCarry
	load Ix, clearCarryFirst
	jmp error

testClearCarry:
	inc Dx
	clc
	jnc testPushPop
	load Ix, testClearCarry
	jmp error

// Push a Register, Pop to a Register
testPushPop:
	inc Dx
	load Ax, #0xFE87
	push Ax
	pop Bx
	cmp Ax, Bx
	jeq testNops
	load Ix, testPushPop
	jmp error

// Test NOP
testNops:
	inc Dx
	nop
	nop
	nop
	nop

testLoadFlags:
	inc Dx
	stc
	load Bx, #0x20
	ldf Al
	and Ax, Bx
	jnz testSetFlags
	load Ix, testLoadFlags
	jmp error

testSetFlags:
	inc Dx
	clc					// Clear Carry Bit
	load Bx, #0x20		// Set Carry Bit
	stf Bx
	jc testSetNFlag
	load Ix, testSetFlags
	jmp error

testSetNFlag:
	inc Dx
	load Bx, #0x40
	stf Bx
	jneg finish
	load Ix, testSetNFlag
	jmp error

finish:
	load Ix, #0x1111	// Life is good!
	jmp error

// Subroutine to clear working registers.
clear_registers::
	load Ax, #0
	load Bx, Ax
	load Cx, Bx
	load Dx, Cx
	load TD, Dx
	load Ix, TD
	rsr

error::
	halt
.end
