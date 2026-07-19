.import                             // Handle these definitions as imported externals.

// Variables
.define		kbdBuffer	= 0x8000	// 256 Byte Buffer
.define		kbdWrIndex	= 0x8100	// Buffer Write Index
.define		kbdRdIndex	= 0x8102	// Buffer Read Index
.define		bufferSize	= 0x0100	// Buffer Size in bytes
.define		bufferMask	= 0x00FF	// Mask to handle allocation
.define		bufferCount = 0x8104	// Number of items in buffer

.define     LF          = 10        // Advance Line
.define     CR          = 13        // Advance Line
.define     BS          = 8         // Backspace

// I/O Address Locations
.define     rdkbd		= 0x7000
.define		rdkbdst		= 0x7001
.define		GIEBitMask	= 0xFFFE

// Variable Address Definitions - Define Word values
// Considered Global
.define		stack		= 0x9100
.define 	ram_start 	= 0x9200
.define		irq0		= 0xFFF0