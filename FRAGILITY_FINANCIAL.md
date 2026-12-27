# FRAGILITY FINANCIAL v1.2.0
## Financial Fragility Sub-Canon: Corporate Interest-Rate Fragility (`IRF`) and Municipal Acid-Test Liquidity Fragility (`ATF` / `RevFQ`)
**Thomas F. Heston**  
*Department of Family Medicine, University of Washington, Seattle, WA, USA*  
*Department of Medical Education and Clinical Sciences, Washington State University, Spokane, WA, USA*  
**ORCID:** [0000-0002-5655-2512](https://orcid.org/0000-0002-5655-2512)  
**Version:** 1.2.0  
**Date:** December 26, 2026  
**Parent Canon:** `FRAGILITY_METRICS.md` (v15.2.1, Part XIII)

---

## Governance & Parent Canon Declaration

This document is the standalone **Financial Fragility sub-canon**, versioned independently of `FRAGILITY_METRICS.md` so financial-reporting rules, SEC EDGAR audit protocols, and worked 10-K examples can evolve without triggering unrelated version bumps in the statistical canon.

`FRAGILITY_METRICS.md` remains the **parent canon** for all shared conceptual rules and terminology:
- **Classification stability labels:** **`stable`** and **`unstable`** once a cutoff is declared. Never use `fragile` as a category label (the dimension name remains *fragility*).
- **Bidirectional discipline:** One unsigned perturbation metric applies on both sides of the decision boundary, with the baseline side stated explicitly. Never create a separate `Reverse` metric (parallel to bidirectional `Heston FI`).
- **Model-free discipline:** Every input comes directly from audited financial statements and footnotes. Never simulate counterfactuals, fit covariate models, or guess undisclosed splits.
- **Reporting discipline:** Always name the fragility form, threshold, baseline side, permitted perturbation, scope, and units.

Financial fragility metrics are **excluded** from the statistical `p–fr–nb` triplet, the Part II Quick Reference Table, and clinical-trial pipelines in `FRAGILITY_METRICS.md`.

---

## Part I: Scope, Stance, and Mapping to the Parent Canon

### 1.1 Purpose and Stance
Statistical fragility asks how small a perturbation to observed data flips a binary significance decision, $C(D) = I(p_T(D) < \alpha)$. Financial fragility asks the analogous question of audited corporate filings and primary municipal financial records: how small a shift in an underlying financial driver flips a headline solvency, coverage, or liquidity conclusion, $C(D) = I(T(D) \ge \tau)$?

This is **sensitivity arithmetic**, not fraud detection, an audit opinion, credit rating, or investment advice. Every corporate number traces to an audited SEC EDGAR 10-K filing cited by CIK, accession number, fiscal year end, and line/footnote location; every municipal number traces to primary public records (audited ACFRs, adopted budget ordinances, official financial reports, and statutory code) preserved with archival verification hashes.

### 1.2 Scope of v1.2.0
- **Corporate core (`IRF`, Parts II–V):** Audited annual SEC Form 10-K filings only. External analyst consensus forecasts (e.g., quarterly `EPS` beat vs. miss) remain excluded to preserve primary-source auditability. Simple corporate profit flips (`|OI| / Revenue` or `|NI| / Revenue`) are excluded because they reduce algebraically to operating and net margins; `IRF` targets debt-structure and refinancing vulnerability not captured by raw interest coverage (`ICR`).
- **Municipal & governmental extension (`ATF_GAAP`, `RevFQ`, & same-scope `AF`, Part VI):** Primary governmental public records—audited Annual Comprehensive Financial Reports (`ACFRs`) and adopted operating budgets/ordinances—kept strictly separated by accounting basis (GAAP vs. budgetary fund view). Because governmental General Funds target near-zero operating surplus rather than profit, corporate profitability and earnings-coverage flips are replaced by **Acid-Test Liquidity Fragility (`ATF_GAAP` and budget-view `RevFQ`)**, paired with a strict **same-scope Analysis Fragility (`AF`)** check comparing GAAP vs. budgetary accounting rules on the exact same fund scope.

### 1.3 Taxonomy Alignment with `FRAGILITY_METRICS.md` (Part I)

| Parent Canon Form | Status in Financial v1.2.0 | Financial Meaning / Rationale |
|---|---|---|
| **Perturbation fragility** | **Active (`IRF` corporate; `ATF_GAAP` & `RevFQ` municipal)** | Rule $(T, \tau)$ fixed; shift borrowing rate $\Delta r$ on exposed debt $D_{\text{exp}}$ (`IRF`), or shift liquid assets / adopted revenue across an acid-test liquidity boundary (`ATF_GAAP`, `RevFQ`). |
| **Analysis fragility (`AF`)** | **Active (Municipal, same-scope GAAP vs. Budget); Deferred (Corporate 10-K)** | Underlying fund/entity scope strictly fixed; vary only the accounting rule (GAAP modified-accrual vs. budgetary basis on the exact same fund, or corporate GAAP vs. non-GAAP). Shifting which funds or departments are included changes the dataset and is **not** valid `AF`. |
| **Resampling fragility (`RF`)** | **N/A (single filing / budget)** | A single audited 10-K, ACFR, or adopted budget contains no underlying random sample of observations to bootstrap. Multi-period or peer-panel resampling belongs outside the single-entity framework. |
| **Scaling fragility (`SFM`)** | **N/A (single filing / budget)** | Multiplying all statement lines by a constant $k$ at fixed margins never flips homogeneous thresholds (`OI ≥ 0`, `OI ≥ k·I`, `QA ≥ k·CL`). Fixed-cost scaling is operating leverage, not sample-size scaling. |

### 1.4 Structural Differences from Statistical Fragility
1. **No `GFI = 1` discrete floor:** In clinical trials, `GFI = 1` reflects one irreducible patient. Dollar balances on a 10-K are effectively continuous (and rounded to thousands or millions), so no universal dollar floor exists. Raw dollar gaps (`|OI − k·I|`) reflect company size and are reported only as supporting inputs, never as a primary cross-company index.
2. **No forced `0–1` quotient (`FFQ`):** Because an interest-rate shift $\Delta r$ in percentage points (pp) or basis points (`100 bps = 1 pp`) is already scale-free and directly comparable across firms of any size—and because central-bank and market rates move in additive basis points—dividing $\Delta r$ by the Federal Funds rate or by the company's own historical rate $r_0$ distorts cross-firm comparisons and breaks near $0\%$. `IRF` is therefore reported directly in **bps** (and optionally pp).
3. **Closest statistical cousin:** Structurally, a single company evaluated against a declared benchmark resembles single-arm `BFQ` (`FRAGILITY_METRICS.md` §3.5) rather than two-arm contingency-table `GFQ` or ground-truth diagnostic `DFQ` (though `IRF` is continuous rather than binomial).
4. **No separate `nb` coordinate in v1.0.0:** `IRF` measures perturbation distance to a declared economic coverage boundary ($k = 1.0\times$ or $2.0\times$) in native rate units; it does not instantiate the statistical `p–fr–nb` triplet.

---

## Part II: Interest-Rate Fragility (`IRF`) — Core Specification

Following the framework's plain-language reporting order, every `IRF` result states the **Flip** first, then the **Perturbation**.

### 2.1 Flip and Perturbation
- **Flip (for declared coverage multiplier $k$, standard $k = 1.0\times$ or $2.0\times$):** Does operating income cover $k\times$ gross interest expense?
  $$C_k(D) = I(\text{OI} \ge k \cdot I)$$
  - Baseline side **`≥ k×`** when $\text{OI} \ge k \cdot I$ (favorable side; under the $\ge$ rule, a firm starting above the line loses coverage once the rate increase *exceeds* the indicated shift).
  - Baseline side **`< k×`** when $\text{OI} < k \cdot I$ (adverse side; equality restores coverage from below, subject to rate-floor attainability in §3.6).
  - **Zero operating income ($\text{OI} = 0$):** Although $0 \ge k \cdot 0$ algebraically, `ICR = 0 / 0` is undefined and eliminating 100% of gross interest requires zero coupons across all debt; v1.0.1 therefore classifies $\text{OI} \le 0$ uniformly as **`unattainable` (`[U]`)**.
  - Because both operating income ($\text{OI}$) and gross interest expense ($I$) are **pre-tax**, no income-tax assumption is required.
- **Perturbation:** The annualized linear interest-rate shift $\Delta r$ applied to exposed debt $D_{\text{exp}}$ (under immediate repricing with fixed $\text{OI}$) that moves coverage to the boundary $k$:
  $$\text{IRF}_h(k) = \Delta r = \frac{|\text{OI} - k \cdot I|}{k \cdot D_h} = \frac{I}{D_h}\left|\frac{\text{ICR}}{k} - 1\right| \quad (I > 0,\; D_h > 0)$$
  - Holding `ICR` and $I$ fixed, halving exposed debt $D_h$ doubles $\Delta r$—showing directly why horizon-specific `IRF` carries information beyond `ICR`.
  - Multiply by $10{,}000$ for **basis points (bps)** (canonical reporting unit) or by $100$ for **percentage points (pp)**.
  - **Bidirectional (no `Reverse` label):** The same unsigned formula applies on both sides of $k\times$. Always report the baseline side (`≥ k×` or `< k×`) alongside $\Delta r$.
  - **Reference point:** $\Delta r$ is measured relative to the company's **own current contractual rate on $D_{\text{exp}}$**—the existing coupon for maturing fixed-rate debt and the current reset rate for floating-rate debt—*not* relative to an external market benchmark (e.g., SOFR or Federal Funds rate).

### 2.2 Three Standard Horizons

| Symbol | Name | Exposed Debt Base ($D_{\text{exp}}$) | Economic Meaning |
|---|---|---|---|
| **`IRF₁`** | **1-Year Interest-Rate Fragility** *(Primary)* | $D_{\text{1yr}} =$ unhedged variable-rate debt (post-swaps) $+$ fixed-rate debt maturing within 12 months (no double-counting) | Immediate 12-month repricing and refinancing exposure. Comparing year-end $D_{\text{1yr}}$ against full-year $\text{OI}$ assumes day-1 repricing, making `IRF₁` a **conservative lower bound** on $\Delta r$. |
| **`IRF₃`** | **3-Year Maturity-Wall Fragility** *(Companion)* | $D_{\text{3yr}} =$ unhedged variable-rate debt $+$ fixed-rate debt maturing in Years 1–3 (no double-counting) | Captures near-to-medium-term maturity cliffs hidden from `IRF₁` when a company has pushed Year-1 maturities into Years 2–3. |
| **`IRF_all`** | **Full-Refinancing Fragility** *(Long-Run Bound)* | $D_{\text{all}} =$ Total Debt (carrying basis, matching scope of $I$) | Long-run floor assuming *all* debt eventually refinances at the shifted rate. Satisfies $\text{IRF}_{\text{all}}(k) \le \text{IRF}_3(k) \le \text{IRF}_1(k)$ whenever $D_{\text{1yr}} \le D_{\text{3yr}} \le D_{\text{all}}$. |

**Long-Run Interpretation (`k = 1.0x`):** Letting $R_{\max} = \text{OI} / D_{\text{all}}$ and $r_0 = I / D_{\text{all}}$,
$$\text{IRF}_{\text{all}}(1.0\times) = \frac{|\text{OI} - I|}{D_{\text{all}}} = |R_{\max} - r_0|.$$
Note that this equality is an algebraic identity for *any* shared denominator $D_{\text{all}}$—it does **not** test or verify scope consistency. Scope and finance-lease symmetry must be verified directly against the 10-K debt and lease footnotes, and principal must be reconciled to carrying value separately.

### 2.3 Two Standard Thresholds (`k = 1.0x` and `k = 2.0x`)
- **`k = 1.0x` (Viability / Breakeven):** Operating profit exactly covers gross interest ($\text{OI} = I$). Directly matches the standard `ICR = 1.0x` distress line used in central-bank and credit-risk studies.
- **`k = 2.0x` (Covenant-Style Buffer):** Operating profit covers twice gross interest ($\text{OI} = 2I$). Separates stressed investment-grade and high-yield issuers inside the actionable `100–1,000 bps` range where `1.0x` leaves most non-distressed firms above `2,000 bps`.
- Custom thresholds (e.g., $k = 1.5\times$ or $2.5\times$ from a specific credit agreement) are permitted if declared explicitly in the notation `IRF₁(1.5x)`.

### 2.4 Avoiding Double-Counting in $D_{\text{1yr}}$ and $D_{\text{3yr}}$
Let $D_{\text{var,net}}$ denote net unhedged variable-rate debt at fiscal year end:
$$D_{\text{var,net}} = D_{\text{var,gross}} + N_{\text{fix}\to\text{flt}} - N_{\text{flt}\to\text{fix}}$$
where $D_{\text{var,gross}}$ includes floating-rate term loans, notes, drawn revolvers, and commercial paper; $N_{\text{fix}\to\text{flt}}$ is the notional of receive-fixed / pay-floating swaps; and $N_{\text{flt}\to\text{fix}}$ is the notional of pay-fixed / receive-floating swaps (capped at the hedged floating principal; note caps/collars separately).

Then $D_{\text{1yr}}$ is the **union** of repricing and maturing exposures within 12 months:
$$D_{\text{1yr}} = D_{\text{var,net}} + D_{\text{fix,mat}(\le 1\text{yr})}$$
where $D_{\text{fix,mat}(\le 1\text{yr})}$ includes **only fixed-rate** scheduled principal maturities in Year 1 that are not already floating—excluding commercial paper, variable-rate term-loan amortization, maturing variable-rate facilities, and fixed-rate instruments swapped to floating that also mature within 12 months (each counted once). The identical non-overlap union rule applies to Years 1–3 for $D_{\text{3yr}}$.

---

## Part III: Accounting Scope, Symmetry, Intervals, and Boundary Flags

### 3.1 Single-Scope Rule
All four quantities—$\text{OI}$, $I$, $D_{\text{exp}}$, and $D_{\text{all}}$—must come from the **exact same entity scope**: either all **consolidated**, or all **excluding a captive finance subsidiary** (e.g., Company excluding Ford Credit). For multi-registrant combined 10-Ks (such as utility holding companies like `DUK` and `NEE`, or REIT/OP filings like `SPG`), always extract the consolidated parent registrant unless a specific subsidiary is declared as the unit of analysis.

### 3.2 Finance-Lease and Financing-Obligation Symmetry
Finance leases and failed sale-leaseback financing obligations must be treated symmetrically across $I$, $D_{\text{exp}}$, and $D_{\text{all}}$:
- **Exclude both** when finance-lease interest and finance-lease liabilities are separately disclosed (or zero/immaterial), and when excluding them avoids disclosure discrepancies (e.g., `WMT` IS vs. Note 6 finance-lease interest gap).
- **Include both** when GAAP `Interest expense` embeds finance-lease or failed sale-leaseback interest without disclosing an accrual-basis split (e.g., `COST`, `NEE`, `CZR`). When included, add current finance-lease principal (Year-1 PV reduction) to $D_{\text{1yr}}$.

### 3.3 Gross Interest Expense (`I`) Rule
- Require **gross accrual interest expense** (before subtracting interest income), matching the declared lease scope.
- When a 10-K omits gross interest expense entirely (e.g., `AAPL`) or reports only `Interest expense, net` without disclosing interest income (e.g., `DAL`, `CHTR`, `NCLH`, `KSS`, `ATUS`), mark strict `IRF` as **`n/a`**.
- Net-reported `I` may be displayed only in an explicitly flagged sensitivity column (`NET*`), never pooled silently into strict-gross summaries.
- Always note material non-coupon items embedded in GAAP `Interest expense` when disclosed—specifically debt-extinguishment losses (e.g., `NCLH` `$272.5M`), unrealized derivative mark-to-market gains/losses (e.g., `NEE` `-$498M`), and capitalized interest / AFUDC-borrowed offsets.

### 3.4 Operating Income (`OI`) Rule
- Use the GAAP `Operating income (loss)` subtotal on the Consolidated Statements of Operations.
- For REITs or healthcare/industrial filers without an explicit `Operating income` subtotal (e.g., `O`, `MPW`, `HCA`), derive $\text{OI}$ transparently from audited income-statement lines as `Total revenues − (Total operating expenses excluding interest)` (or `Pre-tax income + Interest expense` when non-operating lines are absent) and document the exact line arithmetic.

### 3.5 Interval Reporting (`[low, high]`)
When a 10-K omits the fixed-vs.-variable split of Year-1 (or Year 1–3) scheduled maturities, or omits swap maturity buckets (e.g., `AAPL`, `AAL`, `UAL`, `VZ`, `CCL`, `NCLH`, `JBLU`, `LUMN`), **do not interpolate or guess**. Construct exact verifiable bounds $D_{\text{exp}} \in [D_{\text{lo}}, D_{\text{hi}}]$ from what is disclosed and report the resulting exact interval:
$$\text{IRF}(k) \in \left[\frac{|\text{OI} - k \cdot I|}{k \cdot D_{\text{hi}}},\;\frac{|\text{OI} - k \cdot I|}{k \cdot D_{\text{lo}}}\right].$$
The lower endpoint (from $D_{\text{hi}}$) is the **conservative lower bound** used for sorting and summary statistics.

### 3.6 Rate Floors, Upward Caps, and Boundary Flags

**Piecewise rate-floor constraint for rate cuts (`< k×`):** When a firm starts below $k\times$, restoring coverage requires reducing annual interest expense by $G = I - \text{OI}/k > 0$. Because individual debt tranches cannot reprice below zero (or a contractual rate floor), a parallel rate cut $\delta$ hits low-coupon floors first. Let $D_j$ be the exposed principal of tranche $j$ and $h_j$ its reducible rate above its contractual (or zero) floor. The exact floor-constrained rate cut is the smallest nonnegative $\delta$ solving:
$$\sum_j D_j \min(\delta, h_j) = G.$$
*Illustration:* Suppose a firm has two exposed `$50M` loans paying `1%` and `9%` (both floored at `0%`, total interest `$5M`) and `OI = $2M` at $k = 1.0\times$ (`G = $3M`). The linear formula gives `300 bps`, yet a `300 bps` cut moves rates to `0%` and `6%` (`$3M` interest), leaving a `$1M` shortfall; the true floor-constrained cut is **`500 bps`**—even though aggregate exposed interest (`$5M`) exceeds $G$. The symmetric logic applies to **upward rate caps** on the `≥ k×` side when tranches carry contractual interest-rate caps.

Because SEC 10-K filings rarely disclose tranche-by-tranche contractual floors for every exposed obligation, v1.0.1 reports the linear $\Delta r$ as a **lower bound on the required rate cut** (when tranche rates are heterogeneous and floors bind) and keeps **two judgments strictly separate** per horizon and threshold: (1) the **aggregate exposed-interest screen** (`[agg]` vs. `[U]` vs. `[?]`) and (2) **contractual tranche-level feasibility** (unverified unless all tranche coupons and floors are tabulated).

| Flag / Status | Trigger Condition | Interpretation & Reporting |
|---|---|---|
| **`unattainable` (`[U]`)** | Baseline is `< k×` **and** either (a) $\text{OI} \le 0$, or (b) $G = I - \text{OI}/k > \sum_j D_j h_j$ (or $G$ exceeds the upper bound of current annualized interest on $D_{\text{exp}}$). | No non-negative interest rate on $D_{\text{exp}}$ can restore $\text{OI} \ge k \cdot I$. Report the linear $\Delta r$ with `[U]` (analogous to boundary-limited flags in `FRAGILITY_METRICS.md`). Exclude `[U]` firms from summary medians. |
| **`feasibility unknown` (`[?]`)** | Baseline is `< k×` with $\text{OI} > 0$, $G \le I$, and 10-K disclosures do not establish whether $G \le I_{\text{exp}}$ (e.g., `AAL` at `2.0x`, `WBD` at 3 years `1.0x`). | Retain linear $\Delta r$ and flag `[?]`. Never default missing exposed-interest data to passing the aggregate screen. |
| **`aggregate screen pass` (`[agg]`)** | Baseline is `< k×`, $\text{OI} > 0$, and $G$ is verified at or below the lower bound of current annualized interest on $D_{\text{exp}}$. | **Display `[agg]` visibly in every table** so aggregate passes stay distinct from verified contractual feasibility. Linear $\Delta r$ is a lower bound on the required cut; contractual floor feasibility remains unverified unless $\sum_j D_j \min(\delta, h_j) = G$ is solved across all tranches. Label summary populations **"included by aggregate screen."** |
| **`no exposure` (`∞`, `D_exp = 0`)** | $D_{\text{exp}} = 0$ (zero unhedged variable debt and zero debt maturing in the horizon). | No direct rate-repricing exposure within the horizon (e.g., `M`, `KSS` at 1 year). Report `∞ (D = 0)` (serialize as `null` in strict RFC 8259 JSON with `status = "no-exp"`) and inspect `IRF₃` / `IRF_all`. |
| **`n/a`** | Gross `I` undisclosed, or $D_{\text{exp}}$ unseparable (e.g., swaps mixing existing and future debt with no breakdown and no Item 7A earnings sensitivity, as in `NEE`). | Do not impute. State the exact blocking disclosure gap. |

### 3.7 Resetting and Expiring Instruments Within 12 Months
Loans that automatically step up from fixed to floating within 12 months (e.g., CARES/PSP airline loans resetting to `SOFR + 2.00%` in 2026) and pay-fixed interest-rate swaps expiring within 12 months (e.g., `SPG` `$411M` Mar-2026 expiry; `ATUS` `$575M` Dec-2026 expiry) are **not** variable at the fiscal-year-end balance-sheet instant, yet expose the firm within the year.
- **v1.0.1 rule:** Use strict **point-in-time year-end** $D_{\text{1yr}}$ as the primary reproducible baseline, and report the post-reset / post-expiry $D_{\text{1yr}}$ as an explicit sensitivity note whenever material.

### 3.8 Provisional Interpretation Bands (Not Yet Frozen)
Consistent with `FRAGILITY_METRICS.md` discipline, `stable` / `unstable` cutoffs for `IRF` are **not declared** in v1.0.1 until a larger multi-sector EDGAR calibration corpus is assembled. For descriptive reporting in pilot studies, group values included by the aggregate screen (distinguishing `[agg]` from upward shocks and from `[?]`) into three practical rate-shock zones: **`≤ 500 bps`** (within a single tightening/easing cycle), **`500 < IRF ≤ 1,000 bps`** (severe cycle shock), and **`> 1,000 bps`** (extreme shock), alongside `[U]`, `[?]`, `∞ (D = 0)`, and `n/a`.

---

## Part IV: SEC EDGAR 10-K Audit Protocol

Every published `IRF` calculation must follow this 9-step audit sequence:

1. **Source & Metadata:** Retrieve the target Form 10-K from SEC EDGAR (`data.sec.gov` / `sec.gov/Archives`) with a declared `User-Agent` and polite throttling ($\ge 0.25\text{ s}$ between requests). Record CIK, entity name, accession number, filing date, fiscal year end, and direct EDGAR URL.
2. **Period & Filing Check:** Verify income-statement figures span 340–385 days ending on fiscal year end and balance-sheet figures are instants at that date, taken strictly from the target accession (no later restated comparatives mixed in).
3. **Single-Scope Selection:** Confirm parent consolidated registrant (avoiding subsidiary tables in combined 10-Ks) and decide consolidated vs. excluding captive finance subsidiary.
4. **Operating Income (`OI`):** Match directly to the printed Consolidated Statements of Operations (or document derived line arithmetic for REITs/non-subtotal filers).
5. **Gross Interest (`I`) & Lease Check:** Verify gross interest expense vs. interest income; check lease footnotes for finance-lease interest and check for embedded debt-extinguishment or derivative MTM items. Lock finance-lease symmetry.
6. **Total Debt (`D_all`):** Reconcile Balance Sheet short-term borrowings, current maturities, and long-term debt (plus finance leases / financing obligations if included) to the Debt footnote carrying and principal tables.
7. **Exposed Debt (`D_1yr`, `D_3yr`):** Extract gross variable debt (including CP, drawn revolvers, and fixed-to-floating swaps), subtract variable-to-fixed swaps, and add **fixed-rate** maturities for Year 1 (and Years 1–3) with zero double-counting. **Always verify maturity years against the printed footnote text**—do not trust XBRL `NextTwelveMonths` tags blindly (in the pilot, Macy's FY2025 10-K tagged its FY2027 `$34M` Year-2 maturity as `NextTwelveMonths`, while true Year-1 maturities were `$0`). Use `[low, high]` bounds whenever fixed/variable maturity splits are omitted.
8. **Item 7A Cross-Check:** When Item 7A states a dollar impact per `+100 bps` (or `+50 bps` / `10%` relative) shock, verify it against the **unhedged variable-rate slice** ($D_{\text{var,net}}$) only—noting Item 7A normally excludes fixed-rate maturing debt (and sometimes excludes commercial paper, as in `AAPL`).
9. **Compute, Flag, & Report:** Compute `ICR`, baseline side (`≥ k×` or `< k×`), `IRF₁`, `IRF₃` (when available), and `IRF_all` at $k = 1.0\times$ and $2.0\times$; store and evaluate per-horizon, per-threshold feasibility (`upward`, `attainable_agg`, `[U]`, `[?]`, `∞`, `n/a`) with exact exposed-interest sources; verify debt/lease scope directly against the 10-K notes (and reconcile principal to carrying value separately); and record 12-month resets/expiries and material subsequent events.

---

## Part V: Feasibility Pilot — 28 Audited SEC 10-K Filings

The v1.0.1 specification was tested in a **28-company feasibility pilot** using audited FY2025/FY2026 SEC 10-K filings (16 large-cap / investment-grade / mixed controls + 12 high-yield / leveraged issuers across tech, retail, grocery, auto, airlines, telecom, cable, utilities, REITs, cruise, gaming, media, and healthcare). Full filing citations, line-level audit notes, and reproducible per-horizon feasibility scripts live in `irf_pilot/PILOT_REPORT_28.md` and `irf_pilot/compute_irf_28.py`. This 28-firm study is a **feasibility pilot** pending broader multi-sector validation and tranche-level floor verification.

### 5.1 Pilot Distribution Summary (Strict Gross `I`, n = 28)

Medians are reported as `[lower-endpoint median, upper-endpoint median]` to bracket exposure-interval uncertainty (§3.5). The included column counts firms **included by aggregate screen** (upward shocks plus `< k×` firms passing the aggregate zero-floor check, marked `[agg]` in the full table; contractual tranche floors are unverified).

| Metric | Included by aggregate screen (`n`) | Median `[lo, hi]` (bps) | `≤ 1,000 bps` throughout | Spanning `1,000 bps` | `> 1,000 bps` | `[U]` | `[?]` | `D = 0` | `n/a` |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| **`IRF₁ (1.0x)`** | 15 | 4,740–5,668 | **2** (`AAL` `[agg]`, `MPW`) | 0 | 13 | 5 | 0 | 1 | 7 |
| **`IRF₁ (2.0x)`** | 13 | 1,541–1,916 | **4** (`O` `[agg]`, `KR`, `DUK`, `SPG`) | **1** (`UAL`: 760–1,110) | 8 | 6 | 1 (`AAL`) | 1 | 7 |
| **`IRF_all (1.0x)`** | 19 | 1,176–1,176 | **9** | 0 | 10 | 3 | 0 | 0 | 6 |
| **`IRF_all (2.0x)`** | 19 | 402–402 | **15** | 0 | 4 | 3 | 0 | 0 | 6 |

*(Including the 5 net-only `NET*` filings adds 3 firms included by aggregate screen to `IRF₁ (1.0x)`—`NCLH`, `CHTR`, `DAL`—plus `ATUS` `[U]` and `KSS` `D = 0`, reducing `n/a` from 7 to 2: `AAPL` and `NEE`.)*

### 5.2 Key Feasibility Findings
1. **`IRF₁` adds information beyond `ICR`:** `VZ` has a *higher* `ICR` than `T` (`4.45x` vs. `3.63x`) and a higher `IRF_all` (`1,457` vs. `1,299 bps`), yet is roughly **4× more exposed over 1 year** (`IRF₁ = 4,340–5,397 bps` vs. `20,227 bps`) because of `$34.6B` in effective floating debt (including `$23.7B` fixed-to-floating swaps). Likewise, `UAL` (`ICR = 3.43x`, `IRF₁ = 2,582–3,770 bps`) sits closer to the 1-year flip than `DUK` (`2.40x`, `4,740 bps`) and `KR` (`2.26x`, `5,668 bps`).
2. **Threshold and horizon complementarity:** At `1.0x`, only `AAL` (`151–170 bps [agg]`, `< 1.0x`) and `MPW` (`207 bps`, `1.06x`) landed within `0–1,000 bps` among strict-gross firms, while the remaining 13 firms exceeded `2,000 bps`. Adding `k = 2.0x` brought 4 strict-gross firms wholly inside `≤ 1,000 bps` plus 1 spanning the cutoff (`UAL` `760–1,110 bps`), and adding `IRF₃` exposed multi-year maturity walls hidden from `IRF₁` (e.g., `THC` dropped **52×** from `340,127 bps` at 1 year to `6,539 bps` at 3 years; `MPW` dropped from `207` to `81 bps`).
3. **Necessity of separating `[agg]`, `[U]`, and `[?]` per horizon:** At `IRF₁ (1.0x)`, **5** strict-gross firms triggered `[U]` (`F`, `LUMN`, `JBLU` from $\text{OI} \le 0$; `CZR` and `WBD` because $G > I_{\text{exp}}$; `6` including net-only `ATUS`). For `WBD` at 3 years, the Note 11 five-year ceiling (`$1,344.0M` = `$15B @ 7.22%` + all `$6,659M @ 3.92%`, `≤ $1,346M` allowing rounding) proves **`934 bps [U]`** at `2.0x` (`G = $1,684M`) while leaving **`729 bps [?]`** at `1.0x` (`G = $1,315M`). At `IRF₁ (2.0x)`, `O` (`189 bps [agg]`, `~$169.5M` exposed interest per Item 7A) passes the aggregate screen, `AAL` stays `[?]` (a floor-aware sensitivity under elected spreads yields `~$961.1M < $982.5M`), and on net-only `NCLH`, 3-year `2.0x` (`369–404 bps [agg]`) is a linear sensitivity whose zero-floor lower bound rises to `381–419 bps` once its low-coupon 2027 exchangeable notes (`1.125%`, `2.5%`) are accounted for.
4. **Disclosure and scope realities:** `6 of 28` (21%) omitted gross interest expense; `M` contained an XBRL `NextTwelveMonths` mis-tag; `CZR`'s `$13.1B` failed sale-leaseback financing obligations commingled interest into GAAP `I` and flipped `ICR` from `2.29x` (debt-only cash proxy) to `0.80x` `[U]`; and 6 firms carried material 12-month loan resets (`AAL`, `DAL`, `UAL`, `JBLU`) or swap expiries (`SPG`, `ATUS`).

---

## Part VI: Municipal & Governmental Extension — Acid-Test Liquidity Fragility (`ATF` / `RevFQ`)

### 6.1 Rationale: Replacing Profitability with a Liquidity Acid Test
Corporate fragility metrics centered on earnings (`OI > 0`, `NI > 0`, or `OI ≥ k·I`) do not translate cleanly to municipal General Funds or other governmental operating funds. Municipalities are legally structured to adopt near-balanced budgets rather than maximize profit, so an operating-surplus flip across `$0` is small by statutory design and uninformative as a primary solvency screen.

For governmental funds, the economically operative decision boundary is **short-term liquidity**—an **acid test** asking how small a shock flips liquid assets or unencumbered reserves across a declared obligation or operating-buffer floor. Consistent with the parent canon, every municipal fragility metric requires two elements: (a) a binary outcome with a clearly defined flipping point, and (b) a perturbation metric giving the percentage shift needed to flip it—strictly **model-free**, **bidirectional** (unsigned magnitude with baseline side stated explicitly; never a separate `Reverse` metric), and reporting the **Flip** first, then the **Perturbation**.

Because governments report on two distinct official accounting bases—**GAAP (Annual Comprehensive Financial Reports / ACFRs)** and **Budgetary basis (adopted ordinances, budget books, and quarterly reports)**—the municipal extension enforces strict basis separation across two non-commingled tracks:

| Track | Primary Source & Basis | Decision Flip ($C(D)$) | Primary Perturbation Metric |
|---|---|---|---|
| **Track A: `ATF_GAAP`** *(Audited Balance-Sheet Acid Test)* | Audited ACFR Governmental Fund Balance Sheet (`GAAP`) | $I(QA \ge k \cdot CL)$, standard $k = 1.0\times$ (optional strict cash-only companion `ATF_cash`) | `% of current liabilities` (`ATF_GAAP,L`) and `% of annual GAAP expenditures` (`ATF_GAAP,E`), plus supporting `$` gap |
| **Track B: `RevFQ`** *(Budget-View Operating Acid Test)* | Adopted budget ordinances & official reserve schedules (`Budget view`) | $I(R_{\text{end}} \ge \tau)$ where $\tau = m \cdot E_{\text{annual}}$ (primary: 1-month floor $m = 1/12$; companions: GFOA 2-month $m = 1/6$, statutory $p_{\text{stat}}$, and exhaustion $m = 0$) | **Revenue Fragility Quotient (`RevFQ`)**: minimum `%` shift in adopted horizon revenue needed to cross $\tau$ (holding spending fixed), plus supporting `$` gap |

### 6.2 Track A: Audited GAAP Balance-Sheet Acid-Test Flip (`ATF_GAAP`)
- **Flip (for declared liquidity coverage ratio $k$, standard $k = 1.0\times$):** Do unrestricted liquid quick assets ($QA$) cover current liabilities ($CL$) of the declared governmental fund?
  $$C_k(D) = I(QA \ge k \cdot CL)$$
  - Baseline side **`≥ k×`** when $QA \ge k \cdot CL$ (favorable side; an adverse shift *exceeding* the reported perturbation flips the fund below $k\times$).
  - Baseline side **`< k×`** when $QA < k \cdot CL$ (adverse side; an unsigned liquidity improvement of at least the reported perturbation restores $k\times$).
- **Component Scope & Restricted-Asset Symmetry:**
  - **Quick Assets ($QA$):** Cash and cash equivalents $+$ fund share of pooled cash/investments (pooled equity) $+$ unrestricted short-term investments $+$ unrestricted current receivables (taxes, accounts, due from other governments/funds due within the availability period). Strictly **exclude** nonspendable items (inventories, prepaids), long-term interfund advances, and legally restricted grant cash unless matched symmetrically on the liability side.
  - **Current Liabilities ($CL$):** Accounts payable, accrued wages/benefits, short-term interfund payables, and other current fund obligations.
  - **Restricted-Match Symmetry Rule (parallel to `IRF` §3.2 lease symmetry):** Restricted grant cash/receivables (e.g., unspent federal grant balances) and their offsetting unearned revenue or unavailable deferred inflows must be treated **symmetrically**—either excluded from both $QA$ and $CL$ (preferred for unrestricted general-fund liquidity) or included in both with an explicit `[RM]` disclosure note.
  - **Strict Cash-Only Companion (`ATF_cash`):** Restricts the numerator to `Cash + Pooled Equity + Unrestricted Short-Term Investments` (excluding receivables). Recommended whenever receivable collectibility or audit adjustments are material.
- **Perturbation Formulas (Bidirectional, Unsigned):**
  - Supporting dollar gap: $\Delta D = |QA - k \cdot CL|$.
  - **Liability-basis quotient:**
    $$\text{ATF}_{\text{GAAP},L}(k) = \frac{|QA - k \cdot CL|}{k \cdot CL} = \left|\frac{QR}{k} - 1\right| \quad (CL > 0)$$
    where $QR = QA / CL$ is the fund quick ratio.
  - **Expenditure-scale quotient (cross-city reserve comparability):**
    $$\text{ATF}_{\text{GAAP},E}(k) = \frac{|QA - k \cdot CL|}{E_{\text{GAAP}}} \quad (E_{\text{GAAP}} > 0)$$
    where $E_{\text{GAAP}}$ is annual GAAP fund expenditures (excluding transfers out, matching the ACFR Statement of Revenues, Expenditures, and Changes in Fund Balances).
- **Track A Boundary Flags:**

| Flag / Status | Trigger Condition | Interpretation & Reporting |
|---|---|---|
| **`negative pooled equity` (`[NPE]`)** | Fund cash / pooled investment equity is $\le 0$ at fiscal year end (the fund is effectively drawing on the citywide cash pool). | Display `[NPE]` visibly alongside `ATF_GAAP` and `ATF_cash` even when receivables keep $QA > 0$. |
| **`restricted-match sensitivity` (`[RM]`)** | Material restricted grant cash/receivables and offsetting unearned revenue or deferred inflows exist on the fund balance sheet. | Document whether restricted balances were symmetrically excluded (preferred) or included, and report sensitivity if material. |
| **`n/a`** | Source document omits full current liabilities or restricted-asset splits needed to verify $QA$ and $CL$. | Do not impute or approximate from fund balance alone. Record `n/a` and name the exact ACFR balance-sheet lines required. |

### 6.3 Track B: Budget-View Operating Acid Test & Revenue Fragility Quotient (`RevFQ`)
When evaluating a forward-looking adopted budget (annual or biennial) where audited GAAP balance sheets do not yet exist, Track B applies an **operating liquidity acid test** to projected ending unencumbered reserve accounts ($R_{\text{end}}$):
- **(a) Outcome & Flip Point (for declared floor $\tau = m \cdot E_{\text{annual}}$):**
  $$C_m(D) = I(R_{\text{end}} \ge m \cdot E_{\text{annual}})$$
  - **Standard municipal floors:**
    - **`m = 1/12` (`8.33%`, 1-Month Operating Acid Test — Primary Operational Floor):** Minimum payroll and bill-paying cash buffer (one month of final-year adopted operating spending).
    - **`m = 1/6` (`16.67%`, GFOA 2-Month Benchmark — Companion):** Government Finance Officers Association minimum recommended unrestricted General Fund balance.
    - **`m = p_stat` (Codified Statutory Policy Floor):** Jurisdiction-specific municipal code requirement (e.g., `25%` of ongoing expenses).
    - **`m = 0` (`$0`, Reserve Exhaustion Floor):** Complete depletion of declared reserve accounts.
- **(b) Fragility Metric — Revenue Fragility Quotient (`RevFQ`, Bidirectional, Unsigned):**
  $$\text{RevFQ}(m) = \frac{|R_{\text{end}} - m \cdot E_{\text{annual}}|}{\text{Adopted Horizon Revenue}} \quad (\text{Adopted Horizon Revenue} > 0)$$
  - **Why adopted revenue is the sole primary denominator:** Total adopted revenue is externally exposed to economic and tax-base variance outside the city's direct control, is printed directly in every adopted budget ordinance without requiring unpublished line-item detail, and is directly comparable across municipalities. Internally controlled cost lines (such as payroll) are excluded as primary denominators because cities can manage them through hiring freezes or contract negotiations.
  - **Holding spending fixed:** `RevFQ` measures the minimum uniform percentage shift in budgeted horizon revenue required to flip $R_{\text{end}}$ across $\tau$, holding adopted spending fixed. Always state the baseline side (`≥ τ` or `< τ`) and supporting dollar gap $|R_{\text{end}} - \tau|$.

### 6.4 Municipal Analysis Fragility (`AF`): Same-Scope GAAP vs. Budget Check
In governmental finance, the same underlying fund may be reported under both **GAAP (modified-accrual ACFR)** and **Budgetary basis (adopted/budget-to-actual schedules)**. `FRAGILITY_FINANCIAL` v1.2.0 permits **Analysis Fragility (`AF`)** for comparing GAAP vs. Budget reporting rules subject to one strict fixed-data rule:
- **Mandatory Same-Scope Guardrail:** Valid `AF` requires holding the **exact same fund / entity scope fixed** and varying **only the accounting rule** (e.g., GAAP modified-accrual recognition, encumbrance treatment, or GASB lease/fund-balance classification vs. budgetary cash/encumbrance rules on the *identical* budgetary General Fund, such as the ACFR Budgetary Comparison Schedule reconciled to GAAP for that exact fund).
- **Prohibited Scope-Shift Comparisons (Not `AF`):** Never label a comparison as `AF` if the two views bundle **different funds or departments** (for example, comparing a standalone budgetary General Fund against a GAAP General Fund that combines additional sub-funds such as EMS or Library, or comparing one department's headcount against a multi-department total). Changing which entities are included changes the dataset $D$ rather than the analytical rule $T$ and violates fixed-data `AF`.
- **Standard `AF` Labels (Same-Scope Comparisons Only):**
  - **`Analysis-stable`:** Headline threshold classification holds under both GAAP and Budget accounting rules on the same fund scope.
  - **`Analysis-unstable`:** Headline threshold classification flips solely when switching between GAAP and Budget accounting rules on the same fund scope.

### 6.5 Municipal Public-Records Audit Protocol (6 Steps)
1. **Primary-Source Archival & Fingerprinting:** Acquire every ACFR, adopted budget ordinance, quarterly report, and municipal code section from official portals; archive local copies and record SHA-256 verification hashes.
2. **Strict Basis Separation:** Tag every table and calculation as `GAAP (ACFR)` or `Budget view (Fund #)`. Never add or pool totals across bases.
3. **Scope & Restricted-Match Verification (`ATF_GAAP`):** Reconcile balance-sheet quick assets and current liabilities directly to ACFR notes; apply restricted-asset/liability symmetry (`[RM]`) and screen for negative pooled equity (`[NPE]`).
4. **Reserve & Policy Verification (`RevFQ`):** Confirm adopted horizon revenue, final-year adopted spending, projected ending unencumbered reserves, and any codified statutory reserve-policy text directly from adopted budget ordinances and municipal code.
5. **Same-Scope `AF` Verification:** If reporting `AF` (GAAP vs. Budget), verify from the ACFR reconciliation schedule that both figures cover the **exact same fund scope**; otherwise report GAAP and Budget results side by side as separate bases rather than claiming fixed-data `AF`.
6. **Compute, Flag, & Report:** Report **Flip** then **Perturbation** (bidirectional, baseline side stated) alongside all applicable flags (`[NPE]`, `[RM]`, `n/a`).

### 6.6 Generic Illustrative Worked Example (Hypothetical Municipal General Fund)
*Illustration only (synthetic round numbers demonstrating both tracks; not a real jurisdiction):*

- **Track B — Budget-View Operating Acid Test (`RevFQ`):** Suppose *City X* adopts a biennial General Fund budget with `$480.0M` in two-year adopted revenue, `$240.0M` in Year-2 adopted spending, and projected Year-2 ending unencumbered reserves of `$22.0M`.
  - **a) Outcome & Flip Point (1-Month Operating Acid Test):** $\tau = \$240.0\text{M} \div 12 = \$20.0\text{M}$. Baseline $R_{\text{end}} = \$22.0\text{M}$ (**passes**, baseline side `≥ 1 mo`; cushion = `\$2.0M`).
  - **b) Fragility Metric (`RevFQ`):**
    $$\text{RevFQ}(1/12) = \frac{|\$22.0\text{M} - \$20.0\text{M}|}{\$480.0\text{M}} = 0.42\% \quad (\text{unstable under } < 1\% \text{ convention})$$
  - *Companion boundaries (same `$480.0M` revenue denominator):* Against a `25%` statutory reserve policy (`\$60.0M`), baseline is `< 25%` with dollar gap `\$38.0M` (`RevFQ = 7.92%`); against reserve exhaustion (`\$0`), baseline is `≥ $0` with dollar gap `\$22.0M` (`RevFQ = 4.58%`).
- **Track A — Audited GAAP Balance-Sheet Acid Test (`ATF_GAAP`):** Suppose *City X*'s audited ACFR General Fund balance sheet reports `$45.0M` in unrestricted quick assets ($QA$), `$40.0M` in current liabilities ($CL$, with restricted grant cash and unearned revenue excluded symmetrically `[RM]`), positive pooled equity, and `$240.0M` in annual GAAP expenditures ($E_{\text{GAAP}}$).
  - **Flip (`k = 1.0×`):** $QR = 45.0 / 40.0 = 1.125\times$ (baseline side **`≥ 1.0×`**; dollar gap = `\$5.0M`).
  - **Perturbations:** $\text{ATF}_{\text{GAAP},L}(1.0\times) = 5.0 / 40.0 = 12.50\%$ of current liabilities; $\text{ATF}_{\text{GAAP},E}(1.0\times) = 5.0 / 240.0 = 2.08\%$ of annual GAAP expenditures.
- **Same-Scope `AF` Check (GAAP vs. Budget):** If *City X*'s budgetary comparison schedule reconciles the **identical** General Fund scope from `$22.0M` (budgetary basis, `9.2%` of spending) to `$19.0M` (GAAP modified-accrual basis after accruing year-end liabilities, `7.9%` of spending), the 1-month (`8.33%`) Acid Test verdict flips from pass to fail solely on accounting basis → **`Analysis-unstable`**.

### 6.7 Provisional Stability Convention (`RevFQ < 1%`)
Parallel to the parent canon's declared convention (`GFQ < 0.01` in `FRAGILITY_METRICS.md`), v1.2.0 adopts a **provisional, declared stability band** for municipal `RevFQ`:
- **`unstable`:** **`RevFQ < 1.0%` (`< 0.01`)** (less than a 1% shift in adopted horizon revenue flips the liquidity classification).
- **`stable`:** **`RevFQ ≥ 1.0%` (`≥ 0.01`)**.

Like `GFQ < 0.01`, this `1%` cutoff is a **provisional declared tolerance convention**—not a derived threshold—and remains subject to calibration across a multi-city municipal ACFR and budget corpus. It should always be read beside the jurisdiction's own historical budget-to-actual revenue variance percentages. Numeric cutoffs for `ATF_GAAP` (`ATF_GAAP,L` / `ATF_GAAP,E`) remain unfrozen pending multi-city balance-sheet calibration.

---

## Part VII: Prior Art, Positioning, and Deferred Extensions

### 7.1 Prior-Art Boundaries
Based on initial literature screening, neither `IRF₁` (corporate) nor the standardized dual-track `ATF_GAAP` / `RevFQ` + same-scope `AF` municipal formulation appears to exist as a named, bidirectional, model-free fragility framework with explicit boundary flags. Five adjacent precedents must be cited accurately in any manuscript:
1. **Practitioner breakeven-rate / debt-capacity calculations:** Solving `ICR = 1.0x` for a maximum borrowing rate (or inversely solving for maximum debt capacity `EBITDA / (rate × min_coverage)`) uses the same total-debt algebra as `IRF_all` (`|R_max − r₀|`), without standardized near-term `D_exp`, bidirectionality, or 10-K audit protocol. *(Do not cite uncited textbook formulas without verifying a primary textbook source.)*
2. **Central-bank corporate coverage stress tests:** The Bank of England (2021, 2023) expresses corporate vulnerability as the upward borrowing-cost shock (e.g., `> 200 bps` / `> 800 bps`) needed to push the **aggregate share** of low-coverage firms to crisis-era levels—inverting in the aggregate, not per firm. Federal Reserve FEDS Notes (e.g., 2024 corporate debt-servicing scenario analyses) incorporate debt structure and maturity walls in forward scenario projections of firm shares.
3. **Academic floating-rate exposure measures:** Papers such as Ippolito, Ozdagli, and Perez-Orive (FEDS 2017-026) and Gürkaynak et al. (CESifo WP 7898) construct firm-level unhedged floating-rate or maturity-weighted debt exposure from 10-K filings for monetary-policy transmission regressions, rather than computing a per-firm flip distance to `ICR = k×`.
4. **Reverse stress testing (RST):** Regulatory frameworks (e.g., UK Prudential Regulation Authority rulebook) require scenario-based reverse stress tests identifying adverse events that render a business plan unviable—typically simulation-driven for financial institutions, not a closed-form primary-record formula.
5. **Municipal fiscal-health and liquidity benchmarks:** The Government Finance Officers Association (`GFOA`) unrestricted fund-balance guidelines (minimum 2 months of operating revenues/expenditures), ICMA's *Financial Trend Monitoring System*, state auditor fiscal-stress portals, and municipal credit-rating scorecards (Moody's, S&P) evaluate static liquidity and fund-balance ratios, rather than expressing bidirectional revenue-flip quotients (`RevFQ`), balance-sheet acid-test flip quotients (`ATF_GAAP`), and a formal same-scope GAAP-vs.-Budget `AF` invariance screen.

*Pre-publication requirement:* Conduct a formal Scopus, OpenAlex, SSRN, GASB/GFOA, and credit-rating agency methodology (Moody's, S&P, Fitch) sweep—and verify every primary URL and quotation directly—before submitting a manuscript.

### 7.2 Deferred Extensions (Post-v1.2.0)
- **Discrete entity-loss flips (all-or-nothing counterparties):** Losing one or more disclosed $\ge 10\%$ corporate major customers or operating segments to flip $\text{OI} < 0$ (or losing a single discrete named municipal grant or major taxpayer)—the closest financial analog to discrete `GFI = 1`, kept strictly for all-or-nothing entity losses rather than partial continuous budget variances.
- **Accounting-estimate flips:** Minimum percentage shift in a critical estimate (inventory valuation, bad-debt allowance, goodwill, warranty reserve) flipping net income across `$0`.
- **Free Cash Flow (`FCF`) flip:** Cash-flow perturbation to cross `FCF = 0`.
- **Corporate `AF` matrix:** Systematic same-scope comparison for SEC 10-Ks (GAAP vs. non-GAAP, gross vs. net interest).
- **Multi-city `ATF` / `RevFQ` calibration corpus:** Multi-jurisdiction ACFR and budget pilot across population tiers to evaluate empirical distributions of `ATF_GAAP`, `ATF_cash`, and `RevFQ` and calibrate stability bands.
- **External-benchmark expectations layer:** Quarterly `EPS` beat vs. miss relative to analyst consensus dispersion (kept strictly separate from the 10-K-only core).

---

## Part VIII: Minimum Reporting Checklists & Changelog

### 8.1 Minimum Reporting Checklist for Corporate `IRF`
Every reported `IRF` result must include:
1. **Filing ID:** Ticker, entity name, CIK, 10-K accession number, fiscal year end, filing date, and EDGAR URL.
2. **Scope declaration:** Consolidated vs. ex-finance subsidiary, and finance-lease / financing-obligation inclusion or exclusion (applied symmetrically to $I$, $D_{\text{exp}}$, and $D_{\text{all}}$).
3. **Flip & baseline:** Threshold $k$ (`1.0x`, `2.0x`, or custom), `ICR` ($\text{OI} / I$), and baseline side (`≥ k×` or `< k×`).
4. **Perturbation results:** `IRF₁(k)` (exact or `[low, high]` interval in bps), `IRF₃(k)` when maturities permit, and `IRF_all(k)`, with per-horizon, per-threshold feasibility flags (`[agg]`, `[U]`, `[?]`, `∞ (D = 0)`, `n/a`, or `NET*`) and exposed-interest sources when `< k×`.
5. **Audit notes:** Item 7A sensitivity cross-check on $D_{\text{var,net}}$, any 12-month loan resets or swap expiries, and any material non-coupon items embedded in $I$.

### 8.2 Minimum Reporting Checklist for Municipal `ATF_GAAP`, `RevFQ`, & `AF`
Every reported municipal fragility analysis must include:
1. **Primary-record IDs:** Jurisdiction, fund name/number, fiscal years covered, primary record citations (ACFR, adopted budget ordinance, municipal code), and archival verification hashes (SHA-256).
2. **Basis declaration:** Explicit separation of `GAAP (ACFR)` (`ATF_GAAP`, `ATF_cash`) from `Budget view` (`RevFQ`); never commingle totals across bases.
3. **Flip & baseline:** Exact threshold ($k = 1.0\times$ for `ATF_GAAP`; $m = 1/12$, $1/6$, statutory $p_{\text{stat}}$, or $0$ for `RevFQ`), observed baseline figure, and baseline side (`≥` or `<`).
4. **Perturbation results & flags:** Unsigned dollar gap plus normalized quotient (`ATF_GAAP,L` / `ATF_GAAP,E` or `RevFQ` over adopted horizon revenue, with provisional `< 1%` unstable / `≥ 1%` stable label for `RevFQ`), and all triggered boundary flags (`[NPE]`, `[RM]`, `n/a`).
5. **Same-scope `AF` check (when applicable):** GAAP vs. Budget comparison strictly on the verified identical fund scope (`Analysis-stable` vs. `Analysis-unstable`), never across mismatched fund bundles or department boundaries.

### 8.3 Changelog

**Version 1.2.0** (December 26, 2026)
- **Standardized budget-view municipal perturbation on `RevFQ` (§6.1, §6.3, §6.7):** Replaced multi-driver `ATF_op` (dropping payroll denominators) with the single primary **Revenue Fragility Quotient (`RevFQ = |R_end − τ| / Adopted Horizon Revenue`)** for the 1-Month Operating Acid Test (`m = 1/12`, with GFOA 2-month, statutory, and `$0` companion floors), with provisional declared convention `RevFQ < 1.0%` = **`unstable`** and `RevFQ ≥ 1.0%` = **`stable`**.
- **Enforced strict same-scope guardrail for Municipal `AF` (§1.3, §6.4):** Restricted municipal `AF` to GAAP vs. Budget comparisons on the **exact same fund/entity scope**, explicitly prohibiting shifting fund bundles or department scopes (which change the dataset rather than the analytical rule).
- **Removed `IF_item` from active municipal spec (§6.3, §7.2):** Retained discrete all-or-nothing entity-loss flips (disclosed `≥ 10%` corporate customer/segment or single named municipal grant/taxpayer) solely in Deferred Extensions (§7.2).
- **Replaced jurisdiction-specific worked example with a generic illustrative municipal example (§6.6):** Removed all external city-specific budget figures from the canon document.

**Version 1.1.1** (December 26, 2026)
- Added provisional `< 1.0%` municipal stability convention (refined and consolidated into `RevFQ` in v1.2.0).

**Version 1.1.0** (December 26, 2026)
- Initial municipal & governmental Acid-Test Liquidity Fragility (`ATF`) extension draft (superseded and tightened in v1.2.0).

**Version 1.0.1** (December 26, 2026)
- **Added piecewise rate-floor & upward-cap specification (§3.6):** Formalized $\sum_j D_j \min(\delta, h_j) = I - \text{OI}/k$ for rate cuts with heterogeneous tranche coupons/floors (with a `$50M @ 1%` / `$50M @ 9%` worked example), clarified that linear $\Delta r$ is a lower bound on required rate cuts when floors bind, added the **`feasibility unknown` (`[?]`)** status so missing exposed-interest data never defaults to attainable, and explicitly assigned $\text{OI} = 0$ to `[U]`.
- **Tightened definitions & scope verification (§2.1, §2.2, §2.4, Part IV):** Added the exact factorization $\text{IRF}_h(k) = (I/D_h)|\text{ICR}/k - 1|$; clarified strict inequality vs. equality direction under $\ge$; defined $D_{\text{1yr}}$ explicitly as the **union** of repricing and maturing exposures; and replaced the claim that $|\text{OI}/D - I/D| = |\text{OI}-I|/D$ verifies lease symmetry with direct footnote reconciliation.
- **Updated Part V & pilot script (`compute_irf_28.py`):** Reframed the 28-company study as a **feasibility pilot**; displayed `[agg]` visibly for aggregate-screen rate cuts and labeled medians **"included by aggregate screen"**; updated `O` exposed interest to `~$169.5M` (Item 7A `3.55%`/`4.09%`), qualified `NCLH` 3-year `2.0x` (`369–404 bps` linear vs. `381–419 bps` zero-floor bound), retained `AAL` `2.0x` as `[?]` with floor-aware sensitivity, certified `WBD` 3-year `2.0x` as **`934 bps [U]`** via Note 11's `$1,344M` five-year ceiling (leaving 3-year `1.0x` `729 bps [?]`), documented `CZR` forward-rate and `+$40M` FL allowances, guarded open-ended `[lo, ∞)` intervals, exported strict RFC 8259 JSON (`null` with `allow_nan=False`), fixed custom `k` formatting (`{k:g}x`), and synced parent pointer in `FRAGILITY_METRICS.md` v15.2.1.

**Version 1.0.0** (December 26, 2026)
- Initial release of the standalone Financial Fragility sub-canon, linked from `FRAGILITY_METRICS.md` v15.2.0 Part XIII.
- Formalizes the **Interest-Rate Fragility (`IRF`)** family (`IRF₁`, `IRF₃`, `IRF_all`) at standard thresholds $k = 1.0\times$ and $2.0\times$ on audited SEC Form 10-K filings, with single-scope and finance-lease symmetry rules, exact `[low, high]` interval reporting, `unattainable` (`[U]`) zero-lower-bound flagging, 12-month reset/expiry sensitivity notes, and a 9-step EDGAR audit protocol.
- Validated on a 28-company audited 10-K pilot (`irf_pilot/PILOT_REPORT_28.md`).
