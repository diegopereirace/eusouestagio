// Testes do boot síncrono de js/consent.js (sem dependências externas).
// Execução: node --test modules/custom/custom_consent/tests/js
import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const SOURCE = fs.readFileSync(
  path.join(path.dirname(fileURLToPath(import.meta.url)), '..', '..', 'js', 'consent.js'),
  'utf8',
);

const UUID = '3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10';

const CATEGORIES = [
  {
    id: 'necessary',
    required: true,
    services: [{ cookie_pattern: 'SESS*, SSESS*' }, { cookie_pattern: 'ese_consent' }],
  },
  { id: 'analytics', required: false, services: [{ cookie_pattern: '_ga*' }] },
  { id: 'functional', required: false, services: [] },
  { id: 'marketing', required: false, services: [] },
];

function stored(version, cats) {
  return encodeURIComponent(JSON.stringify({ id: UUID, v: version, ts: 1, c: cats }));
}

/** Carrega consent.js num contexto isolado com cookie jar e DOM mínimos. */
function boot(initialCookies, version = '1.0') {
  const jar = new Map(Object.entries(initialCookies));
  const classes = new Set();
  const document = {
    get cookie() {
      return [...jar].map(([k, v]) => `${k}=${v}`).join('; ');
    },
    set cookie(line) {
      const parts = line.split(';').map((s) => s.trim());
      const eq = parts[0].indexOf('=');
      const name = parts[0].slice(0, eq);
      const value = parts[0].slice(eq + 1);
      const expires = parts.find((p) => p.toLowerCase().startsWith('expires='));
      if (expires && new Date(expires.slice(8)).getTime() < Date.now()) {
        jar.delete(name);
      } else {
        jar.set(name, value);
      }
    },
    documentElement: {
      classList: {
        add: (c) => classes.add(c),
        remove: (c) => classes.delete(c),
        contains: (c) => classes.has(c),
      },
      style: { setProperty() {}, removeProperty() {} },
    },
    body: null,
  };
  const Drupal = { behaviors: {} };
  const sandbox = {
    document,
    Drupal,
    drupalSettings: {
      customConsent: {
        version,
        cookieName: 'ese_consent',
        cookieTtlDays: 180,
        texts: {},
        categories: CATEGORIES,
      },
    },
    once: () => [],
    console,
    Date,
    JSON,
    RegExp,
    encodeURIComponent,
    decodeURIComponent,
  };
  sandbox.window = sandbox;
  sandbox.window.location = { hostname: 'localhost', protocol: 'http:', pathname: '/' };
  sandbox.window.localStorage = { getItem: () => null, setItem() {}, removeItem() {} };
  vm.runInNewContext(SOURCE, sandbox);
  return { jar, classes, Drupal, dataLayer: sandbox.dataLayer };
}

test('sem decisão: apaga cookies fora da lista e preserva os permitidos', () => {
  const { jar, classes, dataLayer } = boot({
    foo: '1',
    lgpd_consent: 'accepted',
    has_js: '1',
    'Drupal.toolbar.collapsed': '0',
    'Drupal.tableDrag.showWeight': '1',
    SESSabc: 'x',
  });

  assert.deepEqual(
    [...jar.keys()].sort(),
    ['Drupal.tableDrag.showWeight', 'Drupal.toolbar.collapsed', 'SESSabc', 'has_js'],
  );
  assert.ok(classes.has('consent-pending'));
  const first = [...dataLayer[0]];
  assert.equal(first[0], 'consent');
  assert.equal(first[1], 'default');
  assert.equal(first[2].analytics_storage, 'denied');
  assert.equal(first[2].ad_storage, 'denied');
});

test('sem decisão: cookie de categoria opcional não autorizada é apagado', () => {
  const { jar } = boot({ _ga: 'GA1', _ga_ABC: 'x' });
  assert.equal(jar.size, 0);
});

test('decisão vigente: aplica estado salvo e não apaga cookies', () => {
  const { jar, classes, Drupal } = boot({
    ese_consent: stored('1.0', { analytics: 1, functional: 0, marketing: 0 }),
    foo: '1',
  });

  assert.ok(jar.has('foo'));
  assert.ok(!classes.has('consent-pending'));
  assert.equal(Drupal.customConsent.has('analytics'), true);
  assert.equal(Drupal.customConsent.has('marketing'), false);
  assert.equal(Drupal.customConsent.has('necessary'), true);
  assert.equal(Drupal.customConsent.state().decided, true);
});

test('versão da política diferente: volta a pedir decisão e bloqueia opcionais', () => {
  const { classes, Drupal } = boot(
    { ese_consent: stored('1.0', { analytics: 1, functional: 1, marketing: 1 }) },
    '1.1',
  );

  assert.ok(classes.has('consent-pending'));
  assert.equal(Drupal.customConsent.state().decided, false);
  assert.equal(Drupal.customConsent.has('analytics'), false);
});

test('cookie legado lgpd_consent é removido mesmo com decisão vigente', () => {
  const { jar } = boot({
    ese_consent: stored('1.0', { analytics: 0, functional: 0, marketing: 0 }),
    lgpd_consent: 'accepted',
  });
  assert.ok(!jar.has('lgpd_consent'));
});
