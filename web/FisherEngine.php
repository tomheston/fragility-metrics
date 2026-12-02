<?php
/**
 * FisherEngine.php
 * High-speed, constant-memory, pure-PHP exact two-sided Fisher's exact test
 * engine matching scipy.stats.fisher_exact (probability-ordering rule).
 *
 * Designed for shared PHP hosting with zero external dependencies.
 *
 * Key properties:
 * - Constant memory in N (exact log-factorial cache below 2048; 5-term
 *   Stirling series above, accurate to < 1e-16).
 * - O(1) exact log-concavity geometric tail bounds (both observed and mirror
 *   opposite tail) + O(1) exact one- and two-sided Berry-Esseen bounds
 *   (Vatutin-Mikhailov / Shevtsova, C = 0.5600) using IEEE-754 double-precision
 *   Cody erfc().
 * - Early-exit log-concavity tail summation for near-threshold tables.
 *
 * Citation: Heston, T. F. (2025). Fragility Metrics Toolkit [Software].
 * Zenodo. https://doi.org/10.5281/zenodo.17254763
 *
 * License: Creative Commons Attribution 4.0 International (CC BY 4.0)
 */

class FisherEngine {

    /** Probability-ordering relative tolerance matching SciPy. */
    const GAMMA = 1.00000000000001; // 1 + 1e-14

    /** ln(GAMMA). */
    const LN_GAMMA = 9.99999999999995e-15;

    /** Shevtsova (2010) Berry-Esseen constant for sums of independent Bernoullis. */
    const BE_C = 0.5600;

    /** 1 / sqrt(2 * pi). */
    const INV_SQRT_2PI = 0.3989422804014327;

    /** Exact log-factorial cache upper limit. */
    const LOG_FACT_LIMIT = 2048;

    private static $logFact = null;

    /** Initialize the small exact log(n!) table once. */
    private static function initLogFact() {
        if (self::$logFact !== null) {
            return;
        }
        $lf = array(0.0, 0.0);
        for ($k = 2; $k < self::LOG_FACT_LIMIT; $k++) {
            $lf[$k] = $lf[$k - 1] + log((float)$k);
        }
        self::$logFact = $lf;
    }

    /** Exact log(n!): lookup table below 2048, Stirling series above (< 1e-16 error). */
    public static function lnFact($n) {
        if ($n < self::LOG_FACT_LIMIT) {
            if (self::$logFact === null) {
                self::initLogFact();
            }
            return ($n <= 1) ? 0.0 : self::$logFact[$n];
        }
        $x = (float)$n;
        $inv = 1.0 / $x;
        $inv2 = $inv * $inv;
        return $x * log($x) - $x + 0.5 * log(2.0 * M_PI * $x)
            + $inv * (1.0 / 12.0 + $inv2 * (-1.0 / 360.0 + $inv2 * (1.0 / 1260.0 - $inv2 / 1680.0)));
    }

    /** Hypergeometric mode floor((C+1)(R+1)/(N+2)), safe against int overflow. */
    public static function mode($R, $C, $N) {
        if ($C <= 2000000000 && $R <= 2000000000) {
            return intdiv(($C + 1) * ($R + 1), $N + 2);
        }
        return (int)floor(((float)($C + 1) * (float)($R + 1)) / (float)($N + 2));
    }

    /** log P(X = x) for X ~ Hypergeom(N, R, C). */
    public static function logPmf($x, $R, $C, $N) {
        if ($x < 0 || $x > $R || $x > $C || ($N - $R - $C + $x) < 0) {
            return -INF;
        }
        return self::lnFact($C) - self::lnFact($x) - self::lnFact($C - $x)
             + self::lnFact($N - $C) - self::lnFact($R - $x) - self::lnFact($N - $R - $C + $x)
             - self::lnFact($N) + self::lnFact($R) + self::lnFact($N - $R);
    }

    /** P(X = x) for X ~ Hypergeom(N, R, C). */
    public static function pmf($x, $R, $C, $N) {
        $lp = self::logPmf($x, $R, $C, $N);
        return ($lp < -745.0) ? 0.0 : exp($lp);
    }

    /**
     * Standard normal CDF Phi(z) via Cody's rational Chebyshev erfc()
     * approximation (accurate to ~1e-15 across the entire real line).
     */
    public static function normalCdf($z) {
        return 0.5 * self::erfc(-$z * 0.70710678118654752440);
    }

    /** Complementary error function erfc(x), W. J. Cody (1969). */
    public static function erfc($x) {
        $y = abs((float)$x);
        if ($y <= 0.46875) {
            $ysq = ($y > 1.11e-16) ? $y * $y : 0.0;
            $xnum = 1.85777706184603153e-1 * $ysq;
            $xden = $ysq;
            $xnum = ($xnum + 3.16112374387056560e0) * $ysq;
            $xden = ($xden + 2.36012909523441209e1) * $ysq;
            $xnum = ($xnum + 1.13864154151050156e2) * $ysq;
            $xden = ($xden + 2.44024637934444173e2) * $ysq;
            $xnum = ($xnum + 3.77485237685302021e2) * $ysq;
            $xden = ($xden + 1.28261652607737228e3) * $ysq;
            $erf = $y * ($xnum + 3.20937758913846947e3) / ($xden + 2.84423683343917062e3);
            return ($x >= 0.0) ? (1.0 - $erf) : (1.0 + $erf);
        }
        if ($y <= 4.0) {
            $xnum = 2.15311535474403846e-8 * $y;
            $xden = $y;
            $xnum = ($xnum + 5.64188496988670089e-1) * $y;
            $xden = ($xden + 1.57449261107098347e1) * $y;
            $xnum = ($xnum + 8.88314979438837594e0) * $y;
            $xden = ($xden + 1.17693950891312499e2) * $y;
            $xnum = ($xnum + 6.61191906371416295e1) * $y;
            $xden = ($xden + 5.37181101862009858e2) * $y;
            $xnum = ($xnum + 2.98635138197400131e2) * $y;
            $xden = ($xden + 1.62138957456669019e3) * $y;
            $xnum = ($xnum + 8.81952221241769090e2) * $y;
            $xden = ($xden + 3.29079923573345963e3) * $y;
            $xnum = ($xnum + 1.71204761263407058e3) * $y;
            $xden = ($xden + 4.36261909014324716e3) * $y;
            $xnum = ($xnum + 2.05107837782607147e3) * $y;
            $xden = ($xden + 3.43936767414372164e3) * $y;
            $res = ($xnum + 1.23033935479799725e3) / ($xden + 1.23033935480374942e3);
            $ysq = floor($y * 16.0) / 16.0;
            $del = ($y - $ysq) * ($y + $ysq);
            $res = exp(-$ysq * $ysq) * exp(-$del) * $res;
            return ($x >= 0.0) ? $res : (2.0 - $res);
        }
        if ($y >= 26.543) {
            return ($x >= 0.0) ? 0.0 : 2.0;
        }
        $ysq = 1.0 / ($y * $y);
        $xnum = 1.63153871373020978e-2 * $ysq;
        $xden = $ysq;
        $xnum = ($xnum + 3.05326634961232344e-1) * $ysq;
        $xden = ($xden + 2.56852019228982242e0) * $ysq;
        $xnum = ($xnum + 3.60344899949804439e-1) * $ysq;
        $xden = ($xden + 1.87295284992346047e0) * $ysq;
        $xnum = ($xnum + 1.25781726111229246e-1) * $ysq;
        $xden = ($xden + 5.27905102951428412e-1) * $ysq;
        $xnum = ($xnum + 1.60837851487422766e-2) * $ysq;
        $xden = ($xden + 6.05183413124413191e-2) * $ysq;
        $res = $ysq * ($xnum + 6.58749161529837803e-4) / ($xden + 2.33520497626869185e-3);
        $res = (0.56418958354775628695 - $res) / $y;
        $ysq = floor($y * 16.0) / 16.0;
        $del = ($y - $ysq) * ($y + $ysq);
        $res = exp(-$ysq * $ysq) * exp(-$del) * $res;
        return ($x >= 0.0) ? $res : (2.0 - $res);
    }

    /** Exact P(X <= x) for x < mode, with log-concavity early exit. */
    private static function cdfEarly($x, $R, $C, $N, $alpha, $oppUb) {
        $slo = max(0, $R + $C - $N);
        $t = self::pmf($x, $R, $C, $N);
        $s = $t;
        if ($s >= $alpha) {
            return array($s, 1); // accept
        }
        $guard = $alpha * (1.0 - 1e-9);
        for ($k = $x; $k > $slo && $t > 0.0; $k--) {
            $r = ((float)$k * (float)($N - $R - $C + $k))
               / ((float)($R - $k + 1) * (float)($C - $k + 1));
            if ($r < 1.0) {
                $remUb = $t * $r / (1.0 - $r);
                if ($s + $remUb + $oppUb < $guard) {
                    return array($s + $remUb, -1); // reject
                }
            }
            $t *= $r;
            $s += $t;
            if ($s >= $alpha) {
                return array($s, 1);
            }
            if ($t < $s * 1e-16) {
                break;
            }
        }
        return array($s, 0); // exact
    }

    /** Exact P(X >= x) for x > mode, with log-concavity early exit. */
    private static function sfEarly($x, $R, $C, $N, $alpha, $oppUb) {
        $shi = min($R, $C);
        $t = self::pmf($x, $R, $C, $N);
        $s = $t;
        if ($s >= $alpha) {
            return array($s, 1);
        }
        $guard = $alpha * (1.0 - 1e-9);
        for ($k = $x; $k < $shi && $t > 0.0; $k++) {
            $r = ((float)($R - $k) * (float)($C - $k))
               / ((float)($k + 1) * (float)($N - $R - $C + $k + 1));
            if ($r < 1.0) {
                $remUb = $t * $r / (1.0 - $r);
                if ($s + $remUb + $oppUb < $guard) {
                    return array($s + $remUb, -1);
                }
            }
            $t *= $r;
            $s += $t;
            if ($s >= $alpha) {
                return array($s, 1);
            }
            if ($t < $s * 1e-16) {
                break;
            }
        }
        return array($s, 0);
    }

    /** Full P(X <= x) summed outward from x. */
    public static function cdf($x, $R, $C, $N) {
        $slo = max(0, $R + $C - $N);
        $shi = min($R, $C);
        if ($x < $slo) { return 0.0; }
        if ($x >= $shi) { return 1.0; }
        $mode = self::mode($R, $C, $N);
        if ($x >= $mode) {
            return max(0.0, 1.0 - self::sf($x, $R, $C, $N));
        }
        $t = self::pmf($x, $R, $C, $N);
        $s = $t;
        for ($k = $x; $k > $slo && $t > 0.0; $k--) {
            $t *= ((float)$k * (float)($N - $R - $C + $k))
                / ((float)($R - $k + 1) * (float)($C - $k + 1));
            $s += $t;
            if ($t < $s * 1e-17) { break; }
        }
        return $s;
    }

    /** Full P(X > x) summed outward from x + 1. */
    public static function sf($x, $R, $C, $N) {
        $slo = max(0, $R + $C - $N);
        $shi = min($R, $C);
        if ($x < $slo) { return 1.0; }
        if ($x >= $shi) { return 0.0; }
        $mode = self::mode($R, $C, $N);
        if ($x + 1 <= $mode) {
            return max(0.0, 1.0 - self::cdf($x, $R, $C, $N));
        }
        $k = $x + 1;
        $t = self::pmf($k, $R, $C, $N);
        $s = $t;
        for (; $k < $shi && $t > 0.0; $k++) {
            $t *= ((float)($R - $k) * (float)($C - $k))
                / ((float)($k + 1) * (float)($N - $R - $C + $k + 1));
            $s += $t;
            if ($t < $s * 1e-17) { break; }
        }
        return $s;
    }

    /**
     * Exact two-sided Fisher's exact p-value (SciPy probability-ordering rule).
     */
    public static function fisherPMargins($x, $R, $C, $N) {
        $x = (int)$x; $R = (int)$R; $C = (int)$C; $N = (int)$N;
        if ($N <= 0 || $R <= 0 || $R >= $N || $C <= 0 || $C >= $N) {
            return 1.0;
        }
        $slo = max(0, $R + $C - $N);
        $shi = min($R, $C);
        $mode = self::mode($R, $C, $N);
        $px = self::pmf($x, $R, $C, $N);
        $pm = self::pmf($mode, $R, $C, $N);
        $mx = max($px, $pm);
        if (($mx > 0.0 && abs($px - $pm) / $mx <= 1e-14) || ($mx == 0.0 && $x === $mode)) {
            return 1.0;
        }
        $target = $px * self::GAMMA;

        if ($x < $mode) {
            $p = self::cdf($x, $R, $C, $N);
            if (self::pmf($shi, $R, $C, $N) > $target) {
                return min($p, 1.0);
            }
            $lo = $mode; $hi = $shi;
            while ($lo < $hi) {
                $mid = $lo + intdiv($hi - $lo + 1, 2);
                if (self::pmf($mid, $R, $C, $N) > $target) {
                    $lo = $mid;
                } else {
                    $hi = $mid - 1;
                }
            }
            return min($p + self::sf($lo, $R, $C, $N), 1.0);
        }

        $p = self::sf($x - 1, $R, $C, $N);
        if (self::pmf($slo, $R, $C, $N) > $target) {
            return min($p, 1.0);
        }
        $lo = $slo; $hi = $mode;
        while ($lo < $hi) {
            $mid = $lo + intdiv($hi - $lo, 2);
            if (self::pmf($mid, $R, $C, $N) > $target) {
                $hi = $mid;
            } else {
                $lo = $mid + 1;
            }
        }
        $g = $lo - 1;
        return min($p + ($g >= $slo ? self::cdf($g, $R, $C, $N) : 0.0), 1.0);
    }

    /** Exact two-sided Fisher's exact p-value for {a, b, c, d}. */
    public static function fisherP($a, $b, $c, $d) {
        $a = (int)$a; $b = (int)$b; $c = (int)$c; $d = (int)$d;
        return self::fisherPMargins($a, $a + $b, $a + $c, $a + $b + $c + $d);
    }

    /**
     * Exact decision: two-sided Fisher p >= alpha (non-significant).
     * Decides ~99% of tables in O(1) via exact log-concavity geometric bounds
     * and exact two-sided Berry-Esseen bounds; uses early-exit exact summation
     * on the remaining narrow band around alpha.
     */
    public static function acceptsMargins($x, $R, $C, $N, $alpha = 0.05) {
        $x = (int)$x; $R = (int)$R; $C = (int)$C; $N = (int)$N;
        if ($N <= 0 || $R <= 0 || $R >= $N || $C <= 0 || $C >= $N) {
            return true;
        }
        $slo = max(0, $R + $C - $N);
        $shi = min($R, $C);
        $mode = self::mode($R, $C, $N);
        if ($x === $mode) {
            return true;
        }
        $lpX = self::logPmf($x, $R, $C, $N);
        $px = ($lpX < -745.0) ? 0.0 : exp($lpX);
        if ($px >= $alpha) {
            return true;
        }

        $guardLo = $alpha * (1.0 - 1e-9);
        $guardHi = $alpha * (1.0 + 1e-9);
        $target = $px * self::GAMMA;
        $lnTgt = $lpX + self::LN_GAMMA;

        $sig = 0.0;
        $mu = ((float)$R * (float)$C) / (float)$N;
        if ($N >= 2) {
            $R2 = $N - $R;
            $C2 = $N - $C;
            $var = ((float)$R * (float)$R2 * (float)$C * (float)$C2)
                 / ((float)$N * (float)$N * (float)($N - 1));
            $sig = ($var > 0.0) ? sqrt($var) : 0.0;
        }

        if ($x < $mode) {
            // 1. O(1) log-concavity geometric upper bound (observed + mirror opposite)
            $rL = ((float)$x * (float)($N - $R - $C + $x))
                / ((float)($R - $x + 1) * (float)($C - $x + 1));
            $obsUb = (float)($x - $slo + 1) * $px;
            if ($rL < 1.0 - 1e-12) {
                $gUb = $px / (1.0 - $rL);
                if ($gUb < $obsUb) { $obsUb = $gUb; }
            }

            $oppUb = (float)($shi - $mode) * $target;
            $oppZero = false;
            if ($shi === $mode || self::logPmf($shi, $R, $C, $N) > $lnTgt + 1e-12) {
                $oppUb = 0.0;
                $oppZero = true;
            } else {
                $y0 = min($shi - 1, max($mode, 2 * $mode - $x));
                if (self::logPmf($y0, $R, $C, $N) > $lnTgt + 1e-12) {
                    $y1 = $y0 + 1;
                    $rR = ((float)($R - $y1) * (float)($C - $y1))
                        / ((float)($y1 + 1) * (float)($N - $R - $C + $y1 + 1));
                    if ($rR < 1.0 - 1e-12) {
                        $gOpp = $target / (1.0 - $rR);
                        if ($gOpp < $oppUb) { $oppUb = $gOpp; }
                    }
                }
            }
            if ($obsUb + $oppUb < $guardLo) {
                return false;
            }

            // 2. O(1) exact one- and two-sided Berry-Esseen bounds
            if ($sig > 10.0) {
                $be = self::BE_C / $sig;
                $obsLb = self::normalCdf(((float)$x - $mu) / $sig) - $be;
                if ($obsLb >= $guardHi) {
                    return true;
                }
                $yAcc = min($shi, max($mode + 1, (int)ceil(2.0 * $mu - (float)$x) + 1));
                if ($yAcc > $mode && self::logPmf($yAcc, $R, $C, $N) <= $lpX - 1e-12) {
                    $oppLb = max(0.0, self::normalCdf(($mu - (float)$yAcc) / $sig) - $be);
                    if ($obsLb + $oppLb >= $guardHi) {
                        return true;
                    }
                }
                $yRej = min($shi, max($mode, (int)floor(2.0 * $mu - (float)$x) - 1));
                if (self::logPmf($yRej, $R, $C, $N) > $lnTgt + 1e-12) {
                    $obsUbBe = self::normalCdf(((float)$x - $mu) / $sig) + $be;
                    $oppUbBe = self::normalCdf(($mu - (float)$yRej) / $sig) + $be;
                    if ($obsUbBe + $oppUbBe < $guardLo) {
                        return false;
                    }
                }
            }

            // 3. Mode-tie check + early-exit exact summation
            $pm = self::pmf($mode, $R, $C, $N);
            $mx = max($px, $pm);
            if ($mx > 0.0 && abs($px - $pm) / $mx <= 1e-14) {
                return true;
            }

            list($obs, $st) = self::cdfEarly($x, $R, $C, $N, $alpha, $oppUb);
            if ($st === 1) { return true; }
            if ($st === -1) { return false; }
            if ($oppZero) { return $obs >= $alpha; }
            if ($obs + $oppUb < $guardLo) { return false; }

            $lo = $mode; $hi = $shi;
            while ($lo < $hi) {
                $mid = $lo + intdiv($hi - $lo + 1, 2);
                if (self::pmf($mid, $R, $C, $N) > $target) {
                    $lo = $mid;
                } else {
                    $hi = $mid - 1;
                }
            }
            $yStart = $lo + 1;
            if ($yStart > $shi) {
                return $obs >= $alpha;
            }
            list($opp, $st2) = self::sfEarly($yStart, $R, $C, $N, $alpha - $obs, 0.0);
            if ($st2 === 1) { return true; }
            if ($st2 === -1) { return false; }
            return ($obs + $opp) >= $alpha;
        }

        // x > mode
        $rR = ((float)($R - $x) * (float)($C - $x))
            / ((float)($x + 1) * (float)($N - $R - $C + $x + 1));
        $obsUb = (float)($shi - $x + 1) * $px;
        if ($rR < 1.0 - 1e-12) {
            $gUb = $px / (1.0 - $rR);
            if ($gUb < $obsUb) { $obsUb = $gUb; }
        }

        $oppUb = (float)($mode - $slo) * $target;
        $oppZero = false;
        if ($mode === $slo || self::logPmf($slo, $R, $C, $N) > $lnTgt + 1e-12) {
            $oppUb = 0.0;
            $oppZero = true;
        } else {
            $y0 = max($slo + 1, min($mode, 2 * $mode - $x));
            if (self::logPmf($y0, $R, $C, $N) > $lnTgt + 1e-12) {
                $y1 = $y0 - 1;
                $rL = ((float)$y1 * (float)($N - $R - $C + $y1))
                    / ((float)($R - $y1 + 1) * (float)($C - $y1 + 1));
                if ($rL < 1.0 - 1e-12) {
                    $gOpp = $target / (1.0 - $rL);
                    if ($gOpp < $oppUb) { $oppUb = $gOpp; }
                }
            }
        }
        if ($obsUb + $oppUb < $guardLo) {
            return false;
        }

        if ($sig > 10.0) {
            $be = self::BE_C / $sig;
            $obsLb = self::normalCdf(($mu - (float)$x) / $sig) - $be;
            if ($obsLb >= $guardHi) {
                return true;
            }
            $yAcc = max($slo, min($mode - 1, (int)floor(2.0 * $mu - (float)$x) - 1));
            if ($yAcc < $mode && self::logPmf($yAcc, $R, $C, $N) <= $lpX - 1e-12) {
                $oppLb = max(0.0, self::normalCdf(((float)$yAcc - $mu) / $sig) - $be);
                if ($obsLb + $oppLb >= $guardHi) {
                    return true;
                }
            }
            $yRej = max($slo, min($mode, (int)ceil(2.0 * $mu - (float)$x) + 1));
            if (self::logPmf($yRej, $R, $C, $N) > $lnTgt + 1e-12) {
                $obsUbBe = self::normalCdf(($mu - (float)$x + 1.0) / $sig) + $be;
                $oppUbBe = self::normalCdf(((float)($yRej - 1) - $mu) / $sig) + $be;
                if ($obsUbBe + $oppUbBe < $guardLo) {
                    return false;
                }
            }
        }

        $pm = self::pmf($mode, $R, $C, $N);
        $mx = max($px, $pm);
        if ($mx > 0.0 && abs($px - $pm) / $mx <= 1e-14) {
            return true;
        }

        list($obs, $st) = self::sfEarly($x, $R, $C, $N, $alpha, $oppUb);
        if ($st === 1) { return true; }
        if ($st === -1) { return false; }
        if ($oppZero) { return $obs >= $alpha; }
        if ($obs + $oppUb < $guardLo) { return false; }

        $lo = $slo; $hi = $mode;
        while ($lo < $hi) {
            $mid = $lo + intdiv($hi - $lo, 2);
            if (self::pmf($mid, $R, $C, $N) > $target) {
                $hi = $mid;
            } else {
                $lo = $mid + 1;
            }
        }
        $yStart = $lo - 1;
        if ($yStart < $slo) {
            return $obs >= $alpha;
        }
        list($opp, $st2) = self::cdfEarly($yStart, $R, $C, $N, $alpha - $obs, 0.0);
        if ($st2 === 1) { return true; }
        if ($st2 === -1) { return false; }
        return ($obs + $opp) >= $alpha;
    }
}
