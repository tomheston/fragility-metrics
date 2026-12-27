# Expanded Glossary: Fragility–Robustness Framework v15.2.1

This glossary gives plain-language definitions of the core concepts, metrics, and abbreviations in **FRAGILITY_METRICS.md** (version 15.2.1), which serves as the sole living canon of the framework (published articles reflect the canon version current at publication and are not retroactively altered). The framework reports **p–fr–nb**: significance, fragility, and robustness. Each entry is deliberately brief.

## Core Concepts

| Term | Plain-language definition |
|---|---|
| **Statistical significance** | A result is statistically significant when its p-value is below the chosen threshold, usually **p < 0.05**. It means the result is classified as inconsistent with the no-effect hypothesis under that test; it does not, by itself, show that the finding is stable or meaningfully separated from no effect. |
| **Nonsignificant result** | A result is nonsignificant when its p-value does not cross the chosen significance threshold, usually **p ≥ 0.05**. This does not automatically prove that there is no effect. |
| **p-value (p)** | The p-value describes how compatible the observed data are with the no-effect hypothesis under the selected statistical test. Lower p-values provide stronger evidence against that hypothesis. |
| **Significance classification** | The binary label assigned by the p-value threshold: statistically significant or nonsignificant. Fragility asks how easily this label can change. |
| **Significance boundary** | The p-value cutoff that separates significant from nonsignificant results, usually p = 0.05. A fragility metric measures distance to this decision boundary. |
| **Therapeutic neutrality** | The no-effect point for a study design. Examples include risk ratio = 1, odds ratio = 1, hazard ratio = 1, correlation = 0, and mean difference = 0. |
| **Neutrality boundary** | The mathematical boundary representing therapeutic neutrality. Robustness measures how far the observed result is from this boundary. |
| **p–fr–nb triplet** | The three-part summary of statistical evidence: **p** for significance, **fr** for classification stability, and **nb** for distance from therapeutic neutrality. |
| **Complete statistical evidence** | Reporting p, fr, and nb together. This assesses whether the result is significant, whether that classification is stable, and whether the point estimate is separated from neutrality. |
| **Complete evidence** | Complete statistical evidence plus a declared judgment of the clinical significance of the absolute effect size (canon v14.9.0). It has two layers: the statistical layer (p–fr–nb), which is unitless and comparable across trials, and the clinical layer, which reports the absolute effect size in clinical units and judges it against a declared threshold (a MID with its level of decision). The clinical layer is bound to its outcome and setting, so it is declared rather than assumed universal. |
| **Partial evidence** | Reporting only the p-value, or only p-values and confidence intervals. It does not directly report classification stability or standardized distance from neutrality. |
| **Effect size** | The size of the observed treatment difference. In this framework, **nb** captures a bounded standardized distance from neutrality (not uniformly relative: RQ is an allocation-scaled absolute risk difference), whereas the reported effect size captures the absolute magnitude in clinical units, such as risk difference, NNT, or months of survival gained. Absolute magnitude is not generally recoverable from nb alone; for a single independent-sample 2×2 with both arms nonempty, ARR = RQ / [4f(1 − f)] once the allocation fraction is known (canon v14.5.1). Complete evidence still reports absolute magnitude explicitly, in its clinical layer. |
| **Model-free** | A framework metric calculated from observed counts or published summary statistics, without reconstructing patient-level data, simulating data, or fitting covariate models. |

## Fragility and Classification Stability

| Term | Plain-language definition |
|---|---|
| **Fragility (fr)** | **Fragility measures how much the observed counts or test statistic must change before the statistical-significance classification flips.** A result is **unstable** when a small change flips the classification and **stable** when a larger change is required. The dimension name remains fragility; the category pair is stable / unstable. Operational fr metrics divide into Tier 1 geometric perturbation quotients and Tier 2 test-statistic boundary-distance quotients (canon v15.0.0). |
| **Unstable fragility classification** | An unstable result is close to the p = 0.05 decision boundary. A small perturbation in outcomes or in the test-statistic scale can change it from significant to nonsignificant, or the reverse. Banded as **GFI = 1 or GFQ < 0.01** for 2×2 tables, and preliminarily **fr < 0.5** for the distance-to-critical-value family (see Fragility bands). Canon v13.9.0 uses **unstable** in place of the earlier category label **fragile**. |
| **Stable fragility classification** | A stable result is farther from the p = 0.05 decision boundary. A larger perturbation is needed before its significant/nonsignificant classification changes. Banded as GFI > 1 and GFQ ≥ 0.01 for 2×2 tables, and preliminarily fr ≥ 0.5 for the distance-to-critical-value family. |
| **Fragility bands** | A 2×2 result is **unstable** when **GFI = 1 or GFQ < 0.01**, and **stable** otherwise. GFI = 1 is unstable *by definition*: above the small-N floor it is the smallest perturbation the metric admits, so one patient recorded differently reverses the classification. GFQ < 0.01 is a *declared convention*, justified by tolerance rather than derived, and revisable. The two conditions are non-redundant (neither subsumes the other): GFI = 1 extends the unstable classification beyond GFQ < 0.01 when N ≤ 100, GFQ < 0.01 captures additional tables with GFI ≥ 2 and N > 100·GFI, and both hold simultaneously whenever GFI = 1 and N > 100 (canon v15.0.2). Stated for GFQ. For the distance-to-critical-value family (CFQ, ANOVA-FQ, ZFQ, OFQ, SFQ, WFQ — the test-statistic boundary-distance tier, canon v15.0.0) a preliminary, tentative band applies: **unstable** when **fr < 0.5** (within 1 SE/χ unit of the critical value) and **stable** when **fr ≥ 0.5**, canon v14.10.0; on the z-scale (ZFQ, OFQ, SFQ, WFQ) fr < 0.5 is mathematically equivalent to 0.0031 < p < 0.337, and nonsignificant fr is capped at 1.96/2.96 ≈ 0.662. Other native quotients stay qualitative within their design family. At very large N, GFQ < 0.01 in a mega-trial reports a small absolute effect rather than sampling instability; the unstable label stands under the band definition, but the replicate/more-data actions do not apply — judge the absolute effect size against the declared MID in the clinical layer (canon v14.4.1, v15.0.0). |
| **Native fragility quotient** | The design-specific 0–1 fragility measure used as **fr** in the triplet. Lower values indicate an unstable classification; higher values indicate a stable classification. |
| **Raw fragility count** | The unnormalized number of outcome changes or reallocations required to flip the significance classification. A quotient converts this count to a proportion for that design. |
| **Fragility quotient** | A 0–1 proportion describing how much of the relevant data must change to reverse the significance classification. It is usually the preferred way to report fragility. |
| **Classification stability** | The stability of the significant/nonsignificant label, not the size of the treatment effect. It is what fragility measures. |
| **Taxonomy of statistical fragility** | Derived formally from the binary significance decision $C = I(p_T(D) < \alpha)$, where $p_T(D)$ is the p-value produced by test $T$ on dataset $D$, statistical fragility divides into **analysis fragility** (varying the analytical rule $T, \alpha$) and **data fragility** (holding $T, \alpha$ fixed and varying the dataset $D$). Data fragility divides further into **resampling** (varying the sampled patients at fixed $N$ under a fixed generating replication model), **perturbation** (altering observed cell proportions via targeted count edits — including free-$N$ `FD`, which combines angular movement with single-patient changes in $N$), and **scaling** fragility (holding all observed proportions strictly constant while scaling $N \to kN$ — purely radial movement, `SFM`; canon v15.0.2). These are four distinct forms, not four estimates of one quantity. Name the form before reporting a value. |
| **Analysis fragility (AF)** | The observed data stay fixed and the analytical rule changes: the test, covariate adjustment, handling of missing data, multiplicity correction, stopping rule, or significance threshold. It comes first in the logical order, because every data-fragility assessment needs a fixed analytical rule. The early program label AV (analysis variability) is retired; AF is the canonical name (canon v14.8.0). |
| **Perturbation fragility** | The number of recorded outcomes in the observed table that must change before the significance classification flips, or that number as a proportion. In the p–fr–nb triplet, **fr** is a Tier 1 geometric perturbation quotient whenever counts are available, and a Tier 2 test-statistic boundary-distance quotient when only summary statistics are reported (canon v15.0.0). Not every fragility metric in the framework is a perturbation metric: SFM is scaling fragility. |
| **Resampling fragility (RF)** | The probability that the significance classification would change in a new sample of the same size under a specified replication model. It is not part of the p–fr–nb triplet: it requires a replication model and re-expresses the significance axis. Under the normal approximation RF is a function of the p-value alone, at any sample size. The early program label RV (resampling variability) is retired; RF is the canonical name. |
| **NNR — Number Needed to Reverse** | NNR = 1/RF: the number of identical repeat trials expected to produce one reversal of the significance classification. The replication companion of the number needed to treat — no information beyond RF, restated in counted trials. NNR = 2 at p = 0.05 (a coin flip), about 4 at p = 0.01, about 11 at p = 0.001, at any sample size. Claim-symmetric: for a significant baseline it counts expected repeats until a nonsignificant result, and the reverse for a nonsignificant baseline. Like RF, it sits outside the p–fr–nb triplet. Omit NNR when RF is below the enumeration error bound. |
| **Scaling fragility** | The effect of changing the amount of data while the observed proportions, allocation ratio, and analytical rule stay fixed. Measured by SFM, the boundary multiplier in [1, ∞] by which sample size must scale to cross the significance boundary. |
| **Index vs distance** | An **index** is a constrained path length in moves (toggle or transfer) with N or margins held fixed. A **distance** is the unconstrained L1 minimum in patients added to or removed from any cell, with N free. There is one fragility distance (FD); the indices are its constrained upper bounds. |
| **Distance-to-critical-value family** | The **test-statistic boundary-distance tier** (Tier 2 of fr, canon v15.0.0): CFQ, ANOVA-FQ, ZFQ, OFQ, SFQ, and WFQ. Each maps the distance from the observed test statistic to its p = 0.05 critical value onto δ/(1 + δ). Re-expresses the reported test statistic on a bounded SE/χ scale when count perturbation is unavailable without raw data; adds boundary resolution rather than information beyond the test statistic. Preliminary band (canon v14.10.0, tentative): unstable when fr < 0.5 (within 1 SE/χ unit of critical value; 0.0031 < p < 0.337 on the z-scale) and stable when fr ≥ 0.5. |
| **Geometric perturbation quotients (Tier 1 of fr)** | Count- and table-based fragility quotients (GFQ, DFQ, BFQ, PFI, plus secondary MFQ and FDQ) that measure how many observed outcomes or cell reallocations must change to flip significance (canon v15.0.0). They read table geometry and margins independently of p, so p-matched trials can differ many-fold. |
| **Test-statistic boundary-distance quotients (Tier 2 of fr)** | Summary-statistic fragility quotients (CFQ, ANOVA-FQ, ZFQ, OFQ, SFQ, WFQ) that express distance from the α = 0.05 critical value in SE/χ units via δ/(1 + δ) when count perturbation is unavailable without reconstructing raw data (canon v15.0.0). Like NNT for ARR, they repackage the reported test statistic onto a decision-boundary scale rather than adding information beyond it. |
| **Cross-design comparability** | Native fragility quotients have direct meaning within their own design families, but their raw numerical values are not yet validated as interchangeable across different designs. |

## Core Binary and Multinomial Fragility Metrics

| Term | Plain-language definition |
|---|---|
| **FI — Heston Fragility Index** | The minimum number of within-arm outcome toggles needed to flip a 2×2 table’s significance classification, using two-sided Fisher’s exact test. It is defined for both significant and nonsignificant starting results. |
| **FQ — Fragility Quotient** | The legacy fragility quotient for a 2×2 binary table: **FI divided by total sample size (N)**. It is retained mainly for comparison with earlier fragility-index reports. |
| **MFQ — Modified-arm Fragility Quotient** | The proportion of the arm actually changed in the FI procedure that must switch outcomes to flip significance. Secondary (canon v14.6.0): retained for comparability with the FI toggle count and FI-based reports; it is not the fr coordinate, which for 2×2 tables is GFQ. |
| **GFI — Global Fragility Index** | The minimum number of cell-to-cell reallocations required to flip the statistical-significance classification in an r×c contingency table. It searches all admissible cell movements using the same significance test throughout. |
| **GFU — Global Fragility Unit** | The unit of one global reallocation expressed relative to total sample size: **1/N**. It is the basic unit underlying GFI and GFQ. |
| **GFQ — Global Fragility Quotient** | The GFI divided by total sample size: **GFQ = GFI/N**. It is the operational primary fr coordinate for independent-sample binary and multinomial tables because it is path-independent, label-invariant, and carries the declared fragility band; FD/FDQ serves as the secondary free-N edit-distance companion (canon v15.0.0). |
| **Path-independent** | The metric finds the smallest qualifying change across all allowed routes, rather than depending on the particular sequence of outcome changes chosen. |
| **Label-invariant** | The result does not depend on arbitrary choices such as which arm is listed first or whether an outcome is coded as an event versus a non-event. |
| **Walsh FI** | The original procedural fragility index. It counts non-events changed to events in the arm with fewer events until a significant 2×2 result becomes nonsignificant. The adjective “classic” is not used as a name for this metric. |
| **Lin FI** | A fragility index that permits within-arm toggles in one or both arms and uses the smallest total number of toggles. It is included for historical and software-comparison purposes. |
| **MFI — Modified Fragility Index** | A historical variant that permits within-arm toggles in either arm and uses the smaller count. The framework considers it redundant because MFQ provides the useful normalized form. |
| **SFI — Standardized Fragility Index** | A secondary toggle count that uses binomial fragility units based on the larger arm. Valid but redundant; MFQ is preferred. |
| **BFU — Binomial Fragility Unit** | The unit used by SFI: **1 / n_large**, where n_large is the number of subjects in the larger arm. |
| **cGFI — Continuous Global Fragility Index** | A continuous version of GFI that permits fractional cell movements. It describes the smallest “subjects’ worth” of reallocated mass needed to change the classification. |
| **cGFQ — Continuous Global Fragility Quotient** | The continuous GFI divided by N. It gives a sub-integer version of global fragility when a continuous Pearson chi-square geometry is used. |
| **PFI — Percent Fragility Index** | A continuous, fixed-margin 2×2 fragility metric, PFI = min(1, 4\|x\|/N), measuring the proportional cell redistribution needed to flip the Pearson chi-square classification, universally capped at 1.0 (canon v15.1.0). It can distinguish results that have the same integer FI but lie at different distances from the boundary. |
| **PFI-M** | The matched-pair version of PFI, PFI-M = min(1, 4\|x\|/N), using McNemar’s chi-square test along (a+x, b−x; c−x, d+x) with universal capping at 1.0 (canon v15.1.0). It is the fragility partner for MHQ in matched or crossover binary designs. |

## Fragility Distance Family

| Term | Plain-language definition |
|---|---|
| **FD — Fragility Distance** | The minimum number of unit edits — add one patient to any cell, or remove one patient from any cell — that moves a 2×2 table across p = 0.05 under two-sided Fisher’s exact test. N is free. Formerly named nGFI. Theoretically the unconstrained L1 envelope bounding all constrained integer fragility indices; operationally reported as a secondary companion beside GFQ until FDQ bands are validated (canon v15.0.0). |
| **FDQ — Fragility Distance Quotient** | **FDQ = min(1, FD / m)**, where **m** is the smallest margin of the observed table: min(n_A, n_B, a+c, b+d). It is the fraction of the scarce margin that must be edited to flip significance. Not on the GFQ scale. When FD > m (nonsignificant baselines), or when m = 0 (zero-event tables, canon v15.0.2), FDQ is capped at 1.0 and flagged **margin-limited**. |
| **aFD — Addition-only Fragility Distance** | FD restricted to additions only. N grows. An upper bound on FD. Formerly aGFI. |
| **dFD — Deletion-only Fragility Distance** | FD restricted to deletions only. N shrinks. An upper bound on FD. Formerly dGFI. |
| **Margin-limited** | The flag attached to a capped FDQ = 1.0 when FD exceeds the smallest observed margin. Report the raw FD and the witness table beside the capped quotient. |

## Diagnostic and Single-Arm Fragility Metrics

| Term | Plain-language definition |
|---|---|
| **DFI — Diagnostic Fragility Index** | The minimum number of diagnostic success/failure changes needed to switch a benchmark classification, such as below versus not below a diagnostic standard. |
| **DFQ — Diagnostic Fragility Quotient** | The DFI divided by the relevant diagnostic subgroup, such as disease-positive cases for sensitivity. It is the fragility coordinate for diagnostic benchmark analyses with a full 2×2 table. |
| **BFI — Benchmark Fragility Index** | The minimum number of success/failure changes in a single-arm proportion needed to reverse a benchmark classification. |
| **BFQ — Benchmark Fragility Quotient** | The BFI divided by the single-arm sample size. It measures how much a response rate or agreement rate must change to cross its stated benchmark. |
| **Relevant subset (n_relevant)** | The denominator that actually determines a particular diagnostic metric. For example, sensitivity uses disease-positive cases, whereas specificity uses disease-negative cases. |
| **Benchmark proportion (p₀)** | The pre-specified target or comparison proportion in a single-arm or diagnostic benchmark test. Therapeutic neutrality for that analysis occurs when the observed proportion equals p₀. |

## Continuous, Correlation, Ordinal, Survival, ANOVA, and Wald Fragility Metrics

| Term | Plain-language definition |
|---|---|
| **CFU — Continuous Fragility Unit** | One standard-error shift in the estimated mean difference for a two-group continuous outcome. It is the underlying unit used by CFQ. |
| **CFS — Continuous Fragility Score** | The raw number of standard-error units between the observed Welch t-statistic and the p = 0.05 critical value. |
| **CFQ — Continuous Fragility Quotient** | A bounded 0–1 version of CFS for two-group continuous outcomes. It measures how far the t-statistic is from the significance cutoff; higher values mean a more stable classification. |
| **ANOVA-FS — ANOVA Fragility Score** | The raw χ-scale distance between √(df_b × F) and √(df_b × F*), where df_b = k − 1 (reducing identically to pooled-variance Student \|t\| − t* at k = 2, and matching Welch-based CFQ when variances and sample sizes are equal or under Welch's one-way ANOVA; canon v15.0.2). |
| **ANOVA-FQ — ANOVA Fragility Quotient** | The 0–1 fragility metric for one-way ANOVA. It measures how stable the significance classification is for comparisons involving two or more groups. |
| **ZFQ — Fisher-z Fragility Quotient** | The 0–1 classification-stability measure for a correlation. It uses the Fisher-z test-statistic distance from the p = 0.05 boundary. |
| **OFQ — Ordinal Fragility Quotient** | The 0–1 classification-stability measure for ordinal outcomes. It uses the distance of an ordinal test z-statistic from the p = 0.05 boundary. |
| **SFQ — Survival Fragility Quotient** | The 0–1 classification-stability measure for survival analyses. It uses the Cox regression z-statistic’s distance from the p = 0.05 boundary. |
| **WFS — Wald Fragility Score** | The raw distance between the absolute Wald z-statistic and the p = 0.05 critical value: WFS = \|\|z\| − 1.96\|. When only a 95% confidence interval is reported, z is reconstructed from it (SE = CI width divided by 2 × 1.96; z = estimate/SE), and the result is asymptotic. If the source used a small-sample t reference, its t critical value replaces 1.96, and that substitution is stated. |
| **WFQ — Wald Fragility Quotient** | The bounded 0–1 form of WFS: WFQ = WFS/(1 + WFS). It is the generic fallback fragility measure for any effect estimate reported with a Wald z or a 95% confidence interval — regression coefficients, trend slopes, risk differences, adjusted changes, and ratio estimates with no design-native metric (prevalence or rate ratios, on the log scale) — when no design-native metric applies. Precedence rule: WFQ is never used where a design-native metric is computable (hazard ratio → SFQ, generalized odds ratio → OFQ, correlation → ZFQ, two-group continuous → CFQ, F statistic → ANOVA-FQ, contingency table → GFQ). |
| **Incomplete triplet (WFQ, non-ratio estimates)** | For non-ratio coefficients, and for ratio estimates without a design-native metric (canon v14.6.1), no robustness (nb) metric is defined. Report p and fr plus the absolute effect size, and state that nb is unavailable. Do not improvise an nb transform. |

## Robustness and Distance From Neutrality

| Term | Plain-language definition |
|---|---|
| **Robustness (nb)** | **Robustness is the geometric distance from therapeutic neutrality.** Robustness is **near** when the result is close to therapeutic neutrality, or **far** when it is a long way from therapeutic neutrality; it describes separation from no effect, not whether the result is good or bad. |
| **Near** (close to neutrality) | A near value sits close to therapeutic neutrality on the unweighted geometric scale (for 2×2 tables, RQ < 0.075, i.e., ARR < 7.5% at 1:1 allocation). For a nonsignificant, stable result, this pattern establishes **stable nonsignificance near neutrality**—not demonstrated equivalence (reserve no-effect claims for formal equivalence testing against prespecified ±MID margins; canon v15.1.0). For a significant result, near is a geometric description of small absolute separation — never a verdict of clinical triviality; clinical importance is judged against the declared MID in the clinical layer (canon v15.0.0). |
| **Intermediate** | An intermediate value shows a middling distance from therapeutic neutrality. Its interpretation depends on the p-value and fragility. |
| **Far** (far from neutrality) | A far value sits a long way from therapeutic neutrality. For a significant, stable result, this pattern supports an effect-exists claim; for a nonsignificant result, it reflects large observed separation without statistical significance (low power is one possible explanation). |
| **Neutrality Boundary Framework (NBF)** | The framework that expresses distance from no effect as a standardized 0–1 metric. Every NBF metric reports **nb**, with 0 at neutrality and larger values farther from neutrality. |
| **NNT analogy** | NBF is to effect sizes what the number needed to treat (NNT) is to the absolute risk reduction: no new information, a repackaging onto the scale where decisions are made. Numerical comparability holds within a design family; across designs, nb supplies a common interpretive language (near / intermediate / far), not equivalent numbers. |
| **Standardized effect magnitude** | The bounded size of separation from no effect captured by nb, calculated from the point estimate rather than its sampling precision. Not uniformly relative: RQ is an allocation-scaled absolute risk difference (canon v14.5.1). |
| **Claim-dependent interpretation** | nb measures the observed point estimate's geometric distance from neutrality, so its alignment depends on the claim: high nb aligns with an effect-exists claim, whereas low nb places the point estimate near neutrality (consistent with, but not sufficient to prove, absence of a meaningful effect without formal equivalence testing). |
| **Distance-from-neutrality transform family** | Robustness metrics that transform a correlation or ratio effect estimate into a bounded 0–1 distance from its neutral value. DTI, DNB, ORQ, and SRQ belong to this family. |

## Robustness Metrics by Study Design

| Term | Plain-language definition |
|---|---|
| **RQ — Risk Quotient** | The primary robustness metric for independent-sample binary or multinomial tables. It measures geometric distance from independence, which is the no-effect point for those tables. For any 2×2, RQ = 4f(1 − f) × ARR, where f is the allocation fraction; at 1:1 allocation RQ equals the absolute risk reduction exactly (canon v14.4.1). Unsigned RQ does not carry direction. |
| **sRQ — Signed Risk Quotient** | A signed version of RQ that preserves direction as well as distance from neutrality. Its sign depends on the declared orientation of the table. |
| **NDI — Neutrality Distance Index** | The integer count counterpart to RQ for a 2×2 table. It is the minimum number of paired fixed-margin moves needed to reach the point closest to risk ratio = 1. |
| **MHQ — Marginal Homogeneity Quotient** | The primary robustness metric for paired or fixed-margin 2×2 designs. It measures how unbalanced the discordant pairs are relative to the no-change condition, b = c. |
| **DNB — Diagnostic Neutrality Boundary** | The primary robustness metric for diagnostic studies with a full 2×2 table. It measures how far the diagnostic odds ratio is from 1, meaning from no diagnostic discrimination. |
| **MeCI — Meaningful Change Index** | The primary robustness metric for two-group continuous outcomes: \|μ₁ − μ₂\| / (\|μ₁ − μ₂\| + s₁ + s₂), canon v15.0.0. It measures how separated the two group distributions are in standard-deviation units, independent of p-value and sample size. |
| **DTI — Distance to Independence** | The primary robustness metric for a correlation. It measures how far the correlation is from zero after Fisher-z transformation. |
| **ANOVAη² — ANOVA eta-squared** | The robustness metric for multi-group continuous outcomes. It expresses the proportion of variation associated with between-group differences; 0 corresponds to equal group means. |
| **Proportion-NBF** | The robustness metric for a single observed proportion compared with a benchmark proportion: \|p̂ − p₀\| / (\|p̂ − p₀\| + √[p₀(1 − p₀)]), sample-size independent (canon v15.0.0). It measures how far the observed proportion is from that benchmark. |
| **ORQ — Ordinal Robustness Quotient** | The robustness metric for ordinal outcomes. It measures how far the generalized odds ratio is from 1. |
| **SRQ — Survival Robustness Quotient** | The robustness metric for survival outcomes. It measures how far the hazard ratio is from 1. |
| **RRI — Relative Risk Index** | An older raw measure of average observed-versus-expected cell difference in a multinomial table. It is the parent distance quantity from which RQ can be calculated. |

## Meta-Analytic Pooled Metrics

| Term | Plain-language definition |
|---|---|
| **wsRQ — Weighted Signed Risk Quotient** | The N-weighted pooled sRQ for a binary-outcome meta-analysis: **wsRQ = Σ(sRQ_i · w_i)**, with w_i = N_i / ΣN_j. Signed and estimator-independent; summarizes the net pooled direction and distance from therapeutic neutrality across studies. |
| **wGFQ — Weighted Global Fragility Quotient** | The N-weighted average component-trial GFQ across a binary-outcome meta-analysis: **wGFQ = Σ(GFQ_i · w_i) = (Σ GFI_i) / (Σ N_j)**. It summarizes average component-trial fragility across the evidence base — not the stability of the pooled meta-analytic p-value (canon v15.0.0); pair with WFQ from the pooled estimate + 95% CI when synthesis-level stability is also wanted. |
| **wFDQ — Weighted Fragility Distance Quotient** | The margin-weighted average component-trial FDQ across studies: **wFDQ = Σ min(FD_i, m_i) / Σ m_i**. Margin-weighted, not N-weighted; measures average component-trial fragility rather than pooled synthesis stability (canon v15.0.0). |

## Supporting Terms and Interpretation

| Term | Plain-language definition |
|---|---|
| **Independent-sample design** | A study design in which observations in one group are not paired with observations in another group. Standard 2×2 treatment-versus-control trials are common examples. |
| **Matched-pair design** | A design in which observations are paired, such as before-and-after data or crossover trials. Its no-effect condition is usually marginal homogeneity rather than ordinary independence. |
| **Fixed-margin design** | A table setting in which row and column totals are held fixed while permitted cell movements are considered. This is the geometry used by PFI, PFI-M, UFI, and NDI. |
| **Contingency table (r×c table)** | A table of counts with r rows and c columns, such as a 2×2 treatment-by-outcome table. GFI and RQ can be applied to these tables. |
| **Cell-to-cell reallocation** | Moving one observation from one cell of a contingency table to another allowable cell. GFI searches for the fewest such moves that flip significance. |
| **Outcome toggle** | Changing an observation from event to non-event or the reverse within an allowed study arm or subgroup. FI, DFI, and BFI are based on toggles. |
| **Unit edit** | Adding one patient to a cell or removing one patient from a cell. The unit of FD, aFD, and dFD. N is not held fixed. |
| **Fisher’s exact test** | The exact significance test used by the framework’s 2×2 FI, GFI, FD, and related count-based fragility metrics. It remains fixed throughout a GFI or FD search. |
| **Fisher–Freeman–Halton test** | The preferred exact test for global fragility calculations in larger r×c contingency tables when computation is feasible. |
| **Pearson chi-square test** | An asymptotic contingency-table test. It is used for continuous-path measures such as PFI and may be used as a fallback for larger r×c GFI calculations when exact testing is impractical and expected counts are adequate. |
| **One-sided exact binomial test** | The benchmark test used for DFQ and BFQ. It asks whether a proportion is above or below a prespecified benchmark in a stated direction. |
| **Critical value** | The test-statistic value corresponding to the chosen p-value threshold. Continuous, ANOVA, correlation, ordinal, survival, and generic Wald fragility metrics (Tier 2 of fr) measure distance from this value. |
| **SFM — Sample-Size Fragility Multiplier** | The scaling-fragility measure: the boundary multiplier in [1, ∞] by which sample size must scale to cross the significance boundary, holding the observed proportions fixed (multiply by a factor > k from a nonsignificant baseline; ÷k from a significant baseline). Secondary, and not a substitute for the triplet’s perturbation quotient fr; it answers a different question than nb and is not superseded by it. |
| **UFI — Unit Fragility Index** | A historical fixed-margin framework that defines a smallest permitted shift and the number of such shifts needed to reverse significance. Modern analyses generally use PFI or the appropriate primary quotient instead. |
| **Acronym case (W vs w)** | Uppercase-W WFQ and WFS are the generic Wald fragility metrics. Lowercase-w metrics — wGFQ, wsRQ, wFDQ — are the weighted meta-analytic pooled forms. The two groups are unrelated; the case is part of the name. |

## Clinical Significance Threshold (The Clinical Layer of Complete Evidence)

| Term | Plain-language definition |
|---|---|
| **Minimally important difference (MID)** | The smallest change in an outcome that would count as worth having. The MID is not a measurement taken from the data; it is a threshold declared in advance, against which the observed absolute effect size is judged in the clinical layer of complete evidence. |

It sits inside complete evidence (canon v14.9.0). The p–fr–nb triplet gives complete statistical evidence; adding the absolute effect size, judged against a declared MID, gives complete evidence. The judgment is clinical and subjective, which is why the threshold and its level of decision must be declared: anyone who adopts the declared threshold reaches the same judgment, and anyone who disagrees can see where. The decision to act, weighing harms, costs, and patient values, follows from complete evidence and is not part of it.

A MID is never only a number. It is a number plus a stated level of decision, because the same outcome carries different thresholds for an individual patient and for a population. A 2 mmHg fall in systolic blood pressure is negligible for one patient and substantial across a population, since a small shift in the whole distribution prevents more events than treating the high-risk tail alone (Rose, 1985). A reported MID that does not say which level it applies to cannot be interpreted.

Reference: Rose G. Sick individuals and sick populations. *Int J Epidemiol.* 1985;14(1):32–38.

## The Verdict Layer (canon v14.5.3)

Near, intermediate, and far describe geometry. The verdict layer supplies two derived descriptors read directly from the triplet; neither is a new measurement.

| Term | Plain-language definition |
|---|---|
| **Concordant** | The nb band agrees with the significance classification: significant with far nb, or nonsignificant with near nb. |
| **Discordant** | The nb band and the significance classification cross. The two discordant patterns are distinct diagnoses and are always named separately: significant with near nb is significance with small absolute separation from neutrality (which may reflect an overpowered minor effect or a clinically important effect in a low-baseline-risk population — judge against the declared MID in the clinical layer, canon v15.0.0); nonsignificant with far nb is large observed separation without statistical significance (low power is one possible explanation). Neither is a statement of weakness. |
| **Indeterminate** | Intermediate nb: neither concordant nor discordant. |
| **Supported** | The claim verdict for a statistically significant result (p < 0.05) when it is concordant (far nb) and the classification is stable. For a nonsignificant result (p ≥ 0.05), stable fr and near nb establish **stable nonsignificance near neutrality** rather than demonstrated equivalence (canon v15.1.0). |
| **Stable nonsignificance near neutrality** (canon v15.1.0; clarified v15.2.1) | The descriptive Verdict Layer classification for a nonsignificant result (p ≥ 0.05) with stable fr and near nb. Because smaller, underpowered samples inflate nonsignificant fragility quotients, this pattern does not establish equivalence or absence of a meaningful effect. Keep this descriptive label separate from formal equivalence testing (CI wholly within prespecified ±MID margins): a large trial with a tiny, precisely estimated effect can be statistically significant (p < 0.05) yet still demonstrate equivalence inside ±MID (Lakens, 2017). |
| **Inconclusive** | The statistical claim verdict otherwise, with the reason named: unstable classification, discordance, or indeterminate nb. At very large N the fragility gate follows the canon's Part VIII reading. On p-sig with near nb, statistical discordance flags small absolute separation on the unweighted table scale and routes clinical importance to the declared MID in the clinical layer rather than dismissing the effect as trivial (canon v15.0.0). |
| **Durable evidence** (canon v14.7.0; refined v15.1.0) | Plain-language name for a supported effect-exists verdict (p < 0.05, stable fr, far nb, subject to clinical MID). For nonsignificant results, durable evidence of equivalence or no meaningful effect additionally requires demonstrated equivalence within prespecified ±MID margins rather than stable nonsignificance near neutrality alone. It describes the evidence, not the persistence of a treatment effect over time. |

Verdict-layer words never replace band labels: the nb bands remain near/intermediate/far, and "robust"/"not robust" are never used as concordance verdicts — robustness remains the name of the nb dimension.

## Reading the Triplet

| Claim being evaluated | Desired p–fr–nb pattern | Plain-language meaning |
|---|---|---|
| **An effect exists** | Low p (< 0.05), stable fr, far nb | Concordant and stable: the result is significant, the classification is hard to reverse, and the point estimate is far from no effect. Effect-exists claim **supported (durable evidence)**, subject to the clinical MID layer. |
| **No effect / equivalence** | Formal equivalence test (CI wholly inside prespecified ±MID margins); descriptive triplet typically p ≥ 0.05, stable fr, near nb | Formal equivalence is established by the prespecified equivalence test (e.g., TOST / CI inside ±MID), kept separate from the descriptive triplet label: **stable nonsignificance near neutrality** alone does not prove equivalence, and a precisely estimated tiny significant difference (p < 0.05) can still satisfy equivalence inside ±MID (Lakens, 2017; canon v15.2.1). |
| **Inconclusive finding** | Unstable fr, discordant p–nb, or indeterminate nb | The significance label is easily changed, the point estimate does not fit the geometric band, or the nb band is intermediate. Statistical verdict **inconclusive**, with the reason named; either further evidence is needed or — for stable p-sig with near nb — clinical importance must be judged against the declared MID in the clinical layer (canon v15.0.0). |

> **Band names.** Robustness (nb) bands: **near** (close to neutrality), **intermediate**, and **far** (far from neutrality). These labels describe the distance being measured without suggesting that a low nb is inherently unfavorable. The earlier labels weak, moderate, and strong are deprecated as of canon v13.7.0; articles published before that release still use them.
>
> Fragility (fr) category pair: **unstable** / **stable**. The earlier pole label **fragile** is deprecated as of canon v13.9.0. The dimension name remains **fragility**; metric names that contain “fragility” are unchanged. The published corpus, including the hub paper’s significant-fragile-weak (SFW) pattern, still uses the older pair; under current canon that pattern is significant-unstable-near.

*Source: FRAGILITY_METRICS.md, version 15.2.1.*
