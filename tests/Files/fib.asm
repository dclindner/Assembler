/******
*    Fibonacci Sequence
*/
.code 0x0200
    load Ax, #0
    load Bx, #1
continue_fib:
    inc SW
    load Cx, Ax
    add Cx, Bx
    load Ax, Bx
    load Bx, Cx
    jc finish_fib
    jmp continue_fib
finish_fib:
    load Ax, Bx
    halt

