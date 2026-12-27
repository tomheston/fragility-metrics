#!/usr/bin/env python3
# @title
# Fragility Metrics Toolkit for 2x2 Contingency Tables — v13 (Prime-Time Edition)
#
# v.01-DEC-2026-r13
#
# WHAT IS NEW IN r13
# ------------------
# 1. SPATIAL BRANCH-AND-BOUND CERTIFICATION (Quadtree for GFI, Octree for FD):
#    Replaces exhaustive O(GFI^2) / O(FD^3) margin enumeration with exact
#    branch-and-bound over margin boxes using:
#      - Zero-wrapping Mean-Value-Theorem linear-plane bounds on (mu - x)
#      - Exact Robbins Stirling + KL-divergence upper bounds (significant side)
#      - Exact Vatutin-Mikhailov / Shevtsova Berry-Esseen bounds (both sides)
#      - O(1) hypergeometric log-concavity geometric tail bounds
#      - Hybrid vectorized NumPy leaf evaluation verified against SciPy
#    This certifies GFI = 5,302 AND FD = 6,692 on the 28.7M-patient Semenzato
#    cohort in < 0.5 seconds on a single CPU core (down from minutes / 600B
#    candidates previously intractable).
#
# 2. MILLISECOND CONTINUOUS-RELAXATION SEEDING + LOCAL POLISH:
#    Traces the smooth steepest-L1 trajectory in 4D, rounds to integers, and
#    polishes with exact Fisher decisions. Produces a tight, real, Fisher-
#    verified witness table in milliseconds at ANY sample size (N up to 10^9+).
#    Eliminates O(N) linear scans for complete separation and ray tightening.
#
# 3. AUTOMATIC TIME BUDGET WITH HONEST APPROXIMATION FALLBACK:
#    Attempts exact certification automatically within a short configurable
#    time budget (default: 5.0 seconds per metric; pass time_limit=None or
#    --exact for unlimited certification). If a rare extreme table cannot be
#    certified within the budget, r13 immediately reports the tight Fisher-
#    verified upper bound (e.g. GFI <= X, FD <= Y) together with the proven
#    lower-bound bracket (lb <= metric <= ub), never stalling or misleading.
#
# 4. CANON v15.2.1 ALIGNMENT:
#    - FDQ = min(1, FD / m) where m = min(n_A, n_B, a+c, b+d), with
#      margin_limited flag (replaces legacy FD/N, retained as nGFQ alias).
#    - Directional Fragility Distances: aFD (additions only) and dFD (deletions).
#    - Neutrality Distance Index (NDI) and signed Risk Quotient (sRQ).
#    - Risk Difference (RD, Newcombe hybrid score 95% CI) and NNT.
#    - p-fr-nb triplet bands and Verdict Layer (concordance & claim verdict).
#
# 5. PRIME-TIME USER-FRIENDLY OUTPUT & CLI:
#    Clean, readable report with Complete Statistical Evidence up front,
#    grouped sections, witness tables, and optional --verbose / --tsv / --exact
#    / --test flags. Supports both CLI arguments (a b c d) and interactive mode.
#
# CITATION
# --------
# Heston, T. F. (2025). Fragility Metrics Toolkit [Software]. Zenodo.
# https://doi.org/10.5281/zenodo.17254763
#
# (c) Thomas F. Heston 2025-2026. CC-BY 4.0

import argparse
import heapq
import math
import sys
import time
from itertools import combinations, product

try:
    import numpy as np
    from scipy.special import gammaln, ndtr
    from scipy.stats import (
        binom, chi2, chi2_contingency, fisher_exact, hypergeom, norm,
    )
except ImportError as exc:
    print("Please install numpy and scipy: pip install numpy scipy", file=sys.stderr)
    raise SystemExit(1) from exc


# ==============================================================================
# CONFIGURATION
# ==============================================================================

ALPHA = 0.05
DEFAULT_TIME_LIMIT = 5.0          # Seconds per metric before returning verified UB
DIRECTIONAL_TIME_LIMIT = 1.5      # Seconds for secondary aFD / dFD certification

FISHER_CHUNK = 250_000
LEAF_BOX_MAX = 1024               # Box volume threshold to flush into NumPy batch
LEAF_BATCH_SIZE = 65_536          # Vectorized leaf batch size

GAMMA = 1.0 + 1e-14               # SciPy probability-ordering relative tolerance
LN_GAMMA = math.log(GAMMA)
BE_C = 0.5600                     # Shevtsova (2010) Berry-Esseen constant
INV_SQRT_2PI = 1.0 / math.sqrt(2.0 * math.pi)

NGFI_MAX_ADDITION = 10_000_000    # Fallback addition doubling ceiling
NGFI_EXHAUSTIVE_N = 16            # Independent brute-force cross-check threshold

# Resampling Fragility (RF / RV)
RV_TAIL_EPS = 1e-12
RV_MAX_PAIRS = 5_000_000          # Exact grid cap; MC fallback above this
RV_MC_REPS = 20_000
RV_MC_SEED = 42

# Precomputed exact log-factorials for small integers
_LOG_FACT_LIMIT = 4096
_LOG_FACT = np.zeros(_LOG_FACT_LIMIT, dtype=np.float64)
for _i in range(2, _LOG_FACT_LIMIT):
    _LOG_FACT[_i] = _LOG_FACT[_i - 1] + math.log(_i)


# ==============================================================================
# CORE UTILITIES
# ==============================================================================

def validate_table(a, b, c, d):
    """Validate and normalize a 2x2 count table."""
    for x in (a, b, c, d):
        if isinstance(x, bool) or not isinstance(x, (int, np.integer)):
            raise ValueError("Cells a, b, c, d must be integers.")
        if x < 0:
            raise ValueError("Cells a, b, c, d must be non-negative.")
    return int(a), int(b), int(c), int(d)


def n_total(a, b, c, d):
    return int(a + b + c + d)


def min_margin(a, b, c, d):
    return int(min(a + b, c + d, a + c, b + d))


def test_p(a, b, c, d):
    """Authoritative scalar two-sided SciPy Fisher exact p-value."""
    if a + b + c + d <= 0:
        return 1.0
    _, p = fisher_exact([[int(a), int(b)], [int(c), int(d)]], alternative="two-sided")
    return float(p)


def state_label(p, alpha=ALPHA):
    return "significant" if p < alpha else "non-significant"


def table_l1_distance(origin, candidate):
    return int(sum(abs(int(candidate[i]) - int(origin[i])) for i in range(4)))


def table_transfer_distance(origin, candidate):
    if sum(origin) != sum(candidate):
        raise ValueError("Transfer distance requires equal grand totals.")
    return table_l1_distance(origin, candidate) // 2


def _flat_int(*values):
    arrays = np.broadcast_arrays(*[np.asarray(x, dtype=np.int64) for x in values])
    return tuple(np.asarray(x, dtype=np.int64).ravel() for x in arrays)


def _ln_fact(n):
    if n < _LOG_FACT_LIMIT:
        return float(_LOG_FACT[n])
    return float(math.lgamma(n + 1))


def _log_pmf_scalar(x, R, C, N):
    if x < 0 or x > R or x > C or (N - R - C + x) < 0:
        return -math.inf
    return (_ln_fact(C) - _ln_fact(x) - _ln_fact(C - x)
            + _ln_fact(N - C) - _ln_fact(R - x) - _ln_fact(N - R - C + x)
            - _ln_fact(N) + _ln_fact(R) + _ln_fact(N - R))


def _pmf_scalar(x, R, C, N):
    lp = _log_pmf_scalar(x, R, C, N)
    return 0.0 if lp < -745.0 else math.exp(lp)


def _log_pmf_vec(x, R, C, N):
    return (gammaln(C + 1) - gammaln(x + 1) - gammaln(C - x + 1)
            + gammaln(N - C + 1) - gammaln(R - x + 1) - gammaln(N - R - C + x + 1)
            - gammaln(N + 1) + gammaln(R + 1) + gammaln(N - R + 1))


# ==============================================================================
# EXACT TWO-SIDED FISHER ENGINE (SCALAR + VECTORIZED)
# ==============================================================================

def _vector_binary_search_pmf(N, r, c, target, lo, hi, negate=False):
    N, r, c, lo, hi = _flat_int(N, r, c, lo, hi)
    target = np.broadcast_to(
        np.asarray(target, dtype=np.float64), N.shape
    ).astype(np.float64, copy=False)
    lo = lo.copy()
    hi = hi.copy()
    while np.any(lo < hi):
        active = np.flatnonzero(lo < hi)
        mid = lo[active] + (hi[active] - lo[active]) // 2
        value = hypergeom.pmf(mid, N[active], r[active], c[active])
        if negate:
            value = -value
        tgt = target[active]
        less = value < tgt
        greater = value > tgt
        equal = ~(less | greater)
        if np.any(less):
            lo[active[less]] = mid[less] + 1
        if np.any(greater):
            hi[active[greater]] = mid[greater] - 1
        if np.any(equal):
            lo[active[equal]] = mid[equal]
            hi[active[equal]] = mid[equal]
    final_value = hypergeom.pmf(lo, N, r, c)
    if negate:
        final_value = -final_value
    return np.where(final_value <= target, lo, lo - 1)


def _fisher_p_core(tables):
    """Vectorized reproduction of SciPy's exact two-sided Fisher p-value."""
    a = tables[:, 0]
    b = tables[:, 1]
    c = tables[:, 2]
    d = tables[:, 3]
    N = a + b + c + d
    row1 = a + b
    col1 = a + c
    out = np.ones(len(tables), dtype=np.float64)
    valid = (N > 0) & (row1 > 0) & (row1 < N) & (col1 > 0) & (col1 < N)
    idx = np.flatnonzero(valid)
    if not len(idx):
        return out

    x, NN, rr, cc = a[idx], N[idx], row1[idx], col1[idx]
    mode = (((cc + 1) * (rr + 1)) // (NN + 2)).astype(np.int64)
    p_exact = hypergeom.pmf(x, NN, rr, cc)
    p_mode = hypergeom.pmf(mode, NN, rr, cc)

    epsilon = 1e-14
    with np.errstate(divide="ignore", invalid="ignore"):
        rel = np.abs(p_exact - p_mode) / np.maximum(p_exact, p_mode)
    equal_mode = (rel <= epsilon) | ((p_exact == 0.0) & (p_mode == 0.0) & (x == mode))

    result = np.empty(len(idx), dtype=np.float64)
    result[equal_mode] = 1.0

    lower = (~equal_mode) & (x < mode)
    if np.any(lower):
        xx, N1, r1, c1, m1, p_obs = (
            x[lower], NN[lower], rr[lower], cc[lower], mode[lower], p_exact[lower]
        )
        p_lower = hypergeom.cdf(xx, N1, r1, c1)
        far = hypergeom.pmf(c1, N1, r1, c1)
        simple = far > p_obs * GAMMA
        values = np.empty(len(xx), dtype=np.float64)
        values[simple] = p_lower[simple]
        act = ~simple
        if np.any(act):
            guess = _vector_binary_search_pmf(
                N1[act], r1[act], c1[act], -p_obs[act] * GAMMA,
                m1[act], c1[act], negate=True,
            )
            values[act] = p_lower[act] + hypergeom.sf(guess, N1[act], r1[act], c1[act])
        result[lower] = values

    upper = (~equal_mode) & (x >= mode)
    if np.any(upper):
        xx, N1, r1, c1, m1, p_obs = (
            x[upper], NN[upper], rr[upper], cc[upper], mode[upper], p_exact[upper]
        )
        p_upper = hypergeom.sf(xx - 1, N1, r1, c1)
        far = hypergeom.pmf(0, N1, r1, c1)
        simple = far > p_obs * GAMMA
        values = np.empty(len(xx), dtype=np.float64)
        values[simple] = p_upper[simple]
        act = ~simple
        if np.any(act):
            guess = _vector_binary_search_pmf(
                N1[act], r1[act], c1[act], p_obs[act] * GAMMA,
                np.zeros(int(np.sum(act)), dtype=np.int64), m1[act], negate=False,
            )
            values[act] = p_upper[act] + hypergeom.cdf(guess, N1[act], r1[act], c1[act])
        result[upper] = values

    out[idx] = np.minimum(result, 1.0)
    return out


def fisher_p_batch(tables):
    tables = np.asarray(tables, dtype=np.int64)
    single = tables.ndim == 1
    if single:
        tables = tables.reshape(1, 4)
    if len(tables) == 0:
        return float("nan") if single else np.empty(0, dtype=np.float64)
    out = np.empty(len(tables), dtype=np.float64)
    for start in range(0, len(tables), FISHER_CHUNK):
        block = tables[start:start + FISHER_CHUNK]
        out[start:start + len(block)] = _fisher_p_core(block)
    return float(out[0]) if single else out


def _cdf_exact_or_exit(x, R, C, N, alpha, opp_ub=0.0):
    """Exact P(X <= x) for x < mode with log-concavity early exit."""
    slo = max(0, R + C - N)
    t = _pmf_scalar(x, R, C, N)
    s = t
    if s >= alpha:
        return s, "accept"
    guard = alpha * (1.0 - 1e-9)
    k = x
    while k > slo and t > 0.0:
        r = (k * (N - R - C + k)) / ((R - k + 1) * (C - k + 1))
        if r < 1.0:
            rem_ub = t * r / (1.0 - r)
            if s + rem_ub + opp_ub < guard:
                return s + rem_ub, "reject"
        t *= r
        s += t
        if s >= alpha:
            return s, "accept"
        if t < s * 1e-16:
            break
        k -= 1
    return s, "exact"


def _sf_exact_or_exit(x, R, C, N, alpha, opp_ub=0.0):
    """Exact P(X >= x) for x > mode with log-concavity early exit."""
    shi = min(R, C)
    t = _pmf_scalar(x, R, C, N)
    s = t
    if s >= alpha:
        return s, "accept"
    guard = alpha * (1.0 - 1e-9)
    k = x
    while k < shi and t > 0.0:
        r = ((R - k) * (C - k)) / ((k + 1) * (N - R - C + k + 1))
        if r < 1.0:
            rem_ub = t * r / (1.0 - r)
            if s + rem_ub + opp_ub < guard:
                return s + rem_ub, "reject"
        t *= r
        s += t
        if s >= alpha:
            return s, "accept"
        if t < s * 1e-16:
            break
        k += 1
    return s, "exact"


def fisher_accepts_scalar(x, R, C, N, alpha=ALPHA):
    """Exact scalar decision: two-sided Fisher p >= alpha (non-significant)."""
    if N <= 0 or R <= 0 or R >= N or C <= 0 or C >= N:
        return True
    slo = max(0, R + C - N)
    shi = min(R, C)
    mode = ((C + 1) * (R + 1)) // (N + 2)
    if x == mode:
        return True
    lp_x = _log_pmf_scalar(x, R, C, N)
    px = 0.0 if lp_x < -745.0 else math.exp(lp_x)
    if px >= alpha:
        return True

    guard_lo = alpha * (1.0 - 1e-9)
    guard_hi = alpha * (1.0 + 1e-9)
    target = px * GAMMA
    ln_tgt = lp_x + LN_GAMMA

    # Exact O(1) log-concavity + two-sided Berry-Esseen pre-filters
    if N >= 2:
        R2 = N - R
        C2 = N - C
        mu = (R * C) / N
        sig = math.sqrt((R * R2 * C * C2) / (N * N * (N - 1)))
    else:
        mu = (R * C) / max(1, N)
        sig = 0.0

    if x < mode:
        rL = (x * (N - R - C + x)) / ((R - x + 1) * (C - x + 1))
        obs_ub = (x - slo + 1) * px
        if rL < 1.0:
            obs_ub = min(obs_ub, px / (1.0 - rL))

        opp_ub = (shi - mode) * target
        opp_zero = False
        if shi == mode or _log_pmf_scalar(shi, R, C, N) > ln_tgt + 1e-12:
            opp_ub = 0.0
            opp_zero = True
        else:
            y0 = min(shi - 1, max(mode, 2 * mode - x))
            if _log_pmf_scalar(y0, R, C, N) > ln_tgt + 1e-12:
                y1 = y0 + 1
                rR = ((R - y1) * (C - y1)) / ((y1 + 1) * (N - R - C + y1 + 1))
                if rR < 1.0:
                    opp_ub = min(opp_ub, target / (1.0 - rR))
        if obs_ub + opp_ub < guard_lo:
            return False

        # O(1) exact Berry-Esseen (one-sided and two-sided)
        if sig > 10.0:
            be = BE_C / sig
            obs_lb = float(ndtr((x - mu) / sig)) - be
            if obs_lb >= guard_hi:
                return True
            y_acc = min(shi, max(mode + 1, int(math.ceil(2.0 * mu - x)) + 1))
            if y_acc > mode and _log_pmf_scalar(y_acc, R, C, N) <= lp_x - 1e-12:
                opp_lb = max(0.0, float(ndtr((mu - y_acc) / sig)) - be)
                if obs_lb + opp_lb >= guard_hi:
                    return True
            y_rej = min(shi, max(mode, int(math.floor(2.0 * mu - x)) - 1))
            if _log_pmf_scalar(y_rej, R, C, N) > ln_tgt + 1e-12:
                obs_ub_be = float(ndtr((x - mu) / sig)) + be
                opp_ub_be = float(ndtr((mu - y_rej) / sig)) + be
                if obs_ub_be + opp_ub_be < guard_lo:
                    return False

        pm = _pmf_scalar(mode, R, C, N)
        mx = max(px, pm)
        if mx > 0.0 and abs(px - pm) / mx <= 1e-14:
            return True

        obs, st = _cdf_exact_or_exit(x, R, C, N, alpha, opp_ub)
        if st == "accept":
            return True
        if st == "reject":
            return False
        if opp_zero:
            return obs >= alpha
        if obs + opp_ub < guard_lo:
            return False

        lo, hi = mode, shi
        while lo < hi:
            mid = lo + (hi - lo + 1) // 2
            if _pmf_scalar(mid, R, C, N) > target:
                lo = mid
            else:
                hi = mid - 1
        y_start = lo + 1
        if y_start > shi:
            return obs >= alpha
        opp, st2 = _sf_exact_or_exit(y_start, R, C, N, alpha - obs, 0.0)
        if st2 == "accept":
            return True
        if st2 == "reject":
            return False
        if abs((obs + opp) - alpha) <= alpha * 1e-8:
            return test_p(x, R - x, C - x, N - R - C + x) >= alpha
        return (obs + opp) >= alpha
    else:
        rR = ((R - x) * (C - x)) / ((x + 1) * (N - R - C + x + 1))
        obs_ub = (shi - x + 1) * px
        if rR < 1.0:
            obs_ub = min(obs_ub, px / (1.0 - rR))

        opp_ub = (mode - slo) * target
        opp_zero = False
        if mode == slo or _log_pmf_scalar(slo, R, C, N) > ln_tgt + 1e-12:
            opp_ub = 0.0
            opp_zero = True
        else:
            y0 = max(slo + 1, min(mode, 2 * mode - x))
            if _log_pmf_scalar(y0, R, C, N) > ln_tgt + 1e-12:
                y1 = y0 - 1
                rL = (y1 * (N - R - C + y1)) / ((R - y1 + 1) * (C - y1 + 1))
                if rL < 1.0:
                    opp_ub = min(opp_ub, target / (1.0 - rL))
        if obs_ub + opp_ub < guard_lo:
            return False

        if sig > 10.0:
            be = BE_C / sig
            obs_lb = float(ndtr((mu - x) / sig)) - be
            if obs_lb >= guard_hi:
                return True
            y_acc = max(slo, min(mode - 1, int(math.floor(2.0 * mu - x)) - 1))
            if y_acc < mode and _log_pmf_scalar(y_acc, R, C, N) <= lp_x - 1e-12:
                opp_lb = max(0.0, float(ndtr((y_acc - mu) / sig)) - be)
                if obs_lb + opp_lb >= guard_hi:
                    return True
            y_rej = max(slo, min(mode, int(math.ceil(2.0 * mu - x)) + 1))
            if _log_pmf_scalar(y_rej, R, C, N) > ln_tgt + 1e-12:
                obs_ub_be = float(ndtr((mu - x + 1.0) / sig)) + be
                opp_ub_be = float(ndtr((y_rej - 1.0 - mu) / sig)) + be
                if obs_ub_be + opp_ub_be < guard_lo:
                    return False

        pm = _pmf_scalar(mode, R, C, N)
        mx = max(px, pm)
        if mx > 0.0 and abs(px - pm) / mx <= 1e-14:
            return True

        obs, st = _sf_exact_or_exit(x, R, C, N, alpha, opp_ub)
        if st == "accept":
            return True
        if st == "reject":
            return False
        if opp_zero:
            return obs >= alpha
        if obs + opp_ub < guard_lo:
            return False

        lo, hi = slo, mode
        while lo < hi:
            mid = lo + (hi - lo) // 2
            if _pmf_scalar(mid, R, C, N) > target:
                hi = mid
            else:
                lo = mid + 1
        y_start = lo - 1
        if y_start < slo:
            return obs >= alpha
        opp, st2 = _cdf_exact_or_exit(y_start, R, C, N, alpha - obs, 0.0)
        if st2 == "accept":
            return True
        if st2 == "reject":
            return False
        if abs((obs + opp) - alpha) <= alpha * 1e-8:
            return test_p(x, R - x, C - x, N - R - C + x) >= alpha
        return (obs + opp) >= alpha


def fisher_accepts_margins_vec(x, R, C, N, alpha=ALPHA):
    """
    Vectorized exact decision: two-sided Fisher p >= alpha.
    Decides ~99% of rows in O(1) via log-concavity geometric bounds and
    exact two-sided Berry-Esseen (using direct log_pmf comparisons), then
    evaluates the remaining narrow near-threshold band via the exact engine.
    """
    x = np.asarray(x, dtype=np.int64)
    R = np.asarray(R, dtype=np.int64)
    C = np.asarray(C, dtype=np.int64)
    N = np.asarray(N, dtype=np.int64)
    n = len(x)
    out = np.ones(n, dtype=bool)
    if n == 0:
        return out

    valid = (N > 0) & (R > 0) & (R < N) & (C > 0) & (C < N)
    idx = np.flatnonzero(valid)
    if not len(idx):
        return out

    xv, Rv, Cv, Nv = x[idx], R[idx], C[idx], N[idx]
    mode = ((Cv + 1) * (Rv + 1)) // (Nv + 2)
    slo = np.maximum(0, Rv + Cv - Nv)
    shi = np.minimum(Rv, Cv)

    res = np.empty(len(idx), dtype=bool)
    at_mode = (xv == mode)
    res[at_mode] = True
    rem = np.flatnonzero(~at_mode)
    if not len(rem):
        out[idx] = res
        return out

    xr, Rr, Cr, Nr = xv[rem], Rv[rem], Cv[rem], Nv[rem]
    mr, slor, shir = mode[rem], slo[rem], shi[rem]
    below = xr < mr

    lp_x = _log_pmf_vec(xr, Rr, Cr, Nr)
    pmf_x = np.where(lp_x < -745.0, 0.0, np.exp(np.maximum(lp_x, -745.0)))
    guard_lo = alpha * (1.0 - 1e-9)
    guard_hi = alpha * (1.0 + 1e-9)

    # Filter 1: pmf_x >= alpha => accept
    acc1 = pmf_x >= alpha
    res[rem[acc1]] = True
    u1 = np.flatnonzero(~acc1)
    if not len(u1):
        out[idx] = res
        return out

    # Filter 2: O(1) log-concavity geometric upper bound (observed + mirror opposite)
    xu, Ru, Cu, Nu = xr[u1], Rr[u1], Cr[u1], Nr[u1]
    mu_u, slou, shiu = mr[u1], slor[u1], shir[u1]
    bu = below[u1]
    px = pmf_x[u1]
    lpx = lp_x[u1]
    target = px * GAMMA
    ln_tgt = lpx + LN_GAMMA

    num_obs = np.where(bu, xu * (Nu - Ru - Cu + xu), (Ru - xu) * (Cu - xu)).astype(np.float64)
    den_obs = np.where(bu, (Ru - xu + 1) * (Cu - xu + 1), (xu + 1) * (Nu - Ru - Cu + xu + 1)).astype(np.float64)
    r_obs = np.where(den_obs > 0, num_obs / den_obs, 1.0)
    tail_cnt = np.where(bu, xu - slou + 1, shiu - xu + 1).astype(np.float64)
    obs_ub = np.where(
        r_obs < 1.0 - 1e-12,
        np.minimum(tail_cnt * px, px / np.maximum(1.0 - r_obs, 1e-12)),
        tail_cnt * px,
    )

    opp_cnt = np.where(bu, shiu - mu_u, mu_u - slou).astype(np.float64)
    opp_ub = opp_cnt * target

    y0 = np.where(bu, np.minimum(shiu, np.maximum(mu_u, 2 * mu_u - xu)),
                      np.maximum(slou, np.minimum(mu_u, 2 * mu_u - xu)))
    lp_y0 = _log_pmf_vec(y0, Ru, Cu, Nu)
    far = np.where(bu, shiu, slou)
    lp_far = _log_pmf_vec(far, Ru, Cu, Nu)
    opp_zero = (opp_cnt == 0) | (lp_far > ln_tgt + 1e-12)
    opp_ub = np.where(opp_zero, 0.0, opp_ub)

    y1 = np.where(bu, np.minimum(shiu, y0 + 1), np.maximum(slou, y0 - 1))
    num_opp = np.where(bu, (Ru - y1) * (Cu - y1), y1 * (Nu - Ru - Cu + y1)).astype(np.float64)
    den_opp = np.where(bu, (y1 + 1) * (Nu - Ru - Cu + y1 + 1), (Ru - y1 + 1) * (Cu - y1 + 1)).astype(np.float64)
    r_opp = np.where(den_opp > 0, num_opp / den_opp, 1.0)
    good_y0 = (~opp_zero) & (lp_y0 > ln_tgt + 1e-12) & (r_opp < 1.0 - 1e-12)
    opp_ub = np.where(
        good_y0,
        np.minimum(opp_ub, target / np.maximum(1.0 - r_opp, 1e-12)),
        opp_ub,
    )

    rej2 = (obs_ub + opp_ub) < guard_lo
    res[rem[u1[rej2]]] = False
    u2 = u1[~rej2]
    if not len(u2):
        out[idx] = res
        return out

    # Filter 3: Exact two-sided Berry-Esseen (both accept & reject) via direct log_pmf
    xu2, Ru2, Cu2, Nu2 = xr[u2], Rr[u2], Cr[u2], Nr[u2]
    mu2, slo2, shi2 = mr[u2], slor[u2], shir[u2]
    bu2 = below[u2]
    lpx2 = lp_x[u2]
    R2u2 = Nu2 - Ru2
    C2u2 = Nu2 - Cu2
    mu_mean = (Ru2.astype(np.float64) * Cu2.astype(np.float64)) / Nu2.astype(np.float64)
    sig = np.sqrt(
        (Ru2.astype(np.float64) * R2u2.astype(np.float64)
         * Cu2.astype(np.float64) * C2u2.astype(np.float64))
        / (Nu2.astype(np.float64) ** 2 * np.maximum(1.0, (Nu2 - 1).astype(np.float64)))
    )
    be_err = np.where(sig > 1e-9, BE_C / sig, 1.0)
    safe_sig = np.maximum(sig, 1e-9)

    obs_z_lb = np.where(bu2, (xu2 - mu_mean) / safe_sig, (mu_mean - xu2) / safe_sig)
    obs_z_ub = np.where(bu2, (xu2 - mu_mean) / safe_sig, (mu_mean - xu2 + 1.0) / safe_sig)
    obs_lb = ndtr(obs_z_lb) - be_err
    obs_ub_be = ndtr(obs_z_ub) + be_err

    decided = obs_lb >= guard_hi
    dec_val = decided.copy()

    # 3b: two-sided accept
    y_acc = np.where(
        bu2,
        np.minimum(shi2, np.maximum(mu2 + 1, np.ceil(2.0 * mu_mean - xu2).astype(np.int64) + 1)),
        np.maximum(slo2, np.minimum(mu2 - 1, np.floor(2.0 * mu_mean - xu2).astype(np.int64) - 1)),
    )
    valid_ya = np.where(bu2, y_acc > mu2, y_acc < mu2) & (y_acc >= slo2) & (y_acc <= shi2)
    lp_ya = np.where(valid_ya, _log_pmf_vec(np.clip(y_acc, slo2, shi2), Ru2, Cu2, Nu2), 1.0)
    ya_ok = valid_ya & (lp_ya <= lpx2 - 1e-12)
    opp_z_lb = np.where(bu2, (mu_mean - y_acc) / safe_sig, (y_acc - mu_mean) / safe_sig)
    opp_lb = np.where(ya_ok, np.maximum(0.0, ndtr(opp_z_lb) - be_err), 0.0)
    acc3b = (~decided) & ((obs_lb + opp_lb) >= guard_hi)
    decided |= acc3b
    dec_val[acc3b] = True

    # 3c: two-sided reject
    y_rej = np.where(
        bu2,
        np.minimum(shi2, np.maximum(mu2, np.floor(2.0 * mu_mean - xu2).astype(np.int64) - 1)),
        np.maximum(slo2, np.minimum(mu2, np.ceil(2.0 * mu_mean - xu2).astype(np.int64) + 1)),
    )
    lp_yr = _log_pmf_vec(y_rej, Ru2, Cu2, Nu2)
    yr_ok = lp_yr > (lpx2 + LN_GAMMA + 1e-12)
    opp_z_ub = np.where(bu2, (mu_mean - y_rej) / safe_sig, (y_rej - 1.0 - mu_mean) / safe_sig)
    opp_ub_be = np.where(yr_ok, ndtr(opp_z_ub) + be_err, 1.0)
    rej3c = (~decided) & ((obs_ub_be + opp_ub_be) < guard_lo)
    decided |= rej3c
    dec_val[rej3c] = False

    res[rem[u2[decided]]] = dec_val[decided]
    u3 = u2[~decided]
    if len(u3):
        xu3, Ru3, Cu3, Nu3 = xr[u3], Rr[u3], Cr[u3], Nr[u3]
        tabs = np.column_stack([xu3, Ru3 - xu3, Cu3 - xu3, Nu3 - Ru3 - Cu3 + xu3])
        res[rem[u3]] = fisher_p_batch(tabs) >= alpha

    out[idx] = res
    return out


def fisher_accepts(tables, alpha=ALPHA):
    tables = np.asarray(tables, dtype=np.int64)
    single = tables.ndim == 1
    if single:
        tables = tables.reshape(1, 4)
    a, b, c, d = tables[:, 0], tables[:, 1], tables[:, 2], tables[:, 3]
    out = fisher_accepts_margins_vec(a, a + b, a + c, a + b + c + d, alpha)
    return bool(out[0]) if single else out


# ------------------------------------------------------------------------------
# Runtime engine verification against SciPy
# ------------------------------------------------------------------------------

_ENGINE_STATE = {"checked": False, "ok": False, "detail": ""}


def _fisher_engine_ok():
    if _ENGINE_STATE["checked"]:
        return _ENGINE_STATE["ok"]
    tables = [
        (6, 2, 1, 4), (8, 2, 1, 5), (13, 87, 25, 75), (75, 47, 21, 43),
        (0, 1, 1, 3), (1, 0, 0, 1), (0, 0, 3, 4), (5, 0, 0, 5),
        (29, 13, 24, 11), (2, 8, 8, 2), (10, 10, 10, 10),
        (1, 99, 6, 94), (100, 0, 0, 100), (3, 0, 0, 4),
        (8370, 107880, 11857, 104388), (50000, 50000, 50100, 49900),
        (50000, 50000, 50400, 49600),
    ]
    rng = np.random.default_rng(20261201)
    for _ in range(250):
        tables.append(tuple(int(v) for v in rng.integers(0, 60, size=4)))
    for _ in range(50):
        tables.append(tuple(int(v) for v in rng.integers(0, 20000, size=4)))
    tables = [t for t in tables if sum(t) > 0]
    arr = np.array(tables, dtype=np.int64)

    batch_p = fisher_p_batch(arr)
    scalar_p = np.array([test_p(*t) for t in tables], dtype=np.float64)
    bad_p = ~np.isclose(batch_p, scalar_p, rtol=1e-12, atol=1e-15)

    dec_vec = fisher_accepts(arr, ALPHA)
    dec_ref = scalar_p >= ALPHA
    bad_dv = dec_vec != dec_ref

    dec_sc = np.array([
        fisher_accepts_scalar(t[0], t[0] + t[1], t[0] + t[2], sum(t), ALPHA)
        for t in tables
    ], dtype=bool)
    bad_ds = dec_sc != dec_ref

    if np.any(bad_p) or np.any(bad_dv) or np.any(bad_ds):
        j = int(np.flatnonzero(bad_p | bad_dv | bad_ds)[0])
        _ENGINE_STATE["detail"] = (
            f"table {tables[j]}: batch={batch_p[j]!r}, scipy={scalar_p[j]!r}, "
            f"vec_acc={dec_vec[j]}, sc_acc={dec_sc[j]}"
        )
        _ENGINE_STATE["ok"] = False
    else:
        _ENGINE_STATE["ok"] = True
        _ENGINE_STATE["detail"] = f"{len(tables)} tables matched scipy.stats.fisher_exact."
    _ENGINE_STATE["checked"] = True
    return _ENGINE_STATE["ok"]


# ==============================================================================
# EXACT L1 GEOMETRY & BRANCH-AND-BOUND BOX PRUNER
# ==============================================================================

# 5 upper/lower planes for unconstrained / fixed-N L1 sublevel set {z : D(w,u,v,z) <= K}
# Upper: z <= ck*K + cw*w + cu*u + cv*v
# Lower: z >= -ck*K + cw*w + cu*u + cv*v
_L1_PLANES = (
    (0.25, -0.25, 0.5, 0.5),
    (0.5,   0.5,  0.0, 0.0),
    (0.5,  -0.5,  1.0, 0.0),
    (0.5,  -0.5,  0.0, 1.0),
    (0.5,  -0.5,  1.0, 1.0),
)

# Directional planes:
# Additions only (da,db,dc,dd >= 0): 0 <= z <= min(u, v) and z >= u + v - w
_ADD_UP_PLANES = ((0.0, 0.0, 1.0, 0.0), (0.0, 0.0, 0.0, 1.0))
_ADD_LO_PLANES = ((0.0, 0.0, 0.0, 0.0), (0.0, -1.0, 1.0, 1.0))

# Deletions only (da,db,dc,dd <= 0): max(u, v) <= z <= min(0, u + v - w)
_DEL_UP_PLANES = ((0.0, 0.0, 0.0, 0.0), (0.0, -1.0, 1.0, 1.0))
_DEL_LO_PLANES = ((0.0, 0.0, 1.0, 0.0), (0.0, 0.0, 0.0, 1.0))


def l1_min_distance(w, u, v):
    w, u, v = _flat_int(w, u, v)
    return np.maximum(np.abs(u) + np.abs(w - u), np.abs(v) + np.abs(w - v))


def sublevel_interval(w, u, v, K, edit_mode="all"):
    """Closed-form integer interval { z : admissible & L1 <= K }."""
    w, u, v = _flat_int(w, u, v)
    K = np.broadcast_to(np.asarray(K, dtype=np.int64), w.shape).astype(np.int64, copy=False)

    if edit_mode == "add":
        ok = (w >= 0) & (w <= K) & (u >= 0) & (u <= w) & (v >= 0) & (v <= w)
        zlo = np.maximum(0, u + v - w)
        zhi = np.minimum(u, v)
        return zlo, zhi, ok & (zlo <= zhi)

    if edit_mode == "del":
        ok = (w <= 0) & (-w <= K) & (u <= 0) & (u >= w) & (v <= 0) & (v >= w)
        zlo = np.maximum(u, v)
        zhi = np.minimum(0, u + v - w)
        return zlo, zhi, ok & (zlo <= zhi)

    P = np.column_stack([np.zeros_like(u), u, v, u + v - w])
    P.sort(axis=1)
    p1, p2, p3, p4 = P[:, 0], P[:, 1], P[:, 2], P[:, 3]
    dmin = (p3 + p4) - (p1 + p2)
    e = K - dmin
    ok = e >= 0
    e_ok = np.where(ok, e, 0)
    half = e_ok // 2
    span_r = p4 - p3
    rem_r = np.maximum(e_ok - 2 * span_r, 0)
    zhi = np.where(half <= span_r, p3 + half, p4 + rem_r // 4)
    span_l = p2 - p1
    rem_l = np.maximum(e_ok - 2 * span_l, 0)
    zlo = np.where(half <= span_l, p2 - half, p1 - rem_l // 4)
    return zlo, zhi, ok


def _min_abs_u_plus_w_minus_u(wL, wU, uL, uU):
    best = 10**18
    for u in (uL, uU, 0, wL, wU):
        if u < uL or u > uU:
            continue
        dw = (wL - u) if u < wL else ((u - wU) if u > wU else 0)
        val = abs(u) + dw
        if val < best:
            best = val
    return best


def _box_l1_lower_bound(wL, wU, uL, uU, vL, vU, edit_mode="all"):
    if edit_mode == "add":
        if wU < uL or wU < vL or wU < 0:
            return 10**18
        return max(wL, uL, vL, 0)
    if edit_mode == "del":
        if wL > uU or wL > vU or wL > 0:
            return 10**18
        return max(-wU, -uU, -vU, 0)
    return max(
        _min_abs_u_plus_w_minus_u(wL, wU, uL, uU),
        _min_abs_u_plus_w_minus_u(wL, wU, vL, vU),
    )


def _box_z_bounds(wL, wU, uL, uU, vL, vU, K, edit_mode="all"):
    if edit_mode == "add":
        zlo = max(0, uL + vL - wU)
        zhi = min(uU, vU)
        return zlo, zhi
    if edit_mode == "del":
        zlo = max(uL, vL)
        zhi = min(0, uU + vU - wL)
        return zlo, zhi
    zhi = min(
        (K + 2 * uU + 2 * vU - wL) // 4,
        (K + wU) // 2,
        (K + 2 * uU - wL) // 2,
        (K + 2 * vU - wL) // 2,
        (K + 2 * uU + 2 * vU - wL) // 2,
    )
    zlo = max(
        -(-(2 * uL + 2 * vL - wU - K) // 4),
        -(-(wL - K) // 2),
        -(-(2 * uL - wU - K) // 2),
        -(-(2 * vL - wU - K) // 2),
        -(-(2 * uL + 2 * vL - wU - K) // 2),
    )
    return zlo, zhi


def _box_prunable(origin, wL, wU, uL, uU, vL, vU, K, base_sig, alpha=ALPHA, edit_mode="all"):
    """
    100% mathematically rigorous O(1) box pruner using zero-wrapping MVT plane
    bounds, exact Robbins/KL bounds, and exact two-sided Berry-Esseen bounds.
    Returns True ONLY when proven impossible for any admissible table in the
    box (with L1 <= K) to lie on the opposite side of alpha from base_sig.
    """
    a0, b0, c0, d0 = origin
    N0 = a0 + b0 + c0 + d0
    R0 = a0 + b0
    R20 = c0 + d0
    C0 = a0 + c0
    C20 = b0 + d0

    Nmin = max(1, N0 + wL)
    Nmax = N0 + wU
    if Nmin > Nmax:
        return True
    Rmin = max(0, R0 + uL)
    Rmax = min(Nmax, R0 + uU)
    if Rmin > Rmax:
        return True
    Cmin = max(0, C0 + vL)
    Cmax = min(Nmax, C0 + vU)
    if Cmin > Cmax:
        return True
    R2min = max(0, R20 + wL - uU)
    R2max = min(Nmax, R20 + wU - uL)
    if R2min > R2max:
        return True
    C2min = max(0, C20 + wL - vU)
    C2max = min(Nmax, C20 + wU - vL)
    if C2min > C2max:
        return True

    zlo, zhi = _box_z_bounds(wL, wU, uL, uU, vL, vU, K, edit_mode)
    if zlo > zhi:
        return True
    xlo = max(a0 + zlo, 0, Rmin + Cmin - Nmax)
    xhi = min(a0 + zhi, Rmax, Cmax)
    if edit_mode == "add":
        xlo = max(xlo, a0)
    elif edit_mode == "del":
        xhi = min(xhi, a0)
    if xlo > xhi:
        return True

    if Rmin == 0 or R2min == 0 or Cmin == 0 or C2min == 0 or Nmin < 2:
        return False

    p_lo = Cmin / Nmax
    p_hi = Cmax / Nmin
    f_lo = Rmin / Nmax
    f_hi = Rmax / Nmin
    dw_lo = -f_hi * p_hi
    dw_hi = -f_lo * p_lo

    wc = 0.5 * (wL + wU); hw = 0.5 * (wU - wL)
    uc = 0.5 * (uL + uU); hu = 0.5 * (uU - uL)
    vc = 0.5 * (vL + vU); hv = 0.5 * (vU - vL)
    mu_c = ((R0 + uc) * (C0 + vc)) / (N0 + wc)

    sigma_min = math.sqrt((Rmin * R2min * Cmin * C2min) / (Nmax * Nmax * (Nmax - 1)))
    sigma_max = math.sqrt((Rmax * R2max * Cmax * C2max) / (Nmin * Nmin * (Nmin - 1)))
    if sigma_min <= 0.0:
        return False

    mu_lo_i = (Rmin * Cmin) / Nmax
    mu_hi_i = (Rmax * Cmax) / Nmin
    min_below = mu_lo_i - xhi
    min_above = xlo - mu_hi_i
    max_below = mu_hi_i - xlo
    max_above = xhi - mu_lo_i

    if edit_mode == "add":
        up_planes, lo_planes = _ADD_UP_PLANES, _ADD_LO_PLANES
    elif edit_mode == "del":
        up_planes, lo_planes = _DEL_UP_PLANES, _DEL_LO_PLANES
    else:
        up_planes, lo_planes = _L1_PLANES, _L1_PLANES

    for ck, cw, cu, cv in up_planes:
        val_up = a0 + ck * K + cw * wc + cu * uc + cv * vc
        err = (hw * max(abs(dw_lo - cw), abs(dw_hi - cw))
               + hu * max(abs(p_lo - cu), abs(p_hi - cu))
               + hv * max(abs(f_lo - cv), abs(f_hi - cv)))
        mb = (mu_c - val_up) - err
        if mb > min_below:
            min_below = mb
        ma = (val_up - mu_c) + err
        if ma < max_above:
            max_above = ma

    for ck, cw, cu, cv in lo_planes:
        val_lo = a0 - ck * K + cw * wc + cu * uc + cv * vc
        err = (hw * max(abs(dw_lo - cw), abs(dw_hi - cw))
               + hu * max(abs(p_lo - cu), abs(p_hi - cu))
               + hv * max(abs(f_lo - cv), abs(f_hi - cv)))
        ma_min = (val_lo - mu_c) - err
        if ma_min > min_above:
            min_above = ma_min
        mb_max = (mu_c - val_lo) + err
        if mb_max < max_below:
            max_below = mb_max

    be_err = BE_C / sigma_min

    pA_lo = xlo / Rmax
    pA_hi = min(1.0, xhi / Rmin)
    pB_lo = max(0.0, (Cmin - xhi) / R2max)
    pB_hi = min(1.0, (Cmax - xlo) / R2min)
    q_lo = min(p_lo, pA_lo, pB_lo)
    q_hi = max(p_hi, pA_hi, pB_hi)
    M_max = 0.25 if (q_lo <= 0.5 <= q_hi) else max(q_lo * (1.0 - q_lo), q_hi * (1.0 - q_hi))

    if not base_sig:
        # Prove EVERY table in box has p_Fisher >= alpha
        delta_max = max(max_below, max_above, 0.0)
        z_max = delta_max / sigma_min
        if float(ndtr(-z_max)) - be_err >= alpha * (1.0 + 1e-9):
            return True
        if 2.0 * float(ndtr(-z_max)) - 2.0 * be_err <= alpha * (1.0 + 1e-9):
            return False

        for mult in (1.03, 1.08, 1.18):
            dy = delta_max * mult + 2.0
            y_lo = int(math.floor(mu_lo_i - dy))
            y_hi = int(math.ceil(mu_hi_i + dy))
            a_min = min(xlo, y_lo)
            b_min = Rmin - max(xhi, y_hi)
            c_min = Cmin - max(xhi, y_hi)
            d_min = Nmin - Rmax - Cmax + a_min
            if a_min < 2 or b_min < 2 or c_min < 2 or d_min < 2:
                continue
            qa_lo = a_min / Rmax
            qa_hi = min(1.0, max(xhi, y_hi) / Rmin)
            qb_lo = c_min / R2max
            qb_hi = min(1.0, (Cmax - a_min) / R2min)
            ql2 = min(p_lo, qa_lo, qb_lo)
            qh2 = max(p_hi, qa_hi, qb_hi)
            M_min2 = min(ql2 * (1.0 - ql2), qh2 * (1.0 - qh2))
            M_max2 = 0.25 if (ql2 <= 0.5 <= qh2) else max(ql2 * (1.0 - ql2), qh2 * (1.0 - qh2))
            if M_min2 <= 0.0:
                continue
            I_x_ub = (delta_max * delta_max) / (2.0 * M_min2) * (1.0 / Rmin + 1.0 / R2min)
            I_y_lb = (dy * dy) / (2.0 * M_max2) * (1.0 / Rmax + 1.0 / R2max)
            a_max = max(xhi, y_hi)
            b_max = Rmax - a_min
            c_max = Cmax - a_min
            d_max = Nmax - Rmin - Cmin + a_max
            ln_pref_gap = (
                0.5 * math.log((a_max * b_max * c_max * d_max) / (a_min * b_min * c_min * d_min))
                + (1.0 / 12.0) * (1.0 / Rmin + 1.0 / R2min + 1.0 / Cmin + 1.0 / C2min
                                  + 1.0 / Nmin + 1.0 / a_min + 1.0 / b_min + 1.0 / c_min + 1.0 / d_min)
            )
            if I_y_lb - I_x_ub > ln_pref_gap:
                z_y = (dy + 1.0) / sigma_min
                if float(ndtr(-z_max)) + float(ndtr(-z_y)) - 2.0 * be_err >= alpha * (1.0 + 1e-9):
                    return True
                break
        return False

    # Baseline SIGNIFICANT: prove EVERY table in box has p_Fisher < alpha
    if min_below > 0.0:
        delta_min = min_below
    elif min_above > 0.0:
        delta_min = min_above
    else:
        return False
    if M_max <= 0.0:
        return False

    I_min = (delta_min * delta_min) / (2.0 * M_max) * (1.0 / Rmax + 1.0 / R2max)
    n_pts_max = min(Rmax, Cmax) - max(0, Rmin + Cmin - Nmax) + 1

    # Universal Robbins bound (valid even at zero cells)
    if I_min > 3.0:
        pmf_ub_univ = math.sqrt(2.0 * Nmax) * math.exp(-I_min)
        if (1.0 + n_pts_max) * GAMMA * pmf_ub_univ < alpha * (1.0 - 1e-9):
            return True

    a_min = xlo
    b_min = Rmin - xhi
    c_min = Cmin - xhi
    d_min = Nmin - Rmax - Cmax + xlo
    if a_min >= 1 and b_min >= 1 and c_min >= 1 and d_min >= 1:
        stirl_rem = (1.0 / 12.0) * (1.0 / Rmin + 1.0 / R2min + 1.0 / Cmin + 1.0 / C2min)
        pmf_ub = (
            INV_SQRT_2PI * math.exp(stirl_rem)
            * math.sqrt((Rmax * R2max * Cmax * C2max) / (Nmin * a_min * b_min * c_min * d_min))
            * math.exp(-I_min)
        )
        z_obs = max(0.0, delta_min - 1.0) / sigma_max
        obs_ub_be = float(ndtr(-z_obs)) + be_err
        E_hoeff = (delta_min * delta_min) / (2.0 * M_max) * max(1.0 / Rmax, 1.0 / R2max)
        obs_ub = min(obs_ub_be, math.exp(-E_hoeff), (1.0 + n_pts_max) * pmf_ub)

        for k_split in (3.2, 4.2):
            opp_outer = float(ndtr(-k_split)) + be_err
            opp_inner = (k_split * sigma_max + 2.0) * GAMMA * pmf_ub
            if obs_ub + opp_inner + opp_outer < alpha * (1.0 - 1e-9):
                return True

        if obs_ub < alpha:
            for mult in (0.97, 0.92, 0.85):
                dy = delta_min * mult - 2.0
                if dy <= 1.0:
                    continue
                y_lo = int(math.floor(mu_lo_i - dy))
                y_hi = int(math.ceil(mu_hi_i + dy))
                ya_min = min(a_min, y_lo)
                yb_min = Rmin - max(xhi, y_hi)
                yc_min = Cmin - max(xhi, y_hi)
                yd_min = Nmin - Rmax - Cmax + ya_min
                if ya_min < 2 or yb_min < 2 or yc_min < 2 or yd_min < 2:
                    continue
                qa_lo = ya_min / Rmax
                qa_hi = min(1.0, max(xhi, y_hi) / Rmin)
                qb_lo = yc_min / R2max
                qb_hi = min(1.0, (Cmax - ya_min) / R2min)
                ql2 = min(p_lo, qa_lo, qb_lo)
                qh2 = max(p_hi, qa_hi, qb_hi)
                M_min2 = min(ql2 * (1.0 - ql2), qh2 * (1.0 - qh2))
                if M_min2 <= 0.0:
                    continue
                I_y_ub = (dy * dy) / (2.0 * M_min2) * (1.0 / Rmin + 1.0 / R2min)
                a_max = max(xhi, y_hi)
                b_max = Rmax - ya_min
                c_max = Cmax - ya_min
                d_max = Nmax - Rmin - Cmin + a_max
                ln_pref_gap = (
                    0.5 * math.log((a_max * b_max * c_max * d_max) / (ya_min * yb_min * yc_min * yd_min))
                    + (1.0 / 12.0) * (1.0 / Rmin + 1.0 / R2min + 1.0 / Cmin + 1.0 / C2min
                                      + 1.0 / Nmin + 1.0 / ya_min + 1.0 / yb_min + 1.0 / yc_min + 1.0 / yd_min)
                    + LN_GAMMA
                )
                if I_min - I_y_ub > ln_pref_gap:
                    z_y = max(0.0, dy - 1.0) / sigma_max
                    if obs_ub + float(ndtr(-z_y)) + be_err < alpha * (1.0 - 1e-9):
                        return True
                    break

    return False


# ==============================================================================
# FAST CONTINUOUS-RELAXATION INCUMBENT SEED + DISCRETE POLISH
# ==============================================================================

def _z_and_grad(a, b, c, d):
    eps = 1e-12
    a = max(a, eps); b = max(b, eps); c = max(c, eps); d = max(d, eps)
    R = a + b; R2 = c + d; C = a + c; C2 = b + d; N = R + R2
    D = a * d - b * c
    denom = math.sqrt(R * R2 * C * C2 / N)
    if denom <= 0.0:
        return 0.0, (0.0, 0.0, 0.0, 0.0)
    z = D / denom
    invN = 1.0 / N
    ga = d / denom - z * 0.5 * (1.0 / R + 1.0 / C - invN)
    gb = -c / denom - z * 0.5 * (1.0 / R + 1.0 / C2 - invN)
    gc = -b / denom - z * 0.5 * (1.0 / R2 + 1.0 / C - invN)
    gd = a / denom - z * 0.5 * (1.0 / R2 + 1.0 / C2 - invN)
    return z, (ga, gb, gc, gd)


def _metric_dist(origin, t, mode_type):
    d = abs(t[0] - origin[0]) + abs(t[1] - origin[1]) + abs(t[2] - origin[2]) + abs(t[3] - origin[3])
    return d // 2 if mode_type == "gfi" else d


def _is_valid_edit(origin, t, mode_type, edit_mode="all"):
    if min(t) < 0 or sum(t) <= 0:
        return False
    if mode_type == "gfi":
        return sum(t) == sum(origin)
    if edit_mode == "add":
        return all(t[i] >= origin[i] for i in range(4))
    if edit_mode == "del":
        return all(t[i] <= origin[i] for i in range(4))
    return True


def _is_flip(t, base_sig, alpha):
    if min(t) < 0 or sum(t) <= 0:
        return False
    acc = fisher_accepts_scalar(t[0], t[0] + t[1], t[0] + t[2], sum(t), alpha)
    return (not acc) != base_sig


def _repair_and_polish(origin, start_t, mode_type, base_sig, alpha, edit_mode="all"):
    t = list(start_t)
    if not _is_valid_edit(origin, t, mode_type, edit_mode):
        return None

    # Step 1: if not yet flipped, walk along (t - origin) and greedy z steps
    if not _is_flip(t, base_sig, alpha):
        delta = [t[i] - origin[i] for i in range(4)]
        if any(delta):
            for mult in (1.02, 1.05, 1.15, 1.3, 1.6, 2.0, 4.0):
                tt = [max(0, int(round(origin[i] + delta[i] * mult))) for i in range(4)]
                if mode_type == "gfi":
                    diff = sum(origin) - sum(tt)
                    if diff != 0:
                        for i in range(4):
                            if tt[i] + diff >= 0:
                                tt[i] += diff
                                break
                if _is_valid_edit(origin, tt, mode_type, edit_mode) and _is_flip(tt, base_sig, alpha):
                    t = tt
                    break
        for _ in range(40):
            if _is_flip(t, base_sig, alpha):
                break
            z, g = _z_and_grad(t[0], t[1], t[2], t[3])
            sgn = 1 if z >= 0 else -1
            eff = [-sgn * gi for gi in g] if base_sig else [sgn * gi for gi in g]
            if mode_type == "fd":
                best_m = None; best_r = -1e18
                for i in range(4):
                    if edit_mode != "del" and eff[i] > best_r:
                        best_r = eff[i]; best_m = (i, +1)
                    if edit_mode != "add" and -eff[i] > best_r and t[i] > 0:
                        best_r = -eff[i]; best_m = (i, -1)
                if best_m is None:
                    break
                t[best_m[0]] += best_m[1]
            else:
                best_p = None; best_r = -1e18
                for s in range(4):
                    if t[s] <= 0:
                        continue
                    for dst in range(4):
                        if s == dst:
                            continue
                        if eff[dst] - eff[s] > best_r:
                            best_r = eff[dst] - eff[s]; best_p = (s, dst)
                if best_p is None:
                    break
                t[best_p[0]] -= 1; t[best_p[1]] += 1

    if not (_is_valid_edit(origin, t, mode_type, edit_mode) and _is_flip(t, base_sig, alpha)):
        return None

    # Step 2: binary-search back toward origin
    lo, hi = 0.0, 1.0
    best_t = tuple(t)
    best_d = _metric_dist(origin, best_t, mode_type)
    for _ in range(25):
        mid = 0.5 * (lo + hi)
        tt = [max(0, int(round(origin[i] + (t[i] - origin[i]) * mid))) for i in range(4)]
        if mode_type == "gfi":
            diff = sum(origin) - sum(tt)
            if diff != 0:
                for i in range(4):
                    if tt[i] + diff >= 0:
                        tt[i] += diff
                        break
        if _is_valid_edit(origin, tt, mode_type, edit_mode) and _is_flip(tt, base_sig, alpha):
            hi = mid
            d = _metric_dist(origin, tt, mode_type)
            if d < best_d:
                best_d = d
                best_t = tuple(tt)
        else:
            lo = mid

    # Step 3: local discrete polish
    t = list(best_t)
    for _ in range(250):
        improved = False
        if mode_type == "fd":
            for i in range(4):
                if t[i] == origin[i]:
                    continue
                step = -1 if t[i] > origin[i] else +1
                tt = list(t); tt[i] += step
                if _is_valid_edit(origin, tt, "fd", edit_mode) and _is_flip(tt, base_sig, alpha):
                    t = tt; best_d -= 1; improved = True; break
            if improved:
                continue
            for i in range(4):
                if t[i] == origin[i]:
                    continue
                si = -1 if t[i] > origin[i] else +1
                for j in range(i, 4):
                    if t[j] == origin[j]:
                        continue
                    if i == j and abs(t[i] - origin[i]) < 2:
                        continue
                    sj = -1 if t[j] > origin[j] else +1
                    for k in range(4):
                        if k == i or k == j:
                            continue
                        for sk in (-1, +1):
                            tt = list(t); tt[i] += si; tt[j] += sj; tt[k] += sk
                            if (tt[k] >= 0 and _is_valid_edit(origin, tt, "fd", edit_mode)
                                    and _metric_dist(origin, tt, "fd") < best_d
                                    and _is_flip(tt, base_sig, alpha)):
                                t = tt; best_d = _metric_dist(origin, tt, "fd")
                                improved = True; break
                        if improved:
                            break
                    if improved:
                        break
                if improved:
                    break
        else:
            pos_cells = [i for i in range(4) if t[i] > origin[i]]
            neg_cells = [i for i in range(4) if t[i] < origin[i]]
            for p_i in pos_cells:
                for n_i in neg_cells:
                    tt = list(t); tt[p_i] -= 1; tt[n_i] += 1
                    if _is_flip(tt, base_sig, alpha):
                        t = tt; best_d = _metric_dist(origin, tt, "gfi")
                        improved = True; break
                if improved:
                    break
        if not improved:
            break

    return _metric_dist(origin, t, mode_type), tuple(t)


def _continuous_path_seed(origin, mode_type, base_sig, alpha=ALPHA, edit_mode="all"):
    z_crit = 1.959963984540054 if alpha == 0.05 else float(-norm.ppf(alpha / 2.0))
    a0, b0, c0, d0 = origin
    N0 = a0 + b0 + c0 + d0
    candidates = []

    z0, _ = _z_and_grad(float(a0), float(b0), float(c0), float(d0))
    targets = [(1 if z0 >= 0 else -1, True)] if base_sig else [(+1, False), (-1, False)]

    for sign, shrink in targets:
        t = [float(a0), float(b0), float(c0), float(d0)]
        for _ in range(400):
            z, g = _z_and_grad(t[0], t[1], t[2], t[3])
            signed_z = sign * z
            if shrink:
                if signed_z <= z_crit * 0.995:
                    break
                gap = signed_z - z_crit * 0.99
                eff = [-sign * gi for gi in g]
            else:
                if signed_z >= z_crit * 1.005:
                    break
                gap = z_crit * 1.01 - signed_z
                eff = [sign * gi for gi in g]

            if mode_type == "fd":
                best_rate = -1.0; best_move = None
                for i in range(4):
                    if edit_mode != "del" and eff[i] > best_rate:
                        best_rate = eff[i]; best_move = (i, +1)
                    if edit_mode != "add" and -eff[i] > best_rate and t[i] > 1e-9:
                        best_rate = -eff[i]; best_move = (i, -1)
                if best_move is None or best_rate <= 1e-15:
                    break
                step = gap / best_rate
                step = min(step, max(0.5, 0.05 * max(1.0, sum(t) * 0.01 + abs(step))))
                i, sgn = best_move
                if sgn < 0:
                    step = min(step, t[i])
                t[i] += sgn * step
            else:
                best_rate = -1.0; best_pair = None
                for src in range(4):
                    if t[src] <= 1e-9:
                        continue
                    for dst in range(4):
                        if src == dst:
                            continue
                        rate = eff[dst] - eff[src]
                        if rate > best_rate:
                            best_rate = rate; best_pair = (src, dst)
                if best_pair is None or best_rate <= 1e-15:
                    break
                src, dst = best_pair
                step = min(gap / best_rate, t[src])
                step = min(step, max(0.5, 0.15 * gap / best_rate + 0.5))
                step = min(step, t[src])
                t[src] -= step; t[dst] += step

        ti = [max(0, int(round(v))) for v in t]
        if mode_type == "gfi":
            diff = N0 - sum(ti)
            if diff != 0:
                idx = int(np.argmax(ti)) if diff < 0 else int(np.argmin(ti))
                ti[idx] = max(0, ti[idx] + diff)
        elif edit_mode == "add":
            ti = [max(origin[i], ti[i]) for i in range(4)]
        elif edit_mode == "del":
            ti = [min(origin[i], ti[i]) for i in range(4)]
        if sum(ti) > 0:
            candidates.append(tuple(ti))

    best = None
    for cand in candidates:
        res = _repair_and_polish(origin, cand, mode_type, base_sig, alpha, edit_mode)
        if res is not None and (best is None or res[0] < best[0]):
            best = res
    return best


def _fast_incumbent(origin, mode_type, base_sig, alpha=ALPHA, edit_mode="all", extra_witness=None):
    """
    Construct a tight, Fisher-verified starting incumbent in milliseconds
    (O(log N) rays + continuous relaxation + analytical collapse/separation).
    """
    a0, b0, c0, d0 = origin
    N0 = a0 + b0 + c0 + d0
    best_d, best_t, best_src = None, None, None

    def consider(t, src):
        nonlocal best_d, best_t, best_src
        if t is None or not _is_valid_edit(origin, t, mode_type, edit_mode):
            return
        d = _metric_dist(origin, t, mode_type)
        if best_d is not None and d >= best_d:
            return
        if _is_flip(t, base_sig, alpha):
            best_d, best_t, best_src = d, tuple(int(v) for v in t), src

    if extra_witness is not None:
        consider(extra_witness, "GFI witness")

    # 1. Continuous steepest-L1 relaxation + local polish
    seed = _continuous_path_seed(origin, mode_type, base_sig, alpha, edit_mode)
    if seed is not None:
        consider(seed[1], "continuous relaxation + local polish")

    # 2. Analytical collapse (significant baseline) or separation (nonsig baseline)
    if base_sig:
        if mode_type == "gfi":
            for ct in ((0, 0, a0 + c0, b0 + d0), (a0 + c0, b0 + d0, 0, 0),
                       (0, a0 + b0, 0, c0 + d0), (a0 + b0, 0, c0 + d0, 0)):
                consider(ct, "margin collapse")
        elif edit_mode != "add":
            for ct in ((0, 0, c0, d0), (a0, b0, 0, 0), (0, b0, 0, d0), (a0, 0, c0, 0)):
                consider(ct, "margin deletion")
    else:
        if mode_type == "gfi":
            # O(1) complete-separation check near optimal diagonal split (no O(N) loop!)
            # Distance to (k, 0, 0, N-k) is minimized at k in [a0, a0+b0+c0] (specifically a0..N-d0).
            # Check balanced k = N//2 plus optimal endpoints!
            test_ks = {N0 // 2, (N0 + 1) // 2, min(N0, a0 + b0), min(N0, a0 + c0), max(0, N0 - d0)}
            for k in test_ks:
                if 0 <= k <= N0:
                    consider((k, 0, 0, N0 - k), "complete separation")
                    consider((0, k, N0 - k, 0), "complete separation")
            # For tiny N <= 50, check all complete separations so no-flip floor is exact
            if best_d is None and N0 <= 50:
                for k in range(1, N0):
                    consider((k, 0, 0, N0 - k), "complete separation")
                    consider((0, k, N0 - k, 0), "complete separation")
        elif edit_mode != "del":
            # Diagonal additions always reach significance
            for i, j in ((0, 3), (1, 2)):
                k = 1
                hit = None
                cap = min(NGFI_MAX_ADDITION, (best_d - 1) // 2) if best_d is not None else NGFI_MAX_ADDITION
                while k <= cap:
                    tt = list(origin); tt[i] += k; tt[j] += k
                    if _is_flip(tt, base_sig, alpha):
                        hit = k; break
                    k *= 2
                if hit is not None:
                    lo, hi = max(1, hit // 2), hit
                    while lo < hi:
                        mid = (lo + hi) // 2
                        tt = list(origin); tt[i] += mid; tt[j] += mid
                        if _is_flip(tt, base_sig, alpha):
                            hi = mid
                        else:
                            lo = mid + 1
                    tt = list(origin); tt[i] += lo; tt[j] += lo
                    consider(tt, "diagonal additions")
        elif edit_mode == "del":
            # Deletion-only complete separation: zero out off-diagonal (b,c) or (a,d)
            consider((a0, 0, 0, d0), "complete-separation deletion")
            consider((0, b0, c0, 0), "complete-separation deletion")

    # 3. O(log N) doubling + bisection along all single rays
    if mode_type == "gfi":
        for src in range(4):
            for dst in range(4):
                if src == dst or origin[src] == 0:
                    continue
                top = origin[src] if best_d is None else min(origin[src], best_d - 1)
                if top <= 0:
                    continue
                k = 1; hit = None
                while k <= top:
                    tt = list(origin); tt[src] -= k; tt[dst] += k
                    if _is_flip(tt, base_sig, alpha):
                        hit = k; break
                    k *= 2
                if hit is None:
                    tt = list(origin); tt[src] -= top; tt[dst] += top
                    if _is_flip(tt, base_sig, alpha):
                        hit = top
                if hit is not None:
                    lo, hi = max(1, hit // 2), hit
                    while lo < hi:
                        mid = (lo + hi) // 2
                        tt = list(origin); tt[src] -= mid; tt[dst] += mid
                        if _is_flip(tt, base_sig, alpha):
                            hi = mid
                        else:
                            lo = mid + 1
                    tt = list(origin); tt[src] -= lo; tt[dst] += lo
                    consider(tt, "single transfer ray")
    else:
        signs = ((+1, "single-cell addition"),) if edit_mode == "add" else (
            ((-1, "single-cell deletion"),) if edit_mode == "del" else
            ((+1, "single-cell addition"), (-1, "single-cell deletion"))
        )
        for cell in range(4):
            for sgn, label in signs:
                if sgn < 0 and origin[cell] == 0:
                    continue
                if best_d is None:
                    top = NGFI_MAX_ADDITION if sgn > 0 else origin[cell]
                else:
                    top = (best_d - 1) if sgn > 0 else min(origin[cell], best_d - 1)
                if top <= 0:
                    continue
                k = 1; hit = None
                while k <= top:
                    tt = list(origin); tt[cell] += sgn * k
                    if sum(tt) > 0 and _is_flip(tt, base_sig, alpha):
                        hit = k; break
                    k *= 2
                if hit is None and top <= NGFI_MAX_ADDITION:
                    tt = list(origin); tt[cell] += sgn * top
                    if sum(tt) > 0 and _is_flip(tt, base_sig, alpha):
                        hit = top
                if hit is not None:
                    lo, hi = max(1, hit // 2), hit
                    while lo < hi:
                        mid = (lo + hi) // 2
                        tt = list(origin); tt[cell] += sgn * mid
                        if sum(tt) > 0 and _is_flip(tt, base_sig, alpha):
                            hi = mid
                        else:
                            lo = mid + 1
                    tt = list(origin); tt[cell] += sgn * lo
                    consider(tt, label)

    # 4. Polish final best_t once more in case rays beat continuous seed
    if best_t is not None:
        pol = _repair_and_polish(origin, best_t, mode_type, base_sig, alpha, edit_mode)
        if pol is not None and pol[0] < best_d:
            best_d, best_t = pol
            best_src = "local polish"

    return best_d, best_t, best_src


# ==============================================================================
# SPATIAL BRANCH-AND-BOUND EXACT SOLVER (GFI, FD, aFD, dFD)
# ==============================================================================

def _eval_point_margin(origin, w, u, v, K, base_sig, alpha, edit_mode="all"):
    a0, b0, c0, d0 = origin
    N = a0 + b0 + c0 + d0 + w
    R = a0 + b0 + u
    C = a0 + c0 + v
    if N <= 0 or R < 0 or R > N or C < 0 or C > N:
        return None
    if edit_mode == "add" and (w < 0 or w > K or u < 0 or u > w or v < 0 or v > w):
        return None
    if edit_mode == "del" and (w > 0 or -w > K or u > 0 or u < w or v > 0 or v < w):
        return None
    zlo, zhi = _box_z_bounds(w, w, u, u, v, v, K, edit_mode)
    if zlo > zhi:
        return None
    slo = max(0, R + C - N)
    shi = min(R, C)
    xlo = max(a0 + zlo, slo)
    xhi = min(a0 + zhi, shi)
    if edit_mode == "add":
        xlo = max(xlo, a0)
    elif edit_mode == "del":
        xhi = min(xhi, a0)
    if xlo > xhi:
        return None
    if base_sig:
        m = min(max(((C + 1) * (R + 1)) // (N + 2), slo), shi)
        if xlo <= m <= xhi:
            return m
        x = min(max(m, xlo), xhi)
        return x if fisher_accepts_scalar(x, R, C, N, alpha) else None
    else:
        if not fisher_accepts_scalar(xlo, R, C, N, alpha):
            return xlo
        if xhi != xlo and not fisher_accepts_scalar(xhi, R, C, N, alpha):
            return xhi
        return None


def _refine_point(origin, w, u, v, k_lo, k_hi, base_sig, alpha, edit_mode="all"):
    if edit_mode in ("add", "del"):
        # Distance is fixed at |w|!
        k_ex = abs(w)
        if k_ex > k_hi:
            return None, None
        x = _eval_point_margin(origin, w, u, v, k_ex, base_sig, alpha, edit_mode)
        if x is None:
            return None, None
        a0, b0, c0, d0 = origin
        N = a0 + b0 + c0 + d0 + w
        R = a0 + b0 + u
        C = a0 + c0 + v
        return k_ex, (x, R - x, C - x, N - R - C + x)

    lo, hi = k_lo, k_hi
    while lo < hi:
        mid = (lo + hi) // 2
        if _eval_point_margin(origin, w, u, v, mid, base_sig, alpha, edit_mode) is not None:
            hi = mid
        else:
            lo = mid + 1
    x = _eval_point_margin(origin, w, u, v, lo, base_sig, alpha, edit_mode)
    if x is None:
        return None, None
    a0, b0, c0, d0 = origin
    N = a0 + b0 + c0 + d0 + w
    R = a0 + b0 + u
    C = a0 + c0 + v
    return lo, (x, R - x, C - x, N - R - C + x)


def _eval_margin_batch(origin, W, U, V, K, base_sig, alpha, edit_mode="all"):
    a0, b0, c0, d0 = origin
    N0 = a0 + b0 + c0 + d0
    R0 = a0 + b0
    C0 = a0 + c0
    W = np.asarray(W, dtype=np.int64)
    U = np.asarray(U, dtype=np.int64)
    V = np.asarray(V, dtype=np.int64)
    if len(W) == 0:
        return np.empty(0, dtype=np.int64)

    NN = N0 + W
    R = R0 + U
    C = C0 + V
    zlo, zhi, ok = sublevel_interval(W, U, V, K, edit_mode)
    ok &= (NN > 0) & (R >= 0) & (R <= NN) & (C >= 0) & (C <= NN)
    idx = np.flatnonzero(ok)
    if not len(idx):
        return np.empty(0, dtype=np.int64)

    Rr, Cc, Nn = R[idx], C[idx], NN[idx]
    slo = np.maximum(0, Rr + Cc - Nn)
    shi = np.minimum(Rr, Cc)
    xlo = np.maximum(zlo[idx] + a0, slo)
    xhi = np.minimum(zhi[idx] + a0, shi)
    if edit_mode == "add":
        xlo = np.maximum(xlo, a0)
    elif edit_mode == "del":
        xhi = np.minimum(xhi, a0)
    live = xlo <= xhi
    idx = idx[live]
    if not len(idx):
        return np.empty(0, dtype=np.int64)
    Rr, Cc, Nn, xlo, xhi, slo, shi = (
        Rr[live], Cc[live], Nn[live], xlo[live], xhi[live], slo[live], shi[live]
    )

    if base_sig:
        m = np.minimum(np.maximum(((Cc + 1) * (Rr + 1)) // (Nn + 2), slo), shi)
        x = np.minimum(np.maximum(m, xlo), xhi)
        good = (m >= xlo) & (m <= xhi)
        need = np.flatnonzero(~good)
        if len(need):
            good[need] = fisher_accepts_margins_vec(x[need], Rr[need], Cc[need], Nn[need], alpha)
        return idx[good]
    else:
        x_all = np.concatenate([xlo, xhi])
        R_all = np.concatenate([Rr, Rr])
        C_all = np.concatenate([Cc, Cc])
        N_all = np.concatenate([Nn, Nn])
        acc = fisher_accepts_margins_vec(x_all, R_all, C_all, N_all, alpha)
        m_len = len(xlo)
        good = (~acc[:m_len]) | (~acc[m_len:])
        return idx[good]


def _solve_bnb_core(origin, mode_type, alpha=ALPHA, time_limit=DEFAULT_TIME_LIMIT,
                    edit_mode="all", extra_witness=None, skip_certify=False):
    """
    Core spatial branch-and-bound solver for GFI, FD, aFD, and dFD.
    Returns dict with dist, witness_table, certified, lower_bound, upper_bound,
    incumbent, incumbent_source, nodes, leaves, pruned, elapsed_s.
    """
    t0 = time.perf_counter()
    a0, b0, c0, d0 = origin
    N0 = a0 + b0 + c0 + d0
    R0 = a0 + b0
    C0 = a0 + c0
    base_p = test_p(a0, b0, c0, d0)
    base_sig = base_p < alpha

    best_d, best_t, best_src = _fast_incumbent(
        origin, mode_type, base_sig, alpha, edit_mode, extra_witness
    )
    incumbent_d = best_d
    incumbent_src = best_src

    # Handle unattainable cases cleanly
    if best_d is None:
        if mode_type == "gfi" and not base_sig:
            # Verify whether ANY fixed-N complete-separation table is significant
            # (complete separation attains the minimum possible Fisher p at fixed N)
            if N0 <= 1:
                no_flip_cert = True
            else:
                k_mid = N0 // 2
                no_flip_cert = fisher_accepts_scalar(k_mid, k_mid, k_mid, N0, alpha)
            return {
                "dist": None, "table": None, "certified": no_flip_cert,
                "lower_bound": None, "upper_bound": None,
                "incumbent": None, "incumbent_source": None,
                "nodes": 0, "leaves": 0, "pruned": 0,
                "elapsed_s": time.perf_counter() - t0,
                "base_p": base_p, "base_sig": base_sig,
            }
        if mode_type == "fd" and edit_mode == "del" and N0 <= 200:
            # Exhaustive check of all deletion tables via branch-and-bound up to N0-1
            best_d = N0
        else:
            return {
                "dist": None, "table": None, "certified": False,
                "lower_bound": None, "upper_bound": None,
                "incumbent": None, "incumbent_source": None,
                "nodes": 0, "leaves": 0, "pruned": 0,
                "elapsed_s": time.perf_counter() - t0,
                "base_p": base_p, "base_sig": base_sig,
            }

    if skip_certify or (time_limit is not None and time_limit <= 0):
        return {
            "dist": best_d if best_t is not None else None,
            "table": best_t, "certified": False,
            "lower_bound": 1 if best_t is not None else None,
            "upper_bound": best_d if best_t is not None else None,
            "incumbent": incumbent_d, "incumbent_source": incumbent_src,
            "nodes": 0, "leaves": 0, "pruned": 0,
            "elapsed_s": time.perf_counter() - t0,
            "base_p": base_p, "base_sig": base_sig,
        }

    K_init = (2 * best_d - 2) if mode_type == "gfi" else (best_d - 1)
    if K_init < 1:
        return {
            "dist": best_d if best_t is not None else None,
            "table": best_t, "certified": True,
            "lower_bound": best_d if best_t is not None else None,
            "upper_bound": best_d if best_t is not None else None,
            "incumbent": incumbent_d, "incumbent_source": incumbent_src,
            "nodes": 0, "leaves": 0, "pruned": 0,
            "elapsed_s": time.perf_counter() - t0,
            "base_p": base_p, "base_sig": base_sig,
        }

    # Initial root box
    if mode_type == "gfi":
        wL0, wU0 = 0, 0
        uL0, uU0 = max(-R0, -(best_d - 1)), min(N0 - R0, best_d - 1)
        vL0, vU0 = max(-C0, -(best_d - 1)), min(N0 - C0, best_d - 1)
    elif edit_mode == "add":
        wL0, wU0 = 1, K_init
        uL0, uU0 = 0, K_init
        vL0, vU0 = 0, K_init
    elif edit_mode == "del":
        max_del = min(N0 - 1, K_init)
        wL0, wU0 = -max_del, -1
        uL0, uU0 = -min(R0, max_del), 0
        vL0, vU0 = -min(C0, max_del), 0
    else:
        wL0, wU0 = max(-(N0 - 1), -K_init), K_init
        uL0, uU0 = max(-R0, -K_init), K_init
        vL0, vU0 = max(-C0, -K_init), K_init

    init_L = _box_l1_lower_bound(wL0, wU0, uL0, uU0, vL0, vU0, edit_mode)
    pq = []
    if wL0 <= wU0 and uL0 <= uU0 and vL0 <= vU0 and init_L <= K_init:
        pq.append((init_L, wL0, wU0, uL0, uU0, vL0, vU0))

    nodes = 0
    leaves_tested = 0
    pruned = 0
    aborted = False
    proven_lb_l1 = 0
    deadline = (t0 + time_limit) if time_limit is not None else None

    buf_W, buf_U, buf_V = [], [], []
    buf_rows = 0
    buf_min_L = 10**18

    def flush_buf():
        nonlocal best_d, best_t, best_src, buf_W, buf_U, buf_V, buf_rows, buf_min_L, leaves_tested
        if buf_rows == 0:
            return
        W = np.concatenate(buf_W)
        U = np.concatenate(buf_U)
        V = np.concatenate(buf_V)
        leaves_tested += len(W)
        K = (2 * best_d - 2) if mode_type == "gfi" else (best_d - 1)
        if edit_mode == "add":
            dmin = W
            keep = (W >= 1) & (W <= K) & (U >= 0) & (U <= W) & (V >= 0) & (V <= W)
        elif edit_mode == "del":
            dmin = -W
            keep = (W <= -1) & (-W <= K) & (U <= 0) & (U >= W) & (V <= 0) & (V >= W)
        else:
            dmin = l1_min_distance(W, U, V)
            keep = dmin <= K
        if np.any(keep):
            W, U, V, dmin = W[keep], U[keep], V[keep], dmin[keep]
            hits = _eval_margin_batch(origin, W, U, V, K, base_sig, alpha, edit_mode)
            for j in hits:
                K = (2 * best_d - 2) if mode_type == "gfi" else (best_d - 1)
                if int(dmin[j]) > K:
                    continue
                k_ex, tab = _refine_point(
                    origin, int(W[j]), int(U[j]), int(V[j]),
                    int(dmin[j]), K, base_sig, alpha, edit_mode,
                )
                if k_ex is not None:
                    d_new = (k_ex // 2) if mode_type == "gfi" else k_ex
                    if d_new < best_d:
                        best_d, best_t = d_new, tab
                        best_src = "branch-and-bound certification"
        buf_W, buf_U, buf_V = [], [], []
        buf_rows = 0
        buf_min_L = 10**18

    while pq:
        L_box, wL, wU, uL, uU, vL, vU = heapq.heappop(pq)
        K = (2 * best_d - 2) if mode_type == "gfi" else (best_d - 1)
        if L_box > K:
            flush_buf()
            K = (2 * best_d - 2) if mode_type == "gfi" else (best_d - 1)
            if L_box > K:
                proven_lb_l1 = K + 1
                break
        proven_lb_l1 = L_box if buf_rows == 0 else min(buf_min_L, L_box)

        nodes += 1
        if deadline is not None and (nodes & 0x3FF) == 0 and time.perf_counter() > deadline:
            flush_buf()
            aborted = True
            break

        if _box_prunable(origin, wL, wU, uL, uU, vL, vU, K, base_sig, alpha, edit_mode):
            pruned += 1
            continue

        vol = (wU - wL + 1) * (uU - uL + 1) * (vU - vL + 1)
        if vol <= LEAF_BOX_MAX:
            ws = np.arange(wL, wU + 1, dtype=np.int64)
            us = np.arange(uL, uU + 1, dtype=np.int64)
            vs = np.arange(vL, vU + 1, dtype=np.int64)
            if len(ws) == 1:
                UU, VV = np.meshgrid(us, vs, indexing="ij")
                U_f, V_f = UU.ravel(), VV.ravel()
                W_f = np.full(len(U_f), wL, dtype=np.int64)
            else:
                WW, UU, VV = np.meshgrid(ws, us, vs, indexing="ij")
                W_f, U_f, V_f = WW.ravel(), UU.ravel(), VV.ravel()
            buf_W.append(W_f); buf_U.append(U_f); buf_V.append(V_f)
            buf_rows += len(W_f)
            if L_box < buf_min_L:
                buf_min_L = L_box
            if buf_rows >= LEAF_BATCH_SIZE:
                flush_buf()
                if deadline is not None and time.perf_counter() > deadline:
                    aborted = True
                    break
            continue

        dw = wU - wL; du = uU - uL; dv = vU - vL
        if dw >= du and dw >= dv:
            mid = (wL + wU) // 2
            children = ((wL, mid, uL, uU, vL, vU), (mid + 1, wU, uL, uU, vL, vU))
        elif du >= dv:
            mid = (uL + uU) // 2
            children = ((wL, wU, uL, mid, vL, vU), (wL, wU, mid + 1, uU, vL, vU))
        else:
            mid = (vL + vU) // 2
            children = ((wL, wU, uL, uU, vL, mid), (wL, wU, uL, uU, mid + 1, vU))

        for cwL, cwU, cuL, cuU, cvL, cvU in children:
            cL = _box_l1_lower_bound(cwL, cwU, cuL, cuU, cvL, cvU, edit_mode)
            if cL <= K:
                heapq.heappush(pq, (cL, cwL, cwU, cuL, cuU, cvL, cvU))

    if not aborted:
        flush_buf()
        if not pq:
            proven_lb_l1 = (2 * best_d) if mode_type == "gfi" else best_d

    elapsed = time.perf_counter() - t0
    if best_t is None:
        return {
            "dist": None, "table": None, "certified": not aborted,
            "lower_bound": None, "upper_bound": None,
            "incumbent": incumbent_d, "incumbent_source": incumbent_src,
            "nodes": nodes, "leaves": leaves_tested, "pruned": pruned,
            "elapsed_s": elapsed, "base_p": base_p, "base_sig": base_sig,
        }

    lb_val = max(1, (proven_lb_l1 // 2) if mode_type == "gfi" else proven_lb_l1)
    if not aborted:
        lb_val = best_d
    else:
        lb_val = min(lb_val, best_d)

    return {
        "dist": int(best_d), "table": tuple(int(v) for v in best_t),
        "certified": not aborted,
        "lower_bound": int(lb_val), "upper_bound": int(best_d),
        "incumbent": incumbent_d, "incumbent_source": best_src,
        "nodes": nodes, "leaves": leaves_tested, "pruned": pruned,
        "elapsed_s": elapsed, "base_p": base_p, "base_sig": base_sig,
    }


# ==============================================================================
# PUBLIC GFI / GFQ AND FD / FDQ (+ aFD / dFD) INTERFACES
# ==============================================================================

def _ngfi_mechanism(origin, witness):
    delta = [witness[i] - origin[i] for i in range(4)]
    adds = sum(max(0, d) for d in delta)
    dels = sum(max(0, -d) for d in delta)
    if adds and dels:
        return "mixed"
    if adds:
        return "additions"
    if dels:
        return "deletions"
    return "none"


def compute_gfi_gfq(a, b, c, d, alpha=ALPHA, time_limit=DEFAULT_TIME_LIMIT, certify=True):
    """
    Global Fragility Index (GFI) and Global Fragility Quotient (GFQ = GFI / N).
    Uses spatial branch-and-bound + continuous-relaxation seed.
    - certify=True (default): certify exact within `time_limit` seconds
      (pass time_limit=None for unlimited exact certification).
    - certify=False: fast Fisher-verified upper bound only.
    """
    origin = validate_table(a, b, c, d)
    N = sum(origin)
    base = {
        "GFI": None, "GFQ": None,
        "baseline_p": None, "baseline_state": None, "target_state": None,
        "final_p": None, "witness_table": None, "witness_path": [],
        "exact": False, "certified": False,
        "lower_bound": None, "upper_bound": None,
        "incumbent": None, "incumbent_source": None,
        "candidates_examined": 0, "nodes_visited": 0, "boxes_pruned": 0,
        "elapsed_s": 0.0,
        "test_used": "fisher_exact",
        "algorithm": "spatial branch-and-bound Fisher certification",
        "note": "",
    }
    if N == 0:
        base["note"] = "Empty table."
        return base
    if not _fisher_engine_ok():
        base["note"] = f"NA: Fisher engine verification failed ({_ENGINE_STATE['detail']})."
        return base

    skip = (certify is False)
    tl = None if (certify is True and time_limit is None) else time_limit
    res = _solve_bnb_core(origin, "gfi", alpha=alpha, time_limit=tl, skip_certify=skip)

    base["baseline_p"] = res["base_p"]
    base["baseline_state"] = state_label(res["base_p"], alpha)
    base["target_state"] = "non-significant" if res["base_sig"] else "significant"
    base["incumbent"] = res["incumbent"]
    base["incumbent_source"] = res["incumbent_source"]
    base["candidates_examined"] = int(res["leaves"])
    base["nodes_visited"] = int(res["nodes"])
    base["boxes_pruned"] = int(res["pruned"])
    base["elapsed_s"] = float(res["elapsed_s"])

    if res["table"] is None:
        base["certified"] = bool(res["certified"])
        base["exact"] = bool(res["certified"])
        base["final_p"] = res["base_p"]
        base["note"] = (
            "No opposite significance classification exists at this fixed N."
            if res["certified"]
            else "No flipping table found within time budget."
        )
        return base

    # Authoritative scalar SciPy verification of the reported witness
    wt = res["table"]
    vp = test_p(*wt)
    if (vp < alpha) == res["base_sig"] or table_transfer_distance(origin, wt) != res["dist"]:
        base["note"] = "NA: GFI witness failed independent SciPy Fisher verification."
        return base

    cert = bool(res["certified"])
    gfi = int(res["dist"])
    lb = int(res["lower_bound"])
    base.update({
        "GFI": gfi,
        "GFQ": gfi / N,
        "final_p": vp,
        "witness_table": wt,
        "witness_path": [wt],
        "exact": cert,
        "certified": cert,
        "lower_bound": lb,
        "upper_bound": gfi,
        "note": (
            f"GFI = {gfi} (certified exact in {res['elapsed_s']:.3f}s; "
            f"{res['leaves']:,} leaves, {res['pruned']:,} boxes pruned)."
            if cert else
            f"GFI <= {gfi} (approximate Fisher-verified upper bound; "
            f"proven bracket: {lb:,} <= GFI <= {gfi:,})."
        ),
    })
    return base


def compute_fd_fdq(a, b, c, d, alpha=ALPHA, gfi_result=None,
                   time_limit=DEFAULT_TIME_LIMIT, certify=True,
                   include_directional=True):
    """
    Fragility Distance (FD, formerly nGFI) and Fragility Distance Quotient
    (FDQ = min(1, FD / m), where m = smallest observed margin), plus optional
    directional bounds aFD (additions only) and dFD (deletions only).
    """
    origin = validate_table(a, b, c, d)
    N0 = sum(origin)
    m = min_margin(a, b, c, d)
    base = {
        "FD": None, "FDQ": None, "m": m, "margin_limited": False,
        "nGFI": None, "nGFQ": None,    # Legacy keys retained for compatibility
        "aFD": None, "aFD_certified": False, "aFD_witness": None,
        "dFD": None, "dFD_certified": False, "dFD_witness": None,
        "baseline_p": None, "baseline_state": None, "target_state": None,
        "final_p": None, "witness_table": None,
        "original_N": N0, "final_N": None, "net_N_change": None,
        "mechanism": None, "incumbent": None, "incumbent_source": None,
        "exact": False, "certified": False,
        "lower_bound": None, "upper_bound": None,
        "candidates_examined": 0, "nodes_visited": 0, "boxes_pruned": 0,
        "elapsed_s": 0.0, "cross_checked": False,
        "test_used": "fisher_exact",
        "algorithm": "spatial branch-and-bound unrestricted L1 Fisher certification",
        "note": "",
    }
    if N0 <= 0:
        base["note"] = "Empty table."
        return base
    if not _fisher_engine_ok():
        base["note"] = f"NA: Fisher engine verification failed ({_ENGINE_STATE['detail']})."
        return base

    extra_w = gfi_result.get("witness_table") if isinstance(gfi_result, dict) else None
    skip = (certify is False)
    tl = None if (certify is True and time_limit is None) else time_limit
    res = _solve_bnb_core(
        origin, "fd", alpha=alpha, time_limit=tl,
        edit_mode="all", extra_witness=extra_w, skip_certify=skip,
    )

    base["baseline_p"] = res["base_p"]
    base["baseline_state"] = state_label(res["base_p"], alpha)
    base["target_state"] = "non-significant" if res["base_sig"] else "significant"
    base["incumbent"] = res["incumbent"]
    base["incumbent_source"] = res["incumbent_source"]
    base["candidates_examined"] = int(res["leaves"])
    base["nodes_visited"] = int(res["nodes"])
    base["boxes_pruned"] = int(res["pruned"])
    base["elapsed_s"] = float(res["elapsed_s"])

    if res["table"] is None:
        base["note"] = "NA: no opposite-state table found."
        return base

    wt = res["table"]
    vp = test_p(*wt)
    fd = int(res["dist"])
    if (vp < alpha) == res["base_sig"] or table_l1_distance(origin, wt) != fd:
        base["note"] = "NA: FD witness failed independent SciPy Fisher verification."
        return base

    # Independent brute-force cross-check on tiny tables
    cross = False
    if res["certified"] and N0 <= NGFI_EXHAUSTIVE_N:
        brute_k, _, _ = compute_ngfi_exhaustive(*origin, alpha=alpha, max_distance=fd)
        if brute_k != fd:
            base["note"] = f"NA: FD ({fd}) disagreed with brute-force shell ({brute_k})."
            return base
        cross = True

    cert = bool(res["certified"])
    lb = int(res["lower_bound"])
    fdq = (min(1.0, fd / m) if m > 0 else 1.0)
    margin_limited = (m == 0) or (fd > m)

    base.update({
        "FD": fd,
        "FDQ": fdq,
        "margin_limited": margin_limited,
        "nGFI": fd,
        "nGFQ": fd / N0,
        "final_p": vp,
        "witness_table": wt,
        "final_N": int(sum(wt)),
        "net_N_change": int(sum(wt) - N0),
        "mechanism": _ngfi_mechanism(origin, wt),
        "exact": cert,
        "certified": cert,
        "lower_bound": lb,
        "upper_bound": fd,
        "cross_checked": cross,
        "note": (
            f"FD = {fd} (certified exact in {res['elapsed_s']:.3f}s; "
            f"{res['leaves']:,} leaves, {res['pruned']:,} boxes pruned)."
            if cert else
            f"FD <= {fd} (approximate Fisher-verified upper bound; "
            f"proven bracket: {lb:,} <= FD <= {fd:,})."
        ),
    })

    if include_directional:
        dtl = None if tl is None else min(DIRECTIONAL_TIME_LIMIT, tl)
        r_add = _solve_bnb_core(
            origin, "fd", alpha=alpha, time_limit=dtl,
            edit_mode="add", skip_certify=skip,
        )
        if r_add["table"] is not None:
            va = test_p(*r_add["table"])
            if (va < alpha) != res["base_sig"] and table_l1_distance(origin, r_add["table"]) == r_add["dist"]:
                base["aFD"] = int(r_add["dist"])
                base["aFD_certified"] = bool(r_add["certified"])
                base["aFD_witness"] = r_add["table"]
        r_del = _solve_bnb_core(
            origin, "fd", alpha=alpha, time_limit=dtl,
            edit_mode="del", skip_certify=skip,
        )
        if r_del["table"] is not None:
            vd = test_p(*r_del["table"])
            if (vd < alpha) != res["base_sig"] and table_l1_distance(origin, r_del["table"]) == r_del["dist"]:
                base["dFD"] = int(r_del["dist"])
                base["dFD_certified"] = bool(r_del["certified"])
                base["dFD_witness"] = r_del["table"]

    return base


# Alias preserving r12 caller compatibility
def compute_ngfi_ngfq(a, b, c, d, alpha=ALPHA, gfi_result=None,
                      time_limit=DEFAULT_TIME_LIMIT, certify=True):
    return compute_fd_fdq(a, b, c, d, alpha=alpha, gfi_result=gfi_result,
                          time_limit=time_limit, certify=certify,
                          include_directional=False)


# ==============================================================================
# INDEPENDENT BRUTE-FORCE VALIDATORS (SMALL TABLES)
# ==============================================================================

def _positive_compositions(total, parts):
    if parts == 1:
        if total >= 1:
            yield (total,)
        return
    for first in range(1, total - (parts - 1) + 1):
        for rest in _positive_compositions(total - first, parts - 1):
            yield (first,) + rest


def _signed_l1_shell(origin, k):
    origin_arr = np.asarray(origin, dtype=np.int64)
    blocks = []
    for size in range(1, min(4, k) + 1):
        comps = np.asarray(list(_positive_compositions(k, size)), dtype=np.int64)
        if not len(comps):
            continue
        for cells in combinations(range(4), size):
            for signs in product((-1, +1), repeat=size):
                delta = np.zeros((len(comps), 4), dtype=np.int64)
                for j, cell in enumerate(cells):
                    delta[:, cell] = signs[j] * comps[:, j]
                cand = origin_arr[None, :] + delta
                ok = np.all(cand >= 0, axis=1) & (cand.sum(axis=1) > 0)
                if np.any(ok):
                    blocks.append(cand[ok])
    if not blocks:
        return np.empty((0, 4), dtype=np.int64)
    return np.vstack(blocks)


def compute_ngfi_exhaustive(a, b, c, d, alpha=ALPHA, max_distance=100):
    origin = validate_table(a, b, c, d)
    baseline_sig = test_p(*origin) < alpha
    for k in range(1, int(max_distance) + 1):
        tables = _signed_l1_shell(origin, k)
        if not len(tables):
            continue
        sig = ~fisher_accepts(tables, alpha)
        hits = np.flatnonzero(sig != baseline_sig)
        if len(hits):
            t = tuple(int(x) for x in tables[int(hits[0])])
            return k, t, test_p(*t)
    return None, None, None


def compute_gfi_exhaustive(a, b, c, d, alpha=ALPHA):
    origin = validate_table(a, b, c, d)
    N = sum(origin)
    baseline_sig = test_p(*origin) < alpha
    rows = []
    for r in range(N + 1):
        for c_ in range(N + 1):
            lo = max(0, r + c_ - N)
            hi = min(r, c_)
            for x in range(lo, hi + 1):
                rows.append((x, r - x, c_ - x, N - r - c_ + x))
    tables = np.asarray(rows, dtype=np.int64)
    sig = ~fisher_accepts(tables, alpha)
    flip = np.flatnonzero(sig != baseline_sig)
    if not len(flip):
        return None, None
    dist = np.abs(tables[flip] - np.asarray(origin, dtype=np.int64)[None, :]).sum(axis=1) // 2
    j = int(np.argmin(dist))
    return int(dist[j]), tuple(int(v) for v in tables[flip][j])


# ==============================================================================
# TOGGLE METRICS (FI / FQ / MFQ / MFI / SFI) — FAST O(log N) + EXACT VERIFICATION
# ==============================================================================

def choose_arm(a, b, c, d):
    if a < c:
        return "A"
    if c < a:
        return "B"
    if a + b < c + d:
        return "A"
    if c + d < a + b:
        return "B"
    return "A"


def steps_to_cross(a, b, c, d, arm, direction, alpha=ALPHA):
    """
    Exact first Fisher crossing along a within-arm toggle path.
    For small ranges (<= 50,000) evaluates every integer step vectorized;
    for huge ranges uses O(log N) doubling + bisection plus local check.
    """
    baseline_p = test_p(a, b, c, d)
    baseline_sig = baseline_p < alpha
    if arm == "A":
        top = b if direction == "up" else a
        cells = (0, 1)
    else:
        top = d if direction == "up" else c
        cells = (2, 3)
    sign = +1 if direction == "up" else -1
    if top <= 0:
        return None, baseline_p, None

    origin_arr = np.array([a, b, c, d], dtype=np.int64)

    def eval_k(k_val):
        t = [a, b, c, d]
        t[cells[0]] += sign * k_val
        t[cells[1]] -= sign * k_val
        return (not fisher_accepts_scalar(t[0], t[0] + t[1], t[0] + t[2], a + b + c + d, alpha)) != baseline_sig, tuple(t)

    # Exact vectorized scan for small/moderate top
    if top <= 50_000:
        k = np.arange(1, top + 1, dtype=np.int64)
        tables = np.repeat(origin_arr[None, :], len(k), axis=0)
        tables[:, cells[0]] += sign * k
        tables[:, cells[1]] -= sign * k
        sig = ~fisher_accepts(tables, alpha)
        hits = np.flatnonzero(sig != baseline_sig)
        if len(hits):
            j = int(hits[0])
            t = tuple(int(v) for v in tables[j])
            return int(k[j]), test_p(*t), t
        t = tuple(int(v) for v in tables[-1])
        return None, test_p(*t), None

    # Large-N fast O(log N): check doubling steps + neutrality crossing (for significant baseline)
    R = a + b; R2 = c + d; N = R + R2
    hit_k = None
    # For significant baseline, neutrality (equal risk) is guaranteed non-significant:
    if baseline_sig and R > 0 and R2 > 0:
        if arm == "A":
            target_a = int(round((c / R2) * R))
            k_neut = sign * (target_a - a)
        else:
            target_c = int(round((a / R) * R2))
            k_neut = sign * (target_c - c)
        if 1 <= k_neut <= top:
            ok, _ = eval_k(k_neut)
            if ok:
                hit_k = k_neut

    k = 1
    while k <= top and (hit_k is None or k < hit_k):
        ok, _ = eval_k(k)
        if ok:
            hit_k = k
            break
        k *= 2
    if hit_k is None:
        ok, _ = eval_k(top)
        if ok:
            hit_k = top
    if hit_k is None:
        t = [a, b, c, d]; t[cells[0]] += sign * top; t[cells[1]] -= sign * top
        return None, test_p(*t), None

    lo, hi = max(1, hit_k // 2 if hit_k == k else 1), hit_k
    while lo < hi:
        mid = (lo + hi) // 2
        ok, _ = eval_k(mid)
        if ok:
            hi = mid
        else:
            lo = mid + 1
    # Check a small window below lo to guard against discrete non-monotonicity
    for cand in range(max(1, lo - 10), lo):
        ok, t_cand = eval_k(cand)
        if ok:
            return cand, test_p(*t_cand), t_cand
    _, t_lo = eval_k(lo)
    return lo, test_p(*t_lo), t_lo


def all_toggle_paths(a, b, c, d, alpha=ALPHA):
    return {
        (arm, dr): steps_to_cross(a, b, c, d, arm, dr, alpha)
        for arm in ("A", "B") for dr in ("up", "down")
    }


_DIR_LABEL = {"up": "non-events -> events", "down": "events -> non-events"}


def compute_fi_fq_mfq(a, b, c, d, alpha=ALPHA, paths=None):
    a, b, c, d = validate_table(a, b, c, d)
    N = n_total(a, b, c, d)
    baseline_p = test_p(a, b, c, d)
    baseline_state = state_label(baseline_p, alpha)
    arm = choose_arm(a, b, c, d)
    n_mod = (a + b) if arm == "A" else (c + d)
    if paths is None:
        paths = all_toggle_paths(a, b, c, d, alpha)
    candidates = [
        (_DIR_LABEL[dr], paths[(arm, dr)][0], paths[(arm, dr)][1], paths[(arm, dr)][2])
        for dr in ("up", "down") if paths[(arm, dr)][0] is not None
    ]
    if not candidates:
        return {
            "FI": None, "FQ": None, "MFQ": None, "baseline_p": baseline_p,
            "baseline_state": baseline_state, "arm": arm, "direction": None,
            "n_mod": n_mod, "final_p": baseline_p, "witness_table": None,
            "test_used": "fisher_exact", "note": "FI not attainable under Walsh constraints.",
        }
    direction, steps, final_p, witness = min(candidates, key=lambda x: x[1])
    FI = int(steps)
    return {
        "FI": FI, "FQ": (FI / N) if N > 0 else None,
        "MFQ": (FI / n_mod) if n_mod > 0 else None,
        "baseline_p": baseline_p, "baseline_state": baseline_state,
        "target_state": "non-significant" if baseline_state == "significant" else "significant",
        "arm": arm, "direction": direction, "n_mod": n_mod,
        "final_p": float(final_p), "witness_table": witness,
        "test_used": "fisher_exact",
    }


def compute_mfi(a, b, c, d, alpha=ALPHA, paths=None):
    a, b, c, d = validate_table(a, b, c, d)
    baseline_p = test_p(a, b, c, d)
    baseline_state = state_label(baseline_p, alpha)
    if paths is None:
        paths = all_toggle_paths(a, b, c, d, alpha)
    candidates = [
        (arm, _DIR_LABEL[dr], paths[(arm, dr)][0], paths[(arm, dr)][1])
        for arm in ("A", "B") for dr in ("up", "down")
        if paths[(arm, dr)][0] is not None
    ]
    if not candidates:
        return {"MFI": None, "baseline_p": baseline_p, "baseline_state": baseline_state,
                "arm": None, "direction": None, "final_p": baseline_p,
                "test_used": "fisher_exact", "note": "MFI not attainable."}
    arm, direction, steps, final_p = min(candidates, key=lambda x: x[2])
    return {
        "MFI": int(steps), "baseline_p": baseline_p, "baseline_state": baseline_state,
        "arm": arm, "direction": direction, "final_p": float(final_p),
        "test_used": "fisher_exact",
    }


def compute_sfi(a, b, c, d, alpha=ALPHA, paths=None):
    a, b, c, d = validate_table(a, b, c, d)
    n_A, n_B = a + b, c + d
    if n_A > n_B:
        larger_arm, n_large = "A", n_A
    elif n_B > n_A:
        larger_arm, n_large = "B", n_B
    else:
        larger_arm, n_large = ("A", n_A) if a < c else ("B", n_B)
    baseline_p = test_p(a, b, c, d)
    baseline_state = state_label(baseline_p, alpha)
    BFU = (1.0 / n_large) if n_large > 0 else None
    if BFU is None:
        return {"SFI": None, "BFU": None, "baseline_p": baseline_p,
                "baseline_state": baseline_state, "larger_arm": None,
                "n_large": 0, "final_p": baseline_p, "test_used": "fisher_exact"}
    if paths is None:
        paths = all_toggle_paths(a, b, c, d, alpha)
    candidates = [
        (_DIR_LABEL[dr], paths[(larger_arm, dr)][0], paths[(larger_arm, dr)][1])
        for dr in ("up", "down") if paths[(larger_arm, dr)][0] is not None
    ]
    if not candidates:
        return {"SFI": None, "BFU": BFU, "baseline_p": baseline_p,
                "baseline_state": baseline_state, "larger_arm": larger_arm,
                "n_large": n_large, "final_p": baseline_p, "test_used": "fisher_exact"}
    direction, steps, final_p = min(candidates, key=lambda x: x[1])
    return {
        "SFI": int(steps), "BFU": BFU, "baseline_p": baseline_p,
        "baseline_state": baseline_state, "larger_arm": larger_arm,
        "n_large": n_large, "direction": direction, "final_p": float(final_p),
        "test_used": "fisher_exact",
    }


# ==============================================================================
# ROBUSTNESS (RQ, sRQ, NDI), WALTER UFI, PFI-PEARSON, SFM, EFFECT SIZES, AF, RF
# ==============================================================================

def _acceptance_interval(R, C, N, alpha=ALPHA):
    slo = max(0, R + C - N)
    shi = min(R, C)
    mode = min(max(((C + 1) * (R + 1)) // (N + 2), slo), shi)
    lo, hi = slo, mode
    while lo < hi:
        mid = (lo + hi) // 2
        if fisher_accepts_scalar(mid, R, C, N, alpha):
            hi = mid
        else:
            lo = mid + 1
    L = lo
    lo, hi = mode, shi
    while lo < hi:
        mid = (lo + hi + 1) // 2
        if fisher_accepts_scalar(mid, R, C, N, alpha):
            lo = mid
        else:
            hi = mid - 1
    H = lo
    return L, H, slo, shi


def compute_ufi_walter(a, b, c, d, alpha=ALPHA):
    a, b, c, d = validate_table(a, b, c, d)
    N = a + b + c + d
    if N <= 0:
        return None, None, None
    R, C = a + b, a + c
    baseline_sig = test_p(a, b, c, d) < alpha
    L, H, slo, shi = _acceptance_interval(R, C, N, alpha)
    candidates = []
    if baseline_sig:
        if a < L:
            candidates.append((abs(L - a), L - a))
        elif a > H:
            candidates.append((abs(H - a), H - a))
    else:
        if L > slo:
            candidates.append((abs(L - 1 - a), L - 1 - a))
        if H < shi:
            candidates.append((abs(H + 1 - a), H + 1 - a))
    if not candidates:
        return None, None, None
    ufi, x = min(candidates, key=lambda t: (t[0], -t[1]))
    p_flip = test_p(a + x, b - x, c - x, d + x)
    if (p_flip < alpha) == baseline_sig:
        return None, None, None
    return int(ufi), int(x), float(p_flip)


def compute_ndi(a, b, c, d):
    """Neutrality Distance Index: coupled fixed-margin moves to closest RR = 1."""
    a, b, c, d = validate_table(a, b, c, d)
    N = a + b + c + d
    if N <= 0:
        return {"NDI": None, "D": 0, "residual_D": 0, "post_table": None,
                "clamped": False, "exact_neutrality": False}
    D = a * d - b * c
    # Coupled move x shifts (a+x, b-x, c-x, d+x) and D(x) = D + x*N.
    # Reachable x in [-min(a, d), +min(b, c)].
    x_min = -min(a, d)
    x_max = min(b, c)
    # Ideal real x = -D / N
    x_ideal = -D / N
    cands = set()
    for xv in (math.floor(x_ideal), math.ceil(x_ideal), x_min, x_max):
        xc = max(x_min, min(x_max, int(xv)))
        cands.add(xc)
    best_x = min(cands, key=lambda xv: (abs(D + xv * N), abs(xv)))
    ndi = abs(best_x)
    res_D = D + best_x * N
    unclamped_ndi = int(round(abs(D) / N))
    clamped = (ndi < unclamped_ndi)
    post = (a + best_x, b - best_x, c - best_x, d + best_x)
    return {
        "NDI": int(ndi), "D": int(D), "residual_D": int(res_D),
        "post_table": post, "clamped": clamped,
        "exact_neutrality": (res_D == 0),
    }


def chi2_p_pearson(a, b, c, d):
    table = np.array([[a, b], [c, d]], dtype=float)
    if np.any(table < 0) or table.sum() == 0:
        return np.nan, np.nan
    if np.any(table.sum(axis=0) == 0) or np.any(table.sum(axis=1) == 0):
        return np.nan, np.nan
    stat, p, _, _ = chi2_contingency(table, correction=False)
    return float(stat), float(p)


def compute_pfi_pearson(a, b, c, d, alpha=ALPHA):
    """Closed-form continuous fixed-margin PFI under Pearson chi-square."""
    N = float(a + b + c + d)
    if N <= 0 or min(a + b, c + d, a + c, b + d) == 0:
        return None
    R, R2, C, C2 = float(a + b), float(c + d), float(a + c), float(b + d)
    chi2_crit = float(chi2.ppf(1.0 - alpha, df=1))
    # Along (a+x, b-x, c-x, d+x): chi2(x) = N * ((ad - bc) + x*N)^2 / (R*R2*C*C2)
    # Solve chi2(x) = chi2_crit => |(ad - bc) + x*N| = sqrt(chi2_crit * R*R2*C*C2 / N)
    D0 = float(a * d - b * c)
    target_D = math.sqrt(chi2_crit * R * R2 * C * C2 / N)
    x_min = -float(min(a, d))
    x_max = float(min(b, c))
    base_sig = (N * D0 * D0 / (R * R2 * C * C2)) > chi2_crit
    if base_sig:
        x_star = (math.copysign(target_D, D0) - D0) / N
        x_star = max(x_min, min(x_max, x_star))
        return max(0.0, min(1.0, 4.0 * abs(x_star) / N))
    else:
        cands = []
        for sgn in (+1.0, -1.0):
            xc = (sgn * target_D - D0) / N
            if x_min <= xc <= x_max:
                cands.append(abs(xc))
        if not cands:
            # Canon v15.2.1: unreachable fixed-margin path is assigned 1.0
            return 1.0
        return max(0.0, min(1.0, 4.0 * min(cands) / N))


def compute_ufi_pfi(a, b, c, d, alpha=ALPHA):
    a, b, c, d = validate_table(a, b, c, d)
    N = n_total(a, b, c, d)
    if N <= 0:
        raise ValueError("Invalid counts.")
    D = a * d - b * c
    sRQ = (4.0 * D) / (N * N)
    rq = abs(sRQ)
    rri = rq * (N / 4.0)
    pfi_pearson = compute_pfi_pearson(a, b, c, d, alpha)
    chi2_0, p0 = chi2_p_pearson(a, b, c, d)
    chi2_critical = float(chi2.ppf(1.0 - alpha, df=1))
    sfm = None
    if np.isfinite(chi2_0):
        if chi2_0 == 0.0:
            sfm = float("inf")
        elif chi2_0 > chi2_critical:
            sfm = chi2_0 / chi2_critical
        elif chi2_0 < chi2_critical:
            sfm = chi2_critical / chi2_0
        else:
            sfm = 1.0
    ufi, x_walter, p_walter = compute_ufi_walter(a, b, c, d, alpha)
    ndi = compute_ndi(a, b, c, d)
    return {
        "RQ": rq, "sRQ": sRQ, "RRI": rri, "NDI": ndi,
        "PFI_Pearson": pfi_pearson, "SFM": sfm,
        "UFI_Walter": ufi, "x_Walter": x_walter, "p_at_flip_Walter": p_walter,
        "p_original_chi2": p0,
    }


def compute_rd_nnt(a, b, c, d, alpha=ALPHA):
    """Risk difference (Arm A - Arm B) with Newcombe hybrid score CI and NNT."""
    a, b, c, d = validate_table(a, b, c, d)
    nA, nB = a + b, c + d
    if nA == 0 or nB == 0:
        return {"RD": None, "CI_low": None, "CI_high": None, "NNT": None,
                "NNT_CI_low": None, "NNT_CI_high": None, "risk_A": None, "risk_B": None}
    pA, pB = a / nA, c / nB
    rd = pA - pB
    z = float(norm.ppf(1.0 - alpha / 2.0))
    z2 = z * z

    def wilson(k, n):
        p = k / n
        den = 1.0 + z2 / n
        cen = (p + z2 / (2.0 * n)) / den
        half = (z / den) * math.sqrt((p * (1.0 - p)) / n + z2 / (4.0 * n * n))
        return max(0.0, cen - half), min(1.0, cen + half)

    l1, u1 = wilson(a, nA)
    l2, u2 = wilson(c, nB)
    ci_lo = rd - math.sqrt((pA - l1) ** 2 + (u2 - pB) ** 2)
    ci_hi = rd + math.sqrt((u1 - pA) ** 2 + (pB - l2) ** 2)

    nnt = int(math.ceil(1.0 / abs(rd))) if abs(rd) > 0 else None
    nnt_lo = nnt_hi = None
    if ci_lo > 0.0:
        nnt_lo = int(math.ceil(1.0 / ci_hi))
        nnt_hi = int(math.ceil(1.0 / ci_lo))
    elif ci_hi < 0.0:
        nnt_lo = int(math.ceil(1.0 / abs(ci_lo)))
        nnt_hi = int(math.ceil(1.0 / abs(ci_hi)))

    return {
        "risk_A": pA, "risk_B": pB, "RD": rd,
        "CI_low": max(-1.0, ci_lo), "CI_high": min(1.0, ci_hi),
        "NNT": nnt, "NNT_CI_low": nnt_lo, "NNT_CI_high": nnt_hi,
    }


def pearson_p(a, b, c, d, yates=False):
    a, b, c, d = validate_table(a, b, c, d)
    if min(a + b, c + d, a + c, b + d) == 0:
        return 1.0
    _, p, _, _ = chi2_contingency(np.array([[a, b], [c, d]], dtype=float), correction=yates)
    return float(p)


AV_TEST_LABELS = ("fisher_exact", "pearson_chi2", "pearson_yates")


def compute_av(a, b, c, d, alpha=ALPHA):
    a, b, c, d = validate_table(a, b, c, d)
    if min(a + b, c + d, a + c, b + d) == 0:
        return {
            "AV_discordant": None, "AV_which": None,
            "p_fisher": None, "p_pearson": None, "p_pearson_yates": None,
            "alpha": float(alpha),
            "note": "Ineligible for AF: a marginal total is zero.",
        }
    pf = test_p(a, b, c, d)
    pp = pearson_p(a, b, c, d, yates=False)
    py = pearson_p(a, b, c, d, yates=True)
    sigs = [pf < alpha, pp < alpha, py < alpha]
    n_sig = sum(sigs)
    if n_sig in (0, 3):
        disc, which = 0, "concordant"
    else:
        disc = 1
        which = AV_TEST_LABELS[sigs.index(n_sig == 1)]
    return {
        "AV_discordant": disc, "AV_which": which,
        "p_fisher": pf, "p_pearson": pp, "p_pearson_yates": py,
        "alpha": float(alpha), "note": "",
    }


def compute_rr(a, b, c, d, alpha=ALPHA):
    a, b, c, d = validate_table(a, b, c, d)
    nA, nB = a + b, c + d
    base = {
        "RR": None, "RR_CI_low": None, "RR_CI_high": None,
        "RR_signif": None, "RR_CI_discordant": None,
        "ci_level": float(1.0 - alpha), "ci_method": "Katz log-RR Wald",
        "note": "",
    }
    if nA == 0 or nB == 0:
        base["note"] = "RR requires both arm sizes > 0."
        return base
    pA, pB = a / nA, c / nB
    fisher_sig = test_p(a, b, c, d) < alpha
    if a == 0 and c == 0:
        base["note"] = "RR undefined (0/0 events)."
        return base
    if c == 0:
        base["note"] = "RR infinite (zero events in Arm B)."
        return base
    if a == 0:
        base["RR"] = 0.0
        base["note"] = "RR = 0 (Katz CI undefined at a = 0)."
        return base
    rr = pA / pB
    se = math.sqrt(1.0 / a - 1.0 / nA + 1.0 / c - 1.0 / nB)
    z = float(norm.ppf(1.0 - alpha / 2.0))
    lr = math.log(rr)
    lo, hi = math.exp(lr - z * se), math.exp(lr + z * se)
    signif = 1 if (lo > 1.0 or hi < 1.0) else 0
    base.update({
        "RR": rr, "RR_CI_low": lo, "RR_CI_high": hi,
        "RR_signif": signif, "RR_CI_discordant": int(bool(signif) != fisher_sig),
    })
    return base


def compute_ad_any(av_result, rr_result):
    av = av_result.get("AV_discordant") if av_result else None
    ci = rr_result.get("RR_CI_discordant") if rr_result else None
    if av is None and ci is None:
        return None
    return int(bool(av) or bool(ci))


def _binom_support(n, p, eps):
    if p <= 0.0:
        return np.array([0], dtype=np.int64), np.array([1.0]), 0.0
    if p >= 1.0:
        return np.array([n], dtype=np.int64), np.array([1.0]), 0.0
    lo = max(0, min(int(binom.ppf(eps / 2.0, n, p)), n))
    hi = max(0, min(int(binom.isf(eps / 2.0, n, p)), n))
    while lo > 0 and float(binom.cdf(lo - 1, n, p)) > eps / 2.0:
        lo = max(0, lo - 10)
    while hi < n and float(binom.sf(hi, n, p)) > eps / 2.0:
        hi = min(n, hi + 10)
    k = np.arange(lo, hi + 1, dtype=np.int64)
    pmf = binom.pmf(k, n, p)
    ex = (float(binom.cdf(lo - 1, n, p)) if lo > 0 else 0.0) + (float(binom.sf(hi, n, p)) if hi < n else 0.0)
    return k, pmf, ex


def compute_rv(a, b, c, d, alpha=ALPHA):
    """Resampling Fragility (RF / RV) under independent fitted binomials."""
    a, b, c, d = validate_table(a, b, c, d)
    nA, nB = a + b, c + d
    base = {
        "RV": None, "NNR": None, "method": None, "pairs_examined": 0,
        "truncation_error_bound": None, "mc_se": None, "note": "",
    }
    if nA == 0 or nB == 0:
        base["note"] = "Requires both arm sizes > 0."
        return base
    pA, pB = a / nA, c / nB
    base_sig = test_p(a, b, c, d) < alpha
    kA, wA, exA = _binom_support(nA, pA, RV_TAIL_EPS)
    kB, wB, exB = _binom_support(nB, pB, RV_TAIL_EPS)
    pairs = len(kA) * len(kB)

    if pairs <= RV_MAX_PAIRS:
        flip_mass = 0.0
        chunk = 100_000
        for start in range(0, pairs, chunk):
            stop = min(pairs, start + chunk)
            idx = np.arange(start, stop, dtype=np.int64)
            ia, ib = idx // len(kB), idx % len(kB)
            XA, XB = kA[ia], kB[ib]
            acc = fisher_accepts_margins_vec(XA, np.full(len(XA), nA, dtype=np.int64),
                                             XA + XB, np.full(len(XA), nA + nB, dtype=np.int64), alpha)
            sig = ~acc
            w = wA[ia] * wB[ib]
            flip_mass += float(w[sig != base_sig].sum())
        err = exA + exB
        nnr = (1.0 / flip_mass) if (flip_mass > 0 and flip_mass > err) else None
        base.update({
            "RV": flip_mass, "NNR": nnr, "method": "exact enumeration",
            "pairs_examined": int(pairs), "truncation_error_bound": err,
        })
    else:
        rng = np.random.default_rng(RV_MC_SEED)
        XA = rng.binomial(nA, pA, RV_MC_REPS).astype(np.int64)
        XB = rng.binomial(nB, pB, RV_MC_REPS).astype(np.int64)
        acc = fisher_accepts_margins_vec(XA, np.full(RV_MC_REPS, nA, dtype=np.int64),
                                         XA + XB, np.full(RV_MC_REPS, nA + nB, dtype=np.int64), alpha)
        sig = ~acc
        rv = float(np.mean(sig != base_sig))
        se = math.sqrt(max(rv * (1.0 - rv), 0.0) / RV_MC_REPS)
        nnr = (1.0 / rv) if rv > 0 else None
        base.update({
            "RV": rv, "NNR": nnr, "method": f"Monte Carlo ({RV_MC_REPS:,} reps)",
            "pairs_examined": RV_MC_REPS, "mc_se": se,
        })
    return base


# ==============================================================================
# INTERPRETATION & VERDICT LAYER (FRAGILITY_METRICS.md v15.2.1)
# ==============================================================================

def classify_triplet(baseline_p, gfi, gfq, rq, alpha=ALPHA):
    sig = baseline_p < alpha
    if gfi is None or gfq is None:
        fr_band = "undefined"
    elif gfi == 1 or gfq < 0.01:
        fr_band = "unstable"
    else:
        fr_band = "stable"

    if rq < 0.075:
        nb_band = "near"
    elif rq < 0.227:
        nb_band = "intermediate"
    else:
        nb_band = "far"

    if nb_band == "intermediate":
        concordance = "indeterminate"
    elif (sig and nb_band == "far") or ((not sig) and nb_band == "near"):
        concordance = "concordant"
    elif sig and nb_band == "near":
        concordance = "discordant (significance with small absolute separation from neutrality)"
    else:
        concordance = "discordant (separation without significance)"

    if concordance == "concordant" and fr_band == "stable":
        claim = (
            "effect-exists claim supported (durable evidence)"
            if sig else
            "stable nonsignificance near neutrality"
        )
    else:
        reasons = []
        if fr_band == "unstable":
            reasons.append("unstable classification")
        if concordance.startswith("discordant"):
            reasons.append(concordance)
        elif concordance == "indeterminate":
            reasons.append("intermediate nb")
        claim = "inconclusive" + (f" ({'; '.join(reasons)})" if reasons else "")

    return {"sig": sig, "fr_band": fr_band, "nb_band": nb_band,
            "concordance": concordance, "verdict": claim}


# ==============================================================================
# USER-FRIENDLY SUMMARY INTERFACE
# ==============================================================================

def _fmt_p(x):
    if x is None:
        return "NA"
    if x < 1e-6 and x > 0:
        return f"{x:.2e}"
    return f"{x:.6f}"


def _fmt_f(x, digits=4):
    if x is None:
        return "NA"
    if math.isinf(x):
        return "inf"
    return f"{x:.{digits}f}"


def _fmt_tbl(t):
    return "NA" if t is None else f"{{{t[0]:,}, {t[1]:,}, {t[2]:,}, {t[3]:,}}}"


def fragility_summary(a, b, c, d, alpha=ALPHA, time_limit=DEFAULT_TIME_LIMIT,
                      certify=True, quiet=False, verbose=False, tsv=False):
    """
    Compute and display the complete p-fr-nb statistical evidence report for
    a 2x2 table. Fast by default (auto-certifies within `time_limit` seconds,
    returning a verified upper bound + proven bracket if a rare table exceeds it).
    """
    a, b, c, d = validate_table(a, b, c, d)
    N = n_total(a, b, c, d)
    t_start = time.perf_counter()

    baseline_p = test_p(a, b, c, d)
    paths = all_toggle_paths(a, b, c, d, alpha)
    res_fi = compute_fi_fq_mfq(a, b, c, d, alpha, paths=paths)
    res_mfi = compute_mfi(a, b, c, d, alpha, paths=paths)
    res_sfi = compute_sfi(a, b, c, d, alpha, paths=paths)
    res_gfi = compute_gfi_gfq(a, b, c, d, alpha=alpha, time_limit=time_limit, certify=certify)
    res_fd = compute_fd_fdq(a, b, c, d, alpha=alpha, gfi_result=res_gfi,
                            time_limit=time_limit, certify=certify, include_directional=True)
    res_other = compute_ufi_pfi(a, b, c, d, alpha=alpha)
    res_rd = compute_rd_nnt(a, b, c, d, alpha=alpha)
    res_rr = compute_rr(a, b, c, d, alpha=alpha)
    res_av = compute_av(a, b, c, d, alpha=alpha)
    res_rv = compute_rv(a, b, c, d, alpha=alpha)
    ad_any = compute_ad_any(res_av, res_rr)

    GFI = res_gfi["GFI"]
    GFQ = res_gfi["GFQ"]
    FD = res_fd["FD"]
    FDQ = res_fd["FDQ"]
    FI = res_fi["FI"]
    RQ = res_other["RQ"]
    NDI = res_other["NDI"]["NDI"]

    # Enforce structural invariants on certified results
    warnings_list = []
    if GFI is not None and FI is not None and GFI > FI and res_gfi["certified"]:
        warnings_list.append(f"INVARIANT ERROR: certified GFI ({GFI}) > FI ({FI}).")
    if FD is not None and GFI is not None and FD > 2 * GFI and res_fd["certified"] and res_gfi["certified"]:
        warnings_list.append(f"INVARIANT ERROR: certified FD ({FD}) > 2*GFI ({2 * GFI}).")
    if FD is not None and res_fd["aFD"] is not None and FD > res_fd["aFD"] and res_fd["certified"]:
        warnings_list.append(f"INVARIANT ERROR: certified FD ({FD}) > aFD ({res_fd['aFD']}).")
    if FD is not None and res_fd["dFD"] is not None and FD > res_fd["dFD"] and res_fd["certified"]:
        warnings_list.append(f"INVARIANT ERROR: certified FD ({FD}) > dFD ({res_fd['dFD']}).")

    verdict = classify_triplet(baseline_p, GFI, GFQ, RQ, alpha)
    total_s = time.perf_counter() - t_start

    if not quiet:
        if tsv:
            headers = [
                "baseline_p", "GFI", "GFI_exact", "GFQ", "FD", "FD_exact", "FDQ",
                "aFD", "dFD", "FI", "MFQ", "FQ", "RQ", "sRQ", "NDI",
                "RD", "NNT", "RR", "AF_flip", "RF", "NNR", "SFM",
            ]
            vals = [
                _fmt_p(baseline_p), str(GFI), str(int(res_gfi["certified"])), _fmt_f(GFQ, 6),
                str(FD), str(int(res_fd["certified"])), _fmt_f(FDQ, 6),
                str(res_fd["aFD"]), str(res_fd["dFD"]), str(FI),
                _fmt_f(res_fi["MFQ"], 6), _fmt_f(res_fi["FQ"], 6),
                _fmt_f(RQ, 6), _fmt_f(res_other["sRQ"], 6), str(NDI),
                _fmt_f(res_rd["RD"], 6), str(res_rd["NNT"]), _fmt_f(res_rr["RR"], 6),
                str(res_av["AV_discordant"]), _fmt_f(res_rv["RV"], 6),
                _fmt_f(res_rv["NNR"], 2), _fmt_f(res_other["SFM"], 4),
            ]
            print("\t".join(headers))
            print("\t".join(vals))
        else:
            nA, nB = a + b, c + d
            rA = f"{100.0 * a / nA:6.2f}%" if nA > 0 else "    NA"
            rB = f"{100.0 * c / nB:6.2f}%" if nB > 0 else "    NA"

            print("=" * 74)
            print("  FRAGILITY METRICS REPORT  (v13 — Complete Statistical Evidence)")
            print("=" * 74)
            print(f"Input 2x2 Table (N = {N:,}, alpha = {alpha:g}):")
            print(f"  {'':10s} {'Events':>12s} {'Non-events':>12s} {'Total':>12s} {'Risk':>9s}")
            print(f"  {'Arm A':10s} {a:12,d} {b:12,d} {nA:12,d} {rA:>9s}")
            print(f"  {'Arm B':10s} {c:12,d} {d:12,d} {nB:12,d} {rB:>9s}")

            print("\nCOMPLETE STATISTICAL EVIDENCE (p–fr–nb Triplet)")
            print(f"  Significance (p) : {_fmt_p(baseline_p)}  [{state_label(baseline_p, alpha)}, two-sided Fisher's exact]")
            if GFI is not None:
                g_rel = "=" if res_gfi["certified"] else "<="
                g_tag = "certified exact" if res_gfi["certified"] else f"approx UB; bracket {res_gfi['lower_bound']:,}..{GFI:,}"
                print(f"  Fragility   (fr) : GFQ {g_rel} {GFQ:.4f}  (GFI {g_rel} {GFI:,}, {g_tag})  -> {verdict['fr_band'].upper()}")
            else:
                print(f"  Fragility   (fr) : GFQ = undefined  ({res_gfi['note']})")
            print(f"  Robustness  (nb) : RQ  = {RQ:.4f}  (NDI = {NDI:,})  -> {verdict['nb_band'].upper()}")
            print(f"  Verdict          : {verdict['verdict']}")

            print("\nPERTURBATION FRAGILITY (Two-Sided Fisher's Exact)")
            if GFI is not None:
                g_rel = "=" if res_gfi["certified"] else "<="
                g_status = "certified exact" if res_gfi["certified"] else f"UPPER BOUND (proven {res_gfi['lower_bound']:,} <= GFI <= {GFI:,})"
                print(f"  GFI (Global Fragility Index) {g_rel} {GFI:,}   | GFQ {g_rel} {GFQ:.6f}   [{g_status}, {res_gfi['elapsed_s']:.3f}s]")
                print(f"      Witness table : {_fmt_tbl(res_gfi['witness_table'])}   (post-flip p = {_fmt_p(res_gfi['final_p'])})")
            else:
                print(f"  GFI (Global Fragility Index) = NA   ({res_gfi['note']})")

            if FD is not None:
                f_rel = "=" if res_fd["certified"] else "<="
                f_status = "certified exact" if res_fd["certified"] else f"UPPER BOUND (proven {res_fd['lower_bound']:,} <= FD <= {FD:,})"
                ml_tag = ", margin-limited" if res_fd["margin_limited"] else ""
                print(f"  FD  (Fragility Distance)     {f_rel} {FD:,}   | FDQ {f_rel} {FDQ:.6f} (m = {res_fd['m']:,}{ml_tag})   [{f_status}, {res_fd['elapsed_s']:.3f}s]")
                print(f"      Mechanism     : {res_fd['mechanism']} (N: {N:,} -> {res_fd['final_N']:,}, net {res_fd['net_N_change']:+,d})")
                print(f"      Witness table : {_fmt_tbl(res_fd['witness_table'])}   (post-flip p = {_fmt_p(res_fd['final_p'])})")
                a_str = ("NA" if res_fd["aFD"] is None else
                         (f"{res_fd['aFD']:,}" if res_fd["aFD_certified"] else f"<= {res_fd['aFD']:,}"))
                d_str = ("NA" if res_fd["dFD"] is None else
                         (f"{res_fd['dFD']:,}" if res_fd["dFD_certified"] else f"<= {res_fd['dFD']:,}"))
                print(f"      Directional   : aFD = {a_str} (additions only) | dFD = {d_str} (deletions only)")
            else:
                print(f"  FD  (Fragility Distance)     = NA   ({res_fd['note']})")

            if FI is not None:
                print(f"  FI  (Heston Fragility Index) = {FI:,}   | MFQ = {res_fi['MFQ']:.6f} | FQ = {res_fi['FQ']:.6f} (Arm {res_fi['arm']}, {res_fi['direction']})")
                print(f"      Witness table : {_fmt_tbl(res_fi['witness_table'])}   (post-flip p = {_fmt_p(res_fi['final_p'])})")
            else:
                print(f"  FI  (Heston Fragility Index) = NA   ({res_fi.get('note', '')})")

            print("\nEFFECT SIZE & ROBUSTNESS")
            if res_rd["RD"] is not None:
                print(f"  Risk Difference (A - B) : {res_rd['RD']:+.4f}  (95% CI: [{res_rd['CI_low']:+.4f}, {res_rd['CI_high']:+.4f}], Newcombe)")
                if res_rd["NNT"] is not None:
                    nnt_ci = (f"95% CI: [{res_rd['NNT_CI_low']:,}, {res_rd['NNT_CI_high']:,}]"
                              if res_rd["NNT_CI_low"] is not None else "95% CI crosses null")
                    print(f"  NNT                     : {res_rd['NNT']:,}  ({nnt_ci})")
                else:
                    print("  NNT                     : undefined (equal risks)")
            if res_rr["RR"] is not None:
                if res_rr["RR_CI_low"] is not None:
                    disc_tag = " [CI disagrees with Fisher]" if res_rr["RR_CI_discordant"] else ""
                    print(f"  Relative Risk   (A / B) : {res_rr['RR']:.4f}  (95% CI: [{res_rr['RR_CI_low']:.4f}, {res_rr['RR_CI_high']:.4f}], Katz){disc_tag}")
                else:
                    print(f"  Relative Risk   (A / B) : {res_rr['RR']:.4f}  ({res_rr['note']})")
            else:
                print(f"  Relative Risk   (A / B) : NA  ({res_rr['note']})")
            print(f"  RQ = {RQ:.6f}  (sRQ = {res_other['sRQ']:+.6f})  |  NDI = {NDI:,}  (post-NDI: {_fmt_tbl(res_other['NDI']['post_table'])})")

            print("\nOTHER FRAGILITY FORMS (Taxonomy)")
            if res_av["AV_discordant"] is not None:
                af_txt = "concordant" if res_av["AV_discordant"] == 0 else f"DISCORDANT ({res_av['AV_which']} dissents)"
                print(f"  Analysis Fragility (AF)   : {af_txt}  [Fisher {_fmt_p(res_av['p_fisher'])}, Pearson {_fmt_p(res_av['p_pearson'])}, Yates {_fmt_p(res_av['p_pearson_yates'])}]")
            else:
                print(f"  Analysis Fragility (AF)   : NA ({res_av['note']})")
            if res_rv["RV"] is not None:
                nnr_s = f"{res_rv['NNR']:.1f} trials" if res_rv["NNR"] is not None else "undefined"
                print(f"  Resampling Fragility (RF) : {res_rv['RV']:.4f} ({100.0 * res_rv['RV']:.1f}%)  | NNR = {nnr_s}  [{res_rv['method']}]")
            else:
                print(f"  Resampling Fragility (RF) : NA ({res_rv['note']})")
            sfm_val = res_other["SFM"]
            if sfm_val is None:
                sfm_s = "undefined"
            elif math.isinf(sfm_val):
                sfm_s = "inf"
            else:
                sfm_s = f"{sfm_val:.2f}x"
            print(f"  Scaling Fragility (SFM)   : {sfm_s}  (Pearson chi-square sample-size multiplier)")

            print("\nSECONDARY METRICS")
            pfi_s = f"{res_other['PFI_Pearson']:.4f}" if res_other["PFI_Pearson"] is not None else "NA"
            ufi_s = str(res_other["UFI_Walter"]) if res_other["UFI_Walter"] is not None else "NA"
            mfi_s = str(res_mfi["MFI"]) if res_mfi["MFI"] is not None else "NA"
            sfi_s = str(res_sfi["SFI"]) if res_sfi["SFI"] is not None else "NA"
            af_s = str(ad_any) if ad_any is not None else "NA"
            print(f"  MFI = {mfi_s} | SFI = {sfi_s} | UFI (Walter) = {ufi_s} | PFI (Pearson) = {pfi_s} | AF_any = {af_s}")

            if verbose:
                print("\nDIAGNOSTICS (--verbose)")
                print(f"  GFI : nodes={res_gfi['nodes_visited']:,}, leaves={res_gfi['candidates_examined']:,}, pruned={res_gfi['boxes_pruned']:,}, seed={res_gfi['incumbent']} ({res_gfi['incumbent_source']})")
                print(f"  FD  : nodes={res_fd['nodes_visited']:,}, leaves={res_fd['candidates_examined']:,}, pruned={res_fd['boxes_pruned']:,}, seed={res_fd['incumbent']} ({res_fd['incumbent_source']})")
                print(f"  Total runtime : {total_s:.3f}s")

            for msg in warnings_list:
                print(f"\nWARNING: {msg}")
            print("=" * 74)

    return {
        "N": N, "baseline_p": baseline_p, "verdict": verdict,
        "FI": res_fi, "MFI": res_mfi, "SFI": res_sfi,
        "GFI": res_gfi, "FD": res_fd, "nGFI": res_fd,
        "RD": res_rd, "RR": res_rr, "AV": res_av, "RV": res_rv,
        "AD_any": ad_any, "other_metrics": res_other,
        "warnings": warnings_list, "elapsed_s": total_s,
    }


# ==============================================================================
# REGRESSION & PARITY TEST SUITE
# ==============================================================================

def run_regression_tests(verbose=True):
    """Comprehensive mathematical exactness and parity test suite."""
    t0 = time.perf_counter()
    if not _fisher_engine_ok():
        raise RuntimeError(f"Fisher engine check failed: {_ENGINE_STATE['detail']}")
    if verbose:
        print(f"  [1/6] Fisher engine verified: {_ENGINE_STATE['detail']}")

    # 2. Brute-force GFI parity on small tables (including no-flip floor)
    gfi_cases = [
        (6, 2, 1, 4), (8, 2, 1, 5), (0, 1, 1, 3), (5, 1, 1, 5),
        (2, 8, 8, 2), (9, 3, 4, 8), (1, 9, 6, 4), (7, 7, 7, 7),
        (0, 0, 3, 4), (3, 0, 0, 4), (0, 1, 1, 0), (1, 1, 1, 1),
    ]
    for case in gfi_cases:
        got = compute_gfi_gfq(*case, time_limit=None)
        ref, _ = compute_gfi_exhaustive(*case)
        if got["GFI"] != ref or not got["certified"]:
            raise RuntimeError(f"GFI mismatch at {case}: got={got['GFI']} (cert={got['certified']}), ref={ref}")
    if verbose:
        print(f"  [2/6] GFI vs exhaustive enumeration: {len(gfi_cases)}/{len(gfi_cases)} passed.")

    # 3. Brute-force FD parity on small tables + known worked examples
    fd_cases = [
        ((0, 1, 1, 3), None), ((6, 2, 1, 4), None), ((8, 2, 1, 5), None),
        ((2, 8, 8, 2), None), ((5, 1, 1, 5), None), ((1, 9, 6, 4), None),
        ((3, 0, 0, 4), None), ((7, 7, 7, 7), None),
        ((5, 42, 7, 17), 1), ((2, 98, 10, 90), 2), ((15, 85, 25, 75), 2),
        ((50, 50, 10, 90), 36), ((48, 556, 35, 449), 12), ((29, 13, 24, 11), 9),
    ]
    for case, expected in fd_cases:
        got = compute_fd_fdq(*case, time_limit=10.0, include_directional=True)
        if not got["certified"]:
            raise RuntimeError(f"FD did not certify at {case}")
        if expected is not None:
            if got["FD"] != expected:
                raise RuntimeError(f"FD mismatch at {case}: got={got['FD']}, expected={expected}")
        else:
            ref, _, _ = compute_ngfi_exhaustive(*case, max_distance=got["FD"])
            if got["FD"] != ref:
                raise RuntimeError(f"FD brute-force mismatch at {case}: got={got['FD']}, ref={ref}")
        if got["aFD"] is not None and got["FD"] > got["aFD"]:
            raise RuntimeError(f"FD > aFD at {case}")
        if got["dFD"] is not None and got["FD"] > got["dFD"]:
            raise RuntimeError(f"FD > dFD at {case}")
    if verbose:
        print(f"  [3/6] FD vs enumeration & canon examples: {len(fd_cases)}/{len(fd_cases)} passed.")

    # 4. Random structural invariants (GFI <= FI, FD <= 2*GFI, FD <= aFD, FD <= dFD)
    rng = np.random.default_rng(20261201)
    checked = 0
    for _ in range(30):
        t = tuple(int(v) for v in rng.integers(0, 35, size=4))
        if sum(t) == 0:
            continue
        fi = compute_fi_fq_mfq(*t)["FI"]
        gfi_r = compute_gfi_gfq(*t, time_limit=5.0)
        fd_r = compute_fd_fdq(*t, gfi_result=gfi_r, time_limit=5.0, include_directional=True)
        gfi, fd = gfi_r["GFI"], fd_r["FD"]
        if gfi is not None and fi is not None and gfi > fi:
            raise RuntimeError(f"Invariant GFI <= FI violated at {t}: {gfi} > {fi}")
        if fd is not None and gfi is not None and fd > 2 * gfi:
            raise RuntimeError(f"Invariant FD <= 2*GFI violated at {t}: {fd} > 2*{gfi}")
        if fd is not None and fd_r["aFD"] is not None and fd > fd_r["aFD"]:
            raise RuntimeError(f"Invariant FD <= aFD violated at {t}")
        if fd is not None and fd_r["dFD"] is not None and fd > fd_r["dFD"]:
            raise RuntimeError(f"Invariant FD <= dFD violated at {t}")
        checked += 1
    if verbose:
        print(f"  [4/6] Structural invariants (GFI <= FI, FD <= 2*GFI, FD <= aFD/dFD): {checked} random tables passed.")

    # 5. Mega-trial certified benchmark: Semenzato (N = 28,699,989)
    sem = (98429, 22669117, 32662, 5899781)
    g_sem = compute_gfi_gfq(*sem, time_limit=5.0)
    f_sem = compute_fd_fdq(*sem, gfi_result=g_sem, time_limit=5.0, include_directional=False)
    if g_sem["GFI"] != 5302 or not g_sem["certified"]:
        raise RuntimeError(f"Semenzato GFI failed: got {g_sem['GFI']} (cert={g_sem['certified']})")
    if f_sem["FD"] != 6692 or not f_sem["certified"]:
        raise RuntimeError(f"Semenzato FD failed: got {f_sem['FD']} (cert={f_sem['certified']})")
    if verbose:
        print(f"  [5/6] Semenzato mega-cohort (N=28.7M): GFI=5,302 certified ({g_sem['elapsed_s']:.3f}s), "
              f"FD=6,692 certified ({f_sem['elapsed_s']:.3f}s).")

    # 6. Canon worked checks (AF, RF, RR, NDI)
    av = compute_av(28, 7, 20, 15)
    if av["AV_discordant"] != 1 or av["AV_which"] != "pearson_chi2":
        raise RuntimeError("AF regression failed at (28,7,20,15).")
    rv = compute_rv(28, 7, 20, 15)
    if abs(rv["RV"] - 0.4541622) > 1e-5:
        raise RuntimeError(f"RF regression failed at (28,7,20,15): got {rv['RV']}")
    ndi = compute_ndi(13, 87, 25, 75)
    if ndi["NDI"] != 6:
        raise RuntimeError(f"NDI regression failed at (13,87,25,75): got {ndi['NDI']}")
    if compute_pfi_pearson(1, 49, 1, 49) != 1.0:
        raise RuntimeError("PFI unreachable rule failed at (1,49,1,49).")
    if compute_pfi_pearson(0, 2, 2, 1) != 1.0:
        raise RuntimeError("PFI universal cap failed at (0,2,2,1).")
    if not math.isinf(compute_ufi_pfi(10, 10, 10, 10)["SFM"]):
        raise RuntimeError("SFM zero-chi2 infinity rule failed at (10,10,10,10).")
    if classify_triplet(1.0, 7, 0.175, 0.0)["verdict"] != "stable nonsignificance near neutrality":
        raise RuntimeError("v15.2.1 nonsignificant verdict rule failed.")
    if classify_triplet(0.01, 5, 0.05, 0.227)["nb_band"] != "far":
        raise RuntimeError("RQ >= 0.227 band boundary failed.")
    if verbose:
        print(f"  [6/6] AF, RF, NDI, PFI, SFM, and v15.2.1 verdict checks passed.")
        print(f"All regression tests passed in {time.perf_counter() - t0:.2f}s.")


# ==============================================================================
# CLI ENTRY POINT
# ==============================================================================

def main():
    parser = argparse.ArgumentParser(
        description="Fragility Metrics Toolkit v13 — Complete Statistical Evidence (p-fr-nb) for 2x2 tables."
    )
    parser.add_argument("cells", nargs="*", type=int,
                        help="Optional 4 cell counts: a b c d (Arm A events, A non-events, B events, B non-events)")
    parser.add_argument("--alpha", type=float, default=ALPHA, help="Significance threshold (default: 0.05)")
    parser.add_argument("--time-limit", type=float, default=DEFAULT_TIME_LIMIT,
                        help=f"Exact certification budget in seconds per metric (default: {DEFAULT_TIME_LIMIT})")
    parser.add_argument("--exact", action="store_true",
                        help="Disable time limit and run full exact certification")
    parser.add_argument("--fast", action="store_true",
                        help="Return fast Fisher-verified upper bounds immediately without certification")
    parser.add_argument("--verbose", "-v", action="store_true", help="Show search diagnostics")
    parser.add_argument("--tsv", action="store_true", help="Print machine-readable TSV output")
    parser.add_argument("--test", action="store_true", help="Run the built-in regression & parity test suite")
    args = parser.parse_args()

    if args.test:
        print("Running Fragility Metrics v13 regression suite ...")
        run_regression_tests(verbose=True)
        return

    if len(args.cells) == 4:
        a, b, c, d = args.cells
    elif len(args.cells) == 0:
        print("Enter 2x2 table cell counts as non-negative integers:")
        a = int(input("  a (Arm A events)     : ").strip())
        b = int(input("  b (Arm A non-events) : ").strip())
        c = int(input("  c (Arm B events)     : ").strip())
        d = int(input("  d (Arm B non-events) : ").strip())
        print()
    else:
        parser.error("Provide either 0 arguments (interactive) or 4 integer cell counts: a b c d.")

    tl = None if args.exact else args.time_limit
    certify = not args.fast
    fragility_summary(a, b, c, d, alpha=args.alpha, time_limit=tl,
                      certify=certify, verbose=args.verbose, tsv=args.tsv)


#if __name__ == "__main__":
#    main()

if __name__ == "__main__":
    while True:
        main()
        sys.argv = sys.argv[:1]
        if input("\nRun again? [y/N]: ").strip().lower() != "y":
            break
