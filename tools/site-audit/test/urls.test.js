import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { cleanUrl, isFile, locate, pathKey, urlFor } from '../lib/urls.js';

describe('urls', () => {
  it('cleanUrl resolves relative URLs, drops fragments and rejects other schemes', () => {
    assert.equal(cleanUrl('../b/?x=1#top', 'https://a.org/de/a/'), 'https://a.org/de/b/?x=1');
    assert.equal(cleanUrl(' https://a.org '), 'https://a.org/');
    assert.equal(cleanUrl('mailto:info@a.org'), null);
    assert.equal(cleanUrl('javascript:void(0)'), null);
    assert.equal(cleanUrl(''), null);
    assert.equal(cleanUrl('http://[broken'), null);
  });

  it('pathKey is the path below the base including the query', () => {
    assert.equal(pathKey('https://a.org/de/a/?p=2', 'https://a.org/'), '/de/a/?p=2');
    assert.equal(pathKey('https://a.org/', 'https://a.org/'), '/');
    assert.equal(pathKey('https://a.org/shop/item', 'https://a.org/shop/'), '/item');
    assert.equal(pathKey('https://a.org/shop', 'https://a.org/shop/'), '/');
    assert.equal(pathKey('https://a.org/blog/', 'https://a.org/shop/'), null);
    assert.equal(pathKey('https://b.org/', 'https://a.org/'), null);
    assert.equal(pathKey('http://a.org/', 'https://a.org/'), null);
  });

  it('urlFor is the inverse of pathKey', () => {
    for (const base of ['https://a.org/', 'https://a.org/shop/']) {
      for (const key of ['/', '/x/', '/x?y=1']) {
        assert.equal(pathKey(urlFor(key, base), base), key);
      }
    }
  });

  it('isFile recognises downloads and assets', () => {
    assert.equal(isFile('https://a.org/fileadmin/a.PDF'), true);
    assert.equal(isFile('https://a.org/a/b.jpg?x=1'), true);
    assert.equal(isFile('https://a.org/de/page/'), false);
    assert.equal(isFile('https://a.org/de/page.html'), false);
  });

  it('locate finds site, side and key, longest base first', () => {
    const sites = [
      { id: 'main', reference: 'https://www.a.org/', test: 'https://a.ddev.site/' },
      { id: 'shop', reference: 'https://www.a.org/shop/', test: 'https://shop.ddev.site/' },
    ];
    assert.deepEqual(locate('https://www.a.org/shop/x', sites), { site: sites[1], side: 'reference', key: '/x' });
    assert.deepEqual(locate('https://a.ddev.site/de/', sites), { site: sites[0], side: 'test', key: '/de/' });
    assert.equal(locate('https://other.org/', sites), null);
  });
});
