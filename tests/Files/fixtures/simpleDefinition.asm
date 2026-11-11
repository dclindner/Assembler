.import                             // Handle these definitions as imported externals.

// VARIABLES / DEFINITIONS
.define		kbdBuffer	= 0x8000	// 32 Byte Buffer
.define		kbdWrIndex	= 0x8100	// Buffer Write Index
.define		kbdRdIndex	= 0x8102	// Buffer Read Index
.define		kbdCount    = 0x8104	// Number of items in buffer
.define		kbdBuffSize = 0x0020	// Buffer Size in bytes
.define		kbdBuffMask	= 0x001F	// Mask to handle allocation