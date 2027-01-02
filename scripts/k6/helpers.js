import http from 'k6/http';

export const BASE_URL = (__ENV.BASE_URL || 'https://nutrisave.danidm2.dev').replace(/\/$/, '');
export const PASSWORD = __ENV.LOAD_PASSWORD || 'k6-loadtest-password';
export const EMAIL_DOMAIN = 'example.invalid';
export const EMAIL_PREFIX = 'k6-loadtest-';

export function testEmail(vu) {
  return `${EMAIL_PREFIX}${vu}@${EMAIL_DOMAIN}`;
}

export function vus() {
  return Number(__ENV.LOAD_VUS || 1);
}

export function duration() {
  return __ENV.LOAD_DURATION || '2m';
}

export function think() {
  const seconds = 1 + Math.random() * 2;
  return seconds;
}

export function csrfFrom(response) {
  const match = String(response.body || '').match(/data-csrf="([^"]+)"/);

  return match ? match[1] : '';
}

export function header(response, name) {
  return response.headers[name] || response.headers[name.toLowerCase()] || '';
}

export function pathOf(location) {
  if (!location) {
    return '';
  }

  if (location.startsWith('http://') || location.startsWith('https://')) {
    const path = location.replace(/^https?:\/\/[^/]+/, '');

    return path === '' ? '/' : path;
  }

  return location;
}

export function isRedirectTo(response, expectedPath) {
  const redirected = response.status === 302 || response.status === 303;
  const path = pathOf(header(response, 'Location')).split('?')[0];

  if (expectedPath === '/') {
    return redirected && (path === '/' || path === '');
  }

  return redirected && path === expectedPath;
}

export function loadOptions(thresholds) {
  return {
    scenarios: {
      load: {
        executor: 'constant-vus',
        vus: vus(),
        duration: duration(),
      },
    },
    thresholds,
    userAgent: 'NutriSave-k6-loadtest',
  };
}

export function assertHealthy() {
  const response = http.get(`${BASE_URL}/up`, { tags: { page: 'up' } });

  if (response.status !== 200) {
    throw new Error(`GET /up returned ${response.status}`);
  }
}

export const sharedThresholds = {
  http_req_failed: [{ threshold: 'rate<0.01', abortOnFail: true, delayAbortEval: '10s' }],
};
