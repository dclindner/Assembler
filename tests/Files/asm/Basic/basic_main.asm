// *--------------------------------------------------------*
// * DBASIC v1.0 - Lightweight 16-bit BASIC Interpreter
// * Target: Custom 16-bit CPU (28KB ROM, 4KB MMIO, 32KB RAM)
// *--------------------------------------------------------*
.extern irq0Service, clearKbdBuffer, clearScreen
.extern outStr, outNL, readLine
.extern skipSpaces, peekTxt, parseDecimal, isDigit
.extern clearProgram, insertLine, execLineAtTxtPtr
.include ./definitions.asm

.origin 0x0000
.rodata auto

// ---------------------------------------------------------
// Reset Vector
// ---------------------------------------------------------
.code 0x0000
    jmp init

// ---------------------------------------------------------
// Hardware & Interpreter Initialization
// ---------------------------------------------------------
.code 0x0020
init:
    load SP, stackTop
    load SBP, stackTop
    load Cx, irq0Service
    store [irq0], Cx
    jsr clearKbdBuffer
    jsr clearRegisters
    jsr clearScreen
    jsr clearProgram
    load Ax, #0xACE1
    store [rngSeed], Ax
    scr #0x0001                     // Enable Global Interrupts (GIE)
    jmp basicStart

clearRegisters:
    xor Ax, Ax
    load Bx, Ax
    load Cx, Bx
    load Dx, Cx
    load Ex, Dx
    load Fx, Ex
    load TD, Fx
    load Ix, TD
    rsr

// ---------------------------------------------------------
// Main REPL Loop
// ---------------------------------------------------------
.code 0x0100
basicStart:
    load Ax, msgBanner
    jsr outStr

replLoop:
    xor Ax, Ax
    store [runFlag], Ax
    store [curLineNum], Ax
    store [errCode], Ax
    store [endFlag], Ax
    store [jumpPending], Ax

    load Ax, msgReady
    jsr outStr
    jsr readLine
    cmp Ax, #0
    jeq replLoop

    // Point parser at inputBuf
    load Ax, inputBuf
    store [txtPtr], Ax
    jsr skipSpaces
    jsr peekTxt
    cmp Ax, #0
    jeq replLoop

    // Leading digit => insert/replace/delete program line
    jsr isDigit
    cmp Ax, #1
    jeq replProgramLine

    // Otherwise execute directly
    jsr execLineAtTxtPtr
    jmp replLoop

replProgramLine:
    jsr parseDecimal                // Ax = lineNum
    load Cx, Ax
    jsr skipSpaces
    load Bx, [txtPtr]               // text after line number
    load Ax, Cx
    jsr insertLine
    jmp replLoop

// ---------------------------------------------------------
// Included Modules
// ---------------------------------------------------------
.include ./io.asm
.include ./strings.asm
.include ./expr.asm
.include ./runtime.asm
.include ./statements.asm

// ---------------------------------------------------------
// Read-Only Data: Banner, Messages & Keyword Table
// ---------------------------------------------------------
.section .rodata
    msgBanner       DS "DBASIC v1.0 (16-bit)", 0x0a, "OK", 0x0a, 0x00
    msgReady        DS "> ", 0x00
    msgInputPrompt  DS "? ", 0x00
    msgErrPrefix    DS "?", 0x00
    msgInLine       DS " IN ", 0x00
    msgBreakIn      DS "BREAK IN ", 0x00

    msgErrSyntax    DS "SYNTAX ERROR", 0x00
    msgErrOOM       DS "OUT OF MEMORY", 0x00
    msgErrUndefLine DS "UNDEFINED LINE", 0x00
    msgErrNextNoFor DS "NEXT WITHOUT FOR", 0x00
    msgErrRetNoGosub DS "RETURN WITHOUT GOSUB", 0x00
    msgErrOutOfData DS "OUT OF DATA", 0x00
    msgErrDivZero   DS "DIV BY ZERO", 0x00
    msgErrSubscript DS "BAD SUBSCRIPT", 0x00
    msgErrTypeMis   DS "TYPE MISMATCH", 0x00
    msgErrStackOvf  DS "STACK OVERFLOW", 0x00
    msgErrBreak     DS "BREAK", 0x00
    msgErrBadValue  DS "ILLEGAL VALUE", 0x00

    // Statements & Commands
    kwLET           DS "LET", 0x00
    kwPRINT         DS "PRINT", 0x00
    kwQMARK         DS "?", 0x00
    kwINPUT         DS "INPUT", 0x00
    kwIF            DS "IF", 0x00
    kwTHEN          DS "THEN", 0x00
    kwELSE          DS "ELSE", 0x00
    kwGOTO          DS "GOTO", 0x00
    kwGOSUB         DS "GOSUB", 0x00
    kwRETURN        DS "RETURN", 0x00
    kwFOR           DS "FOR", 0x00
    kwTO            DS "TO", 0x00
    kwSTEP          DS "STEP", 0x00
    kwNEXT          DS "NEXT", 0x00
    kwDIM           DS "DIM", 0x00
    kwREAD          DS "READ", 0x00
    kwDATA          DS "DATA", 0x00
    kwRESTORE       DS "RESTORE", 0x00
    kwREM           DS "REM", 0x00
    kwEND           DS "END", 0x00
    kwSTOP          DS "STOP", 0x00
    kwPOKE          DS "POKE", 0x00
    kwLIST          DS "LIST", 0x00
    kwRUN           DS "RUN", 0x00
    kwNEW           DS "NEW", 0x00
    kwCLR           DS "CLR", 0x00
    kwCLEAR         DS "CLEAR", 0x00
    kwCLS           DS "CLS", 0x00

    // Operators
    kwOR            DS "OR", 0x00
    kwAND           DS "AND", 0x00
    kwNOT           DS "NOT", 0x00
    kwMOD           DS "MOD", 0x00

    // Built-in Functions
    kwABS           DS "ABS", 0x00
    kwSGN           DS "SGN", 0x00
    kwINT           DS "INT", 0x00
    kwRND           DS "RND", 0x00
    kwPEEK          DS "PEEK", 0x00
    kwLEN           DS "LEN", 0x00
    kwASC           DS "ASC", 0x00
    kwVAL           DS "VAL", 0x00
    kwCHRS          DS "CHR$", 0x00
    kwSTRS          DS "STR$", 0x00
    kwLEFTS         DS "LEFT$", 0x00
    kwRIGHTS        DS "RIGHT$", 0x00
    kwMIDS          DS "MID$", 0x00
.end
