'use strict';

const API = 'api/';
let state = null;
let selectedCrop = null;
let tickTimer = null;

/* ---------- helpers ---------- */
async function api(endpoint, body) {
    const res = await fetch(API + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body || {}),
    });
    const data = await res.json().catch(() => ({ ok: false, error: 'Ошибка сервера' }));
    return { status: res.status, data };
}

function $(sel) { return document.querySelector(sel); }

function toast(msg, type) {
    const el = $('#toast');
    el.textContent = msg;
    el.className = 'toast ' + (type || '');
    setTimeout(() => el.classList.add('hidden'), 2200);
    // force reflow so re-showing works
    el.classList.remove('hidden');
}

/* ---------- auth ---------- */
let authMode = 'login';

document.querySelectorAll('.tab').forEach((tab) => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        authMode = tab.dataset.tab;
        $('#auth-submit').textContent = authMode === 'login' ? 'Войти' : 'Создать ферму';
        $('#auth-error').textContent = '';
    });
});

$('#auth-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const username = $('#username').value.trim();
    const password = $('#password').value;
    const { data } = await api(authMode === 'login' ? 'login.php' : 'register.php', { username, password });
    if (data.ok) {
        state = data;
        enterGame();
    } else {
        $('#auth-error').textContent = data.error || 'Ошибка';
    }
});

$('#logout').addEventListener('click', async () => {
    await api('logout.php');
    location.reload();
});

/* ---------- game flow ---------- */
function enterGame() {
    $('#auth-screen').classList.add('hidden');
    $('#game-screen').classList.remove('hidden');
    render();
    if (tickTimer) clearInterval(tickTimer);
    tickTimer = setInterval(tick, 1000);
}

function tick() {
    // Client-side countdown so timers feel live between server calls.
    let changed = false;
    state.plots.forEach((p) => {
        if (p.state === 'growing' && p.remaining > 0) {
            p.remaining -= 1;
            if (p.remaining <= 0) { p.state = 'ready'; changed = true; }
        }
    });
    renderField();
    if (changed) { /* newly ready plots already reflected */ }
}

function render() {
    renderStats();
    renderField();
    renderMarket();
    renderInventory();
}

function renderStats() {
    const u = state.user;
    $('#stat-name').textContent = u.username;
    $('#stat-coins').textContent = u.coins;
    $('#stat-level').textContent = u.level;
    $('#stat-xp').textContent = u.xp;
    $('#stat-xp-needed').textContent = u.xp_needed;
    $('#xp-fill').style.width = Math.min(100, (u.xp / u.xp_needed) * 100) + '%';
}

function renderField() {
    const field = $('#field');
    field.innerHTML = '';
    state.plots.forEach((p) => {
        const div = document.createElement('div');
        div.className = 'plot ' + p.state;
        if (p.state === 'empty') {
            div.innerHTML = '<span class="crop">🕳️</span>';
            div.title = 'Пустая грядка';
            div.addEventListener('click', () => plant(p.slot));
        } else {
            const badge = p.state === 'ready' ? '<span class="badge">Готово!</span>' : '';
            const timer = p.state === 'growing'
                ? `<span class="timer">${formatTime(p.remaining)}</span>` : '';
            div.innerHTML = `${badge}<span class="crop">${p.emoji}</span>${timer}`;
            div.title = p.name;
            if (p.state === 'ready') div.addEventListener('click', () => harvest(p.slot));
        }
        field.appendChild(div);
    });
}

function renderMarket() {
    const market = $('#market');
    market.innerHTML = '';
    state.market.forEach((c) => {
        const locked = state.user.level < c.min_level;
        const div = document.createElement('div');
        div.className = 'seed' + (locked ? ' locked' : '') + (selectedCrop === c.crop_key ? ' selected' : '');
        div.innerHTML = `
            <span class="emoji">${c.emoji}</span>
            <span class="info">
                <b>${c.name}</b>
                <small>💰${c.seed_cost} · ⏱${c.grow_seconds}с · 📦${c.yield_qty}×💰${c.sell_price}${locked ? ' · 🔒 ур.' + c.min_level : ''}</small>
            </span>`;
        if (!locked) {
            div.addEventListener('click', () => {
                selectedCrop = selectedCrop === c.crop_key ? null : c.crop_key;
                renderMarket();
            });
        }
        market.appendChild(div);
    });
}

function renderInventory() {
    const inv = $('#inventory');
    inv.innerHTML = '';
    if (!state.inventory.length) {
        inv.innerHTML = '<p class="empty-note">Амбар пуст. Собери урожай!</p>';
        return;
    }
    state.inventory.forEach((item) => {
        const div = document.createElement('div');
        div.className = 'inv-item';
        div.innerHTML = `
            <span class="emoji">${item.emoji}</span>
            <span class="info"><b>${item.name}</b> ×${item.quantity}<br><small>по 💰${item.sell_price}</small></span>
            <button>Продать</button>`;
        div.querySelector('button').addEventListener('click', () => sell(item.crop_key));
        inv.appendChild(div);
    });
}

function formatTime(s) {
    const m = Math.floor(s / 60);
    const r = s % 60;
    return m > 0 ? `${m}:${String(r).padStart(2, '0')}` : `${r}с`;
}

/* ---------- actions ---------- */
async function plant(slot) {
    if (!selectedCrop) { toast('Сначала выбери семена в магазине', 'error'); return; }
    const { data } = await api('plant.php', { slot, crop_key: selectedCrop });
    if (data.ok) { state = data; render(); toast('Посажено! 🌱', 'success'); }
    else toast(data.error, 'error');
}

async function harvest(slot) {
    const { data } = await api('harvest.php', { slot });
    if (data.ok) { state = data; render(); toast('Урожай собран! 🧺', 'success'); }
    else toast(data.error, 'error');
}

async function sell(cropKey) {
    const { data } = await api('sell.php', { crop_key: cropKey });
    if (data.ok) {
        state = data;
        render();
        const s = data.sold;
        toast(`Продано ${s.quantity} шт. за 💰${s.earned}`, 'success');
    } else toast(data.error, 'error');
}

/* ---------- boot: resume session if any ---------- */
(async function boot() {
    const { data } = await api('state.php');
    if (data.ok) { state = data; enterGame(); }
})();
