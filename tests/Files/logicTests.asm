// ----------------------------------------------
// Arithmetic and Logic Tests
// ----------------------------------------------

// Test CMP Immediate
testCmpI:
	inc Dx
	load Bx, #0x0200
	cmp Bx, #0x0200
	jeq testInc
	load Ix, testCmpI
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
	jz testAnd
	load Ix, testDec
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
	jeq logicTestsFinish
	load Ix, testRor
	jmp error

error:
    halt

logicTestsFinish: