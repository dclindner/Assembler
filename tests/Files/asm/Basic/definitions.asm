// *--------------------------------------------------------*
// * DBASIC - Definitions & Memory Map
// * Target: Custom 16-bit CPU (28KB ROM, 4KB MMIO, 32KB RAM)
// *--------------------------------------------------------*
.import

// ---------------------------------------------------------
// Hardware I/O & Interrupt Control
// ---------------------------------------------------------
.define rdkbd           = 0x7000    // Keyboard data register (read)
.define rdkbdst         = 0x7001    // Keyboard status register (bit 0 = ready)
.define wrtty           = 0x7002    // TTY output register (write)
.define irq0            = 0xFFF0    // IRQ0 vector address
.define GIEBitClear     = 0xFFFE    // Mask to clear Global Interrupt Enable
.define GIEBitSet       = 0x0001    // Mask to set Global Interrupt Enable

// ---------------------------------------------------------
// ASCII Constants
// ---------------------------------------------------------
.define CTRL_C          = 0x03      // Break key
.define BS              = 0x08      // Backspace
.define TAB             = 0x09      // Horizontal tab
.define LF              = 0x0A      // Line feed
.define FF              = 0x0C      // Form feed (clear TTY)
.define CR              = 0x0D      // Carriage return
.define ESC             = 0x1B      // Escape / Break key
.define SPACE           = 0x20      // Space
.define DQUOTE          = 0x22      // Double quote '"'
.define HASH            = 0x23      // '#'
.define DOLLAR          = 0x24      // '$'
.define AMP             = 0x26      // '&'
.define SQUOTE          = 0x27      // Single quote '''
.define LPAREN          = 0x28      // '('
.define RPAREN          = 0x29      // ')'
.define STAR            = 0x2A      // '*'
.define PLUS            = 0x2B      // '+'
.define COMMA           = 0x2C      // ','
.define MINUS           = 0x2D      // '-'
.define SLASH           = 0x2F      // '/'
.define CH_0            = 0x30      // '0'
.define CH_9            = 0x39      // '9'
.define COLON           = 0x3A      // ':'
.define SEMI            = 0x3B      // ';'
.define LT_CH           = 0x3C      // '<'
.define EQ_CH           = 0x3D      // '='
.define GT_CH           = 0x3E      // '>'
.define QMARK           = 0x3F      // '?'
.define CH_A            = 0x41      // 'A'
.define CH_F            = 0x46      // 'F'
.define CH_H            = 0x48      // 'H'
.define CH_Z            = 0x5A      // 'Z'
.define CH_a            = 0x61      // 'a'
.define CH_z            = 0x7A      // 'z'
.define DEL             = 0x7F      // Delete
.define ASCPRS          = 0x20      // First printable ASCII char
.define ASCPRE          = 0x7E      // Last printable ASCII char

// ---------------------------------------------------------
// Limits
// ---------------------------------------------------------
.define kbdBuffSize     = 0x0020    // 32 bytes
.define kbdBuffMask     = 0x001F    // Wrap mask
.define inputBufSize    = 0x007E    // Max chars in input line (126 + null)
.define strSlotSize     = 64        // 63 chars + null terminator
.define strMaxLen       = 63        // Max string length
.define strStackMax     = 8         // Max nested string eval frames
.define tokenBufSize    = 62        // Max token length
.define gosubMax        = 16        // Max nested GOSUB depth
.define forMax          = 16        // Max nested FOR depth
.define defaultDim      = 10        // Default max index (0..10)
.define printTabWidth   = 8         // Tab zone width for PRINT comma

// ---------------------------------------------------------
// Error Codes
// ---------------------------------------------------------
.define ERR_NONE        = 0
.define ERR_SYNTAX      = 1
.define ERR_OOM         = 2
.define ERR_UNDEFLINE   = 3
.define ERR_NEXTNOFOR   = 4
.define ERR_RETNOGOSUB  = 5
.define ERR_OUTOFDATA   = 6
.define ERR_DIVZERO     = 7
.define ERR_SUBSCRIPT   = 8
.define ERR_TYPEMIS     = 9
.define ERR_STACKOVF    = 10
.define ERR_BREAK       = 11
.define ERR_BADVALUE    = 12

// ---------------------------------------------------------
// RAM Memory Map (0x8000 - 0xFFFF)
// ---------------------------------------------------------
.define kbdBuffer       = 0x8000    // 0x8000 - 0x801F (32B)
.define inputBuf        = 0x8020    // 0x8020 - 0x809F (128B)
.define tokenBuf        = 0x80A0    // 0x80A0 - 0x80DF (64B)
.define numBuf          = 0x80E0    // 0x80E0 - 0x811F (64B)
.define strTempA        = 0x8120    // 0x8120 - 0x819F (128B)
.define strTempB        = 0x81A0    // 0x81A0 - 0x821F (128B)
.define strTempC        = 0x8220    // 0x8220 - 0x829F (128B)

// Scalar Variables (0x82A0 - 0x83FF, word-aligned)
.define kbdWrIndex      = 0x82A0
.define kbdRdIndex      = 0x82A2
.define kbdCount        = 0x82A4
.define inputLen        = 0x82A6
.define runFlag         = 0x82A8    // 0 = direct REPL, 1 = RUN mode
.define curLineAddr     = 0x82AA    // Pointer to current program line record
.define curLineNum      = 0x82AC    // Current line number (0 in direct mode)
.define txtPtr          = 0x82AE    // Current parser cursor in line text
.define errCode         = 0x82B0    // Current error code (0 = OK)
.define gosubSP         = 0x82B2    // GOSUB stack index (0..gosubMax)
.define forSP           = 0x82B4    // FOR stack index (0..forMax)
.define dataLineAddr    = 0x82B6    // Current line record for READ
.define dataTxtPtr      = 0x82B8    // Cursor inside DATA statement for READ
.define rngSeed         = 0x82BA    // 16-bit PRNG state
.define lastExprType    = 0x82BC    // 0 = integer, 1 = string
.define lastStrPtr      = 0x82BE    // Pointer to last string result
.define jumpPending     = 0x82C0    // 1 = control flow jumped (skip rest of line)
.define endFlag         = 0x82C2    // 1 = END/STOP requested
.define heapPtr         = 0x82C4    // Next free address in arrayHeap
.define progEnd         = 0x82C6    // Pointer to terminating 0x0000 in progArea
.define printCol        = 0x82C8    // Current column for PRINT comma tabs
.define strEvalSP       = 0x82CA    // Nested string frame stack depth (0..8)
.define inIfSkip        = 0x82CC    // Flag used when searching for ELSE
.define breakFlag       = 0x82CE    // Set by CTRL_C / ESC during RUN
.define tmpA            = 0x82D0
.define tmpB            = 0x82D2
.define tmpC            = 0x82D4
.define tmpD            = 0x82D6
.define tmpE            = 0x82D8
.define tmpF            = 0x82DA
.define tmpG            = 0x82DC
.define tmpH            = 0x82DE
.define tmpI            = 0x82E0
.define tmpJ            = 0x82E2

// Tables & Pools
.define intVars         = 0x8400    // 0x8400 - 0x8433 (26 x 2B for A-Z)
.define arrayDesc       = 0x8440    // 0x8440 - 0x84A7 (26 x 4B: [base, maxIdx])
.define gosubStack      = 0x84C0    // 0x84C0 - 0x84FF (16 x 4B: [lineAddr, txtPtr])
.define forStack        = 0x8540    // 0x8540 - 0x863F (16 x 16B: var,lim,step,line,txt)
.define strEvalStack    = 0x8640    // 0x8640 - 0x883F (8 x 64B nested string frames)
.define strVarPool      = 0x8840    // 0x8840 - 0x8EBF (26 x 64B for A$-Z$)
.define arrayHeap       = 0x8EC0    // 0x8EC0 - 0x9BFF (3392B = 1696 words)
.define arrayHeapEnd    = 0x9C00
.define progArea        = 0x9C00    // 0x9C00 - 0xDFFF (17408B program storage)
.define progAreaEnd     = 0xDF00
.define stackTop        = 0xFEE0    // Hardware call stack (grows down)
