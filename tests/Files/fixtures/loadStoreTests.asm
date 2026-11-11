// ----------------------------------------------
// Load/Store Tests
// ----------------------------------------------
.extern error, ram_start, my_string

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
	jeq testStoreByteIndex
	load Ix, testStoreIndex2
	jmp error

// Test Store Index Addressing
testStoreByteIndex:
	inc Dx
	xor Ax, Ax
	store [ram_start], Ax
	load Ax, #0x2211
	load Bx, ram_start
	load Ix, #0
	storei [Bx + Ix] , Al
	load Cx, [0x9200]
	cmp Cx, #0x0011
	jeq testStoreByteIndex2
	load Ix, testStoreByteIndex
	jmp error

testStoreByteIndex2:
	inc Dx
	load Ax, #0x3344
	load Bx, ram_start
	inc Ix
	storei [Bx + Ix], Ah
	xor Bx, Bx
	load Bl, [0x9201]
	cmp Bx, #0x0033
	jeq testByteRegister
	load Ix, testStoreByteIndex2
	jmp error

// Test Byte Load Instructions
testByteRegister:
	inc Dx
	load Ax, #0x7337
	load Bh, Ah
	load Bl, Al
	cmp Bx, Ax
	jeq testByteRegister2
	load Ix, testByteRegister
	jmp error

// Test Byte Load Instructions
testByteRegister2:
	inc Dx
	load Ax, #0x7337
	load Bh, Al
	load Bl, Ah
	load Ax, #0x3773
	cmp Bx, Ax
	jeq testByteRegister3
	load Ix, testByteRegister2
	jmp error

// Test Byte Load Instructions
testByteRegister3:
	inc Dx
	load Ax, #0x0037
	load Bh, Al
	load Bl, Ah
	load Ax, #0x3700
	cmp Bx, Ax
	jeq testByteLoad
	load Ix, testByteRegister3
	jmp error

testByteLoad:
	inc Dx
	load Al, #0x3e
	load Ah, #0x7f
	load Cx, #0x7f3e
	cmp Ax, Cx
	jeq testByteString
	load Ix, testByteLoad
	jmp error

testByteString:
	inc Dx
	load Bx, #0x0048
	load Cx, my_string
	load Ax, #0
	load Al, [Cx]
	cmp Ax, Bx
	load Bx, #0x6500
	inc Cx
	load Ax, #0
	load Ah, [Cx]
	cmp Ax, Bx
	jeq testByteString21
	load Ix, testByteString
	jmp error

testByteString21:
	inc Dx
	load Cx, my_string
	load Ex, ram_start
	xor Ax, Ax
	xor Bx, Bx
	load Al, [Cx]
	store [Ex], Al
	load Bl, [Ex]
	cmp Ax, Bx
	jeq testByteString22
	load Ix, testByteString21
	jmp error
testByteString22:
	inc Cx
	inc Ex
	xor Ax, Ax
	xor Bx, Bx
	load Al, [Cx]
	store [Ex], Al
	load Bl, [Ex]
	cmp Ax, Bx
	jeq testByteLoadIndex
	load Ix, testByteString22
	jmp error

testByteLoadIndex:
	inc Dx
	load Ex, #0x2211
	store [ram_start], Ex
	load Bx, ram_start
	load Ix, #0
	loadi Ah, [Bx + Ix]
	inc Ix
	loadi Al, [Bx + Ix]
	load Ex, #0x1122
	cmp Ax, Ex
	jeq loadStoreFinish
	load Ix, testByteLoadIndex
	jmp error

loadStoreFinish:
