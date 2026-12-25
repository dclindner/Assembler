// *--------------------------------------------------------*
// * DBASIC - I/O Module (IRQ0 Keyboard + TTY Output)
// * Reuses DMON's interrupt-driven circular buffer design.
// *--------------------------------------------------------*
.extern intToStr
.include ./definitions.asm

// ---------------------------------------------------------
// IRQ0 Service Routine - Buffer incoming keyboard character
// ---------------------------------------------------------
irq0Service::
    push Ax
    lcr Ax
    and Ax, GIEBitClear
    scr Ax                          // Disable GIE inside ISR
    push Bx
    push Ix

    load Al, [rdkbdst]
    and Ax, #0x01
    jz irqSkip

    load Bx, [kbdCount]
    cmp Bx, kbdBuffSize
    jeq irqDropChar                 // Drop silently if full

    load Ix, [kbdWrIndex]
    load Bx, kbdBuffer
    load Al, [rdkbd]
    storei [Bx + Ix], Al
    inc Ix
    and Ix, kbdBuffMask
    store [kbdWrIndex], Ix

    load Bx, [kbdCount]
    inc Bx
    store [kbdCount], Bx
    jmp irqSkip

irqDropChar:
    load Al, [rdkbd]                // Drain hardware register

irqSkip:
    pop Ix
    pop Bx
    lcr Ax
    or Ax, GIEBitSet
    scr Ax
    pop Ax
    rti

// ---------------------------------------------------------
// clearKbdBuffer - Reset circular keyboard buffer
// ---------------------------------------------------------
clearKbdBuffer::
    push Ax
    xor Ax, Ax
    store [kbdWrIndex], Ax
    store [kbdRdIndex], Ax
    store [kbdCount], Ax
    store [breakFlag], Ax
    pop Ax
    rsr

// ---------------------------------------------------------
// getChar - Non-blocking read from keyboard buffer
// Return: Ax = character (0 if empty)
// ---------------------------------------------------------
getChar::
    push Bx
    push Cx
    push Ix
    lcr Cx
    and Cx, GIEBitClear
    scr Cx                          // Disable GIE for atomic ring buffer update
    load Bx, [kbdCount]
    cmp Bx, #0
    jeq gcEmpty

    dec Bx
    store [kbdCount], Bx
    load Bx, kbdBuffer
    load Ix, [kbdRdIndex]
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    inc Ix
    and Ix, kbdBuffMask
    store [kbdRdIndex], Ix
    lcr Cx
    or Cx, GIEBitSet
    scr Cx                          // Re-enable GIE
    pop Ix
    pop Cx
    pop Bx
    rsr

gcEmpty:
    lcr Cx
    or Cx, GIEBitSet
    scr Cx                          // Re-enable GIE
    xor Ax, Ax
    pop Ix
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// pollBreak - Check if CTRL_C or ESC is queued
// Return: Ax = 1 if break pressed, 0 otherwise
// ---------------------------------------------------------
pollBreak::
    load Ax, [kbdCount]
    cmp Ax, #0
    jeq pbNo
    jsr getChar
    cmp Ax, CTRL_C
    jeq pbYes
    cmp Ax, ESC
    jeq pbYes
pbNo:
    xor Ax, Ax
    rsr
pbYes:
    load Ax, #1
    store [breakFlag], Ax
    rsr

// ---------------------------------------------------------
// outChar - Write single char in Ax to TTY and update printCol
// ---------------------------------------------------------
outChar::
    push Ax
    push Bx
    and Ax, #0xFF
    store [wrtty], Ax
    cmp Ax, LF
    jeq ocResetCol
    cmp Ax, CR
    jeq ocResetCol
    cmp Ax, FF
    jeq ocResetCol
    cmp Ax, BS
    jeq ocDecCol
    load Bx, [printCol]
    inc Bx
    store [printCol], Bx
    jmp ocDone

ocResetCol:
    xor Bx, Bx
    store [printCol], Bx
    jmp ocDone

ocDecCol:
    load Bx, [printCol]
    cmp Bx, #0
    jeq ocDone
    dec Bx
    store [printCol], Bx

ocDone:
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// outNL - Output LF newline
// ---------------------------------------------------------
outNL::
    push Ax
    load Ax, LF
    jsr outChar
    pop Ax
    rsr

// ---------------------------------------------------------
// outStr - Output null-terminated string at Ax
// ---------------------------------------------------------
outStr::
    push Ax
    push Bx
    push Ix
    load Bx, Ax
    xor Ix, Ix
osLoop:
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    cmp Ax, #0
    jeq osDone
    jsr outChar
    inc Ix
    jmp osLoop
osDone:
    pop Ix
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// outSpaces - Output Ax spaces
// ---------------------------------------------------------
outSpaces::
    push Ax
    push Cx
    load Cx, Ax
ospLoop:
    cmp Cx, #0
    jeq ospDone
    load Ax, SPACE
    jsr outChar
    dec Cx
    jmp ospLoop
ospDone:
    pop Cx
    pop Ax
    rsr

// ---------------------------------------------------------
// outSInt - Output signed 16-bit integer in Ax
// ---------------------------------------------------------
outSInt::
    push Ax
    push Bx
    load Bx, numBuf
    jsr intToStr
    load Ax, numBuf
    jsr outStr
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// outUInt - Output unsigned 16-bit integer in Ax
// ---------------------------------------------------------
outUInt::
    push Ax
    push Bx
    push Cx
    push Dx
    push TD
    load Cx, #10
    xor Dx, Dx
ouDivLoop:
    div Ax, Cx
    push TD
    inc Dx
    cmp Ax, #0
    jne ouDivLoop
ouPopLoop:
    pop Ax
    add Ax, CH_0
    jsr outChar
    dec Dx
    jnz ouPopLoop
    pop TD
    pop Dx
    pop Cx
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// clearScreen - Clear TTY
// ---------------------------------------------------------
clearScreen::
    push Ax
    load Ax, FF
    jsr outChar
    pop Ax
    rsr

// ---------------------------------------------------------
// readLine - Read line into inputBuf with echo and backspace
// Return: Ax = length (0 for empty line)
// ---------------------------------------------------------
readLine::
    push Bx
    push Ix
    xor Ix, Ix
rlLoop:
    jsr getChar
    cmp Ax, #0
    jeq rlLoop

    cmp Ax, CR
    jeq rlFinish
    cmp Ax, LF
    jeq rlFinish
    cmp Ax, BS
    jeq rlBackspace
    cmp Ax, DEL
    jeq rlBackspace

    cmp Ax, ASCPRS
    jlt rlLoop
    cmp Ax, ASCPRE
    jgt rlLoop

    cmp Ix, inputBufSize
    jge rlLoop

    load Bx, inputBuf
    storei [Bx + Ix], Al
    inc Ix
    jsr outChar
    jmp rlLoop

rlBackspace:
    cmp Ix, #0
    jeq rlLoop
    dec Ix
    load Ax, BS
    jsr outChar
    load Ax, SPACE
    jsr outChar
    load Ax, BS
    jsr outChar
    jmp rlLoop

rlFinish:
    load Bx, inputBuf
    xor Ax, Ax
    storei [Bx + Ix], Al            // Null-terminate
    store [inputLen], Ix
    jsr outNL
    load Ax, Ix
    pop Ix
    pop Bx
    rsr
