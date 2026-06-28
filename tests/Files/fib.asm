/******
* Fibonacci Sequence
*******/
.code 0x0200
    load Ax, #0
    load Bx, #1
continue:
    inc TD
    load Cx, Ax
    add Cx, Bx
    load Ax, Bx
    load Bx, Cx
    jc finish
    jmp continue
finish:
    load Ax, Bx
    halt
.end