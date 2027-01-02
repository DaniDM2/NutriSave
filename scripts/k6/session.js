import http from 'k6/http';
import { check, sleep } from 'k6';
import {
  BASE_URL,
  PASSWORD,
  assertHealthy,
  csrfFrom,
  isRedirectTo,
  loadOptions,
  sharedThresholds,
  testEmail,
  think,
} from './helpers.js';

// Authenticated browsing only: GET /, /profile, /household.
// Never generate diets, upload scale photos, or run progress analysis (Gemini).
export const options = {
  ...loadOptions({
    ...sharedThresholds,
    'http_req_duration{page:dashboard}': ['p(95)<2000'],
    'http_req_duration{page:profile}': ['p(95)<2000'],
    'http_req_duration{page:household}': ['p(95)<2000'],
  }),
  // Keep the Fortify session across iterations. Login is limited to 5/min per email+IP.
  noCookiesReset: true,
};

export function setup() {
  assertHealthy();
}

function getLoginPage() {
  return http.get(`${BASE_URL}/login`, {
    redirects: 0,
    tags: { page: 'login' },
  });
}

function postForm(path, payload, page) {
  return http.post(`${BASE_URL}${path}`, payload, {
    redirects: 0,
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    tags: { page },
  });
}

function login(email) {
  const loginPage = getLoginPage();

  if (isRedirectTo(loginPage, '/')) {
    return true;
  }

  const token = csrfFrom(loginPage);
  check(loginPage, {
    'GET /login is 200': (response) => response.status === 200,
    'GET /login has CSRF': () => token !== '',
  });

  const response = postForm('/login', {
    _token: token,
    email,
    password: PASSWORD,
  }, 'login-post');

  return isRedirectTo(response, '/');
}

function register(email, vu) {
  const registerPage = http.get(`${BASE_URL}/register`, {
    redirects: 0,
    tags: { page: 'register' },
  });
  const token = csrfFrom(registerPage);

  check(registerPage, {
    'GET /register is 200': (response) => response.status === 200,
    'GET /register has CSRF': () => token !== '',
  });

  const response = postForm('/register', {
    _token: token,
    name: `K6 Loadtest ${vu}`,
    email,
    password: PASSWORD,
    password_confirmation: PASSWORD,
  }, 'register-post');

  return isRedirectTo(response, '/');
}

function ensureSession(email, vu) {
  if (login(email)) {
    return;
  }

  const registered = register(email, vu);

  if (!registered && !login(email)) {
    throw new Error(`Could not authenticate ${email}`);
  }
}

function visit(path, page, expectedText) {
  const response = http.get(`${BASE_URL}${path}`, { tags: { page } });

  check(response, {
    [`GET ${path} is 200`]: (result) => result.status === 200,
    [`GET ${path} stays authenticated`]: (result) => String(result.body).includes(expectedText),
  });
}

export default function () {
  const email = testEmail(__VU);

  ensureSession(email, __VU);
  sleep(think());

  visit('/', 'dashboard', 'Inicio');
  sleep(think());

  visit('/profile', 'profile', 'Perfil');
  sleep(think());

  visit('/household', 'household', 'Hogar');
  sleep(think());
}
