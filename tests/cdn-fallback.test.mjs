/**
 * Node.js verification for SnowLight's client-side CDN SRI/network fallback script
 * and double-execution idempotency guards.
 *
 * Run with: node tests/cdn-fallback.test.mjs
 */
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const cdnPhp = fs.readFileSync(path.join(root, 'inc/static-cdn.php'), 'utf8');

// Extract the exact fallback JS returned by snowlight_cdn_fallback_script_source().
const match = cdnPhp.match(/function snowlight_cdn_fallback_script_source\(\): string \{\s*return '((?:\\'|[^'])+)';\s*\}/);
assert.ok(match, 'Could not locate snowlight_cdn_fallback_script_source() in inc/static-cdn.php');
const fallbackSource = match[1].replace(/\\'/g, "'");

function createFakeDom(origin = 'https://blog.example.com') {
  const listeners = [];
  const headChildren = [];
  const bodyChildren = [];

  function makeNode(tagName, attrs = {}, parentList = null) {
    const map = new Map(Object.entries(attrs));
    const node = {
      tagName: tagName.toUpperCase(),
      rel: '',
      href: '',
      src: '',
      media: '',
      defer: false,
      getAttribute(k) { return map.has(k) ? map.get(k) : null; },
      setAttribute(k, v) { map.set(k, String(v)); },
      get parentNode() {
        return parentList ? {
          insertBefore(newNode, refNode) {
            const idx = refNode ? parentList.indexOf(refNode) : -1;
            if (idx === -1) parentList.push(newNode);
            else parentList.splice(idx, 0, newNode);
          },
          appendChild(newNode) { parentList.push(newNode); },
        } : null;
      },
      get nextSibling() {
        if (!parentList) return null;
        const idx = parentList.indexOf(node);
        return idx >= 0 && idx + 1 < parentList.length ? parentList[idx + 1] : null;
      },
    };
    return node;
  }

  const document = {
    head: { children: headChildren, appendChild(n) { headChildren.push(n); } },
    body: { children: bodyChildren, appendChild(n) { bodyChildren.push(n); } },
    addEventListener(type, fn, capture) {
      listeners.push({ type, fn, capture: Boolean(capture) });
    },
    createElement(tag) {
      return makeNode(tag);
    },
    dispatchError(target) {
      for (const l of listeners) {
        if (l.type === 'error' && l.capture) {
          l.fn({ target });
        }
      }
    },
  };

  const windowObj = {
    location: { href: origin + '/post-1/', origin, protocol: 'https:' },
    URL,
    document,
  };
  const sandbox = {
    window: windowObj,
    document,
    location: windowObj.location,
    URL,
  };
  vm.runInNewContext(fallbackSource, sandbox);
  return { sandbox, windowObj, document, headChildren, bodyChildren, makeNode };
}

// 1. Stylesheet CDN failure / SRI mismatch inserts same-origin <link> right after failed link (preserving cascade).
{
  const { document, headChildren, makeNode } = createFakeDom();
  const failedLink = makeNode('link', {
    'data-sl-cdn-fallback': 'https://blog.example.com/wp-content/themes/snowlight/assets/css/image-viewer.min.css?ver=abc',
    'data-sl-cdn-handle': 'snowlight-image-viewer',
  }, headChildren);
  failedLink.media = 'all';
  const laterLink = makeNode('link', {}, headChildren);
  headChildren.push(failedLink, laterLink);

  document.dispatchError(failedLink);
  assert.equal(headChildren.length, 3, 'Fallback stylesheet should be inserted');
  assert.equal(headChildren[1].tagName, 'LINK', 'Inserted right after failed link to preserve CSS cascade order');
  assert.equal(headChildren[1].rel, 'stylesheet');
  assert.equal(headChildren[1].href, 'https://blog.example.com/wp-content/themes/snowlight/assets/css/image-viewer.min.css?ver=abc');
  assert.equal(headChildren[1].getAttribute('data-sl-cdn-recovered'), '1');

  // Re-dispatching error must NOT duplicate fallback.
  document.dispatchError(failedLink);
  assert.equal(headChildren.length, 3, 'Duplicate error must not re-insert stylesheet');
}

// 2. Script CDN failure / SRI mismatch falls back once; already-executed handle is never double-executed.
{
  const { windowObj, document, bodyChildren, makeNode } = createFakeDom();
  const failedScript = makeNode('script', {
    'data-sl-cdn-fallback': 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js?ver=def',
    'data-sl-cdn-handle': 'snowlight-load-more',
  }, bodyChildren);
  bodyChildren.push(failedScript);

  document.dispatchError(failedScript);
  assert.equal(bodyChildren.length, 2, 'Fallback script should be inserted');
  assert.equal(bodyChildren[1].tagName, 'SCRIPT');
  assert.equal(bodyChildren[1].defer, true);
  assert.equal(bodyChildren[1].src, 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js?ver=def');

  // If handle already ran (window.__slCdnRan), never inject a second script.
  windowObj.__slCdnRan = { 'snowlight-comment-threads': 1 };
  const alreadyRanScript = makeNode('script', {
    'data-sl-cdn-fallback': 'https://blog.example.com/wp-content/themes/snowlight/assets/comment-threads.min.js?ver=ghi',
    'data-sl-cdn-handle': 'snowlight-comment-threads',
  }, bodyChildren);
  bodyChildren.push(alreadyRanScript);
  document.dispatchError(alreadyRanScript);
  assert.equal(bodyChildren.length, 3, 'Already-executed script must not be double-loaded');
}

// 3. Cross-origin or javascript: fallback URLs are strictly rejected.
{
  const { document, bodyChildren, makeNode } = createFakeDom();
  for (const badUrl of [
    'https://evil.example.net/payload.js',
    'javascript:alert(1)',
    'data:text/javascript,alert(1)',
  ]) {
    const el = makeNode('script', {
      'data-sl-cdn-fallback': badUrl,
      'data-sl-cdn-handle': 'bad-' + badUrl,
    }, bodyChildren);
    bodyChildren.push(el);
    document.dispatchError(el);
  }
  assert.equal(bodyChildren.length, 3, 'Cross-origin or non-HTTP fallback URLs must never be injected');
}

// 4. Verify all 5 CDN-eligible JS files contain their idempotency double-execution guards and no eval().
const eligibleScripts = [
  ['assets/load-more.js', 'snowlight-load-more'],
  ['assets/comment-threads.js', 'snowlight-comment-threads'],
  ['assets/js/image-viewer.js', 'snowlight-image-viewer'],
  ['assets/js/annotations.js', 'snowlight-annotations'],
  ['assets/js/hero-carousel.js', 'snowlight-hero-carousel'],
];
for (const [rel, handle] of eligibleScripts) {
  const src = fs.readFileSync(path.join(root, rel), 'utf8');
  assert.ok(src.includes(`window.__slCdnRan['${handle}']`), `${rel} must guard against double execution via __slCdnRan['${handle}']`);
  assert.ok(!/\beval\s*\(/.test(src), `${rel} must not use eval()`);
}

console.log('CDN fallback & idempotency tests OK (all assertions passed)');
