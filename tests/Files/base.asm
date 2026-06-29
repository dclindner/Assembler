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

// Test Add Immediate
testAddI:
	load Ax, #0x0100
	load Bx, #0x0226
	add Ax, #0x0126
	cmp Ax, Bx
	jeq testAddR
	load Ix, testAddI		// Error'd Routine
	jmp error

// Test Add Register to Register
testAddR:
	inc Dx
	load Bx, #0x0428
	load Cx, #0x0202
	add Cx, Ax
	cmp Cx, Bx
	jeq testAddWithCarry
	load Ix, testAddR
	jmp error

testAddMD:
	inc Dx
	load Ax, #0x2000
	load Bx, #0x1000
	store [ram_start], Ax
	add Bx, [ram_start]
	load Cx, ram_start
	cmp Bx, Cx
	jeq testAddRD
	load Ix, testAddMD
	jmp error

testAddRD:
	inc Dx
	load Ax, #0x2000
	load Bx, #0x1000
	store [ram_start], Ax
	load Ax, ram_start
	add Bx, [Ax]
	load Cx, [Ax]
	cmp Bx, Cx
	jeq testAddWithCarry
	load Ix, testAddRD
	jmp error

// Test Add Register to Register with Carry
testAddWithCarry:
	inc Dx
	load Ax, #0x062b
	load Bx, #0x0428
	load Cx, #0x0202
	stc
	adc Cx, Bx
	cmp Cx, Ax
	jeq testSubI
	load Ix, testAddWithCarry
	jmp error

// Test Sub Immediate
testSubI:
	inc Dx
	load Ax, #0x0226
	load Bx, #0x0126
	sub Ax, #0x0100
	cmp Ax, Bx
	jeq testSubR
	load Ix, testSubI
	jmp error

// Test Sub Register from Register
testSubR:
	inc Dx
	load Bx, #0x0200
	load Cx, #0x4000
	load Ax, #0x4200
	sub Ax, Cx
	cmp Ax, Bx
	jeq testCmpI
	load Ix, testSubR
	jmp error

// Test CMP Immediate
testCmpI:
	inc Dx
	load Bx, #0x0200
	cmp Bx, #0x0200
	jeq testSbb
	load Ix, testCmpI
	jmp error

// Test Sub with Carry (SBB)
testSbb:
	inc Dx
	stc
	load Ax, #0x0226
	load Bx, #0x0125
	sbb Ax, #0x0100
	cmp Ax, Bx
	jeq testInc
	load Ix, testSbb
	jmp error

// Test Increment
testInc:
	inc Dx
	load Ax, #0x0000
	load Bx, #10
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax, #5
	cmp Ax, Bx
	jeq testIncEq
	load Ix, testInc
	jmp error
testIncEq:
	inc Dx
	load Bx, #11
	cmp Ax, Bx
	jne testIncBy2
	inc Dx
	load Ix, testIncEq
	jmp error

testIncBy2:
	inc Dx
	load Ax, #0x0011
	load Bx, #0x0013
	inc Ax, #2
	cmp Ax, Bx
	jeq testDec
	load Ix, testIncBy2

// Test Decrement
testDec:
	inc Dx
	load Ax, #10
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax, #5
	jz testStoreMD
	load Ix, testDec
	jmp error

// Test Store MODE_MEMORYDIRECT
testStoreMD:
	inc Dx
	load Ax, #0x0200
	store [ram_start], Ax
	load Bx, [ram_start]
	cmp Ax, Bx
	jeq testStoreRI
	load Ix, testStoreMD
	jmp error

// Test Store MODE_REGISTERDIRECT
testStoreRI:
	inc Dx
	load Cx, #0
	load Ax, #0x0200
	load Bx, ram_start
	store [Bx], Ax
	load Cx, [Bx]
	cmp Ax, Cx
	jeq testLoadIndex
	load Ix, testStoreRI
	jmp error

// Test Load Indexed Addressing
testLoadIndex:
	inc Dx
	load Ax, #0x1111
	store [ram_start], Ax
	load Bx, ram_start
	load Ix, #0
	loadi Cx, [Bx + Ix]
	cmp Cx, Ax
	jeq testLoadIndex2
	load Ix, testLoadIndex
	jmp error

testLoadIndex2:
	inc Dx
	inc Ax
	store [0x9202], Ax
	load Bx, ram_start
	load Ix, #2
	loadi Cx, [Bx + Ix]
	cmp Cx, Ax
	jeq testSwapRegisters
	load Ix, testLoadIndex2
	jmp error

// Test Swapping Registers
testSwapRegisters:
	inc Dx
	load Ax, #0x1000
	load Bx, #0x2000
	swap Ax, Bx
	load Cx, #0x1000
	cmp Bx, Cx
	jeq testSwapRegistersNext
	load Ix, testSwapRegisters
	jmp error

testSwapRegistersNext:
	load Cx, #0x2000
	cmp Ax, Cx
	jeq testStoreIndex
	load Ix, testSwapRegistersNext
	jmp error

// Test Store Index Addressing
testStoreIndex:
	inc Dx
	load Ax, #0x1111
	load Bx, ram_start
	load Ix, #0
	storei [Bx + Ix] , Ax
	load Cx, [0x9200]
	cmp Cx, Ax
	jeq testStoreIndex2
	load Ix, testStoreIndex
	jmp error

testStoreIndex2:
	inc Dx
	inc Ax
	load Bx, ram_start
	load Ix, #2
	storei [Bx + Ix], Ax
	load Cx, [0x9202]
	cmp Cx, Ax
	jeq testByteRegister
	load Ix, testStoreIndex2
	jmp error

// Test Byte Load Instructions
testByteRegister:
	inc Dx
	load Ax, #0x7337
	loadb Bh, Ah
	loadb Bl, Al
	cmp Bx, Ax
	jeq testByteRegister2
	load Ix, testByteRegister
	jmp error

// Test Byte Load Instructions
testByteRegister2:
	inc Dx
	load Ax, #0x7337
	loadb Bh, Al
	loadb Bl, Ah
	load Ax, #0x3773
	cmp Bx, Ax
	jeq testByteRegister3
	load Ix, testByteRegister2
	jmp error

// Test Byte Load Instructions
testByteRegister3:
	inc Dx
	load Ax, #0x0037
	loadb Bh, Al
	loadb Bl, Ah
	load Ax, #0x3700
	cmp Bx, Ax
	jeq testByteLoad
	load Ix, testByteRegister3
	jmp error

testByteLoad:
	inc Dx
	loadb Al, #0x3e
	loadb Ah, #0x7f
	load Cx, #0x7f3e
	cmp Ax, Cx
	jeq testByteLoadIndex
	load Ix, testByteLoad
	jmp error

testByteLoadIndex:
	inc Dx
	load Ax, #0x2211
	store [0x9200], Ax
	load Bx, ram_start
	load Ix, #0
	loadbi Ch, [Bx + Ix]
	inc Ix
	loadbi Cl, [Bx + Ix]
	load Ax, #0x1122
	cmp Cx, Ax
	jeq testAnd
	load Ix, testByteLoadIndex
	jmp error

// Test Logical AND
testAnd:
	inc Dx
	load Bx, #0x7EFE
	load Cx, #0xF071
	load Ax, #0x7070
	and Bx, Cx
	cmp Bx, Ax
	jeq testOr
	load Ix, testAnd
	jmp error

// Test Logical Or
testOr:
	inc Dx
	load Ax, #0xA060
	load Bx, #0xA7E7
	load Cx, #0xA7A7
	or Ax, Cx
	cmp Ax, Bx
	jeq testXor
	load Ix, testOr
	jmp error

// Test Logical Xor
testXor:
	inc Dx
	load Ax, #0xF0F0
	load Bx, #0xAAAA
	load Cx, #0x5A5A
	xor Ax, Bx
	cmp Ax, Cx
	jeq testNot
	load Ix, testXor
	jmp error

// Test Logical Not
testNot:
	inc Dx
	load Ax, #0xF77F
	load Bx, #0x0880
	not Ax
	cmp Ax, Bx
	jeq testRol
	load Ix, testNot
	jmp error

// Test Rotate Left
testRol:
	inc Dx
	load Ax, #0x0101
	load Bx, #0x0202
	rol Ax
	cmp Ax, Bx
	jeq testRor
	load Ix, testRol
	jmp error

// Test Rotate Right
testRor:
	inc Dx
	load Ax, #0x0404
	load Bx, #0x0101
	ror Ax, #2
	cmp Ax, Bx
	jeq testJmps
	load Ix, testRor
	jmp error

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

testByteString:
	inc Dx
	load Bx, #0x0048
	load Cx, my_string
	load Ax, #0
	loadb Al, [Cx]
	cmp Ax, Bx
	load Bx, #0x6500
	inc Cx
	load Ax, #0
	loadb Ah, [Cx]
	cmp Ax, Bx
	jeq testLoadFlags
	load Ix, testByteString
	jmp error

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
