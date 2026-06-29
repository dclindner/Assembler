// ----------------------------------------------
// Sub Tests
// ----------------------------------------------

.define 	ram_start 	= 0x9200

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
	jeq testSubRI
	load Ix, testSubR
	jmp error

// Test Subtraction Register Indirect Address Mode
testSubRI:
	inc Dx
	load Ax, #0x2000
	load Bx, #0x8000
	load Cx, #0x6000
	store [ram_start], Ax
	load Ax, ram_start
	sub Bx, [Ax]
	cmp Bx, Cx
	jeq testSubMD
	load Ix, testSubRI
	jmp error

// Test Subtraction Memory Direct Address Mode
testSubMD:
	inc Dx
	load Ax, #0x1000
	load Bx, #0x8000
	load Cx, #0x7000
	store [ram_start], Ax
	sub Bx, [ram_start]
	cmp Bx, Cx
	jeq testSbb
	load Ix, testSubMD
	jmp error

// Test Sub with Carry (SBB)
testSbb:
	inc Dx
	stc
	load Ax, #0x0226
	load Bx, #0x0125
	sbb Ax, #0x0100
	cmp Ax, Bx
	jeq subTestsFinish
	load Ix, testSbb

error:
    halt

subTestsFinish: