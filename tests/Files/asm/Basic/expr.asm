// *--------------------------------------------------------*
// * DBASIC - Expression & String Evaluator
// * Recursive descent with full MS-style precedence:
// *   OR > AND > NOT > (= <> < <= > >=) > (+ -) > (* / MOD) > unary > primary
// *--------------------------------------------------------*
.extern peekTxt, nextTxt, skipSpaces, matchChar, matchKeyword
.extern isAlpha, isDigit, isAlnum, charToUpper
.extern parseDecimal, parseHex, parseDecimalFromPtr, intToStr
.extern strLen, strCopyMax, strAppendMax, strCmp
.extern mul16s, div16s, signedCmp, negAx, reportError
.extern getArrayAddr
.extern kwOR, kwAND, kwNOT, kwMOD
.extern kwABS, kwSGN, kwINT, kwRND, kwPEEK, kwLEN, kwASC, kwVAL
.extern kwCHRS, kwSTRS, kwLEFTS, kwRIGHTS, kwMIDS
.include ./definitions.asm

// ---------------------------------------------------------
// strFramePush - Allocate a 64-byte string eval frame
// Return: Ax = pointer to allocated frame
// ---------------------------------------------------------
strFramePush::
    push Bx
    load Bx, [strEvalSP]
    cmp Bx, strStackMax
    jlt sfpOk
    load Ax, ERR_STACKOVF
    jsr reportError
    load Ax, strTempA
    pop Bx
    rsr
sfpOk:
    load Ax, Bx
    shl Ax, #6                      // * 64
    add Ax, strEvalStack
    inc Bx
    store [strEvalSP], Bx
    pop Bx
    rsr

// ---------------------------------------------------------
// strFramePop - Release top 64-byte string eval frame
// ---------------------------------------------------------
strFramePop::
    push Ax
    load Ax, [strEvalSP]
    cmp Ax, #0
    jeq sfpDone
    dec Ax
    store [strEvalSP], Ax
sfpDone:
    pop Ax
    rsr

// ---------------------------------------------------------
// getStrVarAddr - Given var index Ax (0..25), return pointer
// to its 64-byte fixed slot in strVarPool.
// ---------------------------------------------------------
getStrVarAddr::
    shl Ax, #6                      // * 64
    add Ax, strVarPool
    rsr

// ---------------------------------------------------------
// parseVarLetter - If next non-space char is A-Z, consume & return 0..25
// Does NOT consume trailing '$' or '('. Caller inspects next char.
// Return: Ax = 0..25, Bx = 1 on success (else Bx = 0, cursor untouched)
// ---------------------------------------------------------
parseVarLetter::
    push Cx
    jsr skipSpaces
    load Cx, [txtPtr]
    jsr peekTxt
    jsr charToUpper
    cmp Ax, CH_A
    jlt pvlNo
    cmp Ax, CH_Z
    jgt pvlNo
    sub Ax, CH_A
    push Ax
    jsr nextTxt
    pop Ax
    load Bx, #1
    pop Cx
    rsr
pvlNo:
    store [txtPtr], Cx
    xor Ax, Ax
    xor Bx, Bx
    pop Cx
    rsr

// ---------------------------------------------------------
// expectLParen / expectRParen
// Return: Ax = 1 on success, 0 (and reports syntax error) on failure
// ---------------------------------------------------------
expectLParen:
    load Ax, LPAREN
    jsr matchChar
    cmp Ax, #1
    jeq elpOk
    load Ax, ERR_SYNTAX
    jsr reportError
    xor Ax, Ax
elpOk:
    rsr

expectRParen:
    load Ax, RPAREN
    jsr matchChar
    cmp Ax, #1
    jeq erpOk
    load Ax, ERR_SYNTAX
    jsr reportError
    xor Ax, Ax
erpOk:
    rsr

expectComma:
    load Ax, COMMA
    jsr matchChar
    cmp Ax, #1
    jeq ecOk
    load Ax, ERR_SYNTAX
    jsr reportError
    xor Ax, Ax
ecOk:
    rsr

// ---------------------------------------------------------
// isStrExprStart - Peek (without advancing) if current token starts
// a string expression: '"', A$-Z$, CHR$, STR$, LEFT$, RIGHT$, MID$.
// Return: Ax = 1 if string expression, 0 otherwise.
// ---------------------------------------------------------
isStrExprStart::
    push Bx
    push Cx
    jsr skipSpaces
    load Cx, [txtPtr]

    jsr peekTxt
    cmp Ax, DQUOTE
    jeq isStrYes

    // Check string-returning functions
    load Ax, kwCHRS
    jsr matchKeyword
    cmp Ax, #1
    jeq isStrYesRestore

    load Ax, kwSTRS
    jsr matchKeyword
    cmp Ax, #1
    jeq isStrYesRestore

    load Ax, kwLEFTS
    jsr matchKeyword
    cmp Ax, #1
    jeq isStrYesRestore

    load Ax, kwRIGHTS
    jsr matchKeyword
    cmp Ax, #1
    jeq isStrYesRestore

    load Ax, kwMIDS
    jsr matchKeyword
    cmp Ax, #1
    jeq isStrYesRestore

    // Check single-letter string variable A$-Z$
    jsr peekTxt
    jsr isAlpha
    cmp Ax, #0
    jeq isStrNo
    jsr nextTxt
    jsr peekTxt
    cmp Ax, DOLLAR
    jeq isStrYesRestore
    // Also reject multi-letter identifier followed by $
isStrNo:
    store [txtPtr], Cx
    xor Ax, Ax
    pop Cx
    pop Bx
    rsr
isStrYesRestore:
    store [txtPtr], Cx
isStrYes:
    load Ax, #1
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// evalStrAtom - Evaluate single string atom into buffer Bx (max 63 chars)
// ---------------------------------------------------------
evalStrAtom::
    push Ax
    push Cx
    push Dx
    push Ex
    push Ix
    // Keep dest pointer on hardware stack instead of global tmpD!
    push Bx
    xor Ax, Ax
    xor Ix, Ix
    storei [Bx + Ix], Al            // Default empty string

    jsr skipSpaces
    jsr peekTxt
    cmp Ax, DQUOTE
    jeq esaLiteral

    load Ax, kwCHRS
    jsr matchKeyword
    cmp Ax, #1
    jeq esaChr

    load Ax, kwSTRS
    jsr matchKeyword
    cmp Ax, #1
    jeq esaStr

    load Ax, kwLEFTS
    jsr matchKeyword
    cmp Ax, #1
    jeq esaLeft

    load Ax, kwRIGHTS
    jsr matchKeyword
    cmp Ax, #1
    jeq esaRight

    load Ax, kwMIDS
    jsr matchKeyword
    cmp Ax, #1
    jeq esaMid

    // Must be string variable A$-Z$
    jsr parseVarLetter
    cmp Bx, #0
    jeq esaErr
    load Cx, Ax                     // var index
    jsr peekTxt
    cmp Ax, DOLLAR
    jne esaErr
    jsr nextTxt                     // consume '$'
    load Ax, Cx
    jsr getStrVarAddr               // Ax = src slot
    pop Bx                          // Bx = dest
    load Cx, strMaxLen
    jsr strCopyMax
    jmp esaDone

esaLiteral:
    jsr nextTxt                     // consume opening '"'
    pop Bx                          // Bx = dest
    xor Ix, Ix
esaLitLoop:
    jsr peekTxt
    cmp Ax, #0
    jeq esaLitEnd                   // Allow unclosed quote at EOL
    cmp Ax, DQUOTE
    jeq esaLitClose
    jsr nextTxt
    cmp Ix, strMaxLen
    jge esaLitLoop
    storei [Bx + Ix], Al
    inc Ix
    jmp esaLitLoop
esaLitClose:
    jsr nextTxt                     // consume closing '"'
esaLitEnd:
    xor Ax, Ax
    storei [Bx + Ix], Al
    jmp esaDone

esaChr:
    jsr expectLParen
    cmp Ax, #0
    jeq esaPopErr
    jsr evalIntExpr
    load Cx, Ax                     // char code
    jsr expectRParen
    pop Bx                          // Bx = dest
    xor Ix, Ix
    load Ax, Cx
    and Ax, #0xFF
    storei [Bx + Ix], Al
    inc Ix
    xor Ax, Ax
    storei [Bx + Ix], Al
    jmp esaDone

esaStr:
    jsr expectLParen
    cmp Ax, #0
    jeq esaPopErr
    jsr evalIntExpr
    load Cx, Ax
    jsr expectRParen
    pop Bx
    load Ax, Cx
    jsr intToStr
    jmp esaDone

esaLeft:
    jsr expectLParen
    cmp Ax, #0
    jeq esaPopErr
    jsr strFramePush
    load Bx, Ax
    push Bx                         // save src frame
    jsr evalStrExpr
    jsr expectComma
    cmp Ax, #0
    jeq esaPop2FrameErr
    jsr evalIntExpr
    load Cx, Ax                     // count
    jsr expectRParen
    pop Dx                          // Dx = src frame
    pop Bx                          // Bx = dest
    cmp Cx, #0
    jle esaLeftEmpty
    load Ax, Cx
    and Ax, #0x8000
    jnz esaLeftEmpty
    cmp Cx, strMaxLen
    jle esaLeftCopy
    load Cx, strMaxLen
esaLeftCopy:
    load Ax, Dx
    jsr strCopyMax
    load Ax, Dx
    jsr strFramePop
    jmp esaDone
esaLeftEmpty:
    xor Ax, Ax
    xor Ix, Ix
    storei [Bx + Ix], Al
    jsr strFramePop
    jmp esaDone

esaRight:
    jsr expectLParen
    cmp Ax, #0
    jeq esaPopErr
    jsr strFramePush
    load Bx, Ax
    push Bx                         // save src frame
    jsr evalStrExpr
    jsr expectComma
    cmp Ax, #0
    jeq esaPop2FrameErr
    jsr evalIntExpr
    load Cx, Ax                     // count
    jsr expectRParen
    pop Dx                          // Dx = src frame
    pop Bx                          // Bx = dest
    load Ax, Cx
    and Ax, #0x8000
    jnz esaRightEmpty
    cmp Cx, #0
    jeq esaRightEmpty
    load Ax, Dx
    jsr strLen                      // Ax = len
    cmp Cx, Ax
    jge esaRightAll
    sub Ax, Cx                      // start offset
    add Ax, Dx                      // src + offset
    load Cx, strMaxLen
    jsr strCopyMax
    jsr strFramePop
    jmp esaDone
esaRightAll:
    load Ax, Dx
    load Cx, strMaxLen
    jsr strCopyMax
    jsr strFramePop
    jmp esaDone
esaRightEmpty:
    xor Ax, Ax
    xor Ix, Ix
    storei [Bx + Ix], Al
    jsr strFramePop
    jmp esaDone

esaMid:
    jsr expectLParen
    cmp Ax, #0
    jeq esaPopErr
    jsr strFramePush
    load Bx, Ax
    push Bx                         // save src frame
    jsr evalStrExpr
    jsr expectComma
    cmp Ax, #0
    jeq esaPop2FrameErr
    jsr evalIntExpr
    push Ax                         // save 1-based start
    load Ax, COMMA
    jsr matchChar
    cmp Ax, #1
    jeq esaMidHasLen
    load Cx, strMaxLen              // Default: rest of string
    jmp esaMidAfterLen
esaMidHasLen:
    jsr evalIntExpr
    load Cx, Ax                     // requested len
esaMidAfterLen:
    push Cx                         // save len
    jsr expectRParen
    pop Cx                          // len
    pop Ex                          // 1-based start
    pop Dx                          // src frame
    pop Bx                          // dest
    load Ax, Ex
    and Ax, #0x8000
    jnz esaMidEmpty
    cmp Ex, #0
    jle esaMidEmpty
    load Ax, Cx
    and Ax, #0x8000
    jnz esaMidEmpty
    cmp Cx, #0
    jeq esaMidEmpty
    dec Ex                          // 0-based start
    load Ax, Dx
    jsr strLen                      // Ax = total length
    cmp Ex, Ax
    jge esaMidEmpty
    add Dx, Ex
    cmp Cx, strMaxLen
    jle esaMidCopy
    load Cx, strMaxLen
esaMidCopy:
    load Ax, Dx
    jsr strCopyMax
    jsr strFramePop
    jmp esaDone
esaMidEmpty:
    xor Ax, Ax
    xor Ix, Ix
    storei [Bx + Ix], Al
    jsr strFramePop
    jmp esaDone

esaPop2FrameErr:
    pop Ax
    jsr strFramePop
esaPopErr:
    pop Bx
    jmp esaDone

esaErr:
    pop Bx
    load Ax, ERR_TYPEMIS
    jsr reportError
esaDone:
    pop Ix
    pop Ex
    pop Dx
    pop Cx
    pop Ax
    rsr

// ---------------------------------------------------------
// evalStrExpr - Evaluate string concatenation expr into buffer Bx
// Supports: atom { + atom }
// ---------------------------------------------------------
evalStrExpr::
    push Ax
    push Cx
    push Bx
    jsr evalStrAtom
    pop Bx
eseLoop:
    load Ax, [errCode]
    cmp Ax, #0
    jne eseDone
    load Ax, PLUS
    jsr matchChar
    cmp Ax, #0
    jeq eseDone
    jsr strFramePush
    load Cx, Ax                     // Cx = temp frame for RHS
    push Bx                         // save dest
    push Cx                         // save temp
    load Bx, Cx
    jsr evalStrAtom
    pop Ax                          // src = temp frame
    pop Bx                          // dest
    load Cx, strMaxLen
    jsr strAppendMax
    jsr strFramePop
    jmp eseLoop
eseDone:
    load Ax, #1
    store [lastExprType], Ax
    store [lastStrPtr], Bx
    pop Cx
    pop Ax
    rsr

// ---------------------------------------------------------
// evalExpr - Evaluate either integer or string expression
// Return: Ax = int value (if lastExprType==0) or str ptr (if 1)
// ---------------------------------------------------------
evalExpr::
    jsr skipSpaces
    jsr isStrExprStart
    cmp Ax, #1
    jeq eeStr
    jsr evalIntExpr
    xor Bx, Bx
    store [lastExprType], Bx
    rsr
eeStr:
    load Bx, strTempA
    jsr evalStrExpr
    load Ax, strTempA
    rsr

// ---------------------------------------------------------
// evalIntExpr - Evaluate integer expression (entry at evalOr)
// Return: Ax = signed 16-bit result
// ---------------------------------------------------------
evalIntExpr::
    xor Bx, Bx
    store [lastExprType], Bx
    jsr evalOr
    rsr

// ---------------------------------------------------------
// evalOr := evalAnd { OR evalAnd }
// ---------------------------------------------------------
evalOr:
    jsr evalAnd
eoLoop:
    load Bx, [errCode]
    cmp Bx, #0
    jne eoDone
    push Ax
    load Ax, kwOR
    jsr matchKeyword
    cmp Ax, #0
    jeq eoNo
    jsr evalAnd
    pop Bx
    or Ax, Bx
    jmp eoLoop
eoNo:
    pop Ax
eoDone:
    rsr

// ---------------------------------------------------------
// evalAnd := evalNot { AND evalNot }
// ---------------------------------------------------------
evalAnd:
    jsr evalNot
eaLoop:
    load Bx, [errCode]
    cmp Bx, #0
    jne eaDone
    push Ax
    load Ax, kwAND
    jsr matchKeyword
    cmp Ax, #0
    jeq eaNo
    jsr evalNot
    pop Bx
    and Ax, Bx
    jmp eaLoop
eaNo:
    pop Ax
eaDone:
    rsr

// ---------------------------------------------------------
// evalNot := NOT evalNot | evalRel
// ---------------------------------------------------------
evalNot:
    load Ax, kwNOT
    jsr matchKeyword
    cmp Ax, #1
    jne evalRel
    jsr evalNot
    not Ax
    rsr

// ---------------------------------------------------------
// parseRelOp - Parse relational operator at [txtPtr]
// Return: Ax = bitmask (1 = '<', 2 = '=', 4 = '>'), 0 if none
// ---------------------------------------------------------
parseRelOp:
    push Bx
    push Cx
    jsr skipSpaces
    xor Cx, Cx
    jsr peekTxt
    cmp Ax, LT_CH
    jeq proLT
    cmp Ax, EQ_CH
    jeq proEQ
    cmp Ax, GT_CH
    jeq proGT
    jmp proDone
proLT:
    jsr nextTxt
    load Cx, #1
    jsr peekTxt
    cmp Ax, GT_CH
    jeq proNE
    cmp Ax, EQ_CH
    jeq proLE
    jmp proDone
proNE:
    jsr nextTxt
    load Cx, #5                     // '<' | '>' = <>
    jmp proDone
proLE:
    jsr nextTxt
    load Cx, #3                     // '<' | '=' = <=
    jmp proDone
proEQ:
    jsr nextTxt
    load Cx, #2
    jmp proDone
proGT:
    jsr nextTxt
    load Cx, #4
    jsr peekTxt
    cmp Ax, EQ_CH
    jeq proGE
    jmp proDone
proGE:
    jsr nextTxt
    load Cx, #6                     // '>' | '=' = >=
proDone:
    load Ax, Cx
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// cmpToBool - Given cmp result Ax (-1, 0, 1) and op mask Bx,
// return Ax = 0xFFFF (-1) if matched, else 0.
// ---------------------------------------------------------
cmpToBool:
    load Cx, #0
    cmp Ax, #0xFFFF
    jeq ctbLT
    cmp Ax, #0
    jeq ctbEQ
    load Cx, #4                     // GT
    jmp ctbTest
ctbLT:
    load Cx, #1                     // LT
    jmp ctbTest
ctbEQ:
    load Cx, #2                     // EQ
ctbTest:
    and Cx, Bx
    cmp Cx, #0
    jeq ctbFalse
    load Ax, #0xFFFF
    rsr
ctbFalse:
    xor Ax, Ax
    rsr

// ---------------------------------------------------------
// evalRel := strExpr relOp strExpr | addExpr [ relOp addExpr ]
// ---------------------------------------------------------
evalRel:
    jsr skipSpaces
    jsr isStrExprStart
    cmp Ax, #1
    jeq erStringCmp

    jsr evalAdd
    push Ax                         // save left int
    jsr parseRelOp
    cmp Ax, #0
    jeq erNoOp
    load Bx, Ax                     // save op mask
    push Bx
    jsr evalAdd
    load Cx, Ax                     // right int
    pop Bx                          // op mask
    pop Ax                          // left int
    push Bx
    load Bx, Cx
    jsr signedCmp                   // Ax = -1, 0, 1
    pop Bx
    jsr cmpToBool
    rsr
erNoOp:
    pop Ax
    rsr

erStringCmp:
    jsr strFramePush
    load Bx, Ax
    push Bx                         // save left frame
    jsr evalStrExpr
    jsr parseRelOp
    cmp Ax, #0
    jeq erStrErr
    push Ax                         // save op mask
    jsr strFramePush
    load Bx, Ax
    push Bx                         // save right frame
    jsr evalStrExpr
    pop Bx                          // right frame
    pop Cx                          // op mask
    pop Ax                          // left frame
    push Ax
    push Bx
    push Cx
    jsr strCmp                      // Ax = -1, 0, 1
    pop Bx                          // op mask
    jsr cmpToBool
    pop Cx                          // discard right ptr
    pop Cx                          // discard left ptr
    jsr strFramePop
    jsr strFramePop
    rsr
erStrErr:
    pop Ax
    jsr strFramePop
    load Ax, ERR_TYPEMIS
    jsr reportError
    xor Ax, Ax
    rsr

// ---------------------------------------------------------
// evalAdd := evalTerm { (+ | -) evalTerm }
// ---------------------------------------------------------
evalAdd:
    jsr evalTerm
eaddLoop:
    load Bx, [errCode]
    cmp Bx, #0
    jne eaddDone
    push Ax
    load Ax, PLUS
    jsr matchChar
    cmp Ax, #1
    jeq eaddPlus
    load Ax, MINUS
    jsr matchChar
    cmp Ax, #1
    jeq eaddMinus
    pop Ax
    rsr
eaddPlus:
    jsr evalTerm
    pop Bx
    add Ax, Bx
    jmp eaddLoop
eaddMinus:
    jsr evalTerm
    load Bx, Ax
    pop Ax
    sub Ax, Bx
    jmp eaddLoop
eaddDone:
    rsr

// ---------------------------------------------------------
// evalTerm := evalUnary { (* | / | MOD) evalUnary }
// ---------------------------------------------------------
evalTerm:
    jsr evalUnary
etLoop:
    load Bx, [errCode]
    cmp Bx, #0
    jne etDone
    push Ax
    load Ax, STAR
    jsr matchChar
    cmp Ax, #1
    jeq etMul
    load Ax, SLASH
    jsr matchChar
    cmp Ax, #1
    jeq etDiv
    load Ax, kwMOD
    jsr matchKeyword
    cmp Ax, #1
    jeq etMod
    pop Ax
    rsr
etMul:
    jsr evalUnary
    load Bx, Ax
    pop Ax
    jsr mul16s
    jmp etLoop
etDiv:
    jsr evalUnary
    load Bx, Ax
    pop Ax
    jsr div16s
    jmp etLoop
etMod:
    jsr evalUnary
    load Bx, Ax
    pop Ax
    jsr div16s
    load Ax, TD                     // Remainder in TD
    jmp etLoop
etDone:
    rsr

// ---------------------------------------------------------
// evalUnary := + evalUnary | - evalUnary | evalPrimary
// ---------------------------------------------------------
evalUnary:
    load Ax, PLUS
    jsr matchChar
    cmp Ax, #1
    jeq evalUnary
    load Ax, MINUS
    jsr matchChar
    cmp Ax, #1
    jne evalPrimary
    jsr evalUnary
    jsr negAx
    rsr

// ---------------------------------------------------------
// evalPrimary := number | &Hhex | ( expr ) | func(...) | var | arr(expr)
// ---------------------------------------------------------
evalPrimary:
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, LPAREN
    jeq epParen
    cmp Ax, AMP
    jeq epHex

    jsr isDigit
    cmp Ax, #1
    jeq epNumber

    // Built-in numeric functions
    load Ax, kwABS
    jsr matchKeyword
    cmp Ax, #1
    jeq epABS

    load Ax, kwSGN
    jsr matchKeyword
    cmp Ax, #1
    jeq epSGN

    load Ax, kwINT
    jsr matchKeyword
    cmp Ax, #1
    jeq epINT

    load Ax, kwRND
    jsr matchKeyword
    cmp Ax, #1
    jeq epRND

    load Ax, kwPEEK
    jsr matchKeyword
    cmp Ax, #1
    jeq epPEEK

    load Ax, kwLEN
    jsr matchKeyword
    cmp Ax, #1
    jeq epLEN

    load Ax, kwASC
    jsr matchKeyword
    cmp Ax, #1
    jeq epASC

    load Ax, kwVAL
    jsr matchKeyword
    cmp Ax, #1
    jeq epVAL

    // Variable A-Z or array A(i)
    jsr parseVarLetter
    cmp Bx, #0
    jeq epSyntaxErr
    load Cx, Ax                     // var index 0..25
    jsr peekTxt
    cmp Ax, DOLLAR
    jeq epTypeErr                   // String var in numeric expr
    cmp Ax, LPAREN
    jeq epArray
    // Scalar integer var
    load Ix, Cx
    shl Ix, #1
    load Bx, intVars
    loadi Ax, [Bx + Ix]
    rsr

epArray:
    jsr nextTxt                     // consume '('
    push Cx                         // save array var index
    jsr evalIntExpr
    load Bx, Ax                     // index expression
    push Bx
    jsr expectRParen
    pop Bx                          // index
    pop Ax                          // var index 0..25
    jsr getArrayAddr                // Ax = word address (0 on error)
    cmp Ax, #0
    jeq epZero
    load Bx, Ax
    load Ax, [Bx]
    rsr

epParen:
    jsr nextTxt                     // consume '('
    jsr evalIntExpr
    push Ax
    jsr expectRParen
    pop Ax
    rsr

epNumber:
    jsr parseDecimal
    rsr

epHex:
    jsr nextTxt                     // consume '&'
    jsr peekTxt
    jsr charToUpper
    cmp Ax, CH_H
    jne epSyntaxErr
    jsr nextTxt                     // consume 'H'
    jsr parseHex
    cmp Bx, #0
    jeq epSyntaxErr
    rsr

epABS:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr evalIntExpr
    push Ax
    jsr expectRParen
    pop Ax
    load Bx, Ax
    and Bx, #0x8000
    jz epAbsDone
    jsr negAx
epAbsDone:
    rsr

epSGN:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr evalIntExpr
    push Ax
    jsr expectRParen
    pop Ax
    cmp Ax, #0
    jeq epZero
    load Bx, Ax
    and Bx, #0x8000
    jnz epNegOne
    load Ax, #1
    rsr
epNegOne:
    load Ax, #0xFFFF
    rsr

epINT:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr evalIntExpr
    push Ax
    jsr expectRParen
    pop Ax
    rsr

epRND:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr evalIntExpr
    push Ax
    jsr expectRParen
    // 16-bit xorshift PRNG (guaranteed non-zero period)
    load Ax, [rngSeed]
    cmp Ax, #0
    jne erndStep
    load Ax, #0xACE1
erndStep:
    load Bx, Ax
    shl Bx, #7
    xor Ax, Bx
    load Bx, Ax
    shr Bx, #9
    xor Ax, Bx
    load Bx, Ax
    shl Bx, #8
    xor Ax, Bx
    store [rngSeed], Ax
    and Ax, #0x7FFF                 // Non-negative 0..32767
    pop Bx                          // argument n
    cmp Bx, #0
    jle erndDone
    div Ax, Bx
    load Ax, TD                     // 0..n-1
erndDone:
    rsr

epPEEK:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr evalIntExpr
    push Ax
    jsr expectRParen
    pop Bx
    xor Ix, Ix
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    rsr

epLEN:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr strFramePush
    load Bx, Ax
    push Bx
    jsr evalStrExpr
    jsr expectRParen
    pop Ax
    jsr strLen
    jsr strFramePop
    rsr

epASC:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr strFramePush
    load Bx, Ax
    push Bx
    jsr evalStrExpr
    jsr expectRParen
    pop Bx
    xor Ix, Ix
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    jsr strFramePop
    rsr

epVAL:
    jsr expectLParen
    cmp Ax, #0
    jeq epZero
    jsr strFramePush
    load Bx, Ax
    push Bx
    jsr evalStrExpr
    jsr expectRParen
    pop Ax
    jsr parseDecimalFromPtr
    jsr strFramePop
    rsr

epTypeErr:
    load Ax, ERR_TYPEMIS
    jsr reportError
    xor Ax, Ax
    rsr

epSyntaxErr:
    load Ax, ERR_SYNTAX
    jsr reportError
epZero:
    xor Ax, Ax
    rsr
