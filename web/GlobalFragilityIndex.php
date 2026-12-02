<?php
/**
 * GlobalFragilityIndex.php
 * Standalone Global Fragility Index (GFI) / Global Fragility Quotient (GFQ)
 * engine for 2x2 contingency tables under the two-sided Fisher's exact test.
 *
 * GFI = minimum number of individuals moved between cells (grand total N held
 * fixed, all cells >= 0) to reverse the two-sided Fisher's exact significance
 * classification at alpha. GFQ = GFI / N.
 *
 * ALGORITHM
 * ---------
 * Powered by MarginBranchAndBound + FisherEngine (mirroring fragility_metrics_r13.py):
 *   1. Fast continuous-relaxation steepest-L1 seed + local discrete Fisher-
 *      verified polish + O(log N) rays -> produces a tight, real, verified
 *      witness table in milliseconds at any sample size N.
 *   2. Exact spatial branch-and-bound (Quadtree) certification over margin
 *      pairs (u, v) using zero-wrapping MVT plane bounds, exact Robbins/KL
 *      bounds, and exact two-sided Berry-Esseen bounds.
 *   3. If exact certification finishes within MAX_SECONDS, returns verified=true
 *      ('branch_and_bound_exact'). If an extreme table exceeds MAX_SECONDS,
 *      immediately returns the tight Fisher-verified upper bound (verified=false,
 *      'branch_and_bound_upper_bound') together with the proven lower-bound
 *      bracket (lower_bound <= GFI <= upper_bound).
 *
 * Citation: Heston, T. F. (2025). Fragility Metrics Toolkit [Software].
 * Zenodo. https://doi.org/10.5281/zenodo.17254763
 *
 * License: Creative Commons Attribution 4.0 International (CC BY 4.0)
 */

require_once __DIR__ . '/FisherEngine.php';
require_once __DIR__ . '/MarginBranchAndBound.php';

class GlobalFragilityIndex {

    /** Default significance threshold. */
    const ALPHA = 0.05;

    /** Default wall-clock certification budget in seconds for web requests. */
    const MAX_SECONDS = 3.5;

    /**
     * Calculate GFI and GFQ for a 2x2 table.
     *
     * @param int        $a         Arm A events
     * @param int        $b         Arm A non-events
     * @param int        $c         Arm B events
     * @param int        $d         Arm B non-events
     * @param float      $alpha     Significance threshold (default 0.05)
     * @param float|null $timeLimit Wall-clock certification budget in seconds (null = unlimited)
     * @return array
     */
    public static function calculate($a, $b, $c, $d, $alpha = self::ALPHA, $timeLimit = self::MAX_SECONDS) {
        if ($a < 0 || $b < 0 || $c < 0 || $d < 0) {
            throw new InvalidArgumentException("All cells must be non-negative integers");
        }

        $a = (int)$a; $b = (int)$b; $c = (int)$c; $d = (int)$d;
        $N = $a + $b + $c + $d;

        if ($N === 0) {
            return self::nullResult(null, null, null, 'Empty table.');
        }

        $res = MarginBranchAndBound::solve($a, $b, $c, $d, 'gfi', $alpha, $timeLimit, 'all', null);
        $baselineP = $res['base_p'];
        $baseSig = $res['base_sig'];

        if ($res['table'] === null) {
            if ($res['certified']) {
                return array(
                    'GFI'        => null,
                    'GFQ'        => null,
                    'verified'   => true,
                    'method'     => 'branch_and_bound_exact',
                    'test_used'  => 'fisher_exact',
                    'baseline_p' => $baselineP,
                    'baseline_significant' => $baseSig,
                    'final_p'    => $baselineP,
                    'post_toggle' => array('a' => null, 'b' => null, 'c' => null, 'd' => null),
                    'candidates_evaluated' => $res['leaves'],
                    'elapsed_s'  => $res['elapsed_s'],
                    'note'       => 'No significance flip exists under any redistribution of the N observations.',
                );
            }
            return self::nullResult('fisher_exact', $baselineP, $baseSig,
                'GFI not computed: no flipping table found within the web time budget.', $res['leaves']);
        }

        $wt = $res['table'];
        $gfi = (int)$res['dist'];
        $vp = FisherEngine::fisherP($wt[0], $wt[1], $wt[2], $wt[3]);
        $dist = intdiv(abs($wt[0] - $a) + abs($wt[1] - $b) + abs($wt[2] - $c) + abs($wt[3] - $d), 2);
        if ((($vp < $alpha) === $baseSig) || $dist !== $gfi || ($wt[0] + $wt[1] + $wt[2] + $wt[3]) !== $N) {
            return self::nullResult('fisher_exact', $baselineP, $baseSig,
                'GFI not computed: witness table failed independent Fisher verification.', $res['leaves']);
        }

        $cert = (bool)$res['certified'];
        $lb = (int)$res['lower_bound'];
        $out = array(
            'GFI'        => $gfi,
            'GFQ'        => $gfi / $N,
            'verified'   => $cert,
            'method'     => $cert ? 'branch_and_bound_exact' : 'branch_and_bound_upper_bound',
            'test_used'  => 'fisher_exact',
            'baseline_p' => $baselineP,
            'baseline_significant' => $baseSig,
            'final_p'    => $vp,
            'post_toggle' => array('a' => $wt[0], 'b' => $wt[1], 'c' => $wt[2], 'd' => $wt[3]),
            'candidates_evaluated' => $res['leaves'],
            'nodes_visited' => $res['nodes'],
            'boxes_pruned'  => $res['pruned'],
            'elapsed_s'  => $res['elapsed_s'],
            'lower_bound' => $lb,
            'upper_bound' => $gfi,
        );
        $out['note'] = $cert
            ? sprintf(
                "GFI = %d (certified exact, two-sided Fisher's exact, %.3fs; %s leaves, %s boxes pruned).",
                $gfi, $res['elapsed_s'], number_format($res['leaves']), number_format($res['pruned'])
            )
            : sprintf(
                "GFI <= %d (approximate Fisher-verified upper bound; proven bracket: %s <= GFI <= %s).",
                $gfi, number_format($lb), number_format($gfi)
            );
        return $out;
    }

    // ---- Public delegates to FisherEngine (backward compatibility) ----

    public static function fisherPLargeN($a, $b, $c, $d) {
        return FisherEngine::fisherP((int)$a, (int)$b, (int)$c, (int)$d);
    }

    public static function fisherPMargins($x, $R, $C, $N) {
        return FisherEngine::fisherPMargins((int)$x, (int)$R, (int)$C, (int)$N);
    }

    public static function acceptsMargins($x, $R, $C, $N, $alpha = self::ALPHA) {
        return FisherEngine::acceptsMargins((int)$x, (int)$R, (int)$C, (int)$N, $alpha);
    }

    private static function nullResult($testUsed, $baselineP, $baseSig, $note, $evaluated = 0) {
        return array(
            'GFI'        => null,
            'GFQ'        => null,
            'verified'   => false,
            'method'     => 'skipped',
            'test_used'  => $testUsed,
            'baseline_p' => $baselineP,
            'baseline_significant' => $baseSig,
            'final_p'    => null,
            'post_toggle' => array('a' => null, 'b' => null, 'c' => null, 'd' => null),
            'candidates_evaluated' => $evaluated,
            'note'       => $note,
        );
    }
}
