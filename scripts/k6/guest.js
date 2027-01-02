import http from 'k6/http';
import { check, sleep } from 'k6';
import {
  BASE_URL,
  assertHealthy,
  loadOptions,
  sharedThresholds,
  think,
} from './helpers.js';

// Guest ramp: only public pages. No register POST, no Gemini, no diet/profile writes.
export const options = loadOptions({
  ...sharedThresholds,
  'http_req_duration{page:up}': ['p(95)<2000'],
  'http_req_duration{page:login}': ['p(95)<2000'],
  'http_req_duration{page:register}': ['p(95)<2000'],
});

export function setup() {
  assertHealthy();
}

export default function () {
  const up = http.get(`${BASE_URL}/up`, { tags: { page: 'up' } });
  check(up, {
    'GET /up is 200': (response) => response.status === 200,
    'GET /up is healthy': (response) => String(response.body).includes('Application up'),
  });
  sleep(think());

  const login = http.get(`${BASE_URL}/login`, { tags: { page: 'login' } });
  check(login, {
    'GET /login is 200': (response) => response.status === 200,
    'GET /login shows form': (response) => String(response.body).includes('Iniciar sesión'),
  });
  sleep(think());

  const register = http.get(`${BASE_URL}/register`, { tags: { page: 'register' } });
  check(register, {
    'GET /register is 200': (response) => response.status === 200,
    'GET /register shows form': (response) => String(response.body).includes('Crear cuenta'),
  });
  sleep(think());
}
