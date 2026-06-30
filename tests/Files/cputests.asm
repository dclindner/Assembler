// *---------------------------------------------------*
// BASE: Base program to validate Virtual CPU Operation
// *---------------------------------------------------*

.origin 0x0000

.code 0x0000
	jmp init

//
// static data DB, DW, DS
//
.rodata 0x0100
	my-array	DW 	0x0001, 0x0002, 0x000f
	test-data	DW 	0xfefe, 0x1111
	my_string	DS 	"Hello, World!"
	help_data	DW 	0x1111
	byte-list	DB 	0x01, 0x02, 0x03, 0x04, 0x05
	map-word	DW 	0x0101

// Variable Address Definitions - Define Word values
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

// Test JMPs
testJmps:
	inc Dx
	load Ax, #0
	load Bx, #1

// Greater Than
testJmpGT:
	cmp Bx, Ax
	jgt testJmpGE
	load Ix, testJmpGT
	jmp error

// Greater Than or Equal
testJmpGE:
	inc Dx
	cmp Bx, Ax
	jge testJmpLT
	load Ix, testJmpGE
	jmp error

// Less Than
testJmpLT:
	inc Dx
	cmp Ax, Bx
	jlt testJmpLE
	load Ix, testJmpLT
	jmp error

// Less Than or Equal
testJmpLE:
	inc Dx
	cmp Ax, Bx
	jle testJmpLE2
	load Ix, testJmpLE
	jmp error

// Less Than or Equal
testJmpLE2:
	inc Dx
	load Ax, #1
	cmp Ax, Bx
	jle testJmpNeg
	load Ix, testJmpLE2
	jmp error

// Negative
testJmpNeg:
	inc Dx
	load Ax, #0x4000
	load Bx, #0x4000
	add Ax, Bx
	jneg testJmpNeg2
	load Ix, testJmpNeg
	jmp error

// Positive
testJmpNeg2:
	inc Dx
	sub Ax, Bx
	jpos testJmpCarry
	load Ix, testJmpNeg2
	jmp error

// Carry
testJmpCarry:
	inc Dx
	load Ax, #0xd000
	add Ax, Bx
	jc testJmpCarry2
	load Ix, testJmpCarry
	jmp error

// Not Carry
testJmpCarry2:
	inc Dx
	load Ax, #0xa000
	sub Ax, Bx
	jnc testJmpCarry3
	load Ix, testJmpCarry2
	jmp error

// Not Carry
testJmpCarry3:
	inc Dx
	load Ax, #0x4000
	add Ax, Bx
	jnc testJmpBorrow
	load Ix, testJmpBorrow
	jmp error

// Borrow (pseudonym of JC)
testJmpBorrow:
	inc Dx
	load Ax, #0xa000
	load Bx, #0x4000
	sub Bx, Ax
	jb testJmpBorrow2
	load Ix, testJmpBorrow
	jmp error

// Not Borrow
testJmpBorrow2:
	inc Dx
	load Ax, #0xa000
	load Bx, #0x4000
	sub Ax, Bx
	jnb testSetCarry
	load Ix, testJmpBorrow2
	jmp error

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
	jnc testLoop
	load Ix, testClearCarry
	jmp error

// Test a conditional loop
testLoop:
	inc Dx
	load Ax, #0
incLoop:
	inc Ax, #1
	jnc incLoop
	jz testPushPop
	load Ix, incLoop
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

// Subroutine to clear working registers.
clear_registers:
	load Ax, #0
	load Bx, Ax
	load Cx, Bx
	load Dx, Cx
	load TD, Dx
	load Ix, TD
	rsr

finish:
	load Ix, #0x1111	// Life is good!

error:
	halt
.end
