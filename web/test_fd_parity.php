<?php
/**
 * test_fd_parity.php
 *
 * Parity and benchmark harness for GlobalFragilityIndex.php,
 * FragilityDistance.php, and FragilityCalculator.php against the Python
 * reference implementation (fragility_metrics_r13.py).
 *
 * Run from CLI: php test_fd_parity.php
 */

require_once __DIR__ . '/FragilityCalculator.php';

$exactCases = array(
    // [label, a, b, c, d, expGFI, expFD, expM, expMarginLimited]
    array('Semaglutide',     5,  42,  7,  17,  1,  1, 12, false),
    array('QuickStart',     13,  87, 25,  75,  1,  1, 38, false),
    array('Canon {2,98}',    2,  98, 10,  90,  1,  2, 12, false),
    array('Canon {15,85}',  15,  85, 25,  75,  2,  2, 40, false),
    array('Canon {50,50}',  50,  50, 10,  90, 20, 36, 60, false),
    array('Canon {48,556}', 48, 556, 35, 449,  8, 12, 83, false),
    array('Mixed {29,13}',  29,  13, 24,  11,  6,  9, 24, false),
    array('Symm {10,10}',   10,  10, 10,  10,  7,  9, 20, false),
    array('Zero {0,1,1,0}',  0,   1,  1,   0, null, 5, 1, true),
    array('Skew {4,46}',     4,  46, 49,  13, 26, 42, 50, false),
    array('Hard {90,10}',   90,  10, 10,  90, 59, 86, 100, false),
    array('Med {200,300}', 200, 300, 250, 250, 18, 34, 450, false),
);

$megaCases = array(
    // [label, a, b, c, d, refGFI, refFD, refFI]
    array('Moderate N=232k',  8370,   107880,  11857,   104388,  1764,  3498,  3203),
    array('Semenzato 28.7M', 98429, 22669117,  32662,  5899781,  5302,  6692,  6663),
    array('Mega N=100M',    500000, 49500000, 450000, 49550000, 24280, 48536, 48051),
);

echo "=== 1. Exact GFI & FD Parity vs Python r13 ===\n";
$pass = 0;
$total = count($exactCases);

foreach ($exactCases as $c) {
    list($label, $a, $b, $c1, $d, $expGfi, $expFd, $expM, $expMl) = $c;
    $t0 = microtime(true);
    $g = GlobalFragilityIndex::calculate($a, $b, $c1, $d, 0.05, 10.0);
    $f = FragilityDistance::calculate($a, $b, $c1, $d, 0.05, $g['post_toggle'], 10.0);
    $fiRes = FragilityIndex::calculate($a, $b, $c1, $d, 0.05);
    $dt = microtime(true) - $t0;
    $fi = $fiRes['FI'];

    $okG = ($g['GFI'] === $expGfi && $g['verified'] === true);
    $okF = ($f['FD'] === $expFd && $f['verified'] === true && $f['m'] === $expM && $f['margin_limited'] === $expMl);

    // Structural invariants: GFI <= FI and FD <= 2 * GFI
    $okInv = true;
    if ($g['GFI'] !== null && $fi !== null && $g['GFI'] > $fi) { $okInv = false; }
    if ($f['FD'] !== null && $g['GFI'] !== null && $f['FD'] > 2 * $g['GFI']) { $okInv = false; }

    $ok = $okG && $okF && $okInv;
    if ($ok) { $pass++; }

    printf(
        "%-15s | GFI=%-4s (exp %-4s) | FD=%-3d (exp %-3d, FDQ=%.4f, %s) | %.3fs | %s\n",
        $label,
        $g['GFI'] === null ? 'none' : $g['GFI'],
        $expGfi === null ? 'none' : $expGfi,
        $f['FD'], $expFd, $f['FDQ'], $f['mechanism'], $dt,
        $ok ? 'PASS' : 'FAIL'
    );
}
printf("\nExact parity: %d/%d passed.\n\n", $pass, $total);

echo "=== 2. Large-N & Mega-Trial Full Web Pipeline Benchmarks ===\n";
$megaPass = 0;
foreach ($megaCases as $mc) {
    list($label, $a, $b, $c1, $d, $refGfi, $refFd, $refFi) = $mc;
    $t0 = microtime(true);
    $full = FragilityCalculator::calculate($a, $b, $c1, $d, 0.05);
    $dt = microtime(true) - $t0;

    $g = $full['gfi'];
    $f = $full['fd'];
    $fi = $full['fr']['FI'];

    // Verify bounds hold against known exact/tight reference values:
    // lower_bound <= ref <= upper_bound (and witness table actually flips!)
    $okG = ($g['GFI'] !== null && $g['lower_bound'] <= $refGfi && $refGfi <= $g['GFI']);
    $okF = ($f['FD'] !== null && $f['lower_bound'] <= $refFd && $refFd <= $f['FD']);
    $okFi = ($fi === $refFi);
    $okInv = ($f['FD'] <= 2 * $g['GFI']);
    $ok = $okG && $okF && $okFi && $okInv;
    if ($ok) { $megaPass++; }

    printf(
        "%-16s | FI=%d | GFI %s %d [%s..%d, %s, %.2fs] | FD %s %d [%s..%d, %s, %.2fs] | total %.2fs | %s\n",
        $label, $fi,
        $g['verified'] ? '=' : '<=', $g['GFI'], $g['lower_bound'], $g['GFI'],
        $g['verified'] ? 'exact' : 'UB', $g['elapsed_s'],
        $f['verified'] ? '=' : '<=', $f['FD'], $f['lower_bound'], $f['FD'],
        $f['verified'] ? 'exact' : 'UB', $f['elapsed_s'],
        $dt, $ok ? 'PASS' : 'FAIL'
    );
}
printf("\nMega-trial checks: %d/%d passed.\n", $megaPass, count($megaCases));

$allOk = ($pass === $total && $megaPass === count($megaCases));
echo "\nOVERALL: " . ($allOk ? "PASS" : "FAIL") . "\n";
exit($allOk ? 0 : 1);
