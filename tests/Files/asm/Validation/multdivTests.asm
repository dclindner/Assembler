// ----------------------------------------------
// MUL/DIV Tests
// ----------------------------------------------

.extern error

testMulR:
    load Ax, #0x0010
    load Bx, #0x8000
    mul Ax, Bx
    load Cx, #0x08
    cmp TD, Cx
    jeq testMul2
    load Ix, testMulR
    jmp error

testMul2:
    load Cx, #0x00
    cmp Ax, Cx
    jeq testDivR
    load Ix, testMul2
    jmp error

testDivR:
    load Ax, #0x1000
    load Bx, #0x0021
    div Ax, Bx
    load Cx, #124
    cmp Ax, Cx
    jeq testDivR2
    load Ix, testDivR
    jmp error

testDivR2:
    load Cx, #0x04
    cmp TD, Cx
    jeq testMulDivFinish
    load Ix, testDivR2
    jmp error

testMulDivFinish: