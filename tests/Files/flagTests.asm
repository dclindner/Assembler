// ----------------------------------------------
// Control Flag Tests
// ----------------------------------------------
.extern error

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
	jnc testLoadFlags
	load Ix, testClearCarry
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
	jneg flagTestsFinish
	load Ix, testSetNFlag
	jmp error

flagTestsFinish: