// ----------------------------------------------
// JMP Tests
// ----------------------------------------------

.extern error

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
	jnb testLoop
	load Ix, testJmpBorrow2
	jmp error

// Test a conditional loop
testLoop:
	inc Dx
	load Ax, #0
incLoop:
	inc Ax, #1
	jnc incLoop
	jz testJmpFinish
	load Ix, incLoop
	jmp error

testJmpFinish: