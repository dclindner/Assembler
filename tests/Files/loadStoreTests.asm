// ----------------------------------------------
// Load/Store Tests
// ----------------------------------------------
.extern ram_start, my_string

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
	jeq testByteString
	load Ix, testByteLoad
	jmp error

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
	jeq testByteLoadIndex
	load Ix, testByteString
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
	jeq loadStoreFinish
	load Ix, testByteLoadIndex
	jmp error

error:
    halt

loadStoreFinish:
