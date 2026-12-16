<?php
// statistical-fragility.php
// GEO pillar page: statistical fragility, the fragility index, and complete p–fr–nb evidence.
$page_title = 'What is Statistical Fragility in Clinical Trials?';
$page_description = 'Statistical fragility is the stability of a significance classification. The p–fr–nb triplet, fragility index, GFI, GFQ, RQ, NNR, and free calculators.';
$canonical_url = 'https://fragilitymetrics.org/statistical-fragility.php';
include 'includes/header.php';
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "TechArticle",
      "@id": "https://fragilitymetrics.org/statistical-fragility.php#article",
      "headline": "What is statistical fragility in clinical trials?",
      "name": "What is Statistical Fragility in Clinical Trials?",
      "url": "https://fragilitymetrics.org/statistical-fragility.php",
      "description": "Statistical fragility is the stability of a significance classification. The p–fr–nb triplet, fragility index, GFI, GFQ, RQ, NNR, and free calculators.",
      "datePublished": "2026-11-22",
      "dateModified": "2026-12-15",
      "inLanguage": "en",
      "isAccessibleForFree": true,
      "author": {
        "@id": "https://orcid.org/0000-0002-5655-2512"
      },
      "publisher": {
        "@type": "Organization",
        "name": "Fragility Metrics",
        "url": "https://fragilitymetrics.org/"
      },
      "isPartOf": {
        "@type": "WebSite",
        "@id": "https://fragilitymetrics.org/#website",
        "name": "Fragility Metrics",
        "url": "https://fragilitymetrics.org/"
      },
      "about": {
        "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
      },
      "citation": {
        "@id": "https://doi.org/10.5281/zenodo.17254763"
      },
      "license": "https://creativecommons.org/licenses/by/4.0/",
      "mainEntity": {
        "@id": "https://fragilitymetrics.org/statistical-fragility.php#faq"
      }
    },
    {
      "@type": "DefinedTermSet",
      "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms",
      "name": "Fragility Metrics: the p–fr–nb framework",
      "url": "https://fragilitymetrics.org/statistical-fragility.php",
      "description": "Metrics of the p-fr-nb framework for complete statistical evidence in clinical trials: significance (p), fragility (fr, stability of the significance classification), and robustness (nb, distance from therapeutic neutrality). Fragility and robustness are two separate axes, not opposite ends of one scale.",
      "hasDefinedTerm": [
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#p",
          "termCode": "p",
          "name": "Significance (p)",
          "description": "The p-value quantifies the compatibility of the observed data with the null hypothesis (no effect). Lower p-values indicate stronger evidence against the null hypothesis. Conventional threshold: p < 0.05 for \"statistically significant.\"",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#fr",
          "termCode": "fr",
          "name": "Fragility (fr)",
          "description": "How much the data must change before the statistical-significance classification flips. Unstable means a small change flips the classification; stable means a larger change is required. Reported as a design-specific fragility quotient from 0 to 1, where lower values indicate an unstable classification.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#nb",
          "termCode": "nb",
          "name": "Robustness (nb)",
          "description": "Geometric distance from therapeutic neutrality (for example RR = 1 or mean difference = 0), expressed as a bounded, sign-agnostic standardized effect magnitude from 0 to 1, computed from the point estimate rather than its precision. Banded as near, intermediate, or far from neutrality. Robustness describes separation from no effect, not whether the result is good or bad.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/global-fragility-index.php#definition",
          "termCode": "GFI",
          "name": "Global Fragility Index (GFI)",
          "description": "The Global Fragility Index (GFI) is the minimum number of patients who must be moved between the cells of a clinical trial's contingency table, with the total sample size held fixed, to reverse the trial's statistical significance: a significant result becomes nonsignificant, or a nonsignificant result becomes significant.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#gfq",
          "termCode": "GFQ",
          "name": "Global Fragility Quotient (GFQ)",
          "description": "GFI divided by N: the minimum number of cell-to-cell reallocations needed to flip the significance classification of a contingency table, as a proportion of sample size. The recommended default fragility quotient for binary and multinomial tables; path-independent and label-invariant.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#mfq",
          "termCode": "MFQ",
          "name": "Modified-arm Fragility Quotient (MFQ)",
          "description": "The Heston Fragility Index divided by the size of the arm actually modified. Alternative fragility quotient for two-arm binary trials when comparability with the Walsh FI count is needed; allocation-fair and label-resistant. Large sample size alone does not call for MFQ, because the GFI remains computable at large N.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          },
          "citation": { "@id": "https://doi.org/10.1371/journal.pone.0338876" }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#heston-fi",
          "termCode": "FI",
          "name": "Heston Fragility Index (FI)",
          "description": "The minimum number of outcome toggles (event ↔ non-event) in the arm with fewer events, or the smaller arm if events are tied, that flips significance in either direction, so it is also defined for nonsignificant results.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/fragility-distance.php#definition",
          "termCode": "FD",
          "name": "Fragility Distance (FD)",
          "description": "The Fragility Distance (FD) is the minimum number of single-patient edits, each adding one patient to any cell of a clinical trial's 2×2 table or removing one patient from any cell, that moves the trial across p = 0.05 under the two-sided Fisher's exact test. Total enrollment, arm sizes, and outcome totals are all free to change. FD is the L1 (taxicab) edit distance from the observed table to the nearest table on the other side of the significance boundary.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#fdq",
          "termCode": "FDQ",
          "name": "Fragility Distance Quotient (FDQ)",
          "description": "The Fragility Distance divided by the smallest margin of the observed 2×2 table, FDQ = min(1, FD / m), m = min(n_A, n_B, a + c, b + d): the fraction of the trial's scarce resource, the rarer outcome or the smaller arm, that must be added or removed to reverse statistical significance.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#rq",
          "termCode": "RQ",
          "name": "Risk Quotient (RQ)",
          "description": "Primary robustness metric for independent-sample binary and multinomial tables. For any 2x2 table, RQ = |ad - bc| / (N^2 / 4), a scale-invariant measure of distance from therapeutic neutrality on a 0-to-1 scale.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#ndi",
          "termCode": "NDI",
          "name": "Neutrality Distance Index (NDI)",
          "description": "Integer counterpart to the Risk Quotient: the minimum number of coupled fixed-margin moves needed to bring a 2x2 table to the point closest to RR = 1, computed as round(|ad - bc| / N) and clamped to reachability. Test-independent count form of robustness.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/survival.php#sfq",
          "termCode": "SFQ",
          "name": "Survival Fragility Quotient (SFQ)",
          "description": "The fragility (fr) metric for time-to-event outcomes: the distance of the Cox z-statistic from the 1.96 significance boundary, rescaled to a 0-to-1 scale (SFQ = d / (1 + d), where d = ||z| - 1.96|). A higher SFQ means a more stable significance classification. Computed from a published hazard ratio and its confidence interval; no patient-level data required.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/survival.php#srq",
          "termCode": "SRQ",
          "name": "Survival Robustness Quotient (SRQ)",
          "description": "The robustness (nb) metric for time-to-event outcomes: the distance of the log hazard ratio from therapeutic neutrality (HR = 1), rescaled to a 0-to-1 scale (SRQ = |ln(HR)| / (1 + |ln(HR)|)). A higher SRQ means the estimate sits farther from neutrality. Computed from the hazard ratio alone.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#rf",
          "termCode": "RF",
          "name": "Resampling fragility (RF)",
          "description": "The estimated probability that the original significance classification would reverse in another sample of the same size under a specified data-generating process. It is recognized in the taxonomy but remains outside the operational p–fr–nb triplet because it introduces sampling assumptions beyond a direct measurement of the observed evidence. A reversal probability is not an outcome-edit count.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        },
        {
          "@type": "DefinedTerm",
          "@id": "https://fragilitymetrics.org/statistical-fragility.php#nnr",
          "termCode": "NNR",
          "name": "Number needed to reverse (NNR)",
          "description": "NNR = 1/RF: the number of identical repeat trials expected to produce one reversal of the significance classification. It is the replication companion of the number needed to treat — no information beyond RF, a repackaging onto the scale of counted trials. Anchors: NNR = 2.0 at p = 0.05; 2.4 at p = 0.03; 3.7 at p = 0.01; 5.0 at p = 0.005; 10.9 at p = 0.001; 37 at p = 0.0001. NNR, like RF, sits outside the operational p–fr–nb triplet and is claim-symmetric. A reversal probability is not an outcome-edit count.",
          "inDefinedTermSet": {
            "@id": "https://fragilitymetrics.org/statistical-fragility.php#terms"
          }
        }
      ]
    },
    {
      "@type": "FAQPage",
      "@id": "https://fragilitymetrics.org/statistical-fragility.php#faq",
      "url": "https://fragilitymetrics.org/statistical-fragility.php",
      "name": "What is Statistical Fragility? - Frequently asked questions",
      "inLanguage": "en",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "What is statistical fragility?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Statistical fragility describes the stability of the significance classification. How much the data must change before that classification flips: unstable means a small change flips the classification; stable means a larger change is required. Fragility is reported as a design-specific fragility quotient from 0 to 1, where lower values indicate an unstable classification."
          }
        },
        {
          "@type": "Question",
          "name": "What is the difference between fragility and robustness?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Fragility and robustness are two separate axes, not opposite ends of one scale. Fragility (fr) measures classification stability: how much the data must change before the statistical-significance classification flips. Robustness (nb) is geometric distance from therapeutic neutrality (for example RR = 1 or mean difference = 0), expressed as a bounded, sign-agnostic standardized effect magnitude from 0 to 1, computed from the point estimate rather than its precision. Robustness describes separation from no effect, not whether the result is good or bad."
          }
        },
        {
          "@type": "Question",
          "name": "What is the fragility index, and what are its limits?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "The original Fragility Index (Walsh et al., 2014) is the number of outcome toggles within one arm required to flip statistical significance from significant to nonsignificant. It is only defined for baseline statistically significant 2×2 tables, it converts non-events to events in the arm with fewer events, and it does not say what to do when event counts are tied. It is defined procedurally, not as a minimum over a search space. The Heston Fragility Index, the Global Fragility Index (GFI), and the Fragility Distance (FD) address those limits."
          }
        },
        {
          "@type": "Question",
          "name": "What are resampling fragility and the Number Needed to Reverse (NNR)?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Resampling fragility (RF) is the estimated probability that the original significance classification would reverse in another sample of the same size under a specified data-generating process. NNR = 1/RF: the number of identical repeat trials expected to produce one reversal of the significance classification. It is the replication companion of the number needed to treat — no information beyond RF, a repackaging onto the scale of counted trials. Anchors include NNR = 2.0 at p = 0.05. NNR, like RF, sits outside the operational p–fr–nb triplet and is claim-symmetric. A reversal probability is not an outcome-edit count."
          }
        },
        {
          "@type": "Question",
          "name": "What is Pattern (1,1,0)?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Pattern (1,1,0) = thin evidence, consistent with a trivial effect: 1 means p-significant, 1 means fr-unstable, and 0 means nb-near (close to neutrality). In a study of 129 published two-arm, binary-outcome trials, 24 of the 77 significant trials (31.2%) showed this pattern, defined there as p ≤ 0.05, MFQ ≤ 0.10, and RQ < 0.075. The p-value says \"significant.\" Complete statistical evidence says \"remain skeptical\": treat the effect as clinically negligible unless it is replicated with an nb farther from neutrality."
          }
        },
        {
          "@type": "Question",
          "name": "How can I calculate complete statistical evidence for free?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "The calculators at fragilitymetrics.org are completely free, with no registration required, and use only published summary statistics. For 2×2 independent binary outcome trials, the 2×2 calculator reports the complete p-fr-nb triplet (GFQ by default, or MFQ when comparability with the Walsh FI count is needed; RQ, with NDI as its optional count form), plus resampling fragility as its own output category. For time-to-event outcomes, the survival calculator reports significance (p), fragility (SFQ), and robustness (SRQ) from a published hazard ratio and its confidence interval. No patient-level data are required."
          }
        }
      ]
    },
    {
      "@type": "BreadcrumbList",
      "@id": "https://fragilitymetrics.org/statistical-fragility.php#breadcrumb",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Home",
          "item": "https://fragilitymetrics.org/"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "What is Statistical Fragility in Clinical Trials?",
          "item": "https://fragilitymetrics.org/statistical-fragility.php"
        }
      ]
    },
    {
      "@type": "Person",
      "@id": "https://orcid.org/0000-0002-5655-2512",
      "name": "Thomas F. Heston",
      "honorificSuffix": "MD, FAAFP",
      "url": "https://fragilitymetrics.org/about.php",
      "sameAs": [
        "https://orcid.org/0000-0002-5655-2512",
        "https://github.com/tomheston"
      ]
    },
    {
      "@type": "SoftwareSourceCode",
      "@id": "https://doi.org/10.5281/zenodo.17254763",
      "name": "Fragility Metrics Toolkit",
      "author": {
        "@id": "https://orcid.org/0000-0002-5655-2512"
      },
      "codeRepository": "https://github.com/tomheston/fragility-metrics",
      "license": "https://creativecommons.org/licenses/by/4.0/",
      "identifier": {
        "@type": "PropertyValue",
        "propertyID": "DOI",
        "value": "10.5281/zenodo.17254763"
      }
    },
    {
      "@type": "ScholarlyArticle",
      "@id": "https://doi.org/10.1371/journal.pone.0338876",
      "name": "Arm-specific versus total-sample fragility quotients in large vessel vasculitis trials",
      "url": "https://doi.org/10.1371/journal.pone.0338876",
      "datePublished": "2026-12-03",
      "isPartOf": {
        "@type": "PublicationIssue",
        "issueNumber": "12",
        "isPartOf": {
          "@type": "PublicationVolume",
          "volumeNumber": "21",
          "isPartOf": { "@type": "Periodical", "name": "PLoS One" }
        }
      },
      "identifier": { "@type": "PropertyValue", "propertyID": "DOI", "value": "10.1371/journal.pone.0338876" },
      "author": [
        { "@type": "Person", "name": "Justin J. Gillette" },
        { "@type": "Person", "name": "Michelle Lu" },
        { "@type": "Person", "name": "Daniel Y. Tsybulnik" },
        { "@type": "Person", "@id": "https://orcid.org/0000-0002-5655-2512", "name": "Thomas F. Heston" }
      ]
    }
  ]
}
</script>

<style>
  .sf-lead { font-size: 1.1rem; }
  .sf-note { background: #f7f7f7; border-left: 4px solid #0066cc; padding: 0.75rem 1rem; color: #444; }
  .sf-table-wrap { overflow-x: auto; }
  .sf-small { font-size: 13px; color: #555; }
  .sf-toc li { margin: 0.25rem 0; }
</style>

<hgroup>
    <h1>What is statistical fragility in clinical trials?</h1>
    <p>A guide to the p–fr–nb framework for complete statistical evidence in clinical trials.</p>
</hgroup>

<p id="definition" class="sf-lead">Statistical fragility describes the stability of a trial result's significance classification: how much the data must change before that classification flips. It is not the same thing as robustness, which measures geometric distance from therapeutic neutrality (no effect). Fragility and robustness are two separate axes, not opposite ends of one scale. Complete statistical evidence reports the p–fr–nb triplet — significance (p), fragility (fr), and robustness (nb) — together with the absolute effect size.</p>

<p class="sf-small">This page summarizes the framework developed by <a href="about.php">Thomas F. Heston, MD, FAAFP</a>. Definitions follow the site's <a href="documentation.php">documentation</a>, calculators, and metric pages. For the canonical catalog, see the documentation, which is synced from FRAGILITY_METRICS.md.</p>

<nav aria-label="On this page">
<ul class="sf-toc">
    <li><a href="#what-is-statistical-fragility">What is statistical fragility?</a></li>
    <li><a href="#how-is-it-measured">How is statistical fragility measured?</a></li>
    <li><a href="#fragility-vs-robustness">What is the difference between fragility and robustness?</a></li>
    <li><a href="#fragility-index">What is the fragility index, and what are its limits?</a></li>
    <li><a href="#fragility-quotients">What are fragility quotients?</a></li>
    <li><a href="#survival">How is fragility measured for survival outcomes?</a></li>
    <li><a href="#nnr">What are resampling fragility and the Number Needed to Reverse?</a></li>
    <li><a href="#pattern-110">What is Pattern (1,1,0)?</a></li>
    <li><a href="#how-to-report">How should complete statistical evidence be reported?</a></li>
    <li><a href="#how-to-calculate">How can I calculate complete statistical evidence for free?</a></li>
    <li><a href="#comparison">Metric comparison</a></li>
    <li><a href="#how-to-cite">How to cite</a></li>
</ul>
</nav>

<h2 id="what-is-statistical-fragility">What is statistical fragility?</h2>
<p>Statistical fragility describes the stability of the significance classification. How much the data must change before that classification flips: unstable means a small change flips the classification; stable means a larger change is required. Fragility is reported as a design-specific fragility quotient from 0 to 1, where lower values indicate an unstable classification.</p>
<p>The documentation's taxonomy of statistical fragility identifies which component of a study is allowed to vary while that classification is assessed. It first separates <strong>analysis fragility</strong> from <strong>data fragility</strong>. Data fragility then divides into <strong>resampling fragility</strong>, <strong>perturbation fragility</strong>, and <strong>scaling fragility</strong>. These are four forms of statistical fragility, not four interchangeable estimates of one quantity.</p>
<ul>
    <li id="af"><strong>Analysis fragility (AF).</strong> The observed data remain fixed while the analytical rule changes (the statistical test, covariate adjustment, missing-data handling, multiplicity correction, interim stopping rule, or significance threshold). Analysis fragility comes first in the logical order: each subsequent data-fragility assessment requires a fixed analytical rule.</li>
    <li id="rf"><strong>Resampling fragility (RF).</strong> The estimated probability that the original significance classification would reverse in another sample of the same size under a specified data-generating process. It remains outside the operational p–fr–nb triplet because it introduces sampling assumptions beyond a direct measurement of the observed evidence. A reversal probability is not an outcome-edit count.</li>
    <li id="perturbation"><strong>Perturbation fragility.</strong> The minimum change to the recorded data required to reverse significance under a fixed analytical rule and a declared move set. For binary tables, the Fragility Index (FI) toggles outcomes within the specified arm; the <a href="global-fragility-index.php">Global Fragility Index (GFI)</a> transfers patients between any cells while holding N fixed; the <a href="fragility-distance.php">Fragility Distance (FD)</a> adds or removes one patient from one cell at a time, with N and margins free. The fr coordinate of the p–fr–nb triplet remains a native perturbation-fragility quotient.</li>
    <li id="scaling"><strong>Scaling fragility.</strong> The effect of changing sample size while holding the observed proportions constant, summarized by the sample-size fragility multiplier (SFM).</li>
</ul>
<p>A trial may be stable under one form and unstable under another without contradiction. All four assess classification stability; none by itself measures effect size, clinical importance, or freedom from bias.</p>

<h2 id="how-is-it-measured">How is statistical fragility measured?</h2>
<p id="fr">In the p–fr–nb framework, fr is the native fragility quotient for the design at hand, computed directly from the observed data. Primary native fragility quotients range from 0 to 1. Lower fr means a less stable classification; higher fr means a more stable classification. Native quotients provide a direct physical interpretation within each study design, but their raw values have not been validated to be comparable across designs.</p>
<p>Count forms (the Walsh FI, the Heston FI, the GFI, the FD, the NDI) report a number of toggles, transfers, edits, or coupled moves. The matching quotients retain their existing definitions: MFQ = FI / n_mod; GFQ = GFI / N; FDQ = min(1, FD / m), where m is the smallest margin of the observed table. These denominators answer different questions and do not make the quotients numerically interchangeable.</p>
<p>All calculations on this site are model-free, using only published summary statistics. No raw data, simulation, or distributional assumptions are required for the operational p–fr–nb metrics.</p>

<h2 id="fragility-vs-robustness">What is the difference between fragility and robustness?</h2>
<p>Fragility and robustness are two separate axes, not opposite ends of one scale. Fragility (fr) measures classification stability: how much the data must change before the statistical-significance classification flips. Robustness (nb) is geometric distance from therapeutic neutrality (for example RR = 1 or mean difference = 0), expressed as a bounded, sign-agnostic standardized effect magnitude from 0 to 1, computed from the point estimate rather than its precision. Robustness describes separation from no effect, not whether the result is good or bad.</p>
<p>Traditional reporting provides only p-values and confidence intervals — this is partial evidence. Complete statistical evidence requires three complementary dimensions:</p>
<ul>
    <li id="p"><strong>Significance (p):</strong> Compatibility with the null hypothesis. The p-value quantifies the compatibility of the observed data with the null hypothesis (no effect). Conventional threshold: p &lt; 0.05 for "statistically significant."</li>
    <li><strong>Fragility (fr):</strong> Classification stability (<a href="global-fragility-index.php">GFQ</a> by default for 2×2 tables, or MFQ when comparability with the Walsh FI count is needed; <a href="survival.php">SFQ</a> for survival outcomes).</li>
    <li id="nb"><strong>Robustness (nb):</strong> Distance from neutrality. For independent-sample binary tables the primary metric is the Risk Quotient (RQ), with the Neutrality Distance Index (NDI) as its optional count form. For survival outcomes, nb is the Survival Robustness Quotient (SRQ), the distance of the log hazard ratio from HR = 1.</li>
</ul>
<p id="rq">The primary robustness metric for independent-sample binary and multinomial tables is the <strong>Risk Quotient (RQ)</strong>. For any 2×2 table, RQ = |ad − bc| / (N² / 4), a scale-invariant measure of distance from therapeutic neutrality on a 0-to-1 scale. RQ is a geometric distance from independence; it is not defined as absolute risk reduction (ARR). The <strong id="ndi">Neutrality Distance Index (NDI)</strong> is the integer counterpart of RQ: the minimum number of coupled fixed-margin moves needed to bring a 2×2 table to the point closest to RR = 1, computed as round(|ad − bc| / N) and clamped to reachability. It is a test-independent count form of robustness.</p>
<p class="sf-note">Interpretation depends on the claim being made. The measurements are universal; the interpretation is claim-dependent. When claiming that an effect exists (typically p ≤ 0.05), prefer low p, high fr, and high nb: high robustness (far from neutrality) supports the claim, and low robustness (near neutrality) is problematic. When claiming no effect (typically p &gt; 0.05), prefer high p, high fr, and low nb: being near neutrality supports the claim, and being far from neutrality is problematic. Robustness is banded as near, intermediate, or far from neutrality. Only when all three dimensions align strongly (low p + high fr + high nb) is the evidence that an intervention works truly compelling and replication-ready.</p>

<h2 id="fragility-index">What is the fragility index, and what are its limits?</h2>
<p>The original Fragility Index (Walsh et al., 2014) is the number of outcome toggles within one arm required to flip statistical significance from significant to nonsignificant. It is only defined for baseline statistically significant 2×2 tables, it converts non-events to events in the arm with fewer events, and it does not say what to do when event counts are tied. It is defined procedurally, not as a minimum over a search space. The Heston Fragility Index, the Global Fragility Index (GFI), and the Fragility Distance (FD) address those limits.</p>
<p>Walsh M, Srinathan SK, McAuley DF, et al. introduced the Fragility Index in “The statistical significance of randomized controlled trial results is frequently fragile: a case for a Fragility Index” (J Clin Epidemiol. 2014;67(6):622-8). A calculator that implements the original Walsh 2014 definition is available on this site: the <a href="calculate_original.php">Walsh 2014 FI Calculator</a>.</p>
<p id="heston-fi">The FI used on the main 2×2 calculator is the <strong>Heston Fragility Index</strong>: the minimum number of outcome toggles (event ↔ non-event) in the arm with fewer events, or the smaller arm if events are tied, that flips significance in either direction, so it is also defined for nonsignificant results. It is bidirectional, defined as a true minimum, and has an explicit tie rule.</p>
<p>The <a href="global-fragility-index.php"><strong>Global Fragility Index (GFI)</strong></a> searches every possible reallocation across all cells of the table, with the total sample size held fixed. Unlike the original Fragility Index, which changes outcomes in one treatment arm only, the GFI does not depend on the path taken or on how the groups are labeled. Dividing by the sample size gives the <strong id="gfq">Global Fragility Quotient (GFQ = GFI / N)</strong>, the recommended default and gold standard fragility quotient for binary and multinomial tables. For 2×2 tables the GFI uses the two-sided Fisher's exact test. Because every Fragility Index move is also a GFI move, GFI ≤ FI under the same test.</p>
<p>The <a href="fragility-distance.php"><strong>Fragility Distance (FD)</strong></a> is the minimum number of single-patient edits, each adding one patient to any cell of a clinical trial's 2×2 table or removing one patient from any cell, that moves the trial across p = 0.05 under the two-sided Fisher's exact test. Total enrollment, arm sizes, and outcome totals are all free to change. FD is the L1 (taxicab) edit distance from the observed table to the nearest table on the other side of the significance boundary, so every constrained fragility index, including the Fragility Index and the Global Fragility Index, bounds it from above. A fragility index is a constrained path length counted in moves: the Fragility Index toggles outcomes within one arm, and the Global Fragility Index moves patients between cells with N fixed. A distance removes the constraints and counts single-patient edits. The matching quotient is <strong id="fdq">FDQ = min(1, FD / m)</strong>, where m is the smallest margin of the observed table.</p>

<h2 id="fragility-quotients">What are fragility quotients?</h2>
<p>Fragility quotients express a fragility count as a proportion, so trials of different sizes can be compared on a 0-to-1 scale. For 2×2 independent binary outcome trials:</p>
<ul>
    <li><strong>GFQ = GFI / N</strong> is the recommended default and gold standard for binary and multinomial tables, because it is path-independent and label-invariant. For GFQ, fr = GFQ. For example, GFQ = 0.03 means 3% of the sample must be reallocated to flip statistical significance. The standard pair to report with GFQ is RQ.</li>
    <li id="mfq"><strong>MFQ = FI / n_mod</strong>, where n_mod is the size of the arm actually modified in the Heston FI calculation (the arm with fewer events; if tied, the smaller arm). MFQ is allocation-fair and label-resistant. It is the alternative when comparability with the Walsh FI count is needed. It is not the fr coordinate of the triplet; GFQ is. Large sample size alone does not call for MFQ, because the GFI remains computable at large N. When MFQ is reported, it accompanies GFQ + RQ; it does not replace GFQ.</li>
    <li><strong>FQ = FI / N</strong> is a legacy metric that uses total sample size as the denominator. It is not recommended as the primary fr metric for two-arm binary outcome studies.</li>
    <li><strong>FDQ = min(1, FD / m)</strong>, where m is the smallest margin of the observed 2×2 table: m = min(n<sub>A</sub>, n<sub>B</sub>, a + c, b + d). It is the fraction of the trial's scarce resource — the rarer outcome or the smaller arm — that must be added or removed to reverse statistical significance.</li>
</ul>
<p>The <a href="documentation.php">documentation</a> also defines design-specific quotients for other outcome types, including CFQ (continuous), DFQ (diagnostic), BFQ (single-arm benchmarks), ANOVA-FQ, ZFQ (correlations), OFQ (ordinal), SFQ (survival), and WFQ (a Wald fallback).</p>

<h2 id="survival">How is fragility measured for survival outcomes?</h2>
<p>For time-to-event outcomes reported as a hazard ratio, a hazard ratio with a p-value is partial evidence. It says whether an effect cleared the significance threshold, not how close it sits to that threshold, and not how far it sits from no effect at all.</p>
<ul>
    <li>The <strong>Survival Fragility Quotient (SFQ)</strong> is the fragility (fr) metric: the distance of the Cox z-statistic from the 1.96 significance boundary, rescaled to a 0-to-1 scale (SFQ = d / (1 + d), where d = ||z| − 1.96|). A higher SFQ means a more stable significance classification. SFQ is computed from a published hazard ratio and its confidence interval; no patient-level data are required.</li>
    <li>The <strong>Survival Robustness Quotient (SRQ)</strong> is the robustness (nb) metric: the distance of the log hazard ratio from therapeutic neutrality (HR = 1), rescaled to a 0-to-1 scale (SRQ = |ln(HR)| / (1 + |ln(HR)|)). A higher SRQ means the estimate sits farther from neutrality. SRQ is computed from the hazard ratio alone.</li>
</ul>
<p>Neither SFQ nor SRQ requires raw survival data, Kaplan-Meier curves, or censoring information. Calculate them with the free <a href="survival.php">survival calculator</a>.</p>

<h2 id="nnr">What are resampling fragility and the Number Needed to Reverse (NNR)?</h2>
<p>Resampling fragility (RF) is the estimated probability that the original significance classification would reverse in another sample of the same size under a specified data-generating process. <a href="nnr.php">NNR</a> = 1/RF: the number of identical repeat trials expected to produce one reversal of the significance classification. It is the replication companion of the number needed to treat — no information beyond RF, a repackaging onto the scale of counted trials. Anchors include NNR = 2.0 at p = 0.05. NNR, like RF, sits outside the operational p–fr–nb triplet and is claim-symmetric. A reversal probability is not an outcome-edit count.</p>
<p>Resampling fragility may be estimated by bootstrap resampling or Monte Carlo simulation under a specified or fitted population model, with the analysis and threshold held fixed. It concerns hypothetical samples and depends on the resampling procedure or population model. NNR is the replication companion of the number needed to treat only in that packaging: it is no information beyond RF, a repackaging onto the scale of counted trials.</p>
<p>Anchors under the documentation's closed form: NNR = 2.0 at p = 0.05; 2.4 at p = 0.03; 3.7 at p = 0.01; 5.0 at p = 0.005; 10.9 at p = 0.001; 37 at p = 0.0001. For a significant baseline, NNR counts expected repeats until a nonsignificant result; for a nonsignificant baseline, the reverse. The 2×2 calculator reports resampling fragility as its own output category, not as the fr coordinate of the model-free p–fr–nb triplet.</p>

<h2 id="pattern-110">What is Pattern (1,1,0)?</h2>
<p>Pattern (1,1,0) = thin evidence, consistent with a trivial effect: 1 means p-significant, 1 means fr-unstable, and 0 means nb-near (close to neutrality). In a study of 129 published two-arm, binary-outcome trials, 24 of the 77 significant trials (31.2%) showed this pattern, defined there as p ≤ 0.05, MFQ ≤ 0.10, and RQ &lt; 0.075. The p-value says "significant." Complete statistical evidence says "remain skeptical": treat the effect as clinically negligible unless it is replicated with an nb farther from neutrality.</p>
<p>Simulated trials showed this pattern at similar rates (24–32%) whether the true effect was strong, moderate, or absent, so the pattern marks a precarious boundary zone rather than identifying false positives (Heston, Cureus, 2025). A significant p-value alone does not tell you whether the classification is stable or whether the result sits far from neutrality.</p>

<h2 id="how-to-report">How should complete statistical evidence be reported?</h2>
<p>The mission of Fragility Metrics is to improve biomedical research reproducibility by having trials report complete statistical evidence (the p-fr-nb triplet), together with the absolute effect size, as the standard. Reporting only p-values provides partial evidence. Complete statistical evidence requires all three dimensions. Clinical decisions also need the absolute effect size — for example the absolute risk reduction or number needed to treat, or months of survival gained. The triplet plus effect size is complete evidence. Only when all three dimensions align strongly (low p + high fr + high nb) is the evidence truly compelling and replication-ready.</p>
<p>Name the form of fragility before reporting a fragility value. State the analytical rule, threshold, baseline classification, permitted change, and output units; for resampling, also state the sampling model or bootstrap procedure. For 2×2 binary outcomes, GFQ + RQ is the standard pair; report MFQ beside them when comparability with the FI count is needed, and NDI as the optional count form of RQ. For survival outcomes, report p, SFQ, and SRQ together.</p>

<h2 id="how-to-calculate">How can I calculate complete statistical evidence for free?</h2>
<p>The calculators at fragilitymetrics.org are completely free, with no registration required, and use only published summary statistics. For 2×2 independent binary outcome trials, the 2×2 calculator reports the complete p-fr-nb triplet (GFQ by default, or MFQ when comparability with the Walsh FI count is needed; RQ, with NDI as its optional count form), plus resampling fragility as its own output category. For time-to-event outcomes, the survival calculator reports significance (p), fragility (SFQ), and robustness (SRQ) from a published hazard ratio and its confidence interval. No patient-level data are required.</p>
<p>Further reading and tools:</p>
<ul>
    <li><a href="index.php">2×2 table calculator</a> — p, GFQ (or MFQ), RQ, NDI, and resampling fragility from four cell counts.</li>
    <li><a href="survival.php">Survival (SFQ/SRQ) calculator</a> — p, SFQ, and SRQ from a published hazard ratio and confidence interval.</li>
    <li><a href="calculate_original.php">Walsh 2014 FI calculator</a> — the original Walsh Fragility Index definition, as distinct from the Heston FI used on the main 2×2 calculator.</li>
    <li><a href="documentation.php">Documentation</a> — the canonical p–fr–nb reference and full metric catalog, synced from FRAGILITY_METRICS.md.</li>
    <li><a href="faq.php">FAQ</a> — including how this implementation differs from clincalc.com.</li>
    <li><a href="https://github.com/tomheston/fragility-metrics" target="_blank" rel="noopener">Fragility Metrics Toolkit on GitHub</a> — open-source implementation (CC BY 4.0), with Python notebooks covering continuous, multi-group, r×c, fixed-margin, diagnostic, ordinal, survival, correlation, and single-arm benchmark outcomes.</li>
</ul>
<p>Open-source code is available for verification. Please report any bugs on the <a href="https://github.com/tomheston/fragility-metrics/discussions/">GitHub discussion board</a>.</p>

<h2 id="comparison">Metric comparison</h2>
<p>A compact map of the metrics discussed above. For formal definitions, use the linked pages and the <a href="documentation.php">documentation</a>.</p>
<div class="sf-table-wrap">
<table>
    <thead>
        <tr>
            <th>Metric</th>
            <th>What it measures</th>
            <th>Scale</th>
            <th>When to use</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Walsh FI (2014)</td>
            <td>Outcome toggles in one arm that flip a significant result to nonsignificant</td>
            <td>Integer count (significant 2×2 tables only)</td>
            <td>To reproduce the original Walsh 2014 definition; see the <a href="calculate_original.php">Walsh 2014 FI calculator</a></td>
        </tr>
        <tr>
            <td>Heston FI</td>
            <td>Minimum outcome toggles (event ↔ non-event) in the arm with fewer events, or the smaller arm if events are tied, in either direction</td>
            <td>Integer count (also defined for nonsignificant results)</td>
            <td>When an FI count, with an explicit tie rule and a true minimum, is required</td>
        </tr>
        <tr>
            <td>MFQ</td>
            <td>Heston FI divided by the size of the arm actually modified (FI / n_mod)</td>
            <td>0 to 1</td>
            <td>Alongside GFQ + RQ when comparability with the Walsh FI count is needed; not the default fr</td>
        </tr>
        <tr>
            <td><a href="global-fragility-index.php">GFI</a></td>
            <td>Minimum cell-to-cell reallocations, total sample size held fixed, that reverse significance</td>
            <td>Integer count</td>
            <td>Path-independent, label-invariant index for 2×2 and multinomial tables</td>
        </tr>
        <tr>
            <td><a href="global-fragility-index.php">GFQ</a></td>
            <td>GFI / N: the proportion of the sample that must be reallocated to flip significance</td>
            <td>0 to 1</td>
            <td>Recommended default fr for binary and multinomial tables; report with RQ</td>
        </tr>
        <tr>
            <td><a href="fragility-distance.php">FD</a></td>
            <td>Minimum single-patient additions or removals (N and margins free) that cross p = 0.05; L1 edit distance</td>
            <td>Integer count of edits</td>
            <td>When enrollment or follow-up may change; a lower bound on constrained indices</td>
        </tr>
        <tr>
            <td><a href="fragility-distance.php">FDQ</a></td>
            <td>min(1, FD / m), m = the smallest margin of the observed table</td>
            <td>0 to 1</td>
            <td>The quotient form of FD, as a fraction of the trial's scarce resource</td>
        </tr>
        <tr>
            <td>RQ</td>
            <td>Geometric distance from independence: for any 2×2 table, |ad − bc| / (N² / 4). Not defined as ARR</td>
            <td>0 to 1 (nb = RQ)</td>
            <td>Primary robustness metric for independent-sample binary and multinomial tables</td>
        </tr>
        <tr>
            <td>NDI</td>
            <td>Minimum coupled fixed-margin moves to the point closest to RR = 1: round(|ad − bc| / N), clamped to reachability</td>
            <td>Integer count</td>
            <td>Optional count form of RQ; test-independent</td>
        </tr>
        <tr>
            <td><a href="survival.php">SFQ</a></td>
            <td>Distance of the Cox z-statistic from the 1.96 boundary, rescaled: d / (1 + d), d = ||z| − 1.96|</td>
            <td>0 to 1 (fr = SFQ)</td>
            <td>Time-to-event outcomes from a published hazard ratio and confidence interval</td>
        </tr>
        <tr>
            <td><a href="survival.php">SRQ</a></td>
            <td>Distance of the log hazard ratio from neutrality (HR = 1): |ln(HR)| / (1 + |ln(HR)|)</td>
            <td>0 to 1 (nb = SRQ)</td>
            <td>Time-to-event robustness, from the hazard ratio alone</td>
        </tr>
        <tr>
            <td>RF</td>
            <td>Probability that the significance classification would reverse in a new sample of the same size under a specified replication model</td>
            <td>Probability (0 to 1)</td>
            <td>A resampling-fragility output, outside the model-free p–fr–nb triplet</td>
        </tr>
        <tr>
            <td id="nnr-term"><a href="nnr.php">NNR</a></td>
            <td>1/RF: expected number of identical repeat trials until one reversal of significance. Not an outcome-edit count</td>
            <td>Expected number of trials (for example 2.0 at p = 0.05)</td>
            <td>A repackaging of RF onto the scale of counted trials; also outside the triplet</td>
        </tr>
    </tbody>
</table>
</div>

<h2 id="how-to-cite">How to cite</h2>
<p>Citation: Heston TF. Fragility metrics toolkit v6.0.0. Zenodo. 2026. DOI: <a href="https://doi.org/10.5281/zenodo.17254763">10.5281/zenodo.17254763</a>. Licensed <a rel="license" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.</p>
<p>The metric pages also cite the GFI and Fragility Distance papers and Walsh et al. (2014). See <a href="global-fragility-index.php">Global Fragility Index</a> and <a href="fragility-distance.php">Fragility Distance</a> for those references.</p>

<p>Developed by Thomas F. Heston, MD, FAAFP.<br>
ORCID: <a href="https://orcid.org/0000-0002-5655-2512" target="_blank" rel="noopener">0000-0002-5655-2512</a><br>
Discussion board: <a href="https://github.com/tomheston/fragility-metrics/discussions/">GitHub Discussions</a></p>

<p class="sf-small">Published 22 November 2026.</p>

<?php include 'includes/footer.php'; ?>
