<?php
/**
 * MarginBranchAndBound.php
 * Shared pure-PHP exact spatial branch-and-bound engine and continuous-
 * relaxation incumbent seeder for 2x2 Global Fragility Index (GFI) and
 * Fragility Distance (FD, aFD, dFD) under the two-sided Fisher's exact test.
 *
 * Mirror of the Python reference algorithm in fragility_metrics_r13.py.
 *
 * Citation: Heston, T. F. (2025). Fragility Metrics Toolkit [Software].
 * Zenodo. https://doi.org/10.5281/zenodo.17254763
 *
 * License: Creative Commons Attribution 4.0 International (CC BY 4.0)
 */

require_once __DIR__ . '/FisherEngine.php';

class MarginBranchAndBound {

    const NGFI_MAX_ADDITION = 10000000;

    /** 5 exact half-space planes for unconstrained/fixed-N L1 sublevel set. */
    private static $L1_PLANES = array(
        array(0.25, -0.25, 0.5, 0.5),
        array(0.5,   0.5,  0.0, 0.0),
        array(0.5,  -0.5,  1.0, 0.0),
        array(0.5,  -0.5,  0.0, 1.0),
        array(0.5,  -0.5,  1.0, 1.0),
    );
    private static $ADD_UP_PLANES = array(array(0.0, 0.0, 1.0, 0.0), array(0.0, 0.0, 0.0, 1.0));
    private static $ADD_LO_PLANES = array(array(0.0, 0.0, 0.0, 0.0), array(0.0, -1.0, 1.0, 1.0));
    private static $DEL_UP_PLANES = array(array(0.0, 0.0, 0.0, 0.0), array(0.0, -1.0, 1.0, 1.0));
    private static $DEL_LO_PLANES = array(array(0.0, 0.0, 1.0, 0.0), array(0.0, 0.0, 0.0, 1.0));

    /** Exact mathematical floor division for integer $a and positive $b. */
    private static function floorDiv($a, $b) {
        $q = intdiv($a, $b);
        return (($a - $q * $b) < 0) ? ($q - 1) : $q;
    }

    /** Exact mathematical ceiling division for integer $a and positive $b. */
    private static function ceilDiv($a, $b) {
        $q = intdiv($a, $b);
        return (($a - $q * $b) > 0) ? ($q + 1) : $q;
    }

    /** Exact min_{w in [wL,wU], u in [uL,uU]} (|u| + |w - u|). */
    private static function minAbsUPlusWMinusU($wL, $wU, $uL, $uU) {
        $best = PHP_INT_MAX;
        foreach (array($uL, $uU, 0, $wL, $wU) as $u) {
            if ($u < $uL || $u > $uU) {
                continue;
            }
            $dw = ($u < $wL) ? ($wL - $u) : (($u > $wU) ? ($u - $wU) : 0);
            $val = abs($u) + $dw;
            if ($val < $best) {
                $best = $val;
            }
        }
        return $best;
    }

    private static function boxL1LowerBound($wL, $wU, $uL, $uU, $vL, $vU, $editMode) {
        if ($editMode === 'add') {
            if ($wU < $uL || $wU < $vL || $wU < 0) {
                return PHP_INT_MAX;
            }
            return max($wL, $uL, $vL, 0);
        }
        if ($editMode === 'del') {
            if ($wL > $uU || $wL > $vU || $wL > 0) {
                return PHP_INT_MAX;
            }
            return max(-$wU, -$uU, -$vU, 0);
        }
        return max(
            self::minAbsUPlusWMinusU($wL, $wU, $uL, $uU),
            self::minAbsUPlusWMinusU($wL, $wU, $vL, $vU)
        );
    }

    private static function boxZBounds($wL, $wU, $uL, $uU, $vL, $vU, $K, $editMode) {
        if ($editMode === 'add') {
            return array(max(0, $uL + $vL - $wU), min($uU, $vU));
        }
        if ($editMode === 'del') {
            return array(max($uL, $vL), min(0, $uU + $vU - $wL));
        }
        $zhi = min(
            self::floorDiv($K + 2 * $uU + 2 * $vU - $wL, 4),
            self::floorDiv($K + $wU, 2),
            self::floorDiv($K + 2 * $uU - $wL, 2),
            self::floorDiv($K + 2 * $vU - $wL, 2),
            self::floorDiv($K + 2 * $uU + 2 * $vU - $wL, 2)
        );
        $zlo = max(
            self::ceilDiv(2 * $uL + 2 * $vL - $wU - $K, 4),
            self::ceilDiv($wL - $K, 2),
            self::ceilDiv(2 * $uL - $wU - $K, 2),
            self::ceilDiv(2 * $vL - $wU - $K, 2),
            self::ceilDiv(2 * $uL + 2 * $vL - $wU - $K, 2)
        );
        return array($zlo, $zhi);
    }

    /**
     * 100% mathematically rigorous O(1) box pruner (MVT planes + Robbins +
     * two-sided Berry-Esseen). Returns true ONLY when proven impossible for
     * any admissible table in the box (within L1 <= K) to flip significance.
     */
    private static function boxPrunable($origin, $wL, $wU, $uL, $uU, $vL, $vU, $K, $baseSig, $alpha, $editMode) {
        $a0 = $origin[0]; $b0 = $origin[1]; $c0 = $origin[2]; $d0 = $origin[3];
        $N0 = $a0 + $b0 + $c0 + $d0;
        $R0 = $a0 + $b0; $R20 = $c0 + $d0;
        $C0 = $a0 + $c0; $C20 = $b0 + $d0;

        $Nmin = max(1, $N0 + $wL);
        $Nmax = $N0 + $wU;
        if ($Nmin > $Nmax) { return true; }

        $Rmin = max(0, $R0 + $uL);
        $Rmax = min($Nmax, $R0 + $uU);
        if ($Rmin > $Rmax) { return true; }

        $Cmin = max(0, $C0 + $vL);
        $Cmax = min($Nmax, $C0 + $vU);
        if ($Cmin > $Cmax) { return true; }

        $R2min = max(0, $R20 + $wL - $uU);
        $R2max = min($Nmax, $R20 + $wU - $uL);
        if ($R2min > $R2max) { return true; }

        $C2min = max(0, $C20 + $wL - $vU);
        $C2max = min($Nmax, $C20 + $wU - $vL);
        if ($C2min > $C2max) { return true; }

        list($zlo, $zhi) = self::boxZBounds($wL, $wU, $uL, $uU, $vL, $vU, $K, $editMode);
        if ($zlo > $zhi) { return true; }

        $xlo = max($a0 + $zlo, 0, $Rmin + $Cmin - $Nmax);
        $xhi = min($a0 + $zhi, $Rmax, $Cmax);
        if ($editMode === 'add') {
            $xlo = max($xlo, $a0);
        } elseif ($editMode === 'del') {
            $xhi = min($xhi, $a0);
        }
        if ($xlo > $xhi) { return true; }

        if ($Rmin === 0 || $R2min === 0 || $Cmin === 0 || $C2min === 0 || $Nmin < 2) {
            return false;
        }

        $pLo = (float)$Cmin / (float)$Nmax;
        $pHi = (float)$Cmax / (float)$Nmin;
        $fLo = (float)$Rmin / (float)$Nmax;
        $fHi = (float)$Rmax / (float)$Nmin;
        $dwLo = -$fHi * $pHi;
        $dwHi = -$fLo * $pLo;

        $wc = 0.5 * ($wL + $wU); $hw = 0.5 * ($wU - $wL);
        $uc = 0.5 * ($uL + $uU); $hu = 0.5 * ($uU - $uL);
        $vc = 0.5 * ($vL + $vU); $hv = 0.5 * ($vU - $vL);
        $muC = (((float)$R0 + $uc) * ((float)$C0 + $vc)) / ((float)$N0 + $wc);

        $sigMin = sqrt(((float)$Rmin * (float)$R2min * (float)$Cmin * (float)$C2min)
                     / ((float)$Nmax * (float)$Nmax * (float)($Nmax - 1)));
        $sigMax = sqrt(((float)$Rmax * (float)$R2max * (float)$Cmax * (float)$C2max)
                     / ((float)$Nmin * (float)$Nmin * (float)($Nmin - 1)));
        if ($sigMin <= 0.0) { return false; }

        $muLoI = ((float)$Rmin * (float)$Cmin) / (float)$Nmax;
        $muHiI = ((float)$Rmax * (float)$Cmax) / (float)$Nmin;
        $minBelow = $muLoI - (float)$xhi;
        $minAbove = (float)$xlo - $muHiI;
        $maxBelow = $muHiI - (float)$xlo;
        $maxAbove = (float)$xhi - $muLoI;

        if ($editMode === 'add') {
            $upPlanes = self::$ADD_UP_PLANES;
            $loPlanes = self::$ADD_LO_PLANES;
        } elseif ($editMode === 'del') {
            $upPlanes = self::$DEL_UP_PLANES;
            $loPlanes = self::$DEL_LO_PLANES;
        } else {
            $upPlanes = self::$L1_PLANES;
            $loPlanes = self::$L1_PLANES;
        }

        foreach ($upPlanes as $pl) {
            $valUp = (float)$a0 + $pl[0] * (float)$K + $pl[1] * $wc + $pl[2] * $uc + $pl[3] * $vc;
            $err = $hw * max(abs($dwLo - $pl[1]), abs($dwHi - $pl[1]))
                 + $hu * max(abs($pLo - $pl[2]), abs($pHi - $pl[2]))
                 + $hv * max(abs($fLo - $pl[3]), abs($fHi - $pl[3]));
            $mb = ($muC - $valUp) - $err;
            if ($mb > $minBelow) { $minBelow = $mb; }
            $ma = ($valUp - $muC) + $err;
            if ($ma < $maxAbove) { $maxAbove = $ma; }
        }
        foreach ($loPlanes as $pl) {
            $valLo = (float)$a0 - $pl[0] * (float)$K + $pl[1] * $wc + $pl[2] * $uc + $pl[3] * $vc;
            $err = $hw * max(abs($dwLo - $pl[1]), abs($dwHi - $pl[1]))
                 + $hu * max(abs($pLo - $pl[2]), abs($pHi - $pl[2]))
                 + $hv * max(abs($fLo - $pl[3]), abs($fHi - $pl[3]));
            $maMin = ($valLo - $muC) - $err;
            if ($maMin > $minAbove) { $minAbove = $maMin; }
            $mbMax = ($muC - $valLo) + $err;
            if ($mbMax < $maxBelow) { $maxBelow = $mbMax; }
        }

        $beErr = FisherEngine::BE_C / $sigMin;

        $pALo = (float)$xlo / (float)$Rmax;
        $pAHi = min(1.0, (float)$xhi / (float)$Rmin);
        $pBLo = max(0.0, (float)($Cmin - $xhi) / (float)$R2max);
        $pBHi = min(1.0, (float)($Cmax - $xlo) / (float)$R2min);
        $qLo = min($pLo, $pALo, $pBLo);
        $qHi = max($pHi, $pAHi, $pBHi);
        $mMax = ($qLo <= 0.5 && $qHi >= 0.5)
              ? 0.25
              : max($qLo * (1.0 - $qLo), $qHi * (1.0 - $qHi));

        if (!$baseSig) {
            // Baseline NON-SIGNIFICANT: prove every table in box has p >= alpha
            $deltaMax = max($maxBelow, $maxAbove, 0.0);
            $zMax = $deltaMax / $sigMin;
            $obsBe = FisherEngine::normalCdf(-$zMax);
            if ($obsBe - $beErr >= $alpha * (1.0 + 1e-9)) {
                return true;
            }
            if (2.0 * $obsBe - 2.0 * $beErr <= $alpha * (1.0 + 1e-9)) {
                return false;
            }
            foreach (array(1.03, 1.08, 1.18) as $mult) {
                $dy = $deltaMax * $mult + 2.0;
                $yLo = (int)floor($muLoI - $dy);
                $yHi = (int)ceil($muHiI + $dy);
                $aMin = min($xlo, $yLo);
                $bMin = $Rmin - max($xhi, $yHi);
                $cMin = $Cmin - max($xhi, $yHi);
                $dMin = $Nmin - $Rmax - $Cmax + $aMin;
                if ($aMin < 2 || $bMin < 2 || $cMin < 2 || $dMin < 2) {
                    continue;
                }
                $qaLo = (float)$aMin / (float)$Rmax;
                $qaHi = min(1.0, (float)max($xhi, $yHi) / (float)$Rmin);
                $qbLo = (float)$cMin / (float)$R2max;
                $qbHi = min(1.0, (float)($Cmax - $aMin) / (float)$R2min);
                $ql2 = min($pLo, $qaLo, $qbLo);
                $qh2 = max($pHi, $qaHi, $qbHi);
                $mMin2 = min($ql2 * (1.0 - $ql2), $qh2 * (1.0 - $qh2));
                $mMax2 = ($ql2 <= 0.5 && $qh2 >= 0.5)
                       ? 0.25
                       : max($ql2 * (1.0 - $ql2), $qh2 * (1.0 - $qh2));
                if ($mMin2 <= 0.0) { continue; }
                $IxUb = ($deltaMax * $deltaMax) / (2.0 * $mMin2) * (1.0 / (float)$Rmin + 1.0 / (float)$R2min);
                $IyLb = ($dy * $dy) / (2.0 * $mMax2) * (1.0 / (float)$Rmax + 1.0 / (float)$R2max);
                $aMax = max($xhi, $yHi);
                $bMax = $Rmax - $aMin;
                $cMax = $Cmax - $aMin;
                $dMax = $Nmax - $Rmin - $Cmin + $aMax;
                $lnPrefGap = 0.5 * log(((float)$aMax * (float)$bMax * (float)$cMax * (float)$dMax)
                                     / ((float)$aMin * (float)$bMin * (float)$cMin * (float)$dMin))
                           + (1.0 / 12.0) * (1.0 / (float)$Rmin + 1.0 / (float)$R2min + 1.0 / (float)$Cmin
                                           + 1.0 / (float)$C2min + 1.0 / (float)$Nmin + 1.0 / (float)$aMin
                                           + 1.0 / (float)$bMin + 1.0 / (float)$cMin + 1.0 / (float)$dMin);
                if ($IyLb - $IxUb > $lnPrefGap) {
                    $zY = ($dy + 1.0) / $sigMin;
                    if ($obsBe + FisherEngine::normalCdf(-$zY) - 2.0 * $beErr >= $alpha * (1.0 + 1e-9)) {
                        return true;
                    }
                    break;
                }
            }
            return false;
        }

        // Baseline SIGNIFICANT: prove every table in box has p < alpha
        if ($minBelow > 0.0) {
            $deltaMin = $minBelow;
        } elseif ($minAbove > 0.0) {
            $deltaMin = $minAbove;
        } else {
            return false;
        }
        if ($mMax <= 0.0) { return false; }

        $Imin = ($deltaMin * $deltaMin) / (2.0 * $mMax) * (1.0 / (float)$Rmax + 1.0 / (float)$R2max);
        $nPtsMax = (float)(min($Rmax, $Cmax) - max(0, $Rmin + $Cmin - $Nmax) + 1);

        if ($Imin > 3.0) {
            $pmfUbUniv = sqrt(2.0 * (float)$Nmax) * exp(-$Imin);
            if ((1.0 + $nPtsMax) * FisherEngine::GAMMA * $pmfUbUniv < $alpha * (1.0 - 1e-9)) {
                return true;
            }
        }

        $aMin = $xlo;
        $bMin = $Rmin - $xhi;
        $cMin = $Cmin - $xhi;
        $dMin = $Nmin - $Rmax - $Cmax + $xlo;
        if ($aMin >= 1 && $bMin >= 1 && $cMin >= 1 && $dMin >= 1) {
            $stirlRem = (1.0 / 12.0) * (1.0 / (float)$Rmin + 1.0 / (float)$R2min
                                      + 1.0 / (float)$Cmin + 1.0 / (float)$C2min);
            $pmfUb = FisherEngine::INV_SQRT_2PI * exp($stirlRem)
                   * sqrt(((float)$Rmax * (float)$R2max * (float)$Cmax * (float)$C2max)
                        / ((float)$Nmin * (float)$aMin * (float)$bMin * (float)$cMin * (float)$dMin))
                   * exp(-$Imin);
            $zObs = max(0.0, $deltaMin - 1.0) / $sigMax;
            $obsUbBe = FisherEngine::normalCdf(-$zObs) + $beErr;
            $eHoeff = ($deltaMin * $deltaMin) / (2.0 * $mMax) * max(1.0 / (float)$Rmax, 1.0 / (float)$R2max);
            $obsUb = min($obsUbBe, exp(-$eHoeff), (1.0 + $nPtsMax) * $pmfUb);

            foreach (array(3.2, 4.2) as $kSplit) {
                $oppOuter = FisherEngine::normalCdf(-$kSplit) + $beErr;
                $oppInner = ($kSplit * $sigMax + 2.0) * FisherEngine::GAMMA * $pmfUb;
                if ($obsUb + $oppInner + $oppOuter < $alpha * (1.0 - 1e-9)) {
                    return true;
                }
            }

            if ($obsUb < $alpha) {
                foreach (array(0.97, 0.92, 0.85) as $mult) {
                    $dy = $deltaMin * $mult - 2.0;
                    if ($dy <= 1.0) { continue; }
                    $yLo = (int)floor($muLoI - $dy);
                    $yHi = (int)ceil($muHiI + $dy);
                    $yaMin = min($aMin, $yLo);
                    $ybMin = $Rmin - max($xhi, $yHi);
                    $ycMin = $Cmin - max($xhi, $yHi);
                    $ydMin = $Nmin - $Rmax - $Cmax + $yaMin;
                    if ($yaMin < 2 || $ybMin < 2 || $ycMin < 2 || $ydMin < 2) {
                        continue;
                    }
                    $qaLo = (float)$yaMin / (float)$Rmax;
                    $qaHi = min(1.0, (float)max($xhi, $yHi) / (float)$Rmin);
                    $qbLo = (float)$ycMin / (float)$R2max;
                    $qbHi = min(1.0, (float)($Cmax - $yaMin) / (float)$R2min);
                    $ql2 = min($pLo, $qaLo, $qbLo);
                    $qh2 = max($pHi, $qaHi, $qbHi);
                    $mMin2 = min($ql2 * (1.0 - $ql2), $qh2 * (1.0 - $qh2));
                    if ($mMin2 <= 0.0) { continue; }
                    $IyUb = ($dy * $dy) / (2.0 * $mMin2) * (1.0 / (float)$Rmin + 1.0 / (float)$R2min);
                    $aMax = max($xhi, $yHi);
                    $bMax = $Rmax - $yaMin;
                    $cMax = $Cmax - $yaMin;
                    $dMax = $Nmax - $Rmin - $Cmin + $aMax;
                    $lnPrefGap = 0.5 * log(((float)$aMax * (float)$bMax * (float)$cMax * (float)$dMax)
                                         / ((float)$yaMin * (float)$ybMin * (float)$ycMin * (float)$ydMin))
                               + (1.0 / 12.0) * (1.0 / (float)$Rmin + 1.0 / (float)$R2min + 1.0 / (float)$Cmin
                                               + 1.0 / (float)$C2min + 1.0 / (float)$Nmin + 1.0 / (float)$yaMin
                                               + 1.0 / (float)$ybMin + 1.0 / (float)$ycMin + 1.0 / (float)$ydMin)
                               + FisherEngine::LN_GAMMA;
                    if ($Imin - $IyUb > $lnPrefGap) {
                        $zY = max(0.0, $dy - 1.0) / $sigMax;
                        if ($obsUb + FisherEngine::normalCdf(-$zY) + $beErr < $alpha * (1.0 - 1e-9)) {
                            return true;
                        }
                        break;
                    }
                }
            }
        }
        return false;
    }

    // ---- Continuous-relaxation seeder + local Fisher-verified polish ----

    private static function zAndGrad($a, $b, $c, $d) {
        $eps = 1e-12;
        $a = max((float)$a, $eps); $b = max((float)$b, $eps);
        $c = max((float)$c, $eps); $d = max((float)$d, $eps);
        $R = $a + $b; $R2 = $c + $d; $C = $a + $c; $C2 = $b + $d; $N = $R + $R2;
        $D = $a * $d - $b * $c;
        $denom = sqrt($R * $R2 * $C * $C2 / $N);
        if ($denom <= 0.0) {
            return array(0.0, array(0.0, 0.0, 0.0, 0.0));
        }
        $z = $D / $denom;
        $invN = 1.0 / $N;
        $ga = $d / $denom - $z * 0.5 * (1.0 / $R + 1.0 / $C - $invN);
        $gb = -$c / $denom - $z * 0.5 * (1.0 / $R + 1.0 / $C2 - $invN);
        $gc = -$b / $denom - $z * 0.5 * (1.0 / $R2 + 1.0 / $C - $invN);
        $gd = $a / $denom - $z * 0.5 * (1.0 / $R2 + 1.0 / $C2 - $invN);
        return array($z, array($ga, $gb, $gc, $gd));
    }

    private static function metricDist($origin, $t, $modeType) {
        $d = abs($t[0] - $origin[0]) + abs($t[1] - $origin[1])
           + abs($t[2] - $origin[2]) + abs($t[3] - $origin[3]);
        return ($modeType === 'gfi') ? intdiv($d, 2) : $d;
    }

    private static function isValidEdit($origin, $t, $modeType, $editMode) {
        if ($t[0] < 0 || $t[1] < 0 || $t[2] < 0 || $t[3] < 0) { return false; }
        $sumT = $t[0] + $t[1] + $t[2] + $t[3];
        if ($sumT <= 0) { return false; }
        if ($modeType === 'gfi') {
            return $sumT === ($origin[0] + $origin[1] + $origin[2] + $origin[3]);
        }
        if ($editMode === 'add') {
            return $t[0] >= $origin[0] && $t[1] >= $origin[1] && $t[2] >= $origin[2] && $t[3] >= $origin[3];
        }
        if ($editMode === 'del') {
            return $t[0] <= $origin[0] && $t[1] <= $origin[1] && $t[2] <= $origin[2] && $t[3] <= $origin[3];
        }
        return true;
    }

    private static function isFlip($t, $baseSig, $alpha) {
        if ($t[0] < 0 || $t[1] < 0 || $t[2] < 0 || $t[3] < 0) { return false; }
        $N = $t[0] + $t[1] + $t[2] + $t[3];
        if ($N <= 0) { return false; }
        $acc = FisherEngine::acceptsMargins($t[0], $t[0] + $t[1], $t[0] + $t[2], $N, $alpha);
        return (!$acc) !== $baseSig;
    }

    private static function repairAndPolish($origin, $startT, $modeType, $baseSig, $alpha, $editMode) {
        $t = $startT;
        if (!self::isValidEdit($origin, $t, $modeType, $editMode)) {
            return null;
        }
        $N0 = $origin[0] + $origin[1] + $origin[2] + $origin[3];

        if (!self::isFlip($t, $baseSig, $alpha)) {
            $delta = array($t[0] - $origin[0], $t[1] - $origin[1], $t[2] - $origin[2], $t[3] - $origin[3]);
            if ($delta[0] !== 0 || $delta[1] !== 0 || $delta[2] !== 0 || $delta[3] !== 0) {
                foreach (array(1.02, 1.05, 1.15, 1.3, 1.6, 2.0, 4.0) as $mult) {
                    $tt = array(
                        max(0, (int)round($origin[0] + $delta[0] * $mult)),
                        max(0, (int)round($origin[1] + $delta[1] * $mult)),
                        max(0, (int)round($origin[2] + $delta[2] * $mult)),
                        max(0, (int)round($origin[3] + $delta[3] * $mult)),
                    );
                    if ($modeType === 'gfi') {
                        $diff = $N0 - ($tt[0] + $tt[1] + $tt[2] + $tt[3]);
                        if ($diff !== 0) {
                            for ($i = 0; $i < 4; $i++) {
                                if ($tt[$i] + $diff >= 0) { $tt[$i] += $diff; break; }
                            }
                        }
                    }
                    if (self::isValidEdit($origin, $tt, $modeType, $editMode) && self::isFlip($tt, $baseSig, $alpha)) {
                        $t = $tt;
                        break;
                    }
                }
            }
            for ($step = 0; $step < 40; $step++) {
                if (self::isFlip($t, $baseSig, $alpha)) { break; }
                list($z, $g) = self::zAndGrad($t[0], $t[1], $t[2], $t[3]);
                $sgn = ($z >= 0.0) ? 1.0 : -1.0;
                $mult = $baseSig ? -$sgn : $sgn;
                $eff = array($mult * $g[0], $mult * $g[1], $mult * $g[2], $mult * $g[3]);
                if ($modeType === 'fd') {
                    $bestM = null; $bestR = -1e18;
                    for ($i = 0; $i < 4; $i++) {
                        if ($editMode !== 'del' && $eff[$i] > $bestR) { $bestR = $eff[$i]; $bestM = array($i, 1); }
                        if ($editMode !== 'add' && -$eff[$i] > $bestR && $t[$i] > 0) { $bestR = -$eff[$i]; $bestM = array($i, -1); }
                    }
                    if ($bestM === null) { break; }
                    $t[$bestM[0]] += $bestM[1];
                } else {
                    $bestP = null; $bestR = -1e18;
                    for ($s = 0; $s < 4; $s++) {
                        if ($t[$s] <= 0) { continue; }
                        for ($dst = 0; $dst < 4; $dst++) {
                            if ($s === $dst) { continue; }
                            $r = $eff[$dst] - $eff[$s];
                            if ($r > $bestR) { $bestR = $r; $bestP = array($s, $dst); }
                        }
                    }
                    if ($bestP === null) { break; }
                    $t[$bestP[0]]--; $t[$bestP[1]]++;
                }
            }
        }

        if (!self::isValidEdit($origin, $t, $modeType, $editMode) || !self::isFlip($t, $baseSig, $alpha)) {
            return null;
        }

        // Binary-search back toward origin
        $lo = 0.0; $hi = 1.0;
        $bestT = $t;
        $bestD = self::metricDist($origin, $bestT, $modeType);
        for ($it = 0; $it < 25; $it++) {
            $mid = 0.5 * ($lo + $hi);
            $tt = array(
                max(0, (int)round($origin[0] + ($t[0] - $origin[0]) * $mid)),
                max(0, (int)round($origin[1] + ($t[1] - $origin[1]) * $mid)),
                max(0, (int)round($origin[2] + ($t[2] - $origin[2]) * $mid)),
                max(0, (int)round($origin[3] + ($t[3] - $origin[3]) * $mid)),
            );
            if ($modeType === 'gfi') {
                $diff = $N0 - ($tt[0] + $tt[1] + $tt[2] + $tt[3]);
                if ($diff !== 0) {
                    for ($i = 0; $i < 4; $i++) {
                        if ($tt[$i] + $diff >= 0) { $tt[$i] += $diff; break; }
                    }
                }
            }
            if (self::isValidEdit($origin, $tt, $modeType, $editMode) && self::isFlip($tt, $baseSig, $alpha)) {
                $hi = $mid;
                $d = self::metricDist($origin, $tt, $modeType);
                if ($d < $bestD) { $bestD = $d; $bestT = $tt; }
            } else {
                $lo = $mid;
            }
        }

        // Greedy discrete local polish
        $t = $bestT;
        for ($it = 0; $it < 200; $it++) {
            $improved = false;
            if ($modeType === 'fd') {
                for ($i = 0; $i < 4; $i++) {
                    if ($t[$i] === $origin[$i]) { continue; }
                    $tt = $t;
                    $tt[$i] += ($t[$i] > $origin[$i]) ? -1 : 1;
                    if (self::isValidEdit($origin, $tt, 'fd', $editMode) && self::isFlip($tt, $baseSig, $alpha)) {
                        $t = $tt; $bestD--; $improved = true; break;
                    }
                }
                if ($improved) { continue; }
                for ($i = 0; $i < 4 && !$improved; $i++) {
                    if ($t[$i] === $origin[$i]) { continue; }
                    $si = ($t[$i] > $origin[$i]) ? -1 : 1;
                    for ($j = $i; $j < 4 && !$improved; $j++) {
                        if ($t[$j] === $origin[$j]) { continue; }
                        if ($i === $j && abs($t[$i] - $origin[$i]) < 2) { continue; }
                        $sj = ($t[$j] > $origin[$j]) ? -1 : 1;
                        for ($k = 0; $k < 4 && !$improved; $k++) {
                            if ($k === $i || $k === $j) { continue; }
                            foreach (array(-1, 1) as $sk) {
                                $tt = $t;
                                $tt[$i] += $si; $tt[$j] += $sj; $tt[$k] += $sk;
                                if ($tt[$k] >= 0 && self::isValidEdit($origin, $tt, 'fd', $editMode)
                                    && self::metricDist($origin, $tt, 'fd') < $bestD
                                    && self::isFlip($tt, $baseSig, $alpha)) {
                                    $t = $tt; $bestD = self::metricDist($origin, $tt, 'fd');
                                    $improved = true; break;
                                }
                            }
                        }
                    }
                }
            } else {
                for ($pi = 0; $pi < 4 && !$improved; $pi++) {
                    if ($t[$pi] <= $origin[$pi]) { continue; }
                    for ($ni = 0; $ni < 4; $ni++) {
                        if ($t[$ni] >= $origin[$ni]) { continue; }
                        $tt = $t; $tt[$pi]--; $tt[$ni]++;
                        if (self::isFlip($tt, $baseSig, $alpha)) {
                            $t = $tt; $bestD = self::metricDist($origin, $tt, 'gfi');
                            $improved = true; break;
                        }
                    }
                }
            }
            if (!$improved) { break; }
        }

        return array(self::metricDist($origin, $t, $modeType), $t);
    }

    /** Inverse standard normal quantile (Acklam rational approximation) for arbitrary alpha. */
    private static function zCritical($alpha) {
        if (abs($alpha - 0.05) < 1e-12) {
            return 1.959963984540054;
        }
        // Bisect normalCdf(z) = 1 - alpha/2
        $target = 1.0 - 0.5 * $alpha;
        $lo = 0.0; $hi = 10.0;
        for ($i = 0; $i < 60; $i++) {
            $mid = 0.5 * ($lo + $hi);
            if (FisherEngine::normalCdf($mid) < $target) { $lo = $mid; } else { $hi = $mid; }
        }
        return 0.5 * ($lo + $hi);
    }

    private static function continuousPathSeed($origin, $modeType, $baseSig, $alpha, $editMode) {
        $zCrit = self::zCritical($alpha);
        $N0 = $origin[0] + $origin[1] + $origin[2] + $origin[3];
        list($z0, $_) = self::zAndGrad($origin[0], $origin[1], $origin[2], $origin[3]);
        $targets = $baseSig
            ? array(array(($z0 >= 0.0) ? 1.0 : -1.0, true))
            : array(array(1.0, false), array(-1.0, false));

        $best = null;
        foreach ($targets as $tgt) {
            $sign = $tgt[0]; $shrink = $tgt[1];
            $t = array((float)$origin[0], (float)$origin[1], (float)$origin[2], (float)$origin[3]);
            for ($iter = 0; $iter < 350; $iter++) {
                list($z, $g) = self::zAndGrad($t[0], $t[1], $t[2], $t[3]);
                $signedZ = $sign * $z;
                if ($shrink) {
                    if ($signedZ <= $zCrit * 0.995) { break; }
                    $gap = $signedZ - $zCrit * 0.99;
                    $m = -$sign;
                } else {
                    if ($signedZ >= $zCrit * 1.005) { break; }
                    $gap = $zCrit * 1.01 - $signedZ;
                    $m = $sign;
                }
                $eff = array($m * $g[0], $m * $g[1], $m * $g[2], $m * $g[3]);

                if ($modeType === 'fd') {
                    $bestRate = -1.0; $bestI = -1; $bestS = 0;
                    for ($i = 0; $i < 4; $i++) {
                        if ($editMode !== 'del' && $eff[$i] > $bestRate) {
                            $bestRate = $eff[$i]; $bestI = $i; $bestS = 1;
                        }
                        if ($editMode !== 'add' && -$eff[$i] > $bestRate && $t[$i] > 1e-9) {
                            $bestRate = -$eff[$i]; $bestI = $i; $bestS = -1;
                        }
                    }
                    if ($bestI < 0 || $bestRate <= 1e-15) { break; }
                    $step = $gap / $bestRate;
                    $sumT = $t[0] + $t[1] + $t[2] + $t[3];
                    $cap = max(0.5, 0.05 * max(1.0, $sumT * 0.01 + abs($step)));
                    if ($step > $cap) { $step = $cap; }
                    if ($bestS < 0 && $step > $t[$bestI]) { $step = $t[$bestI]; }
                    $t[$bestI] += $bestS * $step;
                } else {
                    $bestRate = -1.0; $bSrc = -1; $bDst = -1;
                    for ($s = 0; $s < 4; $s++) {
                        if ($t[$s] <= 1e-9) { continue; }
                        for ($dst = 0; $dst < 4; $dst++) {
                            if ($s === $dst) { continue; }
                            $rate = $eff[$dst] - $eff[$s];
                            if ($rate > $bestRate) { $bestRate = $rate; $bSrc = $s; $bDst = $dst; }
                        }
                    }
                    if ($bSrc < 0 || $bestRate <= 1e-15) { break; }
                    $step = min($gap / $bestRate, $t[$bSrc]);
                    $cap = max(0.5, 0.15 * ($gap / $bestRate) + 0.5);
                    if ($step > $cap) { $step = $cap; }
                    if ($step > $t[$bSrc]) { $step = $t[$bSrc]; }
                    $t[$bSrc] -= $step; $t[$bDst] += $step;
                }
            }

            $ti = array(
                max(0, (int)round($t[0])), max(0, (int)round($t[1])),
                max(0, (int)round($t[2])), max(0, (int)round($t[3])),
            );
            if ($modeType === 'gfi') {
                $diff = $N0 - ($ti[0] + $ti[1] + $ti[2] + $ti[3]);
                if ($diff !== 0) {
                    $idx = 0;
                    for ($i = 1; $i < 4; $i++) {
                        if (($diff < 0 && $ti[$i] > $ti[$idx]) || ($diff > 0 && $ti[$i] < $ti[$idx])) {
                            $idx = $i;
                        }
                    }
                    $ti[$idx] = max(0, $ti[$idx] + $diff);
                }
            } elseif ($editMode === 'add') {
                for ($i = 0; $i < 4; $i++) { if ($ti[$i] < $origin[$i]) { $ti[$i] = $origin[$i]; } }
            } elseif ($editMode === 'del') {
                for ($i = 0; $i < 4; $i++) { if ($ti[$i] > $origin[$i]) { $ti[$i] = $origin[$i]; } }
            }

            if ($ti[0] + $ti[1] + $ti[2] + $ti[3] > 0) {
                $pol = self::repairAndPolish($origin, $ti, $modeType, $baseSig, $alpha, $editMode);
                if ($pol !== null && ($best === null || $pol[0] < $best[0])) {
                    $best = $pol;
                }
            }
        }
        return $best;
    }

    private static function fastIncumbent($origin, $modeType, $baseSig, $alpha, $editMode, $extraWitness) {
        $a0 = $origin[0]; $b0 = $origin[1]; $c0 = $origin[2]; $d0 = $origin[3];
        $N0 = $a0 + $b0 + $c0 + $d0;
        $bestD = null; $bestT = null; $bestSrc = null;

        $consider = function ($t, $src) use ($origin, $modeType, $baseSig, $alpha, $editMode, &$bestD, &$bestT, &$bestSrc) {
            if ($t === null || !self::isValidEdit($origin, $t, $modeType, $editMode)) { return; }
            $d = self::metricDist($origin, $t, $modeType);
            if ($bestD !== null && $d >= $bestD) { return; }
            if (self::isFlip($t, $baseSig, $alpha)) {
                $bestD = $d;
                $bestT = array((int)$t[0], (int)$t[1], (int)$t[2], (int)$t[3]);
                $bestSrc = $src;
            }
        };

        if ($extraWitness !== null) {
            $consider($extraWitness, 'GFI witness');
        }

        $seed = self::continuousPathSeed($origin, $modeType, $baseSig, $alpha, $editMode);
        if ($seed !== null) {
            $consider($seed[1], 'continuous relaxation + local polish');
        }

        if ($baseSig) {
            if ($modeType === 'gfi') {
                foreach (array(
                    array(0, 0, $a0 + $c0, $b0 + $d0),
                    array($a0 + $c0, $b0 + $d0, 0, 0),
                    array(0, $a0 + $b0, 0, $c0 + $d0),
                    array($a0 + $b0, 0, $c0 + $d0, 0),
                ) as $ct) {
                    $consider($ct, 'margin collapse');
                }
            } elseif ($editMode !== 'add') {
                foreach (array(
                    array(0, 0, $c0, $d0),
                    array($a0, $b0, 0, 0),
                    array(0, $b0, 0, $d0),
                    array($a0, 0, $c0, 0),
                ) as $ct) {
                    $consider($ct, 'margin deletion');
                }
            }
        } else {
            if ($modeType === 'gfi') {
                $ks = array_unique(array(
                    intdiv($N0, 2), intdiv($N0 + 1, 2),
                    min($N0, $a0 + $b0), min($N0, $a0 + $c0), max(0, $N0 - $d0),
                ));
                foreach ($ks as $k) {
                    if ($k >= 0 && $k <= $N0) {
                        $consider(array($k, 0, 0, $N0 - $k), 'complete separation');
                        $consider(array(0, $k, $N0 - $k, 0), 'complete separation');
                    }
                }
                if ($bestD === null && $N0 <= 50) {
                    for ($k = 1; $k < $N0; $k++) {
                        $consider(array($k, 0, 0, $N0 - $k), 'complete separation');
                        $consider(array(0, $k, $N0 - $k, 0), 'complete separation');
                    }
                }
            } elseif ($editMode !== 'del') {
                foreach (array(array(0, 3), array(1, 2)) as $pair) {
                    $i = $pair[0]; $j = $pair[1];
                    $cap = ($bestD !== null) ? min(self::NGFI_MAX_ADDITION, intdiv($bestD - 1, 2)) : self::NGFI_MAX_ADDITION;
                    $k = 1; $hit = null;
                    while ($k <= $cap) {
                        $tt = $origin; $tt[$i] += $k; $tt[$j] += $k;
                        if (self::isFlip($tt, $baseSig, $alpha)) { $hit = $k; break; }
                        $k *= 2;
                    }
                    if ($hit !== null) {
                        $lo = max(1, intdiv($hit, 2)); $hi = $hit;
                        while ($lo < $hi) {
                            $mid = intdiv($lo + $hi, 2);
                            $tt = $origin; $tt[$i] += $mid; $tt[$j] += $mid;
                            if (self::isFlip($tt, $baseSig, $alpha)) { $hi = $mid; } else { $lo = $mid + 1; }
                        }
                        $tt = $origin; $tt[$i] += $lo; $tt[$j] += $lo;
                        $consider($tt, 'diagonal additions');
                    }
                }
            } elseif ($editMode === 'del') {
                $consider(array($a0, 0, 0, $d0), 'complete-separation deletion');
                $consider(array(0, $b0, $c0, 0), 'complete-separation deletion');
            }
        }

        // O(log N) doubling + bisection along single rays
        if ($modeType === 'gfi') {
            for ($src = 0; $src < 4; $src++) {
                if ($origin[$src] <= 0) { continue; }
                for ($dst = 0; $dst < 4; $dst++) {
                    if ($src === $dst) { continue; }
                    $top = ($bestD === null) ? $origin[$src] : min($origin[$src], $bestD - 1);
                    if ($top <= 0) { continue; }
                    $k = 1; $hit = null;
                    while ($k <= $top) {
                        $tt = $origin; $tt[$src] -= $k; $tt[$dst] += $k;
                        if (self::isFlip($tt, $baseSig, $alpha)) { $hit = $k; break; }
                        $k *= 2;
                    }
                    if ($hit === null) {
                        $tt = $origin; $tt[$src] -= $top; $tt[$dst] += $top;
                        if (self::isFlip($tt, $baseSig, $alpha)) { $hit = $top; }
                    }
                    if ($hit !== null) {
                        $lo = max(1, intdiv($hit, 2)); $hi = $hit;
                        while ($lo < $hi) {
                            $mid = intdiv($lo + $hi, 2);
                            $tt = $origin; $tt[$src] -= $mid; $tt[$dst] += $mid;
                            if (self::isFlip($tt, $baseSig, $alpha)) { $hi = $mid; } else { $lo = $mid + 1; }
                        }
                        $tt = $origin; $tt[$src] -= $lo; $tt[$dst] += $lo;
                        $consider($tt, 'single transfer ray');
                    }
                }
            }
        } else {
            $signs = ($editMode === 'add')
                ? array(array(1, 'single-cell addition'))
                : (($editMode === 'del')
                    ? array(array(-1, 'single-cell deletion'))
                    : array(array(1, 'single-cell addition'), array(-1, 'single-cell deletion')));
            for ($cell = 0; $cell < 4; $cell++) {
                foreach ($signs as $sp) {
                    $sgn = $sp[0]; $lbl = $sp[1];
                    if ($sgn < 0 && $origin[$cell] <= 0) { continue; }
                    if ($bestD === null) {
                        $top = ($sgn > 0) ? self::NGFI_MAX_ADDITION : $origin[$cell];
                    } else {
                        $top = ($sgn > 0) ? ($bestD - 1) : min($origin[$cell], $bestD - 1);
                    }
                    if ($top <= 0) { continue; }
                    $k = 1; $hit = null;
                    while ($k <= $top) {
                        $tt = $origin; $tt[$cell] += $sgn * $k;
                        if ($tt[0] + $tt[1] + $tt[2] + $tt[3] > 0 && self::isFlip($tt, $baseSig, $alpha)) {
                            $hit = $k; break;
                        }
                        $k *= 2;
                    }
                    if ($hit === null && $top <= self::NGFI_MAX_ADDITION) {
                        $tt = $origin; $tt[$cell] += $sgn * $top;
                        if ($tt[0] + $tt[1] + $tt[2] + $tt[3] > 0 && self::isFlip($tt, $baseSig, $alpha)) {
                            $hit = $top;
                        }
                    }
                    if ($hit !== null) {
                        $lo = max(1, intdiv($hit, 2)); $hi = $hit;
                        while ($lo < $hi) {
                            $mid = intdiv($lo + $hi, 2);
                            $tt = $origin; $tt[$cell] += $sgn * $mid;
                            if ($tt[0] + $tt[1] + $tt[2] + $tt[3] > 0 && self::isFlip($tt, $baseSig, $alpha)) {
                                $hi = $mid;
                            } else {
                                $lo = $mid + 1;
                            }
                        }
                        $tt = $origin; $tt[$cell] += $sgn * $lo;
                        $consider($tt, $lbl);
                    }
                }
            }
        }

        if ($bestT !== null) {
            $pol = self::repairAndPolish($origin, $bestT, $modeType, $baseSig, $alpha, $editMode);
            if ($pol !== null && $pol[0] < $bestD) {
                $bestD = $pol[0]; $bestT = $pol[1]; $bestSrc = 'local polish';
            }
        }

        return array($bestD, $bestT, $bestSrc);
    }

    // ---- Point evaluation and refinement ----

    private static function evalPointMargin($origin, $w, $u, $v, $K, $baseSig, $alpha, $editMode) {
        $a0 = $origin[0]; $b0 = $origin[1]; $c0 = $origin[2]; $d0 = $origin[3];
        $N = $a0 + $b0 + $c0 + $d0 + $w;
        $R = $a0 + $b0 + $u;
        $C = $a0 + $c0 + $v;
        if ($N <= 0 || $R < 0 || $R > $N || $C < 0 || $C > $N) { return null; }
        if ($editMode === 'add' && ($w < 0 || $w > $K || $u < 0 || $u > $w || $v < 0 || $v > $w)) { return null; }
        if ($editMode === 'del' && ($w > 0 || -$w > $K || $u > 0 || $u < $w || $v > 0 || $v < $w)) { return null; }

        list($zlo, $zhi) = self::boxZBounds($w, $w, $u, $u, $v, $v, $K, $editMode);
        if ($zlo > $zhi) { return null; }
        $slo = max(0, $R + $C - $N);
        $shi = min($R, $C);
        $xlo = max($a0 + $zlo, $slo);
        $xhi = min($a0 + $zhi, $shi);
        if ($editMode === 'add') { $xlo = max($xlo, $a0); }
        elseif ($editMode === 'del') { $xhi = min($xhi, $a0); }
        if ($xlo > $xhi) { return null; }

        if ($baseSig) {
            $m = min(max(FisherEngine::mode($R, $C, $N), $slo), $shi);
            if ($m >= $xlo && $m <= $xhi) { return $m; }
            $x = min(max($m, $xlo), $xhi);
            return FisherEngine::acceptsMargins($x, $R, $C, $N, $alpha) ? $x : null;
        }
        if (!FisherEngine::acceptsMargins($xlo, $R, $C, $N, $alpha)) { return $xlo; }
        if ($xhi !== $xlo && !FisherEngine::acceptsMargins($xhi, $R, $C, $N, $alpha)) { return $xhi; }
        return null;
    }

    private static function refinePoint($origin, $w, $u, $v, $kLo, $kHi, $baseSig, $alpha, $editMode) {
        if ($editMode === 'add' || $editMode === 'del') {
            $kEx = abs($w);
            if ($kEx > $kHi) { return array(null, null); }
            $x = self::evalPointMargin($origin, $w, $u, $v, $kEx, $baseSig, $alpha, $editMode);
            if ($x === null) { return array(null, null); }
            $N = $origin[0] + $origin[1] + $origin[2] + $origin[3] + $w;
            $R = $origin[0] + $origin[1] + $u;
            $C = $origin[0] + $origin[2] + $v;
            return array($kEx, array($x, $R - $x, $C - $x, $N - $R - $C + $x));
        }
        $lo = $kLo; $hi = $kHi;
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi, 2);
            if (self::evalPointMargin($origin, $w, $u, $v, $mid, $baseSig, $alpha, $editMode) !== null) {
                $hi = $mid;
            } else {
                $lo = $mid + 1;
            }
        }
        $x = self::evalPointMargin($origin, $w, $u, $v, $lo, $baseSig, $alpha, $editMode);
        if ($x === null) { return array(null, null); }
        $N = $origin[0] + $origin[1] + $origin[2] + $origin[3] + $w;
        $R = $origin[0] + $origin[1] + $u;
        $C = $origin[0] + $origin[2] + $v;
        return array($lo, array($x, $R - $x, $C - $x, $N - $R - $C + $x));
    }

    // ---- Lightweight inline binary min-heap on L_box ----

    private static function heapPush(&$heap, $item) {
        $heap[] = $item;
        $i = count($heap) - 1;
        while ($i > 0) {
            $p = ($i - 1) >> 1;
            if ($heap[$p][0] <= $heap[$i][0]) { break; }
            $tmp = $heap[$p]; $heap[$p] = $heap[$i]; $heap[$i] = $tmp;
            $i = $p;
        }
    }

    private static function heapPop(&$heap) {
        $top = $heap[0];
        $last = array_pop($heap);
        $n = count($heap);
        if ($n > 0) {
            $heap[0] = $last;
            $i = 0;
            while (true) {
                $l = ($i << 1) + 1;
                if ($l >= $n) { break; }
                $r = $l + 1;
                $s = ($r < $n && $heap[$r][0] < $heap[$l][0]) ? $r : $l;
                if ($heap[$i][0] <= $heap[$s][0]) { break; }
                $tmp = $heap[$i]; $heap[$i] = $heap[$s]; $heap[$s] = $tmp;
                $i = $s;
            }
        }
        return $top;
    }

    /**
     * Solve GFI ('gfi') or FD/aFD/dFD ('fd', editMode 'all'|'add'|'del')
     * using fast continuous seeding + exact spatial branch-and-bound.
     */
    public static function solve($a, $b, $c, $d, $modeType, $alpha = 0.05, $timeLimit = 3.5,
                                 $editMode = 'all', $extraWitness = null) {
        $started = microtime(true);
        $origin = array((int)$a, (int)$b, (int)$c, (int)$d);
        $N0 = $origin[0] + $origin[1] + $origin[2] + $origin[3];
        $R0 = $origin[0] + $origin[1];
        $C0 = $origin[0] + $origin[2];

        $baseP = FisherEngine::fisherPMargins($origin[0], $R0, $C0, $N0);
        $baseSig = ($baseP < $alpha);

        list($bestD, $bestT, $bestSrc) = self::fastIncumbent(
            $origin, $modeType, $baseSig, $alpha, $editMode, $extraWitness
        );
        $incumbentD = $bestD;

        if ($bestD === null) {
            $noFlipCert = false;
            if ($modeType === 'gfi' && !$baseSig) {
                $noFlipCert = ($N0 <= 1)
                    ? true
                    : FisherEngine::acceptsMargins(intdiv($N0, 2), intdiv($N0, 2), intdiv($N0, 2), $N0, $alpha);
            } elseif ($modeType === 'fd' && $editMode === 'del' && $N0 <= 120) {
                $bestD = $N0;
            }
            if ($bestD === null) {
                return array(
                    'dist' => null, 'table' => null, 'certified' => $noFlipCert,
                    'lower_bound' => null, 'upper_bound' => null,
                    'incumbent' => null, 'incumbent_source' => null,
                    'nodes' => 0, 'leaves' => 0, 'pruned' => 0,
                    'elapsed_s' => microtime(true) - $started,
                    'base_p' => $baseP, 'base_sig' => $baseSig,
                );
            }
        }

        $kInit = ($modeType === 'gfi') ? (2 * $bestD - 2) : ($bestD - 1);
        if ($kInit < 1) {
            return array(
                'dist' => $bestT !== null ? (int)$bestD : null,
                'table' => $bestT, 'certified' => true,
                'lower_bound' => $bestT !== null ? (int)$bestD : null,
                'upper_bound' => $bestT !== null ? (int)$bestD : null,
                'incumbent' => $incumbentD, 'incumbent_source' => $bestSrc,
                'nodes' => 0, 'leaves' => 0, 'pruned' => 0,
                'elapsed_s' => microtime(true) - $started,
                'base_p' => $baseP, 'base_sig' => $baseSig,
            );
        }

        if ($modeType === 'gfi') {
            $wL0 = 0; $wU0 = 0;
            $uL0 = max(-$R0, -($bestD - 1)); $uU0 = min($N0 - $R0, $bestD - 1);
            $vL0 = max(-$C0, -($bestD - 1)); $vU0 = min($N0 - $C0, $bestD - 1);
        } elseif ($editMode === 'add') {
            $wL0 = 1; $wU0 = $kInit;
            $uL0 = 0; $uU0 = $kInit;
            $vL0 = 0; $vU0 = $kInit;
        } elseif ($editMode === 'del') {
            $maxDel = min($N0 - 1, $kInit);
            $wL0 = -$maxDel; $wU0 = -1;
            $uL0 = -min($R0, $maxDel); $uU0 = 0;
            $vL0 = -min($C0, $maxDel); $vU0 = 0;
        } else {
            $wL0 = max(-($N0 - 1), -$kInit); $wU0 = $kInit;
            $uL0 = max(-$R0, -$kInit); $uU0 = $kInit;
            $vL0 = max(-$C0, -$kInit); $vU0 = $kInit;
        }

        $heap = array();
        $initL = self::boxL1LowerBound($wL0, $wU0, $uL0, $uU0, $vL0, $vU0, $editMode);
        if ($wL0 <= $wU0 && $uL0 <= $uU0 && $vL0 <= $vU0 && $initL <= $kInit) {
            self::heapPush($heap, array($initL, $wL0, $wU0, $uL0, $uU0, $vL0, $vU0));
        }

        $nodes = 0; $leaves = 0; $pruned = 0;
        $aborted = false;
        $provenLbL1 = 0;
        $deadline = ($timeLimit !== null) ? ($started + $timeLimit) : null;

        while (!empty($heap)) {
            $box = self::heapPop($heap);
            $Lbox = $box[0];
            $wL = $box[1]; $wU = $box[2];
            $uL = $box[3]; $uU = $box[4];
            $vL = $box[5]; $vU = $box[6];

            $K = ($modeType === 'gfi') ? (2 * $bestD - 2) : ($bestD - 1);
            if ($Lbox > $K) {
                $provenLbL1 = $K + 1;
                break;
            }
            $provenLbL1 = $Lbox;

            $nodes++;
            if ($deadline !== null && ($nodes & 0xFF) === 0 && microtime(true) > $deadline) {
                $aborted = true;
                break;
            }

            if ($wL === $wU && $uL === $uU && $vL === $vU) {
                $leaves++;
                $x = self::evalPointMargin($origin, $wL, $uL, $vL, $K, $baseSig, $alpha, $editMode);
                if ($x !== null) {
                    list($kEx, $tab) = self::refinePoint($origin, $wL, $uL, $vL, $Lbox, $K, $baseSig, $alpha, $editMode);
                    if ($kEx !== null) {
                        $dNew = ($modeType === 'gfi') ? intdiv($kEx, 2) : $kEx;
                        if ($dNew < $bestD) {
                            $bestD = $dNew;
                            $bestT = $tab;
                            $bestSrc = 'branch-and-bound certification';
                        }
                    }
                }
                continue;
            }

            if (self::boxPrunable($origin, $wL, $wU, $uL, $uU, $vL, $vU, $K, $baseSig, $alpha, $editMode)) {
                $pruned++;
                continue;
            }

            $dw = $wU - $wL; $du = $uU - $uL; $dv = $vU - $vL;
            if ($dw >= $du && $dw >= $dv) {
                $mid = self::floorDiv($wL + $wU, 2);
                $children = array(
                    array($wL, $mid, $uL, $uU, $vL, $vU),
                    array($mid + 1, $wU, $uL, $uU, $vL, $vU),
                );
            } elseif ($du >= $dv) {
                $mid = self::floorDiv($uL + $uU, 2);
                $children = array(
                    array($wL, $wU, $uL, $mid, $vL, $vU),
                    array($wL, $wU, $mid + 1, $uU, $vL, $vU),
                );
            } else {
                $mid = self::floorDiv($vL + $vU, 2);
                $children = array(
                    array($wL, $wU, $uL, $uU, $vL, $mid),
                    array($wL, $wU, $uL, $uU, $mid + 1, $vU),
                );
            }

            foreach ($children as $ch) {
                $cL = self::boxL1LowerBound($ch[0], $ch[1], $ch[2], $ch[3], $ch[4], $ch[5], $editMode);
                if ($cL <= $K) {
                    self::heapPush($heap, array($cL, $ch[0], $ch[1], $ch[2], $ch[3], $ch[4], $ch[5]));
                }
            }
        }

        if (!$aborted && empty($heap)) {
            $provenLbL1 = ($modeType === 'gfi') ? (2 * $bestD) : $bestD;
        }

        $elapsed = microtime(true) - $started;
        if ($bestT === null) {
            return array(
                'dist' => null, 'table' => null, 'certified' => !$aborted,
                'lower_bound' => null, 'upper_bound' => null,
                'incumbent' => $incumbentD, 'incumbent_source' => $bestSrc,
                'nodes' => $nodes, 'leaves' => $leaves, 'pruned' => $pruned,
                'elapsed_s' => $elapsed, 'base_p' => $baseP, 'base_sig' => $baseSig,
            );
        }

        $lbVal = max(1, ($modeType === 'gfi') ? intdiv($provenLbL1, 2) : $provenLbL1);
        $lbVal = $aborted ? min($lbVal, (int)$bestD) : (int)$bestD;

        return array(
            'dist' => (int)$bestD,
            'table' => $bestT,
            'certified' => !$aborted,
            'lower_bound' => $lbVal,
            'upper_bound' => (int)$bestD,
            'incumbent' => $incumbentD,
            'incumbent_source' => $bestSrc,
            'nodes' => $nodes,
            'leaves' => $leaves,
            'pruned' => $pruned,
            'elapsed_s' => $elapsed,
            'base_p' => $baseP,
            'base_sig' => $baseSig,
        );
    }
}
