// *--------------------------------------------------------*
// * DBASIC - Statement & Command Handlers
// *--------------------------------------------------------*
.extern outChar, outStr, outNL, outSpaces, outSInt, outUInt, getChar
.extern peekTxt, nextTxt, skipSpaces, matchChar, matchKeyword
.extern isAlpha, isDigit, charToUpper, parseDecimalFromPtr, strCopyMax
.extern signedCmp, reportError
.extern evalExpr, evalIntExpr, evalStrExpr, parseVarLetter, getStrVarAddr
.extern findLine, clearProgram, clearVars, allocArray, getArrayAddr
.extern findNextDataLine, advanceDataCursor, execRunLoop, execLineAtTxtPtr
.extern kwLET, kwPRINT, kwQMARK, kwINPUT, kwIF, kwTHEN, kwELSE
.extern kwGOTO, kwGOSUB, kwRETURN, kwFOR, kwTO, kwSTEP, kwNEXT
.extern kwDIM, kwREAD, kwDATA, kwRESTORE, kwREM, kwEND, kwSTOP
.extern kwPOKE, kwLIST, kwRUN, kwNEW, kwCLR, kwCLEAR, kwCLS
.extern clearScreen
.extern msgInputPrompt, msgBreakIn
.include ./definitions.asm

// ---------------------------------------------------------
// skipToEndOfLine - Advance [txtPtr] to terminating NUL
// ---------------------------------------------------------
skipToEndOfLine:
    push Ax
steolLoop:
    jsr peekTxt
    cmp Ax, #0
    jeq steolDone
    jsr nextTxt
    jmp steolLoop
steolDone:
    pop Ax
    rsr

// ---------------------------------------------------------
// skipToColonOrEOL - Skip current statement (respecting quotes)
// ---------------------------------------------------------
skipToColonOrEOL:
    push Ax
stcoeLoop:
    jsr peekTxt
    cmp Ax, #0
    jeq stcoeDone
    cmp Ax, COLON
    jeq stcoeDone
    cmp Ax, DQUOTE
    jeq stcoeQuote
    jsr nextTxt
    jmp stcoeLoop
stcoeQuote:
    jsr nextTxt
stcoeQLoop:
    jsr peekTxt
    cmp Ax, #0
    jeq stcoeDone
    jsr nextTxt
    cmp Ax, DQUOTE
    jne stcoeQLoop
    jmp stcoeLoop
stcoeDone:
    pop Ax
    rsr

// ---------------------------------------------------------
// readLineIntoBuf - Read line into buffer Bx (max Cx chars) with echo/BS
// Does not touch [txtPtr] or inputBuf (safe during RUN!).
// ---------------------------------------------------------
readLineIntoBuf:
    push Ax
    push Cx
    push Ix
    xor Ix, Ix
rlibLoop:
    jsr getChar
    cmp Ax, #0
    jeq rlibLoop

    cmp Ax, CR
    jeq rlibDone
    cmp Ax, LF
    jeq rlibDone
    cmp Ax, CTRL_C
    jeq rlibBreak
    cmp Ax, ESC
    jeq rlibBreak
    cmp Ax, BS
    jeq rlibBS
    cmp Ax, DEL
    jeq rlibBS

    cmp Ax, ASCPRS
    jlt rlibLoop
    cmp Ax, ASCPRE
    jgt rlibLoop

    cmp Ix, Cx
    jge rlibLoop

    storei [Bx + Ix], Al
    inc Ix
    jsr outChar
    jmp rlibLoop

rlibBS:
    cmp Ix, #0
    jeq rlibLoop
    dec Ix
    load Ax, BS
    jsr outChar
    load Ax, SPACE
    jsr outChar
    load Ax, BS
    jsr outChar
    jmp rlibLoop

rlibBreak:
    load Ax, ERR_BREAK
    jsr reportError
rlibDone:
    xor Ax, Ax
    storei [Bx + Ix], Al
    jsr outNL
    pop Ix
    pop Cx
    pop Ax
    rsr

// ---------------------------------------------------------
// execStatement - Dispatch one statement at [txtPtr]
// ---------------------------------------------------------
execStatement::
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq esDone
    cmp Ax, SQUOTE
    jeq stmtREM

    load Ax, kwREM
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtREM

    load Ax, kwPRINT
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtPRINT

    load Ax, kwQMARK
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtPRINT

    load Ax, kwLET
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtLET

    load Ax, kwIF
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtIF

    load Ax, kwELSE
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtELSE

    load Ax, kwGOTO
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtGOTO

    load Ax, kwGOSUB
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtGOSUB

    load Ax, kwRETURN
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtRETURN

    load Ax, kwFOR
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtFOR

    load Ax, kwNEXT
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtNEXT

    load Ax, kwINPUT
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtINPUT

    load Ax, kwDIM
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtDIM

    load Ax, kwREAD
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtREAD

    load Ax, kwDATA
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtDATA

    load Ax, kwRESTORE
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtRESTORE

    load Ax, kwPOKE
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtPOKE

    load Ax, kwEND
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtEND

    load Ax, kwSTOP
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtSTOP

    load Ax, kwLIST
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtLIST

    load Ax, kwRUN
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtRUN

    load Ax, kwNEW
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtNEW

    load Ax, kwCLEAR
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtCLR

    load Ax, kwCLR
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtCLR

    load Ax, kwCLS
    jsr matchKeyword
    cmp Ax, #1
    jeq stmtCLS

    // Default: implicit LET assignment (var = expr)
    jmp stmtLET

esDone:
    rsr

// ---------------------------------------------------------
// REM / ' - Ignore rest of line
// ---------------------------------------------------------
stmtREM:
    jsr skipToEndOfLine
    rsr

// ---------------------------------------------------------
// DATA - Ignored during normal statement execution
// ---------------------------------------------------------
stmtDATA:
    jsr skipToColonOrEOL
    rsr

// ---------------------------------------------------------
// ELSE - Reached after true branch of IF..THEN finished -> skip rest of line
// ---------------------------------------------------------
stmtELSE:
    jsr skipToEndOfLine
    rsr

// ---------------------------------------------------------
// CLS - Clear TTY screen
// ---------------------------------------------------------
stmtCLS:
    jsr clearScreen
    rsr

// ---------------------------------------------------------
// END / STOP
// ---------------------------------------------------------
stmtEND:
    load Ax, #1
    store [endFlag], Ax
    rsr

stmtSTOP:
    load Ax, [runFlag]
    cmp Ax, #0
    jeq sstopSet
    load Ax, msgBreakIn
    jsr outStr
    load Ax, [curLineNum]
    jsr outUInt
    jsr outNL
sstopSet:
    load Ax, #1
    store [endFlag], Ax
    rsr

// ---------------------------------------------------------
// NEW / CLR / CLEAR
// ---------------------------------------------------------
stmtNEW:
    jsr clearProgram
    rsr

stmtCLR:
    jsr clearVars
    rsr

// ---------------------------------------------------------
// LET (and implicit assignment): var = expr | var$ = strExpr | var(i) = expr
// ---------------------------------------------------------
stmtLET:
    jsr parseVarLetter
    cmp Bx, #0
    jeq sletSyntax
    store [tmpA], Ax                 // save var index 0..25

    jsr peekTxt
    cmp Ax, DOLLAR
    jeq sletString
    cmp Ax, LPAREN
    jeq sletArray

    // Scalar integer variable A-Z
    load Ax, EQ_CH
    jsr matchChar
    cmp Ax, #0
    jeq sletSyntax
    load Ax, [tmpA]
    push Ax                         // preserve varIdx across expr eval
    jsr evalIntExpr
    load Cx, Ax                     // value
    pop Ax                          // varIdx
    load Bx, [errCode]
    cmp Bx, #0
    jne sletDone
    load Ix, Ax
    shl Ix, #1
    load Bx, intVars
    storei [Bx + Ix], Cx
    rsr

sletString:
    jsr nextTxt                     // consume '$'
    load Ax, EQ_CH
    jsr matchChar
    cmp Ax, #0
    jeq sletSyntax
    load Ax, [tmpA]
    jsr getStrVarAddr
    load Bx, Ax                     // dest slot in strVarPool
    jsr evalStrExpr
    rsr

sletArray:
    jsr nextTxt                     // consume '('
    load Ax, [tmpA]
    push Ax                         // save varIdx
    jsr evalIntExpr
    push Ax                         // save index
    load Ax, RPAREN
    jsr matchChar
    cmp Ax, #0
    jeq sletArrPopErr
    load Ax, EQ_CH
    jsr matchChar
    cmp Ax, #0
    jeq sletArrPopErr
    jsr evalIntExpr
    load Cx, Ax                     // value
    pop Bx                          // index
    pop Ax                          // varIdx
    push Cx
    load Cx, [errCode]
    cmp Cx, #0
    jne sletArrDonePop
    jsr getArrayAddr
    pop Cx
    cmp Ax, #0
    jeq sletDone
    load Bx, Ax
    store [Bx], Cx
    rsr
sletArrDonePop:
    pop Cx
    rsr
sletArrPopErr:
    pop Ax
    pop Ax
sletSyntax:
    load Ax, ERR_SYNTAX
    jsr reportError
sletDone:
    rsr

// ---------------------------------------------------------
// PRINT / ? - Output expressions separated by ';' or ','
// ---------------------------------------------------------
stmtPRINT:
    xor Cx, Cx                      // Cx = suppress trailing newline flag
sprLoop:
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq sprFinish
    cmp Ax, COLON
    jeq sprFinish

    cmp Ax, SEMI
    jeq sprSemi
    cmp Ax, COMMA
    jeq sprComma

    // Stop before ELSE clause (IF ... THEN PRINT x ELSE ...)
    load Ax, [txtPtr]
    push Ax
    load Ax, kwELSE
    jsr matchKeyword
    cmp Ax, #1
    jeq sprAtElse
    pop Ax
    jmp sprDoItem
sprAtElse:
    pop Ax
    store [txtPtr], Ax
    jmp sprFinish

sprDoItem:
    // Evaluate and print item
    push Cx
    jsr evalExpr
    pop Cx
    load Bx, [errCode]
    cmp Bx, #0
    jne sprDone

    load Bx, [lastExprType]
    cmp Bx, #1
    jeq sprPrintStr
    jsr outSInt
    jmp sprAfterItem
sprPrintStr:
    load Ax, [lastStrPtr]
    jsr outStr
sprAfterItem:
    xor Cx, Cx                      // Item printed -> need NL unless separator follows
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, SEMI
    jeq sprSemi
    cmp Ax, COMMA
    jeq sprComma
    jmp sprFinish

sprSemi:
    jsr nextTxt
    load Cx, #1
    jmp sprLoop

sprComma:
    jsr nextTxt
    // Advance printCol to next multiple of printTabWidth (8)
    load Ax, [printCol]
    and Ax, #0x0007
    load Bx, printTabWidth
    sub Bx, Ax
    load Ax, Bx
    jsr outSpaces
    load Cx, #1
    jmp sprLoop

sprFinish:
    cmp Cx, #0
    jne sprDone
    jsr outNL
sprDone:
    rsr

// ---------------------------------------------------------
// INPUT ["prompt";|,] var [, var...]
// ---------------------------------------------------------
stmtINPUT:
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, DQUOTE
    jeq sinpPrompt
    load Ax, msgInputPrompt
    jsr outStr
    jmp sinpVars

sinpPrompt:
    load Bx, strTempA
    jsr evalStrExpr
    load Ax, [errCode]
    cmp Ax, #0
    jne sinpDone
    load Ax, strTempA
    jsr outStr
    // Optional ';' (prints "? ") or ',' (no "? ")
    load Ax, SEMI
    jsr matchChar
    cmp Ax, #1
    jeq sinpPromptQ
    load Ax, COMMA
    jsr matchChar
    jmp sinpVars
sinpPromptQ:
    load Ax, msgInputPrompt
    jsr outStr

sinpVars:
    // Read input line into strTempC (preserves program line & inputBuf)
    load Bx, strTempC
    load Cx, strMaxLen
    jsr readLineIntoBuf
    load Ax, [errCode]
    cmp Ax, #0
    jne sinpDone

    load Ax, strTempC
    store [tmpG], Ax                // current parse position inside response

sinpVarLoop:
    jsr parseVarLetter
    cmp Bx, #0
    jeq sinpSyntax
    store [tmpA], Ax                 // var index

    jsr peekTxt
    cmp Ax, DOLLAR
    jeq sinpReadStr
    cmp Ax, LPAREN
    jeq sinpReadArr

    // Integer variable
    load Ax, [tmpG]
    jsr parseDecimalFromPtr         // Ax = value, Bx = updated ptr
    store [tmpG], Bx
    load Cx, Ax
    load Ax, [tmpA]
    load Ix, Ax
    shl Ix, #1
    load Bx, intVars
    storei [Bx + Ix], Cx
    jmp sinpNext

sinpReadStr:
    jsr nextTxt                     // consume '$'
    load Ax, [tmpA]
    jsr getStrVarAddr
    load Bx, Ax
    load Ax, [tmpG]
    load Cx, strMaxLen
    jsr strCopyMax
    jmp sinpNext

sinpReadArr:
    jsr nextTxt                     // consume '('
    load Ax, [tmpA]
    push Ax
    jsr evalIntExpr
    push Ax
    load Ax, RPAREN
    jsr matchChar
    cmp Ax, #0
    jeq sinpArrPopErr
    load Ax, [tmpG]
    jsr parseDecimalFromPtr
    store [tmpG], Bx
    load Cx, Ax
    pop Bx                          // index
    pop Ax                          // varIdx
    jsr getArrayAddr
    cmp Ax, #0
    jeq sinpDone
    load Bx, Ax
    store [Bx], Cx

sinpNext:
    // If another var follows after ',', skip optional comma in user input too
    load Ax, COMMA
    jsr matchChar
    cmp Ax, #1
    jne sinpDone
    // Advance [tmpG] past ',' if present in user response
    load Bx, [tmpG]
    xor Ix, Ix
sinpSkipRespComma:
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    cmp Ax, SPACE
    jeq sinpAdvResp
    cmp Ax, COMMA
    jne sinpRespReady
    inc Bx
    jmp sinpRespReady
sinpAdvResp:
    inc Bx
    jmp sinpSkipRespComma
sinpRespReady:
    store [tmpG], Bx
    jmp sinpVarLoop

sinpArrPopErr:
    pop Ax
    pop Ax
sinpSyntax:
    load Ax, ERR_SYNTAX
    jsr reportError
sinpDone:
    rsr

// ---------------------------------------------------------
// jumpToLineNum - Locate line Ax and schedule jump
// Starts execution if called from direct mode (runFlag == 0).
// ---------------------------------------------------------
jumpToLineNum:
    jsr findLine
    cmp Bx, #0
    jeq jtlnUndef
    store [curLineAddr], Ax
    add Ax, #4
    store [txtPtr], Ax
    load Ax, [runFlag]
    cmp Ax, #0
    jeq jtlnStartRun
    load Ax, #1
    store [jumpPending], Ax
    rsr
jtlnStartRun:
    jsr execRunLoop
    rsr
jtlnUndef:
    load Ax, ERR_UNDEFLINE
    jsr reportError
    rsr

// ---------------------------------------------------------
// GOTO expr
// ---------------------------------------------------------
stmtGOTO:
    jsr evalIntExpr
    load Bx, [errCode]
    cmp Bx, #0
    jne sgotoDone
    jsr jumpToLineNum
sgotoDone:
    rsr

// ---------------------------------------------------------
// GOSUB expr
// ---------------------------------------------------------
stmtGOSUB:
    jsr evalIntExpr
    load Bx, [errCode]
    cmp Bx, #0
    jne sgsDone
    load Cx, Ax                     // target lineNum

    // Push return position onto gosubStack
    load Dx, [gosubSP]
    cmp Dx, gosubMax
    jge sgsOverflow
    load Ix, Dx
    shl Ix, #2                      // * 4 bytes per entry
    load Bx, gosubStack
    add Bx, Ix
    load Ax, [curLineAddr]
    store [Bx], Ax
    add Bx, #2
    load Ax, [txtPtr]
    store [Bx], Ax
    inc Dx
    store [gosubSP], Dx

    load Ax, Cx
    jsr jumpToLineNum
    rsr
sgsOverflow:
    load Ax, ERR_STACKOVF
    jsr reportError
sgsDone:
    rsr

// ---------------------------------------------------------
// RETURN
// ---------------------------------------------------------
stmtRETURN:
    load Dx, [gosubSP]
    cmp Dx, #0
    jeq sretUnderflow
    dec Dx
    store [gosubSP], Dx
    load Ix, Dx
    shl Ix, #2
    load Bx, gosubStack
    add Bx, Ix
    load Ax, [Bx]
    store [curLineAddr], Ax
    add Bx, #2
    load Ax, [Bx]
    store [txtPtr], Ax
    load Ax, #1
    store [jumpPending], Ax
    rsr
sretUnderflow:
    load Ax, ERR_RETNOGOSUB
    jsr reportError
    rsr

// ---------------------------------------------------------
// IF expr THEN stmt_or_line [ELSE stmt_or_line]
// ---------------------------------------------------------
stmtIF:
    jsr evalIntExpr
    load Bx, [errCode]
    cmp Bx, #0
    jne sifDone
    store [tmpA], Ax                 // save condition result

    load Ax, kwTHEN
    jsr matchKeyword
    cmp Ax, #0
    jeq sifSyntax

    load Ax, [tmpA]
    cmp Ax, #0
    jeq sifFalse

    // TRUE branch
    jsr skipSpaces
    jsr peekTxt
    jsr isDigit
    cmp Ax, #1
    jeq sifThenLine
    // Execute statement(s) after THEN; execLineAtTxtPtr stops at ELSE or EOL
    jmp execLineAtTxtPtr
sifThenLine:
    jsr evalIntExpr
    jsr jumpToLineNum
    rsr

sifFalse:
    // Scan forward for matching ELSE at same IF nesting depth
    xor Cx, Cx                      // nested IF depth
sifSkipLoop:
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq sifDone                     // No ELSE -> end of line
    cmp Ax, DQUOTE
    jeq sifSkipQuote

    load Ax, kwIF
    jsr matchKeyword
    cmp Ax, #1
    jeq sifNestedIF

    load Ax, kwELSE
    jsr matchKeyword
    cmp Ax, #1
    jeq sifFoundElse

    jsr nextTxt
    jmp sifSkipLoop

sifNestedIF:
    inc Cx
    jmp sifSkipLoop

sifFoundElse:
    cmp Cx, #0
    jeq sifRunElse
    dec Cx
    jmp sifSkipLoop

sifSkipQuote:
    jsr nextTxt
sifQLoop:
    jsr peekTxt
    cmp Ax, #0
    jeq sifDone
    jsr nextTxt
    cmp Ax, DQUOTE
    jne sifQLoop
    jmp sifSkipLoop

sifRunElse:
    jsr skipSpaces
    jsr peekTxt
    jsr isDigit
    cmp Ax, #1
    jeq sifThenLine
    jmp execLineAtTxtPtr            // Execute ELSE statement(s)

sifSyntax:
    load Ax, ERR_SYNTAX
    jsr reportError
sifDone:
    rsr

// ---------------------------------------------------------
// FOR var = start TO limit [STEP step]
// ---------------------------------------------------------
stmtFOR:
    jsr parseVarLetter
    cmp Bx, #0
    jeq sforSyntax
    store [tmpA], Ax                 // varIdx

    load Ax, EQ_CH
    jsr matchChar
    cmp Ax, #0
    jeq sforSyntax

    load Ax, [tmpA]
    push Ax
    jsr evalIntExpr
    store [tmpB], Ax                 // start value

    load Ax, kwTO
    jsr matchKeyword
    cmp Ax, #0
    jeq sforPopSyntax

    jsr evalIntExpr
    store [tmpC], Ax                 // limit value

    load Ax, #1                     // default step = 1
    store [tmpD], Ax
    load Ax, kwSTEP
    jsr matchKeyword
    cmp Ax, #1
    jne sforHaveStep
    jsr evalIntExpr
    store [tmpD], Ax
sforHaveStep:
    pop Ax                          // varIdx
    store [tmpA], Ax
    load Bx, [errCode]
    cmp Bx, #0
    jne sforDone

    // Store initial value into intVars[varIdx]
    load Ix, Ax
    shl Ix, #1
    load Bx, intVars
    load Cx, [tmpB]
    storei [Bx + Ix], Cx

    // Remove any existing active FOR loop for same varIdx
    load Dx, [forSP]
    load Ex, [tmpA]
sforDedup:
    cmp Dx, #0
    jeq sforPush
    load Ix, Dx
    dec Ix
    shl Ix, #4                      // * 16 bytes
    load Bx, forStack
    add Bx, Ix
    load Ax, [Bx]                   // stored varIdx
    cmp Ax, Ex
    jne sforPush
    dec Dx
    jmp sforDedup

sforPush:
    cmp Dx, forMax
    jge sforOverflow
    load Ix, Dx
    shl Ix, #4
    load Bx, forStack
    add Bx, Ix
    load Ax, [tmpA]
    store [Bx], Ax                  // +0: varIdx
    add Bx, #2
    load Ax, [tmpC]
    store [Bx], Ax                  // +2: limit
    add Bx, #2
    load Ax, [tmpD]
    store [Bx], Ax                  // +4: step
    add Bx, #2
    load Ax, [curLineAddr]
    store [Bx], Ax                  // +6: bodyLineAddr
    add Bx, #2
    load Ax, [txtPtr]
    store [Bx], Ax                  // +8: bodyTxtPtr
    inc Dx
    store [forSP], Dx
    rsr

sforPopSyntax:
    pop Ax
sforSyntax:
    load Ax, ERR_SYNTAX
    jsr reportError
    rsr
sforOverflow:
    load Ax, ERR_STACKOVF
    jsr reportError
sforDone:
    rsr

// ---------------------------------------------------------
// NEXT [var]
// ---------------------------------------------------------
stmtNEXT:
    load Dx, [forSP]
    cmp Dx, #0
    jeq snextNoFor

    // Optional variable letter
    jsr parseVarLetter
    cmp Bx, #0
    jeq snextHaveFrame
    load Ex, Ax                     // requested varIdx
snextMatch:
    cmp Dx, #0
    jeq snextNoFor
    load Ix, Dx
    dec Ix
    shl Ix, #4
    load Bx, forStack
    add Bx, Ix
    load Ax, [Bx]                   // frame varIdx
    cmp Ax, Ex
    jeq snextHaveFrame
    dec Dx
    jmp snextMatch

snextHaveFrame:
    store [forSP], Dx
    load Ix, Dx
    dec Ix
    shl Ix, #4
    load Bx, forStack
    add Bx, Ix
    store [tmpE], Bx                 // save entry pointer

    load Ax, [Bx]                   // varIdx
    store [tmpA], Ax
    add Bx, #2
    load Ax, [Bx]                   // limit
    store [tmpC], Ax
    add Bx, #2
    load Ax, [Bx]                   // step
    store [tmpD], Ax

    // intVars[varIdx] += step
    load Ix, [tmpA]
    shl Ix, #1
    load Bx, intVars
    loadi Ax, [Bx + Ix]
    add Ax, [tmpD]
    storei [Bx + Ix], Ax

    // Compare new value (Ax) vs limit (tmpC) according to sign of step
    load Bx, [tmpC]
    jsr signedCmp                   // -1 (lt), 0 (eq), 1 (gt)
    load Cx, [tmpD]
    and Cx, #0x8000
    jnz snextNegStep

    // Positive/zero step: continue if val <= limit (signedCmp <= 0)
    cmp Ax, #1
    jeq snextLoopDone
    jmp snextRepeat

snextNegStep:
    // Negative step: continue if val >= limit (signedCmp >= 0)
    cmp Ax, #0xFFFF
    jeq snextLoopDone

snextRepeat:
    load Bx, [tmpE]
    add Bx, #6
    load Ax, [Bx]
    store [curLineAddr], Ax
    add Bx, #2
    load Ax, [Bx]
    store [txtPtr], Ax
    load Ax, #1
    store [jumpPending], Ax
    rsr

snextLoopDone:
    load Dx, [forSP]
    dec Dx
    store [forSP], Dx
    rsr

snextNoFor:
    load Ax, ERR_NEXTNOFOR
    jsr reportError
    rsr

// ---------------------------------------------------------
// DIM var(maxIdx) [, var(maxIdx)...]
// ---------------------------------------------------------
stmtDIM:
sdimLoop:
    jsr parseVarLetter
    cmp Bx, #0
    jeq sdimSyntax
    push Ax                         // varIdx
    load Ax, LPAREN
    jsr matchChar
    cmp Ax, #0
    jeq sdimPopSyntax
    jsr evalIntExpr
    load Bx, Ax                     // maxIdx
    push Bx
    load Ax, RPAREN
    jsr matchChar
    cmp Ax, #0
    jeq sdimPop2Syntax
    pop Bx
    pop Ax
    jsr allocArray
    cmp Ax, #0
    jeq sdimDone
    load Ax, COMMA
    jsr matchChar
    cmp Ax, #1
    jeq sdimLoop
    rsr
sdimPop2Syntax:
    pop Ax
sdimPopSyntax:
    pop Ax
sdimSyntax:
    load Ax, ERR_SYNTAX
    jsr reportError
sdimDone:
    rsr

// ---------------------------------------------------------
// READ var [, var...]
// ---------------------------------------------------------
stmtREAD:
sreadLoop:
    jsr parseVarLetter
    cmp Bx, #0
    jeq sreadSyntax
    store [tmpA], Ax                 // varIdx
    xor Cx, Cx                      // target type: 0=int, 1=str, 2=arr
    store [tmpF], Cx

    jsr peekTxt
    cmp Ax, DOLLAR
    jeq sreadTypeStr
    cmp Ax, LPAREN
    jeq sreadTypeArr
    jmp sreadFetch

sreadTypeStr:
    jsr nextTxt
    load Cx, #1
    store [tmpF], Cx
    jmp sreadFetch

sreadTypeArr:
    jsr nextTxt
    load Ax, [tmpA]
    push Ax
    jsr evalIntExpr
    push Ax
    load Ax, RPAREN
    jsr matchChar
    cmp Ax, #0
    jeq sreadArrPopErr
    pop Bx
    pop Ax
    jsr getArrayAddr
    cmp Ax, #0
    jeq sreadDone
    store [tmpH], Ax                // target element address
    load Cx, #2
    store [tmpF], Cx

sreadFetch:
    jsr advanceDataCursor
    cmp Ax, #0
    jeq sreadDone

    // Save caller [txtPtr], switch to [dataTxtPtr]
    load Ax, [txtPtr]
    push Ax
    load Ax, [dataTxtPtr]
    store [txtPtr], Ax
    jsr skipSpaces

    load Cx, [tmpF]
    cmp Cx, #1
    jeq sreadValStr

    // Read numeric DATA item (optional unary '-')
    xor Ex, Ex
    load Ax, MINUS
    jsr matchChar
    cmp Ax, #1
    jne sreadChkPlus
    load Ex, #1
    jmp sreadNumDigits
sreadChkPlus:
    load Ax, PLUS
    jsr matchChar
sreadNumDigits:
    load Ax, [txtPtr]
    jsr parseDecimalFromPtr         // Ax = val, Bx = updated ptr, Cx = digitsSeen
    cmp Cx, #0
    jeq sreadDataBad
    store [txtPtr], Bx
    cmp Ex, #0
    jeq sreadStoreNum
    not Ax
    inc Ax
sreadStoreNum:
    load Cx, Ax                     // value
    load Bx, [tmpF]
    cmp Bx, #2
    jeq sreadStoreArr
    load Ix, [tmpA]
    shl Ix, #1
    load Bx, intVars
    storei [Bx + Ix], Cx
    jmp sreadAfterItem
sreadStoreArr:
    load Bx, [tmpH]
    store [Bx], Cx
    jmp sreadAfterItem

sreadValStr:
    load Ax, [tmpA]
    jsr getStrVarAddr
    load Bx, Ax                     // dest slot
    xor Ix, Ix
    jsr peekTxt
    cmp Ax, DQUOTE
    jeq sreadQuotedStr
sreadUnquoted:
    jsr peekTxt
    cmp Ax, #0
    jeq sreadStrEnd
    cmp Ax, COMMA
    jeq sreadStrEnd
    cmp Ax, COLON
    jeq sreadStrEnd
    jsr nextTxt
    cmp Ix, strMaxLen
    jge sreadUnquoted
    storei [Bx + Ix], Al
    inc Ix
    jmp sreadUnquoted
sreadQuotedStr:
    jsr nextTxt                     // consume '"'
sreadQSLoop:
    jsr peekTxt
    cmp Ax, #0
    jeq sreadStrEnd
    cmp Ax, DQUOTE
    jeq sreadQSClose
    jsr nextTxt
    cmp Ix, strMaxLen
    jge sreadQSLoop
    storei [Bx + Ix], Al
    inc Ix
    jmp sreadQSLoop
sreadQSClose:
    jsr nextTxt
sreadStrEnd:
    xor Ax, Ax
    storei [Bx + Ix], Al

sreadAfterItem:
    // Advance past optional ',' in DATA line
    jsr skipSpaces
    load Ax, COMMA
    jsr matchChar
    load Ax, [txtPtr]
    store [dataTxtPtr], Ax
    pop Ax
    store [txtPtr], Ax              // restore caller cursor

    load Ax, COMMA
    jsr matchChar
    cmp Ax, #1
    jeq sreadLoop
    rsr

sreadDataBad:
    pop Ax
    store [txtPtr], Ax
    load Ax, ERR_SYNTAX
    jsr reportError
    rsr
sreadArrPopErr:
    pop Ax
    pop Ax
sreadSyntax:
    load Ax, ERR_SYNTAX
    jsr reportError
sreadDone:
    rsr

// ---------------------------------------------------------
// RESTORE [lineNum]
// ---------------------------------------------------------
stmtRESTORE:
    jsr skipSpaces
    jsr peekTxt
    jsr isDigit
    cmp Ax, #1
    jeq srestLine
    xor Ax, Ax
    store [dataLineAddr], Ax
    store [dataTxtPtr], Ax
    rsr
srestLine:
    jsr evalIntExpr
    jsr findLine
    cmp Bx, #0
    jeq srestUndef
    jsr findNextDataLine
    rsr
srestUndef:
    load Ax, ERR_UNDEFLINE
    jsr reportError
    rsr

// ---------------------------------------------------------
// POKE addr, val
// ---------------------------------------------------------
stmtPOKE:
    jsr evalIntExpr
    push Ax
    load Ax, COMMA
    jsr matchChar
    cmp Ax, #0
    jeq spokePopErr
    jsr evalIntExpr
    load Cx, Ax                     // value
    pop Bx                          // address
    load Ax, [errCode]
    cmp Ax, #0
    jne spokeDone
    xor Ix, Ix
    load Ax, Cx
    storei [Bx + Ix], Al
    rsr
spokePopErr:
    pop Ax
    load Ax, ERR_SYNTAX
    jsr reportError
spokeDone:
    rsr

// ---------------------------------------------------------
// LIST [start[, end]]
// ---------------------------------------------------------
stmtLIST:
    xor Cx, Cx                      // start = 0
    load Dx, #0xFFFF                // end = 65535
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq slistRun
    cmp Ax, COLON
    jeq slistRun
    jsr evalIntExpr
    load Cx, Ax
    load Dx, Ax                     // Single line number: LIST 100
    load Ax, COMMA
    jsr matchChar
    cmp Ax, #0
    jeq slistRun
    jsr evalIntExpr
    load Dx, Ax                     // Range: LIST 10,50
slistRun:
    load Bx, progArea
slistLoop:
    load Ax, [Bx]                   // nextLen
    cmp Ax, #0
    jeq slistDone
    push Ax                         // save nextLen
    push Bx                         // save rec addr
    add Bx, #2
    load Ax, [Bx]                   // lineNum
    cmp Ax, Cx
    jlt slistSkip
    cmp Ax, Dx
    jgt slistSkip
    jsr outUInt
    load Ax, SPACE
    jsr outChar
    pop Bx
    push Bx
    add Bx, #4
    load Ax, Bx
    jsr outStr
    jsr outNL
slistSkip:
    pop Bx
    pop Ax
    add Bx, Ax
    jmp slistLoop
slistDone:
    rsr

// ---------------------------------------------------------
// RUN [lineNum]
// ---------------------------------------------------------
stmtRUN:
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq srunFromStart
    cmp Ax, COLON
    jeq srunFromStart
    jsr evalIntExpr
    load Cx, Ax
    jsr clearVars
    load Ax, Cx
    jsr findLine
    cmp Bx, #0
    jeq srunUndef
    store [curLineAddr], Ax
    jsr execRunLoop
    rsr
srunFromStart:
    jsr clearVars
    load Ax, progArea
    store [curLineAddr], Ax
    jsr execRunLoop
    rsr
srunUndef:
    load Ax, ERR_UNDEFLINE
    jsr reportError
    rsr
