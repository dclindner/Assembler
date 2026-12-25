<?php

declare(strict_types=1);

use Tests\Helpers\CpuEmulator;

function bootBasicEmulator(): CpuEmulator
{
    $emu = new CpuEmulator(kbdCountAddress: 0x82A4);
    $emu->loadBinaryFile(base_path('tests/Files/asm/Basic/basic_main_16.bin'));
    $bootOutput = $emu->boot();

    expect($bootOutput)->toBe("[CLS]DBASIC v1.0 (16-bit)\nOK\n> ");

    return $emu;
}

test('evaluates arithmetic, precedence, signed math, hex literals, and built-ins', function (): void {
    $emu = bootBasicEmulator();

    expect($emu->sendLine('PRINT 2 + 3 * 4'))->toContain("\n14\n> ")
        ->and($emu->sendLine('PRINT (2 + 3) * 4, -5 + 2, 17 MOD 5'))->toContain("\n20      -3      2\n> ")
        ->and($emu->sendLine('PRINT ABS(-42); " "; SGN(-9); " "; SGN(0); " "; SGN(7)'))->toContain("\n42 -1 0 1\n> ")
        ->and($emu->sendLine('PRINT &H10 + &H0F'))->toContain("\n31\n> ")
        ->and($emu->sendLine('PRINT (-6) * 7; " "; (-20) / 3; " "; 20 / (-3)'))->toContain("\n-42 -6 -6\n> ")
        ->and($emu->sendLine('POKE &H82F0, 77: PRINT PEEK(&H82F0); " "; INT(-9); " "; RND(10)'))->toContain("\n77 -9 3\n> ");
});

test('supports string variables, concatenation, slicing, and conversions', function (): void {
    $emu = bootBasicEmulator();

    expect($emu->sendLine('A$ = "HELLO": B$ = "WORLD": PRINT A$ + " " + B$'))->toContain("\nHELLO WORLD\n> ")
        ->and($emu->sendLine('PRINT LEFT$(A$, 2); " "; RIGHT$(B$, 3); " "; MID$(B$, 2, 3); " "; LEN(A$); " "; ASC("A"); " "; CHR$(66)'))
        ->toContain("\nHE RLD ORL 5 65 B\n> ")
        ->and($emu->sendLine('PRINT STR$(-123) + "!" ; " " ; VAL("-456") + 6'))->toContain("\n-123! -450\n> ");
});

test('evaluates IF/THEN/ELSE with logical, signed, and string comparisons', function (): void {
    $emu = bootBasicEmulator();

    expect($emu->sendLine('IF 3 < 5 AND NOT 0 THEN PRINT "YES" ELSE PRINT "NO"'))->toContain("\nYES\n> ")
        ->and($emu->sendLine('IF 3 > 5 THEN PRINT "BAD" ELSE PRINT "ELSE-OK"'))->toContain("\nELSE-OK\n> ")
        ->and($emu->sendLine('IF -10 < 5 THEN PRINT "SIGNED-OK" ELSE PRINT "SIGNED-FAIL"'))->toContain("\nSIGNED-OK\n> ")
        ->and($emu->sendLine('IF "ABC" < "ABD" THEN PRINT "STR-LT" ELSE PRINT "FAIL"'))->toContain("\nSTR-LT\n> ")
        ->and($emu->sendLine('IF "ABC" = "XYZ" THEN PRINT "FAIL" ELSE PRINT "STR-ELSE"'))->toContain("\nSTR-ELSE\n> ");
});

test('stores, lists, edits, and runs structured BASIC programs', function (): void {
    $emu = bootBasicEmulator();

    $program = [
        '10 REM TEST PROG',
        '20 S = 0',
        '30 FOR I = 1 TO 10: S = S + I: NEXT I',
        '40 PRINT "SUM="; S',
        '50 FOR I = 5 TO 1 STEP -2: PRINT I; " ";: NEXT I: PRINT',
        '60 DIM A(5): FOR I = 0 TO 5: A(I) = I * I: NEXT I',
        '70 PRINT "SQ="; A(0); ","; A(3); ","; A(5)',
        '80 GOSUB 200: PRINT "G="; G',
        '90 READ X, Y, N$: PRINT X; ","; Y; ","; N$',
        '100 RESTORE: READ Z: PRINT "Z="; Z',
        '105 IF Z = -7 THEN 115',
        '110 PRINT "SHOULD-SKIP"',
        '115 PRINT "GOTO-OK"',
        '120 STOP',
        '200 G = 99: RETURN',
        '210 DATA -7, 42, "DBASIC"',
        '110', // delete line 110
    ];

    foreach ($program as $line) {
        $emu->sendLine($line);
    }

    expect($emu->sendLine('LIST 100,120'))->toBe(
        "LIST 100,120\n"
        ."100 RESTORE: READ Z: PRINT \"Z=\"; Z\n"
        ."105 IF Z = -7 THEN 115\n"
        ."115 PRINT \"GOTO-OK\"\n"
        ."120 STOP\n"
        .'> '
    );

    expect($emu->sendLine('RUN'))->toBe(
        "RUN\n"
        ."SUM=55\n"
        ."5 3 1 \n"
        ."SQ=0,9,25\n"
        ."G=99\n"
        ."-7,42,DBASIC\n"
        ."Z=-7\n"
        ."GOTO-OK\n"
        ."BREAK IN 120\n"
        .'> '
    );

    $emu->sendLine('NEW');
    $emu->sendLine('10 FOR I = 1 TO 3: FOR J = 1 TO 2: PRINT I; J; " ";: NEXT J: NEXT I: PRINT');

    expect($emu->sendLine('RUN'))->toContain("\n11 12 21 22 31 32 \n> ");

    $emu->sendLine('CLR');
    expect($emu->sendLine('PRINT I'))->toContain("\n0\n> ");
});

test('supports interactive INPUT for numeric and string variables', function (): void {
    $emu = bootBasicEmulator();

    $emu->sendLine('10 INPUT "NUM"; A: INPUT "STR"; N$: PRINT A * 2; " "; N$');
    expect($emu->sendLine('RUN'))->toEndWith('NUM? ');
    expect($emu->sendLine('21'))->toEndWith('STR? ');
    expect($emu->sendLine('HELLO'))->toContain("\n42 HELLO\n> ");
});

test('reports standard BASIC runtime and syntax errors', function (): void {
    $emu = bootBasicEmulator();

    expect($emu->sendLine('PRINT 1 / 0'))->toContain("\n?DIV BY ZERO\n> ")
        ->and($emu->sendLine('GOTO 999'))->toContain("\n?UNDEFINED LINE\n> ")
        ->and($emu->sendLine('NEXT X'))->toContain("\n?NEXT WITHOUT FOR\n> ")
        ->and($emu->sendLine('RETURN'))->toContain("\n?RETURN WITHOUT GOSUB\n> ")
        ->and($emu->sendLine('DIM B(3): PRINT B(5)'))->toContain("\n?BAD SUBSCRIPT\n> ")
        ->and($emu->sendLine('READ Q'))->toContain("\n?OUT OF DATA\n> ")
        ->and($emu->sendLine('PRINT 1 + "A"'))->toContain("\n?SYNTAX ERROR\n> ");
});
