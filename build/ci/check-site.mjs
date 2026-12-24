#!/usr/bin/env node
/**
 * Browser checks for the TZ Portfolio CI workflow.
 *
 *   node check-site.mjs setup  <base-url>   Run the TZ Portfolio setup wizard to the end.
 *   node check-site.mjs smoke  <base-url>   Open administrator and site pages, use the web services, and look for errors.
 *
 * The administrator account comes from CI_ADMIN_USER and CI_ADMIN_PASS.
 * SAMPLE_DATA=1 makes the wizard install the sample articles.
 *
 * A PHP fatal error, an uncaught exception, an HTTP status of 500 or more or a
 * script error in the browser fails the check. PHP warnings, notices,
 * deprecations and missing files (404) are reported as GitHub warnings.
 */
import { chromium } from 'playwright';

const [mode, baseArg] = process.argv.slice(2);
if (!['setup', 'smoke'].includes(mode) || !baseArg) {
  console.error('Usage: node check-site.mjs setup|smoke <base-url>');
  process.exit(2);
}

const BASE = baseArg.replace(/\/+$/, '');
const ADMIN = `${BASE}/administrator/index.php`;
const USER = process.env.CI_ADMIN_USER || 'ci-admin';
const PASS = process.env.CI_ADMIN_PASS || '';
const SAMPLE_DATA = process.env.SAMPLE_DATA === '1';

// PHP prints its errors as "<b>Fatal error</b>: ..." in a page, or "PHP Fatal error: ..." as text.
const FATAL = /<b>(?:Fatal|Parse) error<\/b>:|\bPHP (?:Fatal|Parse) error:/;
const PHP_WARNING = /<b>(Warning|Notice|Deprecated)<\/b>:\s*([\s\S]{0,400}?) on line <b>(\d+)<\/b>/g;
const text = (html) => html.replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim();

let failures = 0;
const warnings = new Set();

const fail = (message) => {
  failures++;
  console.log(`::error::${message}`);
};
const warn = (message) => {
  if (!warnings.has(message)) {
    warnings.add(message);
    console.log(`::warning::${message}`);
  }
};

/** Watch a page for script errors and failed requests. */
function watch(page) {
  const state = { label: '' };
  page.on('pageerror', (error) => fail(`Script error on ${state.label}: ${error.message}`));
  page.on('response', (response) => {
    const status = response.status();
    const url = response.url();
    if (!url.startsWith(BASE)) {
      return;
    }
    if (status >= 500) {
      // A page that fails is an error. A background request that fails is a
      // warning: the dashboard, for example, asks tzportfolio.com for updates
      // and news, and that site may not answer.
      const page = response.request().resourceType() === 'document';
      (page ? fail : warn)(`HTTP ${status} for ${url.replace(BASE, '')} (on ${state.label})`);
    } else if (status === 404 && !url.includes('/api/index.php/')) {
      warn(`404 for ${url.replace(BASE, '')} (on ${state.label})`);
    }
  });
  return state;
}

/** Look for PHP errors in the HTML of the current page. */
async function inspect(page, label) {
  const html = await page.content();
  const fatal = html.match(FATAL);
  if (fatal) {
    const at = html.indexOf(fatal[0]);
    fail(`${label}: ${text(html.slice(at, at + 600))}`);
  }
  for (const match of html.matchAll(PHP_WARNING)) {
    warn(`${label}: PHP ${match[1]}: ${text(match[2])} on line ${match[3]}`);
  }
  if (/<title>\s*(Error|\d{3}\s)/i.test(html) || /class="[^"]*\berror-page\b/.test(html)) {
    const message = await page.locator('.alert-message, .error-message, h1, blockquote').first().innerText().catch(() => '');
    fail(`${label}: Joomla error page ${message.replace(/\s+/g, ' ').trim()}`);
  }
}

async function open(page, state, url, label) {
  state.label = label;
  let response;
  try {
    response = await page.goto(url, { waitUntil: 'load' });
  } catch (error) {
    // A connection the server closed without an answer is tried once more. If
    // PHP itself crashed, the second try fails too and the error is reported.
    if (!/ERR_EMPTY_RESPONSE|ERR_CONNECTION_RESET|ERR_CONNECTION_CLOSED/.test(error.message)) {
      throw error;
    }
    warn(`${label}: no answer from the server (${error.message.split('\n')[0]}), trying once more`);
    response = await page.goto(url, { waitUntil: 'load' });
  }
  const status = response ? response.status() : 0;
  if (status >= 400 && status < 500) {
    fail(`${label}: HTTP ${status} for ${url}`);
  }
  await inspect(page, label);
  return status;
}

async function login(page, state) {
  await open(page, state, ADMIN, 'administrator login');
  await page.fill('#mod-login-username', USER);
  await page.fill('#mod-login-password', PASS);
  await Promise.all([page.waitForLoadState('load'), page.click('#btn-login-submit')]);
  await page.waitForLoadState('load');
  if (await page.locator('#mod-login-username').count()) {
    throw new Error('Could not sign in to the administrator. Check CI_ADMIN_USER and CI_ADMIN_PASS.');
  }
  console.log('Signed in to the administrator.');
}

/** Click through the setup wizard, the same way a person does after installing the package. */
async function setup(page, state) {
  await open(page, state, `${ADMIN}?option=com_tz_portfolio`, 'setup wizard');
  page.on('dialog', (dialog) => dialog.accept());

  // Answers from the wizard's ajax calls, so a failed step is reported with its message.
  page.on('response', async (response) => {
    if (!response.url().includes('ajax=1') || response.request().method() !== 'POST') {
      return;
    }
    const body = await response.text().catch(() => '');
    let data = null;
    try {
      data = JSON.parse(body);
    } catch {
      // Not JSON: the HTML checks below catch PHP errors.
    }
    const task = new URLSearchParams(response.request().postData() || '').get('controller') || '';
    if (data && typeof data.message === 'string' && data.message) {
      console.log(`  ${task}: ${data.message.replace(/<[^>]+>/g, '').trim()}`);
    }
    if (data && data.state === false) {
      fail(`Setup step ${task} failed: ${String(data.message).replace(/<[^>]+>/g, '').trim()}`);
    }
    if (FATAL.test(body)) {
      fail(`Setup step ${task} returned a PHP error: ${body.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(0, 400)}`);
    }
  });

  const visible = (selector) => page.locator(`${selector}:not(.hide)`);
  const deadline = Date.now() + 10 * 60 * 1000;
  let lastStep = '';

  while (Date.now() < deadline) {
    const step = await page.evaluate(() => document.body.className);
    if (step !== lastStep) {
      console.log(`Wizard step: ${step}`);
      lastStep = step;
      await inspect(page, `setup wizard (${step})`);
    }
    if (!/^step/.test(step)) {
      throw new Error(`The setup wizard did not open (page body class: "${step}"). Is the setup folder there?`);
    }
    if (step.includes('stepcomplete')) {
      // The last page removes the setup folder with an ajax call.
      await page.waitForLoadState('networkidle').catch(() => {});
      console.log('Setup wizard finished.');
      return;
    }
    if (failures) {
      throw new Error(`The setup wizard stopped at ${step}.`);
    }
    if (await visible('[data-installation-retry]').count()) {
      throw new Error(`The setup wizard shows "Retry" at ${step}.`);
    }
    // The sample data switch is on the Database Configuration step, wherever it sits in the wizard.
    if (SAMPLE_DATA) {
      const yes = page.locator('#field_sample_data1');
      if ((await yes.count()) && !(await yes.isChecked())) {
        await yes.check({ force: true });
        console.log('  Sample data: yes');
      }
    }
    const addons = visible('[data-installation-install-addons]');
    if (await addons.count()) {
      await addons.click();
    } else {
      const next = visible('[data-installation-submit]');
      if ((await next.count()) && !(await visible('[data-installation-loading]').count())) {
        await Promise.all([
          page.waitForEvent('load', { timeout: 120000 }).catch(() => {}),
          next.click(),
        ]);
        state.label = 'setup wizard';
      }
    }
    await page.waitForTimeout(1000);
  }
  throw new Error('The setup wizard did not finish within 10 minutes.');
}

const ADMIN_PAGES = [
  ['dashboard', 'view=dashboard'],
  ['articles', 'view=articles'],
  ['new article', 'task=article.add'],
  ['categories', 'view=categories'],
  ['new category', 'task=category.add'],
  ['featured articles', 'view=featured'],
  ['fields', 'view=fields'],
  ['new field', 'task=field.add'],
  ['field groups', 'view=groups'],
  ['new field group', 'task=group.add'],
  ['tags', 'view=tags'],
  ['new tag', 'task=tag.add'],
  ['add-ons', 'view=addons'],
  ['layouts', 'view=layouts'],
  ['styles', 'view=styles'],
  ['install extensions', 'view=extension&layout=upload'],
  ['ACL', 'view=acls'],
  ['migrate', 'view=migrate'],
  ['options', 'option=com_config&view=component&component=com_tz_portfolio'],
];

async function smoke(page, state) {
  for (const [label, query] of ADMIN_PAGES) {
    const url = query.startsWith('option=') ? `${ADMIN}?${query}` : `${ADMIN}?option=com_tz_portfolio&${query}`;
    const status = await open(page, state, url, `administrator: ${label}`);
    console.log(`  ${status} administrator: ${label}`);
    // Close an edit form so the item is not left checked out.
    const cancel = page.locator('joomla-toolbar-button#toolbar-cancel button, #toolbar-cancel button').first();
    if (query.includes('.add') && (await cancel.count())) {
      await Promise.all([page.waitForLoadState('load'), cancel.click()]).catch(() => {});
    }
  }

  // Edit forms of the first layout and the first add-on.
  for (const [label, list, link] of [
    ['edit layout', 'view=layouts', 'task=layout.edit'],
    ['edit add-on', 'view=addons', 'task=addon.edit'],
  ]) {
    await open(page, state, `${ADMIN}?option=com_tz_portfolio&${list}`, `administrator: ${label.replace('edit ', '')}s`);
    const href = await page.locator(`a[href*="${link}"]`).first().getAttribute('href').catch(() => null);
    if (!href) {
      warn(`administrator: no link to "${label}" found`);
      continue;
    }
    const status = await open(page, state, new URL(href, `${BASE}/administrator/`).href, `administrator: ${label}`);
    console.log(`  ${status} administrator: ${label}`);
    const cancel = page.locator('#toolbar-cancel button, joomla-toolbar-button#toolbar-cancel button').first();
    if (await cancel.count()) {
      await Promise.all([page.waitForLoadState('load'), cancel.click()]).catch(() => {});
    }
  }

  // Site pages, as a visitor.
  const context = await page.context().browser().newContext();
  const guest = await context.newPage();
  const gstate = watch(guest);
  const site = `${BASE}/index.php?option=com_tz_portfolio`;
  const sitePages = [
    ['home page', `${BASE}/`],
    ['portfolio', `${site}&view=portfolio`],
    ['search', `${site}&view=search`],
    ['date archive', `${site}&view=date`],
    ['categories', `${site}&view=categories`],
  ];
  for (const [label, url] of sitePages) {
    const status = await open(guest, gstate, url, `site: ${label}`);
    console.log(`  ${status} site: ${label}`);
  }

  // The first article listed in the portfolio view.
  await open(guest, gstate, `${site}&view=portfolio`, 'site: portfolio');
  const article = await guest.locator('a[href*="view=article"], a[href*="/article/"]').first().getAttribute('href').catch(() => null);
  if (article) {
    const status = await open(guest, gstate, new URL(article, `${BASE}/`).href, 'site: article');
    console.log(`  ${status} site: article`);
  } else if (SAMPLE_DATA) {
    fail('site: the portfolio view lists no article, although sample data was installed');
  } else {
    console.log('  site: no article to open');
  }
  await context.close();
}

/** Create, read, change and delete an article with the web services. */
async function webServices(page, state) {
  // The API token of the account is made when the account is saved.
  await open(page, state, `${ADMIN}?option=com_users&view=users`, 'administrator: users');
  const link = await page.locator('a[href*="task=user.edit"]').first().getAttribute('href');
  await open(page, state, new URL(link, `${BASE}/administrator/`).href, 'administrator: edit account');
  await Promise.all([page.waitForEvent('load'), page.locator('#toolbar-apply button, joomla-toolbar-button#toolbar-apply button').first().click()]);
  const token = await page.locator('#jform_joomlatoken_token').inputValue().catch(() => '');
  if (!token) {
    fail('web services: the account has no API token');
    return;
  }

  // From the page and not with page.request: Joomla sends "[]" with a 204, which Node refuses to read.
  const call = async (method, path, expected, data, headers = { 'X-Joomla-Token': token }) => {
    const { status, body } = await page.evaluate(async ([url, options]) => {
      const response = await fetch(url, options);
      return { status: response.status, body: await response.text() };
    }, [`${BASE}/api/index.php/v1/tz_portfolio/${path}`, {
      method,
      credentials: 'omit',
      headers: { Accept: 'application/vnd.api+json', 'Content-Type': 'application/json', ...headers },
      body: data && JSON.stringify(data),
    }]);
    if (status !== expected || FATAL.test(body)) {
      fail(`web services: ${method} ${path} answered ${status} instead of ${expected}: ${text(body).slice(0, 400)}`);
    }
    console.log(`  ${status} web services: ${method} ${path}`);
    try {
      return JSON.parse(body).data;
    } catch {
      return null;
    }
  };

  await call('GET', 'articles', 401, undefined, {});
  await call('GET', 'articles', 200);
  await call('GET', 'tags', 200);
  await call('GET', 'fields', 200);
  await call('GET', 'fieldgroups', 200);
  const categories = await call('GET', 'categories', 200);
  if (!categories?.length) {
    fail('web services: no category');
    return;
  }

  const article = await call('POST', 'articles', 200, {
    title: 'Web services check', catid: categories[0].attributes.id, introtext: '<p>Text</p>', tags: ['Web services check'],
  });
  if (!article) {
    return;
  }
  await call('GET', `articles/${article.id}`, 200);
  const changed = await call('PATCH', `articles/${article.id}`, 200, { title: 'Web services check 2', state: -2 });
  if (changed?.attributes.title !== 'Web services check 2' || changed.attributes.tags.length !== 1 || changed.attributes.introtext !== '<p>Text</p>') {
    fail(`web services: unexpected article after a change: ${JSON.stringify(changed).slice(0, 400)}`);
  }
  await call('DELETE', `articles/${article.id}`, 204);
  await call('GET', `articles/${article.id}`, 404);
  await call('DELETE', `tags/${article.attributes.tags[0]?.id}`, 204);
}

const browser = await chromium.launch();
try {
  const page = await browser.newPage();
  const state = watch(page);
  await login(page, state);
  if (mode === 'setup') {
    await setup(page, state);
  } else {
    await smoke(page, state);
    await webServices(page, state);
  }
} catch (error) {
  fail(error.message);
} finally {
  await browser.close();
}

console.log(`${mode}: ${failures} error(s), ${warnings.size} warning(s).`);
process.exit(failures ? 1 : 0);
