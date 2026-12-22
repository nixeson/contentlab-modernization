const API = {
  async request(path, method = 'GET', body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch('/contentlab/api' + path, opts);
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); } catch { data = { raw: text }; }
    if (!res.ok) throw new Error(data.error || 'Ошибка запроса');
    return data;
  },
  get(path) { return this.request(path); },
  post(path, body) { return this.request(path, 'POST', body); },
  put(path, body) { return this.request(path, 'PUT', body); },
  delete(path) { return this.request(path, 'DELETE'); },
};