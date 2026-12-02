<?php
/**
 * FragilityCalculator.php
 * Complete p-fr-nb triplet + Fragility Distance (FD/FDQ) calculator for 2×2 tables.
 *
 * Combines:
 * - p: Fisher's exact test (significance)
 * - fr: FI/MFQ (Heston/Walsh-compliant), GFI/GFQ (gold standard), and FD/FDQ (Fragility Distance)
 * - nb: NDI + RQ (robustness/distance from neutrality)
 * - Effect size: RD/NNT (Newcombe) + RR (Katz)
 * - Resampling fragility (separate taxonomy category)
 *
 * Citation: Heston, T. F. (2025). Fragility Metrics Toolkit [Software].
 * Zenodo. https://doi.org/10.5281/zenodo.17254763
 *
 * License: Creative Commons Attribution 4.0 International (CC BY 4.0)
 * https://creativecommons.org/licenses/by/4.0/
 */

require_once 'FisherExactTest.php';
require_once 'FragilityIndex.php';
require_once 'GlobalFragilityIndex.php';
require_once 'FragilityDistance.php';
require_once 'LinFragilityIndex.php';
require_once 'RiskQuotient.php';
require_once 'NeutralityDistanceIndex.php';
require_once 'RelativeRisk.php';
require_once 'RiskDifference.php';
require_once 'ResamplingFragility.php';

class FragilityCalculator {

    /**
     * Largest total N the web calculator accepts.
     */
    const MAX_N = 1000000000;

    /**
     * Calculate complete p-fr-nb triplet + FD/FDQ for a 2×2 table.
     *
     * @param int   $a     Arm A events
     * @param int   $b     Arm A non-events
     * @param int   $c     Arm B events
     * @param int   $d     Arm B non-events
     * @param float $alpha Significance threshold (default 0.05)
     * @return array Complete results
     */
    public static function calculate($a, $b, $c, $d, $alpha = 0.05) {
        if ($a < 0 || $b < 0 || $c < 0 || $d < 0) {
            throw new InvalidArgumentException("All cells must be non-negative integers");
        }

        $a = (int)$a; $b = (int)$b; $c = (int)$c; $d = (int)$d;
        $N = $a + $b + $c + $d;

        if ($N == 0) {
            return [
                'input' => ['a' => $a, 'b' => $b, 'c' => $c, 'd' => $d, 'N' => 0],
                'p' => null,
                'fr' => null,
                'gfi' => null,
                'fd' => null,
                'nb' => null,
                'interpretation' => null,
                'note' => 'Empty table'
            ];
        }

        // Significance (two-sided Fisher's exact)
        $p = FisherExactTest::calculate($a, $b, $c, $d);

        // Heston FI / FQ / MFQ
        $fi_result = FragilityIndex::calculate($a, $b, $c, $d, $alpha);
        $postFI = null;
        if ($fi_result['FI'] !== null
            && isset($fi_result['post_toggle']['a'], $fi_result['post_toggle']['b'],
                     $fi_result['post_toggle']['c'], $fi_result['post_toggle']['d'])) {
            $postFI = [
                'a' => (int)$fi_result['post_toggle']['a'],
                'b' => (int)$fi_result['post_toggle']['b'],
                'c' => (int)$fi_result['post_toggle']['c'],
                'd' => (int)$fi_result['post_toggle']['d'],
            ];
            $fi_result['post_FI'] = $postFI;
            $fi_result['post_FI_p'] = round(
                FisherExactTest::calculate($postFI['a'], $postFI['b'], $postFI['c'], $postFI['d']), 6
            );
        }

        // GFI / GFQ (standalone branch-and-bound engine)
        $gfi_result = GlobalFragilityIndex::calculate($a, $b, $c, $d, $alpha);
        $postGFI = null;
        if (isset($gfi_result['post_toggle']) && is_array($gfi_result['post_toggle'])
            && isset($gfi_result['post_toggle']['a'], $gfi_result['post_toggle']['b'],
                     $gfi_result['post_toggle']['c'], $gfi_result['post_toggle']['d'])) {
            $postGFI = [
                'a' => (int)$gfi_result['post_toggle']['a'],
                'b' => (int)$gfi_result['post_toggle']['b'],
                'c' => (int)$gfi_result['post_toggle']['c'],
                'd' => (int)$gfi_result['post_toggle']['d'],
            ];
            $gfi_result['post_GFI'] = $postGFI;
            $gfi_result['post_GFI_p'] = $gfi_result['final_p'];
        }

        // FD / FDQ (standalone branch-and-bound engine, seeded by GFI witness so FD <= 2*GFI)
        $fd_result = FragilityDistance::calculate($a, $b, $c, $d, $alpha, $postGFI);

        // Only fall back to LinFI if GFI failed to even produce an upper-bound witness
        $lin_result = null;
        if ($gfi_result['verified'] !== true && $gfi_result['GFI'] === null) {
            $lin_result = LinFragilityIndex::calculate($a, $b, $c, $d, $alpha, $postFI);
            if ($lin_result['LinFI'] !== null &&
                (!isset($gfi_result['upper_bound']) || $lin_result['LinFI'] < $gfi_result['upper_bound'])) {
                $gfi_result['upper_bound'] = $lin_result['LinFI'];
            }
        }

        // Robustness (RQ + NDI)
        $rq_result = RiskQuotient::calculate($a, $b, $c, $d);
        $ndi_result = NeutralityDistanceIndex::calculate($a, $b, $c, $d);

        // Effect size (RD/NNT + RR)
        $rr_result = RelativeRisk::calculate($a, $b, $c, $d);
        $rd_result = RiskDifference::calculate($a, $b, $c, $d);

        // Resampling fragility (outside the p-fr-nb triplet)
        $resampling_result = ResamplingFragility::calculate($a, $b, $c, $d, $alpha);

        return [
            'input' => [
                'a' => $a,
                'b' => $b,
                'c' => $c,
                'd' => $d,
                'N' => $N
            ],
            'p' => [
                'value' => round($p, 6),
                'raw' => $p,
                'significant' => ($p < $alpha),
                'alpha' => $alpha
            ],
            'fr' => [
                'FI' => $fi_result['FI'],
                'FQ' => $fi_result['FQ'],
                'MFQ' => $fi_result['MFQ'],
                'arm' => $fi_result['arm'],
                'direction' => $fi_result['direction'],
                'post_toggle' => $fi_result['post_toggle'],
                'post_FI' => $fi_result['post_FI'] ?? null,
                'post_FI_p' => $fi_result['post_FI_p'] ?? null,
                'final_p' => $fi_result['final_p'] ?? null,
                'note' => $fi_result['note'] ?? null
            ],
            'gfi' => [
                'GFI' => $gfi_result['GFI'],
                'GFQ' => $gfi_result['GFQ'],
                'verified' => $gfi_result['verified'],
                'method' => $gfi_result['method'],
                'test_used' => $gfi_result['test_used'] ?? null,
                'baseline_p' => $gfi_result['baseline_p'] ?? null,
                'baseline_significant' => $gfi_result['baseline_significant'] ?? null,
                'final_p' => $gfi_result['final_p'] ?? null,
                'post_toggle' => $gfi_result['post_toggle'],
                'note' => $gfi_result['note'],
                'post_GFI' => $gfi_result['post_GFI'] ?? null,
                'post_GFI_p' => $gfi_result['post_GFI_p'] ?? null,
                'lower_bound' => $gfi_result['lower_bound'] ?? null,
                'upper_bound' => $gfi_result['upper_bound'] ?? null,
                'elapsed_s' => $gfi_result['elapsed_s'] ?? null,
            ],
            'fd' => $fd_result,
            'lin' => $lin_result,
            'nb' => [
                'NDI' => $ndi_result['NDI'],
                'RQ' => $rq_result['RQ'],
                'ndi' => $ndi_result
            ],
            'effect' => [
                'RR'         => $rr_result['RR'],
                'CI_lower'   => $rr_result['CI_lower'],
                'CI_upper'   => $rr_result['CI_upper'],
                'CI_level'   => $rr_result['CI_level'],
                'correction' => $rr_result['correction'],
                'note'       => $rr_result['note'],
                'absolute'   => $rd_result
            ],
            'resampling' => $resampling_result
        ];
    }
}
?>
