.origin 0x0000

// BASE: Base program to validate CPU Operation
.code 0x0000
	jmp init

.code 0x0020
init:
	load SP, #0x9100
	jsr clear_registers
	jmp testAddI

// Code segment
.code 0x0200

// Test Add Immediate
testAddI:
	load Ax, #0x0100
	load Bx, #0x0226
	add Ax, #0x0126
	cmp Ax, Bx
	jeq testAddR
	inc Dx					// Error Counter
	load Ix, testAddI		// Error'd Routine
	jmp error

// Test Add Register to Register
testAddR:
	load Bx, #0x0428
	load Cx, #0x0202
	add Cx, Ax
	cmp Cx, Bx
	jeq testSubI
	inc Dx
	load Ix, testAddR
	jmp error

// Test Sub Immediate
testSubI:
	load Bx, #0x0126
	sub Ax, #0x0100
	cmp Ax, Bx
	jeq testSubR
	inc Dx
	load Ix, testSubI
	jmp error

// Test Sub Register from Register
testSubR:
	load Bx, #0x0200
	load Cx, #0x4000
	load Ax, #0x4200
	sub Ax, Cx
	cmp Ax, Bx
	jeq testInc
	inc Dx
	load Ix, testSubR
	jmp error

// Test Increment
testInc:
	load Ax, #0x0000
	load Bx, #10
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	inc Ax
	cmp Ax, Bx
	jeq testIncEq
	inc Dx
	load Ix, testInc
	jmp error
testIncEq:
	load Bx, #11
	cmp Ax, Bx
	jne testDec
	inc Dx
	load Ix, testIncEq
	jmp error

// Test Decrement
testDec:
	load Ax, #10
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	dec Ax
	jz testStore
	inc Dx
	load Ix, testDec
	jmp error

// Test Store
testStore:
	load Ax, #0x0200
	store [0x9100], Ax
	load Bx, [0x9100]
	cmp Ax, Bx
	jeq testAnd
	inc Dx
	load Ix, testStore
	jmp error

// Test Logical AND
testAnd:
	load Bx, #0x7EFE
	load Cx, #0xF071
	load Ax, #0x7070
	and Bx, Cx
	cmp Bx, Ax
	jeq testOr
	inc Dx
	load Ix, testAnd
	jmp error

// Test Logical Or
testOr:
	load Ax, #0xA060
	load Bx, #0xA7E7
	load Cx, #0xA7A7
	or Ax, Cx
	cmp Ax, Bx
	jeq testXor
	inc Dx
	load Ix, testOr
	jmp error

// Test Logical Xor
testXor:
	load Ax, #0xF0F0
	load Bx, #0xAAAA
	load Cx, #0x5A5A
	xor Ax, Bx
	cmp Ax, Cx
	jeq testNot
	inc Dx
	load Ix, testXor
	jmp error

// Test Logical Not
testNot:
	load Ax, #0xF77F
	load Bx, #0x0880
	not Ax
	cmp Ax, Bx
	jeq testRol
	inc Dx
	load Ix, testNot
	jmp error

// Test Rotate Left
testRol:
	load Ax, #0x0101
	load Bx, #0x0202
	rol Ax
	cmp Ax, Bx
	jeq testRor
	inc Dx
	load Ix, testRol
	jmp error

// Test Rotate Right
testRor:
	load Ax, #0x0404
	load Bx, #0x0202
	ror Ax
	cmp Ax, Bx
	jeq testJmps
	inc Dx
	load Ix, testRor
	jmp error

testJmps:
	load Ax, #0
	load Bx, #1

testJmpGT:
	cmp Bx, Ax
	jgt testJmpGE
	inc Dx
	load Ix, testJmpGT
	jmp error

testJmpGE:
	cmp Bx, Ax
	jge testJmpLT
	inc Dx
	load Ix, testJmpGE
	jmp error

testJmpLT:
	cmp Ax, Bx
	jlt testJmpLE
	inc Dx
	load Ix, testJmpLT
	jmp error

testJmpLE:
	cmp Ax, Bx
	jle testJmpLE2
	inc Dx
	load Ix, testJmpLE
	jmp error

testJmpLE2:
	load Ax, #1
	cmp Ax, Bx
	jle finish
	inc Dx
	load Ix, testJmpLE2
	jmp error

// Subroutine to clear working registers.
clear_registers:
	load Ax, #0
	load Bx, Ax
	load Cx, Bx
	load Dx, Cx
	load SW, Dx
	load Ix, SW
	rsr
finish:
	load Ix, #0x1111	// Life is good!

error:
	halt
.end
