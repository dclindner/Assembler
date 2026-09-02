.import                             // Handle these definitions as imported externals.

// VARIABLES / DEFINITIONS
//
// Keyboard Buffer - Circular Input Buffer
//
// .define     array_3 = (ram_start + ASCPRS)
.define		kbdBuffer	= 0x8000	// 32 Byte Buffer
.define		kbdWrIndex	= 0x8100	// Buffer Write Index
.define		kbdRdIndex	= 0x8102	// Buffer Read Index
.define		kbdCount    = 0x8104	// Number of items in buffer
.define		kbdBuffSize = 0x0020	// Buffer Size in bytes
.define		kbdBuffMask	= 0x001F	// Mask to handle allocation
//
// Command Buffer - Linear Buffer
//
.define     comBuff     = 0x8120    // Command Buffer
.define     comCount    = 0x8106    // Count of characters in Command buffer
.define     comBuffSize = 0x0080    // Command Buffer Size
.define     lastMemAddr = 0x8108    // For Mem Display: Starting address for page
//
// ASCII Character Definitions
//
.define     BS          = 0x08      // Backspace
.define     LF          = 0x0A      // Advance Line
.define     FF          = 0x0C      // Form Feed / Clear Screen
.define     CR          = 0x0D      // Advance Line
.define     ESC         = 0x1B      // Escape
.define     DOT         = 0x2E      // Period
.define     COLON       = 0x3A      // Colon
.define     DEL         = 0x7F      // Delete
.define     ASCPRS      = 0x20      // ASCII Printable Range - Start
.define     ASCPRE      = 0x7F      // ASCII Printable Range - End

// I/O Address Locations
.define     rdkbd		= 0x7000
.define		rdkbdst		= 0x7001
.define		GIEBitClear	= 0xFFFE
.define		GIEBitSet	= 0x0001

// Variable Address Definitions - Define Word values
// Considered Global
.define		stack		= 0x9100
.define 	ram_start 	= 0x9200
.define     array_buffer = (ram_start + ASCPRE)
.define     array_2 = (4+5**2)
.define		irq0		= 0xFFF0