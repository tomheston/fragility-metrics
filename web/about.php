<?php
// about.php
$page_title = 'About';
$page_description = 'About Fragility Metrics and Thomas F. Heston, MD, FAAFP: mission, the p-fr-nb complete statistical evidence framework, mathematical foundation, and contact links.';
$canonical_url = 'https://fragilitymetrics.org/about.php';
include 'includes/header.php';
?>

<h1>About Fragility Metrics</h1>

    <h2>The Mission</h2>
    <p>Improve biomedical research reproducibility by having trials report complete statistical evidence (the p-fr-nb triplet), together with the absolute effect size, as the standard.</p>

    <h2>The Framework</h2>
    <p>The p-fr-nb framework provides a complete assessment of statistical evidence through three complementary dimensions:</p>
    <ul>
        <li><strong>Significance:</strong> Traditional p-value</li>
        <li><strong>Fragility:</strong> Classification stability</li>
        <li><strong>Robustness:</strong> Distance from neutrality</li>
    </ul>
    <p>Developed by Thomas F. Heston, MD, FAAFP at the University of Washington and Washington State University.</p>

    <h2>Mathematical Foundation</h2>
    <p>All calculations are model-free, using only published summary statistics. No raw data, simulation, or distributional assumptions required.</p>
    <p>Open source implementation available on GitHub for full transparency and reproducibility.</p>

    <h2>Contact</h2>
    <p>Thomas F. Heston, MD, FAAFP<br/>
    ORCID: <a href="https://orcid.org/0000-0002-5655-2512" target="_blank">0000-0002-5655-2512</a><br/>
    DISCUSSION BOARD: <a href="https://github.com/tomheston/fragility-metrics/discussions/">GitHub Discussions</a></p>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "AboutPage",
      "@id": "https://fragilitymetrics.org/about.php#webpage",
      "url": "https://fragilitymetrics.org/about.php",
      "name": "About Fragility Metrics",
      "description": "About Fragility Metrics and Thomas F. Heston, MD, FAAFP: mission, the p-fr-nb complete statistical evidence framework, mathematical foundation, and contact links.",
      "inLanguage": "en",
      "isPartOf": {
        "@type": "WebSite",
        "@id": "https://fragilitymetrics.org/#website",
        "name": "Fragility Metrics",
        "url": "https://fragilitymetrics.org/"
      },
      "mainEntity": {
        "@id": "https://orcid.org/0000-0002-5655-2512"
      }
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
      ],
      "affiliation": [
        {
          "@type": "CollegeOrUniversity",
          "name": "University of Washington"
        },
        {
          "@type": "CollegeOrUniversity",
          "name": "Washington State University"
        }
      ]
    }
  ]
}
</script>

<?php include 'includes/footer.php'; ?>
