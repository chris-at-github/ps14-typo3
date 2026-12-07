// Section "visual" of the configuration: screenshots of reference and test (commands shoot and visual).

export const VISUAL_DEFAULTS = {
  viewports: {
    mobile: { width: 375, height: 812 },
    tablet: { width: 768, height: 1024 },
    desktop: { width: 1440, height: 900 },
  },
  maxHeight: 20000,
  threshold: 0.1,
  maxDiffRatio: 0.001,
  concurrency: 1,
  timeout: 30000,
  settle: 500,
  cookies: [],
  hide: [],
  mask: [],
  hideDefaults: true,
  scenarios: {},
  pages: [],
};

// Steps of a scenario: action -> kind of its value
export const STEP_ACTIONS = {
  click: 'selector',
  hover: 'selector',
  waitFor: 'selector',
  scroll: 'selector',
  press: 'key',
  wait: 'ms',
};

// Screenshot targets besides a selector
export const SCENARIO_TARGETS = ['page', 'viewport'];

// Hidden on every page unless "hideDefaults" is false: content that plays or loads from elsewhere. Hidden, not
// masked: a mask is painted over everything, also over a menu or overlay that covers the element.
export const DEFAULT_HIDE = ['video', 'iframe'];

const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);

const isNonEmptyString = (value) => typeof value === 'string' && value.trim() !== '';

const isCount = (value, min) => Number.isInteger(value) && value >= min;

const isRatio = (value) => typeof value === 'number' && value >= 0 && value <= 1;

function checkKeys(object, allowed, path, problems) {
  for (const key of Object.keys(object)) {
    if (!allowed.includes(key)) {
      problems.push(`${path}${key}: unknown key (allowed: ${allowed.join(', ')})`);
    }
  }
}

/**
 * A CSS selector for both sides: a string, or {reference, test} when the markup of the two sides differs.
 *
 * @returns {{reference: string, test: string}|null}
 */
export function selector(value, path, problems) {
  if (isNonEmptyString(value)) {
    return { reference: value, test: value };
  }
  if (isObject(value)) {
    checkKeys(value, ['reference', 'test'], `${path}.`, problems);
    if (isNonEmptyString(value.reference) && isNonEmptyString(value.test)) {
      return { reference: value.reference, test: value.test };
    }
  }
  problems.push(`${path}: CSS selector or {reference, test} expected`);
  return null;
}

function selectors(value, path, problems) {
  if (!Array.isArray(value)) {
    problems.push(`${path}: list of CSS selectors expected`);
    return [];
  }
  return value.map((item, index) => selector(item, `${path}[${index}]`, problems));
}

function viewports(value, problems) {
  if (!isObject(value) || Object.keys(value).length === 0) {
    problems.push('visual.viewports: object {name: {width, height}} expected');
    return {};
  }
  const result = {};
  for (const [name, viewport] of Object.entries(value)) {
    const path = `visual.viewports.${name}`;
    if (!/^[a-z0-9][a-z0-9-]*$/.test(name)) {
      problems.push(`${path}: name of lower-case letters, digits and dashes expected`);
    }
    if (!isObject(viewport)) {
      problems.push(`${path}: object {width, height} expected`);
      continue;
    }
    checkKeys(viewport, ['width', 'height'], `${path}.`, problems);
    if (!isCount(viewport.width, 200) || !isCount(viewport.height, 200)) {
      problems.push(`${path}: width and height in px (>= 200) expected`);
    }
    result[name] = { width: viewport.width, height: viewport.height };
  }
  return result;
}

function cookies(value, problems) {
  if (!Array.isArray(value)) {
    problems.push('visual.cookies: list of {name, value} expected');
    return [];
  }
  return value.map((cookie, index) => {
    const path = `visual.cookies[${index}]`;
    if (!isObject(cookie)) {
      problems.push(`${path}: object {name, value} expected`);
      return null;
    }
    checkKeys(cookie, ['name', 'value'], `${path}.`, problems);
    if (!isNonEmptyString(cookie.name) || typeof cookie.value !== 'string') {
      problems.push(`${path}: name and value (strings) expected`);
    }
    return { name: cookie.name, value: cookie.value };
  });
}

function viewportNames(value, known, path, problems) {
  if (value === undefined) {
    return null;
  }
  if (!Array.isArray(value) || value.length === 0) {
    problems.push(`${path}: list of viewport names expected`);
    return null;
  }
  for (const name of value) {
    if (!Object.hasOwn(known, name)) {
      problems.push(`${path}: unknown viewport "${name}" (configured: ${Object.keys(known).join(', ')})`);
    }
  }
  return value;
}

function step(value, path, problems) {
  if (!isObject(value) || Object.keys(value).length !== 1) {
    problems.push(`${path}: object with one action expected (${Object.keys(STEP_ACTIONS).join(', ')})`);
    return null;
  }
  const [[action, argument]] = Object.entries(value);
  if (!Object.hasOwn(STEP_ACTIONS, action)) {
    problems.push(`${path}.${action}: unknown action (allowed: ${Object.keys(STEP_ACTIONS).join(', ')})`);
    return null;
  }
  switch (STEP_ACTIONS[action]) {
    case 'selector':
      return { action, selector: selector(argument, `${path}.${action}`, problems) };
    case 'key':
      if (!isNonEmptyString(argument)) {
        problems.push(`${path}.press: key name expected (e.g. "Escape")`);
      }
      return { action, key: argument };
    default:
      if (!isCount(argument, 0)) {
        problems.push(`${path}.wait: milliseconds (whole number >= 0) expected`);
      }
      return { action, ms: argument };
  }
}

function scenarios(value, known, problems) {
  if (!isObject(value)) {
    problems.push('visual.scenarios: object {name: {steps, target}} expected');
    return {};
  }
  const result = {};
  for (const [name, scenario] of Object.entries(value)) {
    const path = `visual.scenarios.${name}`;
    if (!/^[a-z0-9][a-z0-9-]*$/.test(name)) {
      problems.push(`${path}: name of lower-case letters, digits and dashes expected`);
    }
    if (!isObject(scenario)) {
      problems.push(`${path}: object {steps, target} expected`);
      continue;
    }
    checkKeys(scenario, ['viewports', 'steps', 'target'], `${path}.`, problems);
    if (!Array.isArray(scenario.steps) || scenario.steps.length === 0) {
      problems.push(`${path}.steps: list of steps expected`);
    }
    const target = scenario.target ?? 'page';
    result[name] = {
      name,
      viewports: viewportNames(scenario.viewports, known, `${path}.viewports`, problems),
      steps: Array.isArray(scenario.steps) ? scenario.steps.map((item, index) => step(item, `${path}.steps[${index}]`, problems)) : [],
      target: SCENARIO_TARGETS.includes(target) ? { reference: target, test: target } : selector(target, `${path}.target`, problems),
    };
  }
  return result;
}

function pageScenarios(value, defined, path, problems) {
  if (value === undefined) {
    return [];
  }
  if (!Array.isArray(value) || !value.every(isNonEmptyString)) {
    problems.push(`${path}: list of scenario names expected`);
    return [];
  }
  for (const name of value) {
    if (!Object.hasOwn(defined, name)) {
      problems.push(`${path}: unknown scenario "${name}"`);
    }
  }
  return value.filter((name) => Object.hasOwn(defined, name));
}

function pages(value, known, defined, problems) {
  if (!Array.isArray(value)) {
    problems.push('visual.pages: list of {path} expected');
    return [];
  }
  const seen = new Set();
  return value.map((page, index) => {
    const path = `visual.pages[${index}]`;
    const entry = isNonEmptyString(page) ? { path: page } : page;
    if (!isObject(entry)) {
      problems.push(`${path}: path or object {path} expected`);
      return null;
    }
    checkKeys(entry, ['path', 'viewports', 'hide', 'mask', 'scenarios'], `${path}.`, problems);
    if (!isNonEmptyString(entry.path) || !entry.path.startsWith('/')) {
      problems.push(`${path}.path: path below the base URL with a leading slash expected (e.g. "/de/")`);
    } else if (seen.has(entry.path)) {
      problems.push(`${path}.path: "${entry.path}" is listed twice`);
    }
    seen.add(entry.path);
    return {
      path: entry.path,
      viewports: viewportNames(entry.viewports, known, `${path}.viewports`, problems),
      hide: entry.hide === undefined ? [] : selectors(entry.hide, `${path}.hide`, problems),
      mask: entry.mask === undefined ? [] : selectors(entry.mask, `${path}.mask`, problems),
      scenarios: pageScenarios(entry.scenarios, defined, `${path}.scenarios`, problems),
    };
  });
}

/**
 * Validates the section "visual" and fills in the defaults.
 *
 * @param {unknown} raw section of the parsed JSON (undefined: no section)
 * @param {string[]} problems collects every problem found
 * @returns {object|null} null if the configuration has no section "visual"
 */
export function parseVisual(raw, problems) {
  if (raw === undefined || raw === null) {
    return null;
  }
  if (!isObject(raw)) {
    problems.push('visual: object expected');
    return null;
  }
  checkKeys(raw, Object.keys(VISUAL_DEFAULTS), 'visual.', problems);
  const value = (key) => raw[key] ?? VISUAL_DEFAULTS[key];

  const counts = { maxHeight: 200, concurrency: 1, timeout: 1000, settle: 0 };
  for (const [key, min] of Object.entries(counts)) {
    if (!isCount(value(key), min)) {
      problems.push(`visual.${key}: whole number >= ${min} expected`);
    }
  }
  for (const key of ['threshold', 'maxDiffRatio']) {
    if (!isRatio(value(key))) {
      problems.push(`visual.${key}: number between 0 and 1 expected`);
    }
  }
  if (typeof value('hideDefaults') !== 'boolean') {
    problems.push('visual.hideDefaults: true or false expected');
  }

  const known = viewports(value('viewports'), problems);
  const hide = selectors(value('hide'), 'visual.hide', problems);
  const defined = scenarios(value('scenarios'), known, problems);
  return {
    viewports: known,
    maxHeight: value('maxHeight'),
    threshold: value('threshold'),
    maxDiffRatio: value('maxDiffRatio'),
    concurrency: value('concurrency'),
    timeout: value('timeout'),
    settle: value('settle'),
    cookies: cookies(value('cookies'), problems),
    hide: value('hideDefaults') === false ? hide : [...DEFAULT_HIDE.map((item) => selector(item, 'visual.hide', problems)), ...hide],
    mask: selectors(value('mask'), 'visual.mask', problems),
    scenarios: defined,
    pages: pages(value('pages'), known, defined, problems),
  };
}
