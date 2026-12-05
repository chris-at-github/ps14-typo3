import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { EXTRACTORS } from '../lib/extract/index.js';
import { SEO_FIELDS } from '../lib/extract/fields.js';
import { seoExtractor } from '../lib/extract/seo.js';

const extract = (html, headers) => seoExtractor.extract({ html, headers, url: 'https://a.org/de/' });

const page = `<!DOCTYPE html>
<html lang="de-DE">
<head>
  <meta charset="utf-8">
  <title>
    Produkte &amp; Lösungen | KIST
  </title>
  <meta name="Description" content="  Messtechnik   für die Industrie ">
  <meta name="description" content="second one is ignored">
  <meta name="robots" content="index,follow">
  <meta http-equiv="refresh" content="5; url='/de/neu/'">
  <link rel="canonical" href="https://a.org/de/produkte/">
  <link rel="alternate" hreflang="en" href="https://a.org/en/products/">
  <link rel="alternate" hreflang="DE" href="https://a.org/de/produkte/">
  <link rel="alternate" hreflang="x-default" href="https://a.org/de/produkte/">
  <link rel="alternate" type="application/rss+xml" href="/feed.xml">
  <meta property="og:title" content="Produkte">
  <meta property="og:image" content="https://a.org/fileadmin/_processed_/a/b/csm_x_0123456789.jpg">
  <meta name="og:type" content="website">
  <meta name="twitter:card" content="summary_large_image">
  <meta property="twitter:title" content="Produkte (Twitter)">
  <script type="application/ld+json">{"@context":"https://schema.org","@graph":[{"@type":"WebPage","publisher":{"@type":"Organization"}},{"@type":["BreadcrumbList","ItemList"]}]}</script>
  <script type="application/ld+json">{ broken </script>
  <script>var x = "<h1>not a heading</h1>";</script>
</head>
<body>
  <h1>  Produkte <span>&amp; Lösungen</span> </h1>
  <h1></h1>
  <a href="/de/a/">A</a>
  <a href="https://b.org/" rel="nofollow noopener">B</a>
  <a href="#top">Top</a>
  <a>no href</a>
</body>
</html>`;

describe('seo extractor', () => {
  it('is registered and records every SEO field', () => {
    assert.ok(EXTRACTORS.includes(seoExtractor));
    assert.deepEqual(Object.keys(extract(page).fields), SEO_FIELDS);
  });

  it('extracts the head data as delivered', () => {
    const { fields } = extract(page, { 'x-robots-tag': ' noarchive ' });
    assert.deepEqual(fields, {
      title: 'Produkte & Lösungen | KIST',
      description: 'Messtechnik für die Industrie',
      robots: 'index,follow',
      xRobotsTag: 'noarchive',
      canonical: 'https://a.org/de/produkte/',
      hreflang: ['de https://a.org/de/produkte/', 'en https://a.org/en/products/', 'x-default https://a.org/de/produkte/'],
      h1: ['Produkte & Lösungen'],
      lang: 'de-DE',
      ogTitle: 'Produkte',
      ogDescription: null,
      ogImage: 'https://a.org/fileadmin/_processed_/a/b/csm_x_0123456789.jpg',
      ogUrl: null,
      ogType: 'website',
      twitterCard: 'summary_large_image',
      twitterTitle: 'Produkte (Twitter)',
      twitterDescription: null,
      twitterImage: null,
      jsonLdTypes: ['(invalid JSON-LD)', 'BreadcrumbList', 'ItemList', 'Organization', 'WebPage'],
      metaRefresh: '/de/neu/',
    });
  });

  it('returns the links without nofollow', () => {
    assert.deepEqual(extract(page).links, ['/de/a/', '#top']);
  });

  it('takes the canonical from the Link header if the page has none', () => {
    const header = '<https://a.org/style.css>; rel=preload, <https://a.org/de/x/>; rel="canonical"';
    assert.equal(extract('<html><head></head></html>', { link: header }).fields.canonical, 'https://a.org/de/x/');
    assert.equal(extract('<html><head></head></html>', { link: '<https://a.org/>; rel=preload' }).fields.canonical, null);
  });

  it('copes with empty and broken documents', () => {
    const { fields, links } = extract('<p>no head<p><title></title><h1>x</h1>');
    assert.equal(fields.title, null);
    assert.deepEqual(fields.h1, ['x']);
    assert.deepEqual(fields.hreflang, []);
    assert.deepEqual(links, []);
  });
});
