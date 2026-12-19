export class ApiError extends Error {
  constructor(message, status, fields) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

export async function api(path, { method = 'GET', body, token } = {}) {
  const headers = { Accept: 'application/json' };
  if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }
  if (token) {
    headers['X-CSRF-Token'] = token;
  }

  const response = await fetch(path, {
    method,
    headers,
    credentials: 'same-origin',
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  if (response.status === 204) {
    return null;
  }

  const data = await response.json().catch(() => null);
  if (!response.ok) {
    const error = data && typeof data.error === 'object' && data.error !== null ? data.error : {};
    const fields = error.fields && typeof error.fields === 'object' ? error.fields : {};
    const message = typeof error.message === 'string' ? error.message : 'Не получилось выполнить запрос';
    throw new ApiError(message, response.status, fields);
  }

  return data;
}

export async function mutate(path, method, body) {
  const issued = await api('/api/csrf');
  const token = issued && typeof issued.token === 'string' ? issued.token : '';
  return api(path, { method, body, token });
}
