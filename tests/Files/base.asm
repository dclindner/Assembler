.origin 0x0000

// BASE: Base program to validate CPU Operation
.code 0x0000
	jmp init

.code 0x0020
init:
	load SP, #0x9100
	jsr clear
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
	load Ix, [testAddI]		// Error'd Routine
	jmp error

// Test Add Register to Register
testAddR:
	load Bx, #0x0428
	load Cx, #0x0202
	add Cx, Ax
	cmp Cx, Bx
	jeq testSubI
	inc Dx
	load Ix, [testAddR]
	jmp error

// Test Sub Immediate
testSubI:
	load Bx, #0x0126
	sub Ax, #0x0100
	cmp Ax, Bx
	jeq testSubR
	inc Dx
	load Ix, [testSubI]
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
	load Ix, [testSubR]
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
	jeq testDec
	inc Dx
	load Ix, [testInc]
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
	load Ix, [testDec]
	jmp error

// Test Logical AND
testStore:
	load Ax, #0x0200
	store [0x9100], Ax
	load Bx, [0x9100]
	cmp Ax, Bx
	jeq testAnd
	inc Dx
	load Ix, [testStore]
	jmp error

testAnd:
	jmp error

clear:
	load Ax, #0
	load Bx, Ax
	load Cx, Bx
	load Dx, Cx
	load SW, Dx
	load Ix, SW
	rsr

error:
	halt
.end
