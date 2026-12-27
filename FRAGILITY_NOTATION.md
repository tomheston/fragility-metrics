# Series Notation Register — Fragility and Robustness Methods-Note Series

**Purpose.** Authoritative symbol set for the methods-note series (the chapter source for the
monograph "Fragility and Robustness in Clinical Trials"). Every methods note uses these symbols
exactly, with no local aliases, so the eventual book chapters share one notation and convert without
collision. Read this file before drafting any note; append to it when a note introduces a symbol not
already listed. Symbols are transcribed from FRAGILITY_METRICS.md; this register records usage, it
does not redefine canon.

**Status:** seeded from the meta-analytic-variants note (wsRQ/wGFQ), the first note in the series.

## Indices and structural symbols

| Symbol | Meaning |
|---|---|
| a, b, c, d | Cell counts of a single 2x2 outcome table (events and non-events of each arm). |
| N | Single-study sample size; N = a + b + c + d. |
| i | Study index (the i-th component study of a synthesis). |
| k | Study count (number of contributing studies). |
| N_i | Sample size of study i. |
| ΣN_j | Total pooled sample size, summed over all contributing studies j. |
| w_i | N-proportional pooling weight for study i; w_i = N_i / ΣN_j, with Σw_i = 1. |

## Metric symbols (canonical abbreviations — never aliased)

| Symbol | Family | Meaning |
|---|---|---|
| fr | universal index | Fragility coordinate: the native perturbation-fragility quotient for the design (0–1). |
| nb | universal index | Robustness coordinate, distance from therapeutic neutrality (0–1). |
| GFI | FQ family (base) | Global fragility index (integer count of minimal cell moves to flip significance). |
| GFQ | FQ family | Global fragility quotient; GFQ = GFI / N. |
| RQ | RQ family | Risk quotient (unsigned); distance from independence. |
| sRQ | RQ family | Signed risk quotient; sRQ = 4(ad − bc)/N²; |sRQ| = RQ. |
| MFQ | FQ family | Modified-arm fragility quotient. |
| CFQ | FQ family | Continuous fragility quotient. |
| SFQ | FQ family | Survival fragility quotient. |

## Meta-analytic (N-weighted pooled) symbols

| Symbol | Meaning |
|---|---|
| sRQ_i | Signed risk quotient of study i. |
| GFQ_i | Global fragility quotient of study i; GFQ_i = GFI_i / N_i. |
| GFI_i | Global fragility index of study i. |
| wsRQ | Weighted signed risk quotient; wsRQ = Σ(sRQ_i · w_i). Meta-analytic robustness coordinate. |
| wGFQ | Weighted global fragility quotient; wGFQ = Σ(GFQ_i · w_i). Meta-analytic fragility coordinate. |

## Conventions in force across the series

- **Subscripting:** metric name + underscore + study index, e.g., sRQ_i, GFQ_i, GFI_i.
- **Weighting:** the series weight operator is N-proportional only. Never inverse-variance, never
  Mantel–Haenszel. N-weighting preserves the model-free, estimator-independent property of the
  per-study metrics.
- **Robustness:** the words "robust" and "robustness" map exclusively to nb / distance from
  therapeutic neutrality. Never used as a synonym for classification stability.
- **Sign convention for sRQ:** declared per analysis from table orientation; the same orientation is
  applied to every study before pooling. The orientation used in any shared dataset is recorded in
  `series_dataset_ledger.md`.
## Changelog

- v1.0 — seeded from the meta-analytic-variants methods note (wsRQ, wGFQ, sRQ, GFQ, weight operator).