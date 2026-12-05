// Fields the "seo" extractor records per page, in report order.
export const SEO_FIELDS = [
  'title',
  'description',
  'robots',
  'xRobotsTag',
  'canonical',
  'hreflang',
  'h1',
  'lang',
  'ogTitle',
  'ogDescription',
  'ogImage',
  'ogUrl',
  'ogType',
  'twitterCard',
  'twitterTitle',
  'twitterDescription',
  'twitterImage',
  'jsonLdTypes',
  'metaRefresh',
];

// Fields holding URLs: mapped onto the site before comparing, so the domain of reference and test does not matter.
// hreflang values are "<language> <url>".
export const URL_FIELDS = new Set(['canonical', 'hreflang', 'ogImage', 'ogUrl', 'twitterImage', 'metaRefresh']);
