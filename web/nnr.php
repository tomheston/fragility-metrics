<?php
// nnr.php
// Landing page and calculator: Number Needed to Reverse (NNR) and resampling fragility (RF).
// Source: Heston TF. Statistical Fragility and Robustness in Pharmaceutical Trials. In: Sahu P, ed.
// Emerging Trends in Pharmaceutical Sciences and Clinical Studies, Vol 1, pp 64-72. ZenToks Publication; 2026. ISBN 978-81-958975-3-7.
$page_title = 'Number Needed to Reverse (NNR) in Clinical Trials: Calculator';
$page_description = 'Number Needed to Reverse (NNR) = 1/RF: the expected number of identical repeat trials per one reversal of the significance classification. Free calculator from a p-value.';
$canonical_url = 'https://fragilitymetrics.org/nnr.php';
include 'includes/header.php';
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "WebPage",
      "@id": "https://fragilitymetrics.org/nnr.php#webpage",
      "name": "Number Needed to Reverse (NNR) Calculator",
      "headline": "Number Needed to Reverse (NNR) in clinical trials",
      "url": "https://fragilitymetrics.org/nnr.php",
      "description": "Number Needed to Reverse (NNR) = 1/RF: the expected number of identical repeat trials per one reversal of the significance classification. Free calculator from a p-value.",
      "inLanguage": "en",
      "isAccessibleForFree": true,
      "author": { "@id": "https://orcid.org/0000-0002-5655-2512" },
      "isPartOf": {
        "@type": "WebSite",
        "@id": "https://fragilitymetrics.org/#website",
        "name": "Fragility Metrics",
        "url": "https://fragilitymetrics.org/"
      },
      "about": [
        { "@id": "https://fragilitymetrics.org/nnr.php#nnr" },
        { "@id": "https://fragilitymetrics.org/nnr.php#rf" }
      ],
      "mainEntity": { "@id": "https://fragilitymetrics.org/nnr.php#nnr" },
      "breadcrumb": { "@id": "https://fragilitymetrics.org/nnr.php#breadcrumb" },
      "citation": [
        { "@id": "https://fragilitymetrics.org/nnr.php#chapter" },
        { "@id": "https://doi.org/10.5281/zenodo.22059146" },
        { "@id": "https://doi.org/10.5281/zenodo.17254763" }
      ],
      "license": "https://creativecommons.org/licenses/by/4.0/"
    },
    {
      "@type": "DefinedTerm",
      "@id": "https://fragilitymetrics.org/nnr.php#nnr",
      "termCode": "NNR",
      "name": "Number Needed to Reverse (NNR)",
      "url": "https://fragilitymetrics.org/nnr.php",
      "description": "NNR = 1/RF: the number of identical repeat trials expected to produce one reversal of the significance classification. The replication analog of the number needed to treat. Under the normal approximation, z = Φ^-1(1 − p/2) and RF = Φ(1.96 − z) − Φ(−1.96 − z) for a significant baseline (the complement for a nonsignificant baseline), so NNR is computable from the p-value alone. Claim-symmetric, outside the operational p–fr–nb triplet. A probability-based replication number, not a count of edited outcomes.",
      "inDefinedTermSet": { "@id": "https://fragilitymetrics.org/documentation.php#terms" }
    },
    {
      "@type": "DefinedTerm",
      "@id": "https://fragilitymetrics.org/nnr.php#rf",
      "termCode": "RF",
      "name": "Resampling fragility (RF)",
      "url": "https://fragilitymetrics.org/nnr.php#rf",
      "description": "The estimated probability that the original significance classification would reverse in a new sample of the same size drawn under a specified data-generating process, with the analysis and significance threshold held fixed. Recognized in the taxonomy of statistical fragility but outside the operational p–fr–nb triplet. A reversal probability is not an outcome-edit count.",
      "inDefinedTermSet": { "@id": "https://fragilitymetrics.org/documentation.php#terms" }
    },
    {
      "@type": "WebApplication",
      "@id": "https://fragilitymetrics.org/nnr.php#calculator",
      "name": "Number Needed to Reverse (NNR) Calculator",
      "url": "https://fragilitymetrics.org/nnr.php#calculator",
      "applicationCategory": "HealthApplication",
      "operatingSystem": "Any",
      "offers": { "@type": "Offer", "price": "0", "priceCurrency": "USD" },
      "description": "Enter a two-sided p-value to compute z, resampling fragility (RF), and the Number Needed to Reverse (NNR = 1/RF) under the normal approximation.",
      "author": { "@id": "https://orcid.org/0000-0002-5655-2512" }
    },
    {
      "@type": "FAQPage",
      "@id": "https://fragilitymetrics.org/nnr.php#faq",
      "url": "https://fragilitymetrics.org/nnr.php",
      "inLanguage": "en",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "What is the Number Needed to Reverse (NNR)?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "NNR = 1/RF: the number of identical repeat trials expected to produce one reversal of the significance classification. Resampling fragility (RF) is the probability that a repeat trial of the same size reverses that classification. NNR is the replication analog of the number needed to treat."
          }
        },
        {
          "@type": "Question",
          "name": "How is NNR calculated from a p-value?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Under the normal approximation, RF is a function of the p-value alone, at any sample size. Compute z = Φ^-1(1 − p/2), then RF = Φ(1.96 − z) − Φ(−1.96 − z) for a significant baseline, or its complement for a nonsignificant baseline. NNR = 1/RF. At p = 0.049 about one in every two identical repeat trials is expected to reverse the verdict; at p = 0.0001 roughly 37 repeats are expected per reversal."
          }
        },
        {
          "@type": "Question",
          "name": "Is NNR the number of patient outcomes that must change?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "No. NNR is a probability-based replication number: the expected count of identical repeat trials per one reversal of the significance classification. Counting edits to the observed table is perturbation fragility, measured by the fragility index or the Global Fragility Index. A reversal probability is not an outcome-edit count."
          }
        },
        {
          "@type": "Question",
          "name": "What does NNR mean for a nonsignificant trial?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "NNR is claim-symmetric. For a significant baseline it counts expected repeat trials until a nonsignificant result; for a nonsignificant baseline it counts expected repeat trials until a significant result, using the complement of the significant-baseline formula."
          }
        },
        {
          "@type": "Question",
          "name": "Is NNR part of the p–fr–nb triplet?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "No. Resampling fragility, and therefore NNR, is recognized in the taxonomy of statistical fragility but sits outside the operational p–fr–nb triplet, because it depends on a specified replication model. The fr coordinate of the triplet remains a perturbation-fragility quotient such as GFQ or MFQ."
          }
        }
      ]
    },
    {
      "@type": "BreadcrumbList",
      "@id": "https://fragilitymetrics.org/nnr.php#breadcrumb",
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
          "name": "What is Statistical Fragility?",
          "item": "https://fragilitymetrics.org/statistical-fragility.php"
        },
        {
          "@type": "ListItem",
          "position": 3,
          "name": "Number Needed to Reverse (NNR)",
          "item": "https://fragilitymetrics.org/nnr.php"
        }
      ]
    },
    {
      "@type": ["Chapter", "ScholarlyArticle"],
      "@id": "https://fragilitymetrics.org/nnr.php#chapter",
      "name": "Statistical Fragility and Robustness in Pharmaceutical Trials",
      "headline": "Statistical Fragility and Robustness in Pharmaceutical Trials",
      "author": { "@id": "https://orcid.org/0000-0002-5655-2512" },
      "datePublished": "2026",
      "position": "11",
      "pageStart": "64",
      "pageEnd": "72",
      "pagination": "64-72",
      "identifier": { "@type": "PropertyValue", "propertyID": "ISBN", "value": "978-81-958975-3-7" },
      "isPartOf": {
        "@type": "Book",
        "@id": "urn:isbn:978-81-958975-3-7",
        "name": "Emerging Trends in Pharmaceutical Sciences and Clinical Studies, Volume 1",
        "isbn": "978-81-958975-3-7",
        "editor": { "@type": "Person", "name": "P. Sahu" },
        "publisher": { "@type": "Organization", "name": "ZenToks Publication" },
        "datePublished": "2026"
      },
      "about": [
        { "@id": "https://fragilitymetrics.org/nnr.php#nnr" },
        { "@id": "https://fragilitymetrics.org/nnr.php#rf" }
      ]
    },
    {
      "@type": "ScholarlyArticle",
      "@id": "https://doi.org/10.5281/zenodo.22059146",
      "name": "Resampling Fragility, Perturbation Fragility, and Why the Global Fragility Index Is Not a P-Value in Disguise",
      "headline": "Resampling Fragility, Perturbation Fragility, and Why the Global Fragility Index Is Not a P-Value in Disguise",
      "author": { "@id": "https://orcid.org/0000-0002-5655-2512" },
      "datePublished": "2026",
      "isPartOf": { "@type": "Periodical", "name": "Internet Medical Journal", "issn": "1093-7935" },
      "identifier": { "@type": "PropertyValue", "propertyID": "DOI", "value": "10.5281/zenodo.22059146" }
    },
    {
      "@type": "SoftwareSourceCode",
      "@id": "https://doi.org/10.5281/zenodo.17254763",
      "name": "Fragility Metrics Toolkit",
      "author": { "@id": "https://orcid.org/0000-0002-5655-2512" },
      "codeRepository": "https://github.com/tomheston/fragility-metrics",
      "license": "https://creativecommons.org/licenses/by/4.0/",
      "identifier": { "@type": "PropertyValue", "propertyID": "DOI", "value": "10.5281/zenodo.17254763" }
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
    }
  ]
}
</script>

<style>
  .nnr-lead { font-size: 1.1rem; }
  .nnr-formula { background: #f7f7f7; border-left: 4px solid #0066cc; padding: 0.75rem 1rem; font-family: monospace; white-space: pre-wrap; }
  .nnr-out { background: #f7f7f7; border-left: 4px solid #0066cc; padding: 0.75rem 1rem; margin-top: 1rem; }
  .nnr-out dl { margin: 0; }
  .nnr-out dt { font-weight: bold; }
  .nnr-out dd { margin: 0 0 0.5rem 0; }
  .nnr-error { color: #b00020; }
  .nnr-small { font-size: 13px; color: #555; }
  .nnr-table-wrap { overflow-x: auto; }
  .nnr-table-wrap td, .nnr-table-wrap th { text-align: center; }
</style>

<h1>Number Needed to Reverse (NNR) in clinical trials</h1>

<p id="definition" class="nnr-lead">The Number Needed to Reverse (NNR) is the expected number of identical repeat trials per one reversal of a trial's statistical significance classification. NNR = 1/RF, where resampling fragility (RF) is the probability that a same-size repeat trial reverses the classification. It is the replication analog of the number needed to treat, not a count of edited outcomes.</p>

<p class="nnr-small">Definitions and Table 1 follow Heston TF, “Statistical Fragility and Robustness in Pharmaceutical Trials” (2026; <a href="#how-to-cite">full citation below</a>) and the site's <a href="documentation.php">documentation</a>. Part of the guide <a href="statistical-fragility.php">What is statistical fragility?</a></p>

<h2 id="rf">Resampling fragility and NNR</h2>
<p>Resampling fragility (RF) is the estimated probability that the original significance classification would reverse in a new sample of the same size drawn under a specified data-generating process, with the analysis and significance threshold held fixed. Its companion, NNR = 1/RF, restates the same probability as the number of identical repeat trials expected to produce one reversal of the significance classification. NNR adds no information beyond RF; it is a repackaging onto the scale of counted trials.</p>
<p>NNR is claim-symmetric: for a significant baseline it counts expected repeats until a nonsignificant result, and for a nonsignificant baseline the reverse.</p>

<h2 id="formulas">Formulas</h2>
<p>Under the normal approximation, RF is a function of the p-value alone, at any sample size:</p>
<div class="nnr-formula" role="math" aria-label="z equals the inverse standard normal CDF of 1 minus p over 2. RF equals Phi of 1.96 minus z, minus Phi of minus 1.96 minus z, for a significant baseline; the complement for a nonsignificant baseline. NNR equals 1 over RF.">z   = Φ⁻¹(1 − p/2)
RF  = Φ(1.96 − z) − Φ(−1.96 − z)    (significant baseline)
RF  = 1 − [Φ(1.96 − z) − Φ(−1.96 − z)]    (nonsignificant baseline: the complement)
NNR = 1 / RF</div>
<p>Where p is the observed two-sided p-value of the baseline trial; Φ is the standard normal cumulative distribution function and Φ⁻¹ its inverse; z is the standard normal deviate corresponding to p; and 1.96 is the standard normal critical value at the two-sided 0.05 threshold. The closed form is a normal approximation; for counted outcomes under Fisher's exact test it is approximate, with deviations confined to small sparse tables.</p>

<h2 id="calculator">NNR calculator</h2>
<form id="nnr-form" novalidate>
    <label for="nnr-p">Two-sided p-value of the baseline trial (between 0 and 1)</label>
    <input type="text" id="nnr-p" name="p" inputmode="decimal" autocomplete="off" placeholder="e.g. 0.017" aria-describedby="nnr-p-help" required>
    <p id="nnr-p-help" class="nnr-small">Decimals or scientific notation (for example 0.0008 or 8e-4). p &lt; 0.05 is treated as a significant baseline; p ≥ 0.05 as nonsignificant.</p>
    <button type="submit">Calculate NNR</button>
</form>
<div id="nnr-output" class="nnr-out" role="status" aria-live="polite" aria-atomic="true">
    <p>Enter a p-value and select <strong>Calculate NNR</strong> to see z, RF, and NNR.</p>
</div>
<noscript><p class="nnr-small">The calculator needs JavaScript. Use the formulas above or Table 1 below.</p></noscript>
<p class="nnr-small">Computed in your browser under the normal approximation; nothing is sent to a server. Reversals occur at random with probability RF per repeat trial, not on a fixed schedule.</p>

<h2 id="table-1">Table 1: Resampling fragility by p-value</h2>
<div class="nnr-table-wrap">
<table>
    <caption>Expected reversal pattern across 12 identical repeat trials of the same size (Heston 2026, Table 1)</caption>
    <thead>
        <tr>
            <th scope="col">p-value</th>
            <th scope="col">~NNR</th>
            <th scope="col">1</th><th scope="col">2</th><th scope="col">3</th><th scope="col">4</th><th scope="col">5</th><th scope="col">6</th>
            <th scope="col">7</th><th scope="col">8</th><th scope="col">9</th><th scope="col">10</th><th scope="col">11</th><th scope="col">12</th>
        </tr>
    </thead>
    <tbody>
        <tr><th scope="row">0.049</th><td>2</td><td>*</td><td>NS</td><td>*</td><td>NS</td><td>*</td><td>NS</td><td>*</td><td>NS</td><td>*</td><td>NS</td><td>*</td><td>NS</td></tr>
        <tr><th scope="row">0.017</th><td>3</td><td>*</td><td>*</td><td>NS</td><td>*</td><td>*</td><td>NS</td><td>*</td><td>*</td><td>NS</td><td>*</td><td>*</td><td>NS</td></tr>
        <tr><th scope="row">0.008</th><td>4</td><td>*</td><td>*</td><td>*</td><td>NS</td><td>*</td><td>*</td><td>*</td><td>NS</td><td>*</td><td>*</td><td>*</td><td>NS</td></tr>
        <tr><th scope="row">0.0008</th><td>12</td><td>*</td><td>*</td><td>*</td><td>*</td><td>*</td><td>*</td><td>*</td><td>*</td><td>*</td><td>*</td><td>*</td><td>NS</td></tr>
    </tbody>
</table>
</div>
<p class="nnr-small">* = statistically significant, NS = nonsignificant. Columns 1–12 represent identical repeated trials of the same size. Each row shows the expected frequency of reversal for the given baseline p-value: one reversal per NNR trials on average. The pattern is schematic; actual reversals occur at random with probability RF per trial, not at fixed intervals. NNR values are computed from the p-value under the normal approximation and rounded to the nearest integer.</p>
<p>The chapter's anchors: at p = 0.049 about one in every two identical repeat trials is expected to reverse the verdict, while at p = 0.0001 roughly 37 repeats are expected per reversal. Both p-values are reported as “statistically significant,” yet they describe different evidential situations.</p>

<h2 id="worked-example">Worked example</h2>
<p>In the chapter's worked example (the DELI transition trial), hypoglycemia occurred in 2 of 32 patients receiving insulin degludec/liraglutide and 10 of 32 receiving multiple daily insulin injections; the two-sided Fisher exact p-value was 0.022. Independent binomial resampling, using the observed event rates and two-sided Fisher's exact test, gave a resampling fragility of 0.346 and an NNR of 2.9: about one in every three repeat trials of the same size would be classified as nonsignificant. This is consistent with Table 1, where a p-value of 0.017 has an NNR of approximately 3. In that trial the Global Fragility Index also equaled one, so both perturbation fragility and resampling fragility suggest the significance classification is unstable.</p>
<p class="nnr-small">The calculator on this page uses the normal-approximation closed form from the p-value, so its result for a given p-value can differ somewhat from a simulation-based estimate such as the binomial resampling in this example.</p>

<h2 id="p-fr-nb">How NNR fits the p–fr–nb framework</h2>
<p>Complete statistical evidence is the p–fr–nb triplet: the p-value for significance, a fragility quotient (fr) for the stability of the significance classification, and a neutrality-boundary robustness metric (nb) for distance from therapeutic neutrality. Resampling fragility is one of four forms in the taxonomy of statistical fragility (analysis, resampling, perturbation, and scaling). Because RF depends on a specified replication model, RF and NNR sit outside the operational p–fr–nb triplet. The fr coordinate remains a perturbation-fragility quotient (<a href="global-fragility-index.php">GFQ</a> by default, or MFQ). NNR complements the fr coordinate; it does not replace it.</p>

<h2 id="nnr-vs-fi">NNR vs the fragility index</h2>
<p>The fragility index and the <a href="global-fragility-index.php">Global Fragility Index (GFI)</a> are perturbation-fragility measures: they count edits to the observed table (outcome toggles or patient reallocations) needed to reverse significance. NNR concerns hypothetical replicate samples: it is the reciprocal of a probability, not an outcome-edit count, and it depends on the specified replication model. The two answer different questions — “how many recorded outcomes separate this trial from the opposite conclusion?” versus “how many identical repeat trials are expected per one reversal?” — and can be reported together, as in the worked example above.</p>

<h2 id="faq">Frequently asked questions</h2>

<h3>What is the Number Needed to Reverse (NNR)?</h3>
<p>NNR = 1/RF: the number of identical repeat trials expected to produce one reversal of the significance classification. Resampling fragility (RF) is the probability that a repeat trial of the same size reverses that classification. NNR is the replication analog of the number needed to treat.</p>

<h3>How is NNR calculated from a p-value?</h3>
<p>Under the normal approximation, RF is a function of the p-value alone, at any sample size. Compute z = Φ^-1(1 − p/2), then RF = Φ(1.96 − z) − Φ(−1.96 − z) for a significant baseline, or its complement for a nonsignificant baseline. NNR = 1/RF. At p = 0.049 about one in every two identical repeat trials is expected to reverse the verdict; at p = 0.0001 roughly 37 repeats are expected per reversal.</p>

<h3>Is NNR the number of patient outcomes that must change?</h3>
<p>No. NNR is a probability-based replication number: the expected count of identical repeat trials per one reversal of the significance classification. Counting edits to the observed table is perturbation fragility, measured by the fragility index or the Global Fragility Index. A reversal probability is not an outcome-edit count.</p>

<h3>What does NNR mean for a nonsignificant trial?</h3>
<p>NNR is claim-symmetric. For a significant baseline it counts expected repeat trials until a nonsignificant result; for a nonsignificant baseline it counts expected repeat trials until a significant result, using the complement of the significant-baseline formula.</p>

<h3>Is NNR part of the p–fr–nb triplet?</h3>
<p>No. Resampling fragility, and therefore NNR, is recognized in the taxonomy of statistical fragility but sits outside the operational p–fr–nb triplet, because it depends on a specified replication model. The fr coordinate of the triplet remains a perturbation-fragility quotient such as GFQ or MFQ.</p>

<h2 id="how-to-cite">How to cite</h2>
<ul>
    <li>Heston TF. Statistical Fragility and Robustness in Pharmaceutical Trials. In: Sahu P, ed. <em>Emerging Trends in Pharmaceutical Sciences and Clinical Studies</em>. Vol 1. ZenToks Publication; 2026:64–72. ISBN 978-81-958975-3-7.</li>
    <li>Heston TF. Resampling fragility, perturbation fragility, and why the Global Fragility Index is not a p-value in disguise. Internet Med J. 2026;1:e22059146. <a href="https://doi.org/10.5281/zenodo.22059146">doi:10.5281/zenodo.22059146</a></li>
    <li>Heston TF. Fragility metrics toolkit v6.0.0. Zenodo. 2026. DOI: <a href="https://doi.org/10.5281/zenodo.17254763">10.5281/zenodo.17254763</a>. Licensed <a rel="license" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.</li>
</ul>
<p>Related: <a href="index.php">2×2 calculator</a> (reports resampling fragility as its own output category) · <a href="statistical-fragility.php">What is statistical fragility?</a> · <a href="faq.php">FAQ</a></p>

<script>
(function () {
  'use strict';
  // Standard normal CDF: Hart (1968) double-precision algorithm as given by West (2005); absolute error about 1e-15.
  function normCdf(x) {
    var ax = Math.abs(x), c;
    if (ax > 37) { c = 0; }
    else {
      var e = Math.exp(-ax * ax / 2);
      if (ax < 7.07106781186547) {
        var b = 3.52624965998911e-02 * ax + 0.700383064443688;
        b = b * ax + 6.37396220353165; b = b * ax + 33.912866078383;
        b = b * ax + 112.079291497871; b = b * ax + 221.213596169931;
        b = b * ax + 220.206867912376;
        c = e * b;
        b = 8.83883476483184e-02 * ax + 1.75566716318264;
        b = b * ax + 16.064177579207; b = b * ax + 86.7807322029461;
        b = b * ax + 296.564248779674; b = b * ax + 637.333633378831;
        b = b * ax + 793.826512519948; b = b * ax + 440.413735824752;
        c = c / b;
      } else {
        var d = ax + 0.65; d = ax + 4 / d; d = ax + 3 / d; d = ax + 2 / d; d = ax + 1 / d;
        c = e / d / 2.506628274631;
      }
    }
    return x > 0 ? 1 - c : c;
  }
  // Inverse standard normal CDF: Acklam's rational approximation refined by one Halley step.
  function normInv(p) {
    var a = [-3.969683028665376e+01, 2.209460984245205e+02, -2.759285104469687e+02, 1.383577518672690e+02, -3.066479806614716e+01, 2.506628277459239e+00];
    var b = [-5.447609879822406e+01, 1.615858368580409e+02, -1.556989798598866e+02, 6.680131188771972e+01, -1.328068155288572e+01];
    var c = [-7.784894002430293e-03, -3.223964580411365e-01, -2.400758277161838e+00, -2.549732539343734e+00, 4.374664141464968e+00, 2.938163982698783e+00];
    var d = [7.784695709041462e-03, 3.224671290700398e-01, 2.445134137142996e+00, 3.754408661907416e+00];
    var pl = 0.02425, q, r, x;
    if (p <= 0) return -Infinity;
    if (p >= 1) return Infinity;
    if (p < pl) {
      q = Math.sqrt(-2 * Math.log(p));
      x = (((((c[0]*q+c[1])*q+c[2])*q+c[3])*q+c[4])*q+c[5]) / ((((d[0]*q+d[1])*q+d[2])*q+d[3])*q+1);
    } else if (p <= 1 - pl) {
      q = p - 0.5; r = q * q;
      x = (((((a[0]*r+a[1])*r+a[2])*r+a[3])*r+a[4])*r+a[5])*q / (((((b[0]*r+b[1])*r+b[2])*r+b[3])*r+b[4])*r+1);
    } else {
      q = Math.sqrt(-2 * Math.log(1 - p));
      x = -(((((c[0]*q+c[1])*q+c[2])*q+c[3])*q+c[4])*q+c[5]) / ((((d[0]*q+d[1])*q+d[2])*q+d[3])*q+1);
    }
    var e = normCdf(x) - p, u = e * Math.sqrt(2 * Math.PI) * Math.exp(x * x / 2);
    return x - u / (1 + x * u / 2);
  }
  // z = Phi^-1(1 - p/2), computed as -Phi^-1(p/2) to keep precision for very small p.
  function nnrFromP(p) {
    var z = -normInv(p / 2);
    var stay = normCdf(1.96 - z) - normCdf(-1.96 - z);
    var significant = p < 0.05;
    var rf = significant ? stay : 1 - stay;
    return { z: z, significant: significant, rf: rf, nnr: 1 / rf };
  }
  function fmt(x, digits) {
    if (!isFinite(x)) return '∞';
    if (x !== 0 && Math.abs(x) < 0.0001) return x.toExponential(2);
    if (Math.abs(x) >= 1e6) return x.toExponential(3);
    return x.toFixed(digits);
  }
  var form = document.getElementById('nnr-form');
  var input = document.getElementById('nnr-p');
  var out = document.getElementById('nnr-output');
  if (!form || !input || !out) return;
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var raw = String(input.value).trim().replace(',', '.');
    var p = Number(raw);
    if (raw === '' || !isFinite(p) || p <= 0 || p >= 1) {
      input.setAttribute('aria-invalid', 'true');
      out.innerHTML = '<p class="nnr-error">Enter a p-value greater than 0 and less than 1.</p>';
      return;
    }
    input.removeAttribute('aria-invalid');
    var r = nnrFromP(p);
    var toward = r.significant ? 'nonsignificant' : 'significant';
    var nnrText = fmt(r.nnr, 2);
    out.innerHTML =
      '<dl>' +
      '<dt>Baseline classification</dt><dd>' + (r.significant ? 'Significant (p &lt; 0.05)' : 'Nonsignificant (p ≥ 0.05)') + '</dd>' +
      '<dt>z = Φ⁻¹(1 − p/2)</dt><dd>' + fmt(r.z, 4) + '</dd>' +
      '<dt>Resampling fragility (RF)</dt><dd>' + fmt(r.rf, 4) + '</dd>' +
      '<dt>Number Needed to Reverse (NNR = 1/RF)</dt><dd>' + nnrText + '</dd>' +
      '</dl>' +
      '<p>On average, about 1 in every ' + nnrText + ' identical repeat trials of the same size is expected to be ' + toward +
      ' (normal approximation). This is a replication probability, not a count of changed outcomes.</p>';
  });
})();
</script>

<?php include 'includes/footer.php'; ?>
