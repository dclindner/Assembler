.origin 0x0000

//
// static data DB, DW
//
.data 0x0100
my-array DW 0x0001, 0x0002, 0x000f
test-data DW 0xfefe, 0x1111

// This is a single-line or an inline comment

/********
 *	This is a multiline comment
 *	Register format, capital <register>x. I.e. Ax - Register A - 16-bit format.
 */

.code 0x0200

.include ./tests/Files/fib.asm

// Code segment
start:  					// This is a label
	load Ax, #0x8000		// Immediate
	load Bx, Ax				// Register to Register
	load Cx, [Ax]			// Indirect Register Addressing
	load Ix, [0x8001]		// Indirect Memory Addressing.
	load Dx, [my-array]		// Indirect Memory Addressing via label
	loadi Bx, [Ax + Ix]		// Indexed Addressing
addIt:
	add Ax, #3
	add Ix, Ax
	jeq addIt
subIt:
	sub Dx, #2
	sub Bx, #0b010
	sub Ix, Bx
	jneg subIt
	dec TD
	store [0x8002], Cx
	load Dx, #0
	load Bx, [test-data]
	jsr printIt
.code 0x0300
	and Ax, Bx
	or Dx, #0x8000
	xor Ax, Dx
	load Cx, #0x9000
	swap Ax, Dx
	not Cx
	rol TD
	ror Ax
	shl TD
	shr Bx
	cmp Cx, Ax
	clc
	stc
loop:
	inc Dx
	jc finish
	jmp loop
	push Ax
	pop Dx
	nop

finish:
	halt

printIt:
	load Bx, #0x4000
	store [0x2000], Bx
	rsr
.end
