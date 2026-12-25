const $ = s => document.querySelector(s);
let csrf = '', me = null;

async function api(action, body, params = {}) {
  const url = 'api.php?' + new URLSearchParams({ action, ...params });
  const res = await fetch(url, body ? {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF': csrf },
    body: JSON.stringify(body)
  } : undefined);
  const data = await res.json();
  if (!res.ok) throw new Error(data.error);
  return data;
}

async function load() {
  const d = await api('me');
  csrf = d.csrf; me = d.user;
  const chosen = $('#doctor').value;
  $('#doctor').replaceChildren(...d.doctors.map(x => new Option(`${x.name} (${x.specialty})`, x.id)));
  if (chosen) $('#doctor').value = chosen;
  if (!$('#date').value) $('#date').value = d.today;
  const staff = me && me.role !== 'patient';
  $('#auth').hidden = !!me;
  $('#logout').hidden = !me;
  $('#book').hidden = !me;
  $('#walkin').hidden = !staff;
  $('#desk').hidden = !staff;
  $('#add_doctor').hidden = me?.role !== 'admin';
  $('#who').textContent = me ? me.name : '';
  await refresh();
}

async function refresh() {
  const s = await api('status', null, { doctor: $('#doctor').value, date: $('#date').value });
  $('#serving').textContent = s.serving ?? '–';
  const m = s.mine;
  $('#mine').textContent = !m ? '' :
    m.status === 'waiting' ? `Your serial is ${m.serial}. ${m.ahead} ahead, about ${m.wait} minutes.` :
    `Your serial is ${m.serial} (${m.status}).`;
  $('#queue').replaceChildren(...s.queue.map(t => {
    const li = document.createElement('li');
    li.textContent = `${t.serial}. ${t.name}: ${t.status}`; // textContent blocks XSS
    return li;
  }));
}

async function run(task, success = '') {
  try { await task(); $('#msg').textContent = success; }
  catch (e) { $('#msg').textContent = e.message; }
}

document.addEventListener('submit', e => {
  e.preventDefault();
  const f = e.target, body = Object.fromEntries(new FormData(f));
  if (f.id === 'book') Object.assign(body, { doctor: $('#doctor').value, date: $('#date').value });
  run(async () => { await api(f.id, body); f.reset(); await load(); }, 'Saved.');
});
$('#logout').onclick = () => run(async () => { await api('logout', {}); await load(); });
document.querySelectorAll('[data-result]').forEach(b => b.onclick = () => run(async () => {
  await api('next', { doctor: $('#doctor').value, result: b.dataset.result });
  await refresh();
}));
$('#doctor').onchange = $('#date').onchange = () => run(refresh);

const screenMode = () => document.body.classList.toggle('screen', location.hash === '#screen');
addEventListener('hashchange', screenMode);
screenMode();
run(load);
setInterval(() => refresh().catch(() => {}), 5000);
