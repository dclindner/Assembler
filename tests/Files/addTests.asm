// ----------------------------------------------
// Add Tests
// ----------------------------------------------

.define 	ram_start 	= 0x9200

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
	jeq testAddMD
	load Ix, testAddR
	jmp error

// Test Add Memory Direct Address Mode
testAddMD:
	inc Dx
	load Ax, #0x3000
	load Bx, #0x2000
	load Cx, #0x5000
	store [ram_start], Ax
	add Bx, [ram_start]
	cmp Bx, Cx
	jeq testAddRI
	load Ix, testAddMD
	jmp error

// Test Add Register Indirect Address Mode
testAddRI:
	inc Dx
	load Ax, #0x2000
	load Bx, #0x1000
	load Cx, #0x3000
	store [ram_start], Ax
	load Ax, ram_start
	add Bx, [Ax]
	cmp Bx, Cx
	jeq testAddWithCarry
	load Ix, testAddRI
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
	jeq testAddFinish
	load Ix, testAddWithCarry

error:
    halt

testAddFinish: