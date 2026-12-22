import http from 'k6/http'
import { check, sleep } from 'k6'

const BASE_URL = __ENV.API_BASE_URL || 'http://127.0.0.1:8000/api'

export const options = {
  stages: [
    { duration: '10s', target: 10 },
    { duration: '20s', target: 30 },
    { duration: '10s', target: 0 },
  ],
  thresholds: {
    http_req_duration: ['p(95)<500'],
    http_req_failed: ['rate<0.01'],
  },
}

export default function () {
  const categoriesRes = http.get(`${BASE_URL}/product-category?is_parent=true&limit=5`)
  check(categoriesRes, {
    'categories status is 200': (r) => r.status === 200,
    'categories success is true': (r) => r.json('success') === true,
  })

  const productsRes = http.get(`${BASE_URL}/product?limit=8`)
  check(productsRes, {
    'products status is 200': (r) => r.status === 200,
    'products success is true': (r) => r.json('success') === true,
  })

  const storesRes = http.get(`${BASE_URL}/store?is_verified=true&limit=5`)
  check(storesRes, {
    'stores status is 200': (r) => r.status === 200,
    'stores success is true': (r) => r.json('success') === true,
  })

  sleep(1)
}
