// *--------------------------------------------------------*
// * DBASIC - Runtime, Program Storage, Arrays & DATA Scanner
// *--------------------------------------------------------*
.extern memCopy, memZero, strLen, reportError, pollBreak
.extern skipSpaces, matchChar, matchKeyword, peekTxt, nextTxt
.extern execStatement
.extern kwDATA, kwELSE
.include ./definitions.asm

// ---------------------------------------------------------
// clearProgram - Empty program storage and reset variables
// ---------------------------------------------------------
clearProgram::
    push Ax
    push Bx
    load Bx, progArea
    xor Ax, Ax
    store [Bx], Ax                  // Terminating length = 0
    store [progEnd], Bx
    jsr clearVars
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// clearVars - Zero all scalar vars, strings, arrays, stacks, DATA ptr
// ---------------------------------------------------------
clearVars::
    push Ax
    push Bx
    push Cx

    load Bx, intVars
    load Cx, #52
    jsr memZero

    load Bx, arrayDesc
    load Cx, #104
    jsr memZero

    load Bx, strVarPool
    load Cx, #1664                  // 26 * 64
    jsr memZero

    load Bx, arrayHeap
    store [heapPtr], Bx

    xor Ax, Ax
    store [gosubSP], Ax
    store [forSP], Ax
    store [strEvalSP], Ax
    store [errCode], Ax
    store [endFlag], Ax
    store [jumpPending], Ax
    store [breakFlag], Ax
    store [printCol], Ax
    store [dataLineAddr], Ax
    store [dataTxtPtr], Ax

    pop Cx
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// findLine - Find program line with lineNum == Ax
// Return: Ax = pointer to line record if found (Bx = 1),
//         or insertion point (first line with lineNum > Ax, or progEnd) with Bx = 0.
// ---------------------------------------------------------
findLine::
    push Cx
    push Dx
    push Ix
    load Cx, Ax                     // target line number
    load Dx, progArea
flLoop:
    xor Ix, Ix
    loadi Ax, [Dx + Ix]             // nextLen
    cmp Ax, #0
    jeq flNotFound
    load Ix, #2
    loadi Bx, [Dx + Ix]             // lineNum
    cmp Bx, Cx
    jeq flFound
    cmp Bx, Cx
    jgt flNotFound
    add Dx, Ax
    jmp flLoop
flFound:
    load Ax, Dx
    load Bx, #1
    pop Ix
    pop Dx
    pop Cx
    rsr
flNotFound:
    load Ax, Dx
    xor Bx, Bx
    pop Ix
    pop Dx
    pop Cx
    rsr

// ---------------------------------------------------------
// deleteLine - Delete line with lineNum == Ax if present
// ---------------------------------------------------------
deleteLine::
    push Ax
    push Bx
    push Cx
    push Dx
    push Ix
    jsr findLine
    cmp Bx, #0
    jeq dlDone
    load Bx, Ax                     // dst = record to delete
    xor Ix, Ix
    loadi Dx, [Bx + Ix]             // len of record
    add Ax, Dx                      // src = next record
    load Cx, [progEnd]
    add Cx, #2                      // include terminating 0x0000 word
    sub Cx, Ax                      // bytes to shift down
    jsr memCopy
    load Cx, [progEnd]
    sub Cx, Dx
    store [progEnd], Cx
dlDone:
    pop Ix
    pop Dx
    pop Cx
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// insertLine - Insert/replace line number Ax with text at Bx
// Empty text deletes the line.
// Return: Ax = 1 on success, 0 on OOM
// ---------------------------------------------------------
insertLine::
    push Cx
    push Dx
    push Ex
    push Fx
    push Ix
    load Dx, Ax                     // Dx = lineNum
    load Ex, Bx                     // Ex = text ptr

    // Remove any existing line with same number
    load Ax, Dx
    jsr deleteLine

    // Check if text is empty (delete-only)
    load Ax, Ex
    jsr strLen
    cmp Ax, #0
    jeq ilOk

    // Calculate record size: 4 (header) + len + 1 (NUL), rounded up to even
    add Ax, #5
    load Fx, Ax
    and Fx, #1
    add Ax, Fx
    load Fx, Ax                     // Fx = total record size

    // Check free space: progEnd + 2 + recSize <= progAreaEnd
    load Cx, [progEnd]
    add Cx, Fx
    add Cx, #2
    cmp Cx, progAreaEnd
    jgt ilOOM

    // Find insertion point
    load Ax, Dx
    jsr findLine
    load Cx, Ax                     // Cx = insertAddr

    // Shift tail up by Fx bytes
    push Cx
    load Ax, Cx                     // src = insertAddr
    load Bx, Cx
    add Bx, Fx                      // dst = insertAddr + recSize
    load Cx, [progEnd]
    add Cx, #2                      // include terminating 0x0000
    sub Cx, Ax                      // byte count
    jsr memCopy
    pop Cx

    // Update progEnd
    load Ax, [progEnd]
    add Ax, Fx
    store [progEnd], Ax

    // Write header: [recSize, lineNum]
    xor Ix, Ix
    storei [Cx + Ix], Fx
    load Ix, #2
    storei [Cx + Ix], Dx

    // Copy null-terminated text at Cx + 4
    load Ax, Ex                     // src
    load Bx, Cx
    add Bx, #4                      // dst
    push Fx
    load Fx, Ex
    push Bx
    load Ax, Fx
    jsr strLen
    inc Ax                          // include NUL
    load Cx, Ax
    pop Bx
    load Ax, Ex
    jsr memCopy
    pop Fx

ilOk:
    load Ax, #1
    pop Ix
    pop Fx
    pop Ex
    pop Dx
    pop Cx
    rsr
ilOOM:
    load Ax, ERR_OOM
    jsr reportError
    xor Ax, Ax
    pop Ix
    pop Fx
    pop Ex
    pop Dx
    pop Cx
    rsr

// ---------------------------------------------------------
// allocArray - Allocate 1D array varIdx=Ax, maxIdx=Bx cleanly
// Return: Ax = 1 on success, 0 on error
// ---------------------------------------------------------
allocArray::
    push Cx
    push Dx
    push Ex
    push Ix
    load Ex, Ax                     // Ex = varIdx
    load Dx, Bx                     // Dx = maxIdx
    load Ax, Dx
    and Ax, #0x8000
    jnz aaBad

    load Cx, Dx
    inc Cx
    shl Cx, #1                      // byte size
    load Ax, [heapPtr]
    add Ax, Cx
    jc aaOOM
    cmp Ax, arrayHeapEnd
    jgt aaOOM

    load Bx, [heapPtr]              // basePtr
    store [heapPtr], Ax
    push Bx
    jsr memZero                     // zeros Cx bytes at Bx
    pop Bx

    // Write [basePtr, maxIdx] at arrayDesc + Ex*4
    load Ix, Ex
    shl Ix, #2
    load Ax, arrayDesc
    add Ax, Ix
    store [Ax], Bx                  // basePtr
    add Ax, #2
    store [Ax], Dx                  // maxIdx

    load Ax, #1
    jmp aaExit
aaBad:
    load Ax, ERR_SUBSCRIPT
    jsr reportError
    xor Ax, Ax
    jmp aaExit
aaOOM:
    load Ax, ERR_OOM
    jsr reportError
    xor Ax, Ax
aaExit:
    pop Ix
    pop Ex
    pop Dx
    pop Cx
    rsr

// ---------------------------------------------------------
// getArrayAddr - Return word address of array varIdx=Ax, element Bx
// Auto-dimensions to defaultDim (10) if not yet DIM'd.
// Return: Ax = address (0 on error)
// ---------------------------------------------------------
getArrayAddr::
    push Cx
    push Dx
    push Ex
    push Ix
    load Ex, Ax                     // varIdx
    load Dx, Bx                     // element index

    load Ax, Dx
    and Ax, #0x8000
    jnz gaaSubErr

    load Ix, Ex
    shl Ix, #2
    load Ax, arrayDesc
    add Ax, Ix
    load Cx, [Ax]                   // basePtr
    cmp Cx, #0
    jne gaaHaveDesc

    // Auto-DIM 0..defaultDim
    load Ax, Ex
    load Bx, defaultDim
    jsr allocArray
    cmp Ax, #0
    jeq gaaErr
    load Ix, Ex
    shl Ix, #2
    load Ax, arrayDesc
    add Ax, Ix
    load Cx, [Ax]

gaaHaveDesc:
    add Ax, #2
    load Bx, [Ax]                   // maxIdx
    cmp Dx, Bx
    jgt gaaSubErr

    shl Dx, #1
    add Cx, Dx
    load Ax, Cx
    jmp gaaExit

gaaSubErr:
    load Ax, ERR_SUBSCRIPT
    jsr reportError
gaaErr:
    xor Ax, Ax
gaaExit:
    pop Ix
    pop Ex
    pop Dx
    pop Cx
    rsr

// ---------------------------------------------------------
// findNextDataLine - Starting at line record Ax, locate next DATA statement
// Sets [dataLineAddr] and [dataTxtPtr]. Returns Ax=1 if found, 0 if none.
// ---------------------------------------------------------
findNextDataLine::
    push Bx
    push Cx
    push Dx
    push Ix
    load Dx, Ax
    load Cx, [txtPtr]               // preserve caller txtPtr
fndlLine:
    cmp Dx, #0
    jeq fndlFail
    xor Ix, Ix
    loadi Ax, [Dx + Ix]             // nextLen
    cmp Ax, #0
    jeq fndlFail
    load Bx, Dx
    add Bx, #4
    store [txtPtr], Bx
fndlScan:
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq fndlNextLine
    load Ax, kwDATA
    jsr matchKeyword
    cmp Ax, #1
    jeq fndlFound
    // Advance to next ':' or EOL (skipping quoted strings)
fndlSkipStmt:
    jsr peekTxt
    cmp Ax, #0
    jeq fndlNextLine
    cmp Ax, COLON
    jeq fndlAfterColon
    cmp Ax, DQUOTE
    jeq fndlSkipQuote
    jsr nextTxt
    jmp fndlSkipStmt
fndlSkipQuote:
    jsr nextTxt
fndlQuoteLoop:
    jsr peekTxt
    cmp Ax, #0
    jeq fndlNextLine
    jsr nextTxt
    cmp Ax, DQUOTE
    jne fndlQuoteLoop
    jmp fndlSkipStmt
fndlAfterColon:
    jsr nextTxt
    jmp fndlScan
fndlNextLine:
    xor Ix, Ix
    loadi Ax, [Dx + Ix]
    add Dx, Ax
    jmp fndlLine
fndlFound:
    store [dataLineAddr], Dx
    load Ax, [txtPtr]
    store [dataTxtPtr], Ax
    store [txtPtr], Cx
    load Ax, #1
    pop Ix
    pop Dx
    pop Cx
    pop Bx
    rsr
fndlFail:
    store [txtPtr], Cx
    xor Ax, Ax
    pop Ix
    pop Dx
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// advanceDataCursor - Ensure [dataTxtPtr] points at next DATA item
// Return: Ax = 1 if ready, 0 if out of data (reports error)
// ---------------------------------------------------------
advanceDataCursor::
    push Bx
    push Cx
    load Cx, [txtPtr]
    load Ax, [dataLineAddr]
    cmp Ax, #0
    jne adcCheckCurrent
    // Start from beginning of program
    load Ax, progArea
    jsr findNextDataLine
    cmp Ax, #0
    jeq adcOut
    jmp adcReady
adcCheckCurrent:
    load Ax, [dataTxtPtr]
    store [txtPtr], Ax
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq adcNeedMore
    cmp Ax, COLON
    jeq adcNeedMore
    jmp adcReady
adcNeedMore:
    // Continue searching after current DATA statement
    load Bx, [dataLineAddr]
    load Ax, [txtPtr]
    cmp Ax, #0
    jeq adcNextLine
    jsr peekTxt
    cmp Ax, COLON
    jne adcNextLine
    jsr nextTxt
    // Scan rest of same line for another DATA
adcScanSame:
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq adcNextLine
    load Ax, kwDATA
    jsr matchKeyword
    cmp Ax, #1
    jeq adcFoundSame
adcSkipRest:
    jsr peekTxt
    cmp Ax, #0
    jeq adcNextLine
    cmp Ax, COLON
    jeq adcAfterCol
    jsr nextTxt
    jmp adcSkipRest
adcAfterCol:
    jsr nextTxt
    jmp adcScanSame
adcFoundSame:
    load Ax, [txtPtr]
    store [dataTxtPtr], Ax
    jmp adcReady
adcNextLine:
    load Bx, [dataLineAddr]
    load Ax, [Bx]
    add Bx, Ax
    load Ax, Bx
    jsr findNextDataLine
    cmp Ax, #0
    jeq adcOut
adcReady:
    store [txtPtr], Cx
    load Ax, #1
    pop Cx
    pop Bx
    rsr
adcOut:
    store [txtPtr], Cx
    load Ax, ERR_OUTOFDATA
    jsr reportError
    xor Ax, Ax
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// execLineAtTxtPtr - Execute colon-separated statements at [txtPtr]
// Stops at NUL, endFlag, errCode, or jumpPending.
// ---------------------------------------------------------
execLineAtTxtPtr::
elLoop:
    load Ax, [endFlag]
    cmp Ax, #0
    jne elDone
    load Ax, [errCode]
    cmp Ax, #0
    jne elDone
    load Ax, [jumpPending]
    cmp Ax, #0
    jne elDone

    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq elDone
    cmp Ax, COLON
    jeq elSkipColon

    jsr execStatement

    load Ax, [endFlag]
    cmp Ax, #0
    jne elDone
    load Ax, [errCode]
    cmp Ax, #0
    jne elDone
    load Ax, [jumpPending]
    cmp Ax, #0
    jne elDone

    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq elDone
    cmp Ax, COLON
    jeq elSkipColon
    load Ax, kwELSE
    jsr matchKeyword
    cmp Ax, #1
    jeq elSkipRest                  // True branch finished -> skip ELSE clause
    load Ax, ERR_SYNTAX
    jsr reportError
    jmp elDone
elSkipRest:
    jsr peekTxt
    cmp Ax, #0
    jeq elDone
    jsr nextTxt
    jmp elSkipRest
elSkipColon:
    jsr nextTxt
    jmp elLoop
elDone:
    rsr

// ---------------------------------------------------------
// execRunLoop - Execute program starting at [curLineAddr]
// ---------------------------------------------------------
execRunLoop::
    load Ax, #1
    store [runFlag], Ax
    xor Ax, Ax
    store [endFlag], Ax
    store [errCode], Ax
    store [jumpPending], Ax
    store [breakFlag], Ax

erlLine:
    // Check Ctrl-C / ESC break
    jsr pollBreak
    cmp Ax, #1
    jeq erlBreak

    load Bx, [curLineAddr]
    load Ax, [Bx]                   // nextLen
    cmp Ax, #0
    jeq erlStop                     // End of program

    add Bx, #2
    load Ax, [Bx]                   // lineNum
    store [curLineNum], Ax
    load Bx, [curLineAddr]
    add Bx, #4
    store [txtPtr], Bx

erlExec:
    jsr execLineAtTxtPtr

    load Ax, [errCode]
    cmp Ax, #0
    jne erlStop
    load Ax, [endFlag]
    cmp Ax, #0
    jne erlStop

    load Ax, [jumpPending]
    cmp Ax, #1
    jeq erlHandleJump

    // Advance to next sequential program line
    load Bx, [curLineAddr]
    load Ax, [Bx]
    add Bx, Ax
    store [curLineAddr], Bx
    jmp erlLine

erlHandleJump:
    xor Ax, Ax
    store [jumpPending], Ax
    // Re-check break on loops
    jsr pollBreak
    cmp Ax, #1
    jeq erlBreak
    load Bx, [curLineAddr]
    load Ax, [Bx]
    cmp Ax, #0
    jeq erlStop
    add Bx, #2
    load Ax, [Bx]
    store [curLineNum], Ax
    jmp erlExec

erlBreak:
    load Ax, ERR_BREAK
    jsr reportError
erlStop:
    xor Ax, Ax
    store [runFlag], Ax
    store [curLineNum], Ax
    rsr
