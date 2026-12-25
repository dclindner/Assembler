// *--------------------------------------------------------*
// * DBASIC - Strings, Parsing & 16-bit Signed Math Utilities
// *--------------------------------------------------------*
.extern outStr, outNL, outUInt
.extern msgErrPrefix, msgInLine
.extern msgErrSyntax, msgErrOOM, msgErrUndefLine, msgErrNextNoFor
.extern msgErrRetNoGosub, msgErrOutOfData, msgErrDivZero, msgErrSubscript
.extern msgErrTypeMis, msgErrStackOvf, msgErrBreak, msgErrBadValue
.include ./definitions.asm

// ---------------------------------------------------------
// charToUpper - Convert ASCII char in Ax to uppercase
// ---------------------------------------------------------
charToUpper::
    cmp Ax, CH_a
    jlt ctuDone
    cmp Ax, CH_z
    jgt ctuDone
    sub Ax, #0x20
ctuDone:
    rsr

// ---------------------------------------------------------
// isAlpha - Return Ax=1 if A-Z/a-z, else 0
// ---------------------------------------------------------
isAlpha::
    jsr charToUpper
    cmp Ax, CH_A
    jlt iaNo
    cmp Ax, CH_Z
    jgt iaNo
    load Ax, #1
    rsr
iaNo:
    xor Ax, Ax
    rsr

// ---------------------------------------------------------
// isDigit - Return Ax=1 if '0'-'9', else 0
// ---------------------------------------------------------
isDigit::
    cmp Ax, CH_0
    jlt idNo
    cmp Ax, CH_9
    jgt idNo
    load Ax, #1
    rsr
idNo:
    xor Ax, Ax
    rsr

// ---------------------------------------------------------
// isAlnum - Return Ax=1 if alpha or digit, else 0
// ---------------------------------------------------------
isAlnum::
    push Bx
    load Bx, Ax
    jsr isAlpha
    cmp Ax, #1
    jeq ialYes
    load Ax, Bx
    jsr isDigit
    pop Bx
    rsr
ialYes:
    load Ax, #1
    pop Bx
    rsr

// ---------------------------------------------------------
// strLen - Return length of null-terminated string at Ax
// ---------------------------------------------------------
strLen::
    push Bx
    push Ix
    load Bx, Ax
    xor Ix, Ix
slLoop:
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    cmp Ax, #0
    jeq slDone
    inc Ix
    jmp slLoop
slDone:
    load Ax, Ix
    pop Ix
    pop Bx
    rsr

// ---------------------------------------------------------
// strCopyMax - Copy string from Ax to Bx, max Cx chars (+ null)
// ---------------------------------------------------------
strCopyMax::
    push Ax
    push Bx
    push Cx
    push Dx
    push Ix
    load Dx, Ax                     // Dx = src
    xor Ix, Ix
scmLoop:
    cmp Ix, Cx
    jeq scmNull
    xor Ax, Ax
    loadi Al, [Dx + Ix]
    storei [Bx + Ix], Al
    cmp Ax, #0
    jeq scmDone
    inc Ix
    jmp scmLoop
scmNull:
    xor Ax, Ax
    storei [Bx + Ix], Al
scmDone:
    pop Ix
    pop Dx
    pop Cx
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// strAppendMax - Append string Ax onto Bx, max total Cx chars
// ---------------------------------------------------------
strAppendMax::
    push Ax
    push Bx
    push Cx
    push Dx
    push Ex
    push Ix
    load Dx, Ax                     // Dx = src
    load Ax, Bx
    jsr strLen
    load Ex, Ax                     // Ex = current dest len
    xor Ix, Ix                      // src index
samLoop:
    cmp Ex, Cx
    jge samNull
    xor Ax, Ax
    loadi Al, [Dx + Ix]
    cmp Ax, #0
    jeq samNull
    push Ix
    load Ix, Ex
    storei [Bx + Ix], Al
    pop Ix
    inc Ex
    inc Ix
    jmp samLoop
samNull:
    load Ix, Ex
    xor Ax, Ax
    storei [Bx + Ix], Al
    pop Ix
    pop Ex
    pop Dx
    pop Cx
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// strCmp - Compare null-terminated strings Ax and Bx
// Return: Ax = -1 (0xFFFF) if Ax<Bx, 0 if equal, 1 if Ax>Bx
// ---------------------------------------------------------
strCmp::
    push Bx
    push Cx
    push Dx
    push Ix
    load Cx, Ax                     // Cx = str1
    load Dx, Bx                     // Dx = str2
    xor Ix, Ix
scmpLoop:
    xor Ax, Ax
    loadi Al, [Cx + Ix]
    xor Bx, Bx
    loadi Bl, [Dx + Ix]
    cmp Ax, Bx
    jlt scmpLT
    cmp Ax, Bx
    jgt scmpGT
    cmp Ax, #0
    jeq scmpEQ
    inc Ix
    jmp scmpLoop
scmpLT:
    load Ax, #0xFFFF
    jmp scmpEnd
scmpGT:
    load Ax, #1
    jmp scmpEnd
scmpEQ:
    xor Ax, Ax
scmpEnd:
    pop Ix
    pop Dx
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// memCopy - Copy Cx bytes from Ax (src) to Bx (dst)
// Handles overlapping forward or backward safely.
// ---------------------------------------------------------
memCopy::
    push Ax
    push Bx
    push Cx
    push Dx
    push Ix
    cmp Cx, #0
    jeq mcDone
    cmp Ax, Bx
    jeq mcDone
    jlt mcBackward                  // src < dst -> copy backward
    load Dx, Ax
    xor Ix, Ix
mcFwd:
    loadi Al, [Dx + Ix]
    storei [Bx + Ix], Al
    inc Ix
    cmp Ix, Cx
    jlt mcFwd
    jmp mcDone
mcBackward:
    load Dx, Ax
    load Ix, Cx
mcBwd:
    dec Ix
    loadi Al, [Dx + Ix]
    storei [Bx + Ix], Al
    cmp Ix, #0
    jne mcBwd
mcDone:
    pop Ix
    pop Dx
    pop Cx
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// memZero - Zero Cx bytes starting at Bx
// ---------------------------------------------------------
memZero::
    push Ax
    push Ix
    xor Ax, Ax
    xor Ix, Ix
mzLoop:
    cmp Ix, Cx
    jge mzDone
    storei [Bx + Ix], Al
    inc Ix
    jmp mzLoop
mzDone:
    pop Ix
    pop Ax
    rsr

// ---------------------------------------------------------
// signedCmp - Compare signed 16-bit Ax vs Bx
// Return: Ax = 0xFFFF (-1) if Ax<Bx, 0 if ==, 1 if Ax>Bx
// ---------------------------------------------------------
signedCmp::
    push Bx
    push Cx
    push Dx
    cmp Ax, Bx
    jeq scEqual
    load Cx, Ax
    and Cx, #0x8000                 // Sign bit of Ax
    load Dx, Bx
    and Dx, #0x8000                 // Sign bit of Bx
    cmp Cx, Dx
    jeq scSameSign
    // Different signs: negative is smaller
    cmp Cx, #0
    jeq scGreater
    jmp scLess
scSameSign:
    // Same sign: unsigned comparison matches signed order
    cmp Ax, Bx
    jlt scLess
scGreater:
    load Ax, #1
    jmp scDone
scLess:
    load Ax, #0xFFFF
    jmp scDone
scEqual:
    xor Ax, Ax
scDone:
    pop Dx
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// negAx - Two's complement negate Ax
// ---------------------------------------------------------
negAx::
    not Ax
    inc Ax
    rsr

// ---------------------------------------------------------
// mul16s - Signed 16-bit Ax * Bx -> Ax
// ---------------------------------------------------------
mul16s::
    push Bx
    push Cx
    push Dx
    push TD
    xor Cx, Cx
    load Dx, Ax
    and Dx, #0x8000
    jz m16ChkB
    jsr negAx
    xor Cx, #1
m16ChkB:
    load Dx, Bx
    and Dx, #0x8000
    jz m16Mul
    push Ax
    load Ax, Bx
    jsr negAx
    load Bx, Ax
    pop Ax
    xor Cx, #1
m16Mul:
    mul Ax, Bx
    cmp Cx, #0
    jeq m16Done
    jsr negAx
m16Done:
    pop TD
    pop Dx
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// div16s - Signed 16-bit Ax / Bx -> Ax (quotient), TD (remainder)
// Reports ERR_DIVZERO if Bx == 0.
// ---------------------------------------------------------
div16s::
    push Bx
    push Cx
    push Dx
    push Ex
    cmp Bx, #0
    jne d16NonZero
    load Ax, ERR_DIVZERO
    jsr reportError
    xor Ax, Ax
    xor TD, TD
    jmp d16Done
d16NonZero:
    xor Cx, Cx                      // Quotient sign
    xor Ex, Ex                      // Dividend sign (for remainder)
    load Dx, Ax
    and Dx, #0x8000
    jz d16ChkB
    jsr negAx
    xor Cx, #1
    load Ex, #1
d16ChkB:
    load Dx, Bx
    and Dx, #0x8000
    jz d16DoDiv
    push Ax
    load Ax, Bx
    jsr negAx
    load Bx, Ax
    pop Ax
    xor Cx, #1
d16DoDiv:
    div Ax, Bx                      // Ax = unsigned quot, TD = unsigned rem
    cmp Cx, #0
    jeq d16FixRem
    jsr negAx
d16FixRem:
    cmp Ex, #0
    jeq d16Done
    push Ax
    load Ax, TD
    jsr negAx
    load TD, Ax
    pop Ax
d16Done:
    pop Ex
    pop Dx
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// peekTxt - Return current char at [txtPtr] in Ax (0 if NUL)
// ---------------------------------------------------------
peekTxt::
    push Bx
    push Ix
    load Bx, [txtPtr]
    xor Ix, Ix
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    pop Ix
    pop Bx
    rsr

// ---------------------------------------------------------
// nextTxt - Return current char at [txtPtr] in Ax and advance
// ---------------------------------------------------------
nextTxt::
    push Bx
    push Ix
    load Bx, [txtPtr]
    xor Ix, Ix
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    cmp Ax, #0
    jeq ntDone
    inc Bx
    store [txtPtr], Bx
ntDone:
    pop Ix
    pop Bx
    rsr

// ---------------------------------------------------------
// skipSpaces - Advance [txtPtr] past SPACE and TAB
// ---------------------------------------------------------
skipSpaces::
    push Ax
ssLoop:
    jsr peekTxt
    cmp Ax, SPACE
    jeq ssAdv
    cmp Ax, TAB
    jeq ssAdv
    pop Ax
    rsr
ssAdv:
    jsr nextTxt
    jmp ssLoop

// ---------------------------------------------------------
// matchChar - If next non-space char equals Ax, consume & return 1
// ---------------------------------------------------------
matchChar::
    push Bx
    load Bx, Ax
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, Bx
    jne mcNo
    jsr nextTxt
    load Ax, #1
    pop Bx
    rsr
mcNo:
    xor Ax, Ax
    pop Bx
    rsr

// ---------------------------------------------------------
// matchKeyword - Case-insensitive keyword match at [txtPtr]
// Param: Ax = pointer to uppercase null-terminated keyword
//        If keyword ends with '$', matches exact '$' too.
//        Otherwise requires next char NOT alphanumeric (word boundary).
// Return: Ax = 1 and [txtPtr] advanced on match, else 0 unchanged.
// ---------------------------------------------------------
matchKeyword::
    push Bx
    push Cx
    push Dx
    push Ex
    push Ix
    jsr skipSpaces
    load Cx, Ax                     // Cx = keyword pointer
    load Dx, [txtPtr]               // Dx = saved cursor
    xor Ix, Ix
mkLoop:
    xor Ax, Ax
    loadi Al, [Cx + Ix]
    cmp Ax, #0
    jeq mkEndOfKw
    load Ex, Ax                     // Ex = keyword char
    push Bx
    push Ix
    load Bx, [txtPtr]
    xor Ix, Ix
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    pop Ix
    pop Bx
    jsr charToUpper
    cmp Ax, Ex
    jne mkFail
    push Bx
    load Bx, [txtPtr]
    inc Bx
    store [txtPtr], Bx
    pop Bx
    inc Ix
    jmp mkLoop

mkEndOfKw:
    // If keyword ended in '$' or '?', no alnum boundary needed
    cmp Ex, DOLLAR
    jeq mkOk
    cmp Ex, QMARK
    jeq mkOk
    // Check next char is NOT alnum or '$'
    jsr peekTxt
    cmp Ax, DOLLAR
    jeq mkFail
    jsr isAlnum
    cmp Ax, #1
    jeq mkFail
mkOk:
    load Ax, #1
    jmp mkDone
mkFail:
    store [txtPtr], Dx              // Restore cursor
    xor Ax, Ax
mkDone:
    pop Ix
    pop Ex
    pop Dx
    pop Cx
    pop Bx
    rsr

// ---------------------------------------------------------
// parseDecimalFromPtr - Parse unsigned/signed decimal integer from [Ax]
// Param: Ax = pointer to string
// Return: Ax = parsed 16-bit value, Bx = updated pointer, Cx = 1 if digits seen
// ---------------------------------------------------------
parseDecimalFromPtr::
    push Dx
    push Ex
    push Ix
    push TD
    load Bx, Ax
    xor Ix, Ix
    // Skip leading spaces
pdfSkip:
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    cmp Ax, SPACE
    jne pdfSign
    inc Bx
    jmp pdfSkip
pdfSign:
    xor Ex, Ex                      // Negative flag
    cmp Ax, MINUS
    jne pdfChkPlus
    load Ex, #1
    inc Bx
    jmp pdfDigits
pdfChkPlus:
    cmp Ax, PLUS
    jne pdfDigits
    inc Bx
pdfDigits:
    xor Dx, Dx                      // Accumulator
    xor Cx, Cx                      // Digit count
pdfLoop:
    xor Ax, Ax
    loadi Al, [Bx + Ix]
    store [tmpI], Ax
    jsr isDigit
    cmp Ax, #0
    jeq pdfEnd
    load Ax, [tmpI]
    sub Ax, CH_0
    push Ax
    load Ax, Dx
    load Dx, #10
    mul Ax, Dx
    load Dx, Ax
    pop Ax
    add Dx, Ax
    inc Bx
    inc Cx
    jmp pdfLoop
pdfEnd:
    load Ax, Dx
    cmp Ex, #0
    jeq pdfDone
    jsr negAx
pdfDone:
    cmp Cx, #0
    jeq pdfNoDig
    load Cx, #1
pdfNoDig:
    pop TD
    pop Ix
    pop Ex
    pop Dx
    rsr

// ---------------------------------------------------------
// parseDecimal - Parse unsigned decimal integer at [txtPtr]
// Return: Ax = value, Bx = 1 if at least one digit parsed
// ---------------------------------------------------------
parseDecimal::
    push Cx
    push Dx
    push TD
    jsr skipSpaces
    xor Dx, Dx
    xor Bx, Bx
pdLoop:
    jsr peekTxt
    load Cx, Ax
    jsr isDigit
    cmp Ax, #0
    jeq pdDone
    load Ax, Cx
    jsr nextTxt
    sub Ax, CH_0
    push Ax
    load Ax, Dx
    push Bx
    load Bx, #10
    mul Ax, Bx
    pop Bx
    load Dx, Ax
    pop Ax
    add Dx, Ax
    load Bx, #1
    jmp pdLoop
pdDone:
    load Ax, Dx
    pop TD
    pop Dx
    pop Cx
    rsr

// ---------------------------------------------------------
// parseHex - Parse hex integer after '&H' at [txtPtr]
// Return: Ax = value, Bx = 1 if at least one hex digit parsed
// ---------------------------------------------------------
parseHex::
    push Cx
    push Dx
    xor Dx, Dx
    xor Bx, Bx
phLoop:
    jsr peekTxt
    jsr charToUpper
    cmp Ax, CH_0
    jlt phDone
    cmp Ax, CH_9
    jle phDec
    cmp Ax, CH_A
    jlt phDone
    cmp Ax, CH_F
    jgt phDone
    sub Ax, #0x37                   // 'A' - 10
    jmp phAccum
phDec:
    sub Ax, CH_0
phAccum:
    load Cx, Ax                     // Save parsed nibble across nextTxt
    jsr nextTxt
    shl Dx, #4
    add Dx, Cx
    load Bx, #1
    jmp phLoop
phDone:
    load Ax, Dx
    pop Dx
    pop Cx
    rsr

// ---------------------------------------------------------
// intToStr - Format signed 16-bit integer Ax into buffer Bx
// ---------------------------------------------------------
intToStr::
    push Ax
    push Bx
    push Cx
    push Dx
    push Ix
    push TD
    xor Ix, Ix
    load Dx, Ax
    and Dx, #0x8000
    jz itsPos
    push Ax
    load Ax, MINUS
    storei [Bx + Ix], Al
    inc Ix
    pop Ax
    jsr negAx
itsPos:
    load Cx, #10
    xor Dx, Dx
itsDiv:
    div Ax, Cx
    push TD
    inc Dx
    cmp Ax, #0
    jne itsDiv
itsEmit:
    pop Ax
    add Ax, CH_0
    storei [Bx + Ix], Al
    inc Ix
    dec Dx
    jnz itsEmit
    xor Ax, Ax
    storei [Bx + Ix], Al
    pop TD
    pop Ix
    pop Dx
    pop Cx
    pop Bx
    pop Ax
    rsr

// ---------------------------------------------------------
// reportError - Print error message for code in Ax and set errCode
// Preserves only first error in a statement.
// ---------------------------------------------------------
reportError::
    push Ax
    push Bx
    load Bx, [errCode]
    cmp Bx, #0
    jne reDone                      // Don't cascade secondary errors
    store [errCode], Ax
    load Bx, Ax
    load Ax, msgErrPrefix
    jsr outStr

    cmp Bx, ERR_SYNTAX
    jeq reSyntax
    cmp Bx, ERR_OOM
    jeq reOOM
    cmp Bx, ERR_UNDEFLINE
    jeq reUndef
    cmp Bx, ERR_NEXTNOFOR
    jeq reNext
    cmp Bx, ERR_RETNOGOSUB
    jeq reRet
    cmp Bx, ERR_OUTOFDATA
    jeq reData
    cmp Bx, ERR_DIVZERO
    jeq reDiv
    cmp Bx, ERR_SUBSCRIPT
    jeq reSub
    cmp Bx, ERR_TYPEMIS
    jeq reType
    cmp Bx, ERR_STACKOVF
    jeq reStack
    cmp Bx, ERR_BREAK
    jeq reBreak
    load Ax, msgErrBadValue
    jmp rePrint
reSyntax:
    load Ax, msgErrSyntax
    jmp rePrint
reOOM:
    load Ax, msgErrOOM
    jmp rePrint
reUndef:
    load Ax, msgErrUndefLine
    jmp rePrint
reNext:
    load Ax, msgErrNextNoFor
    jmp rePrint
reRet:
    load Ax, msgErrRetNoGosub
    jmp rePrint
reData:
    load Ax, msgErrOutOfData
    jmp rePrint
reDiv:
    load Ax, msgErrDivZero
    jmp rePrint
reSub:
    load Ax, msgErrSubscript
    jmp rePrint
reType:
    load Ax, msgErrTypeMis
    jmp rePrint
reStack:
    load Ax, msgErrStackOvf
    jmp rePrint
reBreak:
    load Ax, msgErrBreak
rePrint:
    jsr outStr
    load Ax, [runFlag]
    cmp Ax, #0
    jeq reNewline
    load Ax, msgInLine
    jsr outStr
    load Ax, [curLineNum]
    jsr outUInt
reNewline:
    jsr outNL
    load Ax, #1
    store [endFlag], Ax
reDone:
    pop Bx
    pop Ax
    rsr
