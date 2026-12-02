<?php
/**
 * FragilityDistance.php
 * Standalone Fragility Distance (FD) and Fragility Distance Quotient (FDQ)
 * engine for 2x2 contingency tables under the two-sided Fisher's exact test.
 *
 * Canon definition (FRAGILITY_METRICS.md v14.10.0, Part V):
 * - FD = minimum number of single-patient edits (+1 or -1 in any cell, N and
 *   both margins free, all cells >= 0) that reverses the two-sided Fisher's
 *   exact significance classification at alpha.
 * - FDQ = min(1, FD / m), where m = min(a+b, c+d, a+c, b+d) is the smallest
 *   margin of the observed table; flagged margin_limited when FD > m (or m = 0).
 * - Mechanism: 'additions', 'deletions', or 'mixed'.
 * - Structural invariant: FD <= 2 * GFI <= 2 * FI.
 *
 * Powered by MarginBranchAndBound + FisherEngine (mirroring fragility_metrics_r13.py).
 *
 * Citation: Heston, T. F. (2026). From Fragility Index to Fragility Distance
 * in Clinical Trials. Internet Medical Journal, 1, e22072163.
 * https://doi.org/10.5281/zenodo.22072163
 *
 * License: Creative Commons Attribution 4.0 International (CC BY 4.0)
 */

require_once __DIR__ . '/FisherEngine.php';
require_once __DIR__ . '/MarginBranchAndBound.php';

class FragilityDistance {

    /** Default significance threshold. */
    const ALPHA = 0.05;

    /** Default wall-clock certification budget in seconds for web requests. */
    const MAX_SECONDS = 3.5;

    /**
     * Calculate FD and FDQ for a 2x2 table.
     *
     * @param int        $a          Arm A events
     * @param int        $b          Arm A non-events
     * @param int        $c          Arm B events
     * @param int        $d          Arm B non-events
     * @param float      $alpha      Significance threshold (default 0.05)
     * @param array|null $gfiWitness Optional known GFI witness [a,b,c,d] to seed FD <= 2*GFI
     * @param float|null $timeLimit  Wall-clock certification budget in seconds (null = unlimited)
     * @return array
     */
    public static function calculate($a, $b, $c, $d, $alpha = self::ALPHA, $gfiWitness = null, $timeLimit = self::MAX_SECONDS) {
        if ($a < 0 || $b < 0 || $c < 0 || $d < 0) {
            throw new InvalidArgumentException("All cells must be non-negative integers");
        }

        $a = (int)$a; $b = (int)$b; $c = (int)$c; $d = (int)$d;
        $N0 = $a + $b + $c + $d;
        $m = min($a + $b, $c + $d, $a + $c, $b + $d);

        if ($N0 === 0) {
            return self::nullResult(null, null, $m, 'Empty table.');
        }

        $extra = null;
        if (is_array($gfiWitness)) {
            if (isset($gfiWitness['a'], $gfiWitness['b'], $gfiWitness['c'], $gfiWitness['d'])) {
                $extra = array((int)$gfiWitness['a'], (int)$gfiWitness['b'], (int)$gfiWitness['c'], (int)$gfiWitness['d']);
            } elseif (isset($gfiWitness[0], $gfiWitness[1], $gfiWitness[2], $gfiWitness[3])) {
                $extra = array((int)$gfiWitness[0], (int)$gfiWitness[1], (int)$gfiWitness[2], (int)$gfiWitness[3]);
            }
        }

        $res = MarginBranchAndBound::solve($a, $b, $c, $d, 'fd', $alpha, $timeLimit, 'all', $extra);
        $baselineP = $res['base_p'];
        $baseSig = $res['base_sig'];

        if ($res['table'] === null) {
            return self::nullResult($baselineP, $baseSig, $m,
                'FD not computed: no flipping table found within the web time budget.');
        }

        $wt = $res['table'];
        $fd = (int)$res['dist'];
        $vp = FisherEngine::fisherP($wt[0], $wt[1], $wt[2], $wt[3]);
        $l1 = abs($wt[0] - $a) + abs($wt[1] - $b) + abs($wt[2] - $c) + abs($wt[3] - $d);
        if ((($vp < $alpha) === $baseSig) || $l1 !== $fd || ($wt[0] + $wt[1] + $wt[2] + $wt[3]) <= 0) {
            return self::nullResult($baselineP, $baseSig, $m,
                'FD not computed: witness table failed independent Fisher verification.');
        }

        $adds = max(0, $wt[0] - $a) + max(0, $wt[1] - $b) + max(0, $wt[2] - $c) + max(0, $wt[3] - $d);
        $dels = max(0, $a - $wt[0]) + max(0, $b - $wt[1]) + max(0, $c - $wt[2]) + max(0, $d - $wt[3]);
        if ($adds > 0 && $dels > 0) {
            $mechanism = 'mixed';
        } elseif ($adds > 0) {
            $mechanism = 'additions';
        } elseif ($dels > 0) {
            $mechanism = 'deletions';
        } else {
            $mechanism = 'none';
        }

        $finalN = $wt[0] + $wt[1] + $wt[2] + $wt[3];
        $fdq = ($m > 0) ? min(1.0, $fd / $m) : 1.0;
        $marginLimited = ($m === 0) || ($fd > $m);
        $cert = (bool)$res['certified'];
        $lb = (int)$res['lower_bound'];

        return array(
            'FD'              => $fd,
            'FDQ'             => $fdq,
            'm'               => $m,
            'margin_limited'  => $marginLimited,
            'mechanism'       => $mechanism,
            'original_N'      => $N0,
            'final_N'         => $finalN,
            'net_N_change'    => $finalN - $N0,
            'verified'        => $cert,
            'method'          => $cert ? 'branch_and_bound_exact' : 'branch_and_bound_upper_bound',
            'test_used'       => 'fisher_exact',
            'baseline_p'      => $baselineP,
            'baseline_significant' => $baseSig,
            'final_p'         => $vp,
            'witness_table'   => array('a' => $wt[0], 'b' => $wt[1], 'c' => $wt[2], 'd' => $wt[3]),
            'lower_bound'     => $lb,
            'upper_bound'     => $fd,
            'candidates_evaluated' => $res['leaves'],
            'nodes_visited'   => $res['nodes'],
            'boxes_pruned'    => $res['pruned'],
            'elapsed_s'       => $res['elapsed_s'],
            'note'            => $cert
                ? sprintf(
                    "FD = %d (certified exact, two-sided Fisher's exact, %.3fs; %s leaves, %s boxes pruned).",
                    $fd, $res['elapsed_s'], number_format($res['leaves']), number_format($res['pruned'])
                )
                : sprintf(
                    "FD <= %d (approximate Fisher-verified upper bound; proven bracket: %s <= FD <= %s).",
                    $fd, number_format($lb), number_format($fd)
                ),
        );
    }

    private static function nullResult($baselineP, $baseSig, $m, $note) {
        return array(
            'FD'             => null,
            'FDQ'            => null,
            'm'              => $m,
            'margin_limited' => false,
            'mechanism'      => null,
            'original_N'     => null,
            'final_N'        => null,
            'net_N_change'   => null,
            'verified'       => false,
            'method'         => 'skipped',
            'test_used'      => 'fisher_exact',
            'baseline_p'     => $baselineP,
            'baseline_significant' => $baseSig,
            'final_p'        => null,
            'witness_table'  => array('a' => null, 'b' => null, 'c' => null, 'd' => null),
            'lower_bound'    => null,
            'upper_bound'    => null,
            'candidates_evaluated' => 0,
            'elapsed_s'      => 0.0,
            'note'           => $note,
        );
    }
}
