
const API = {
  signup: '../config/signup.php',
  login:  '../config/login.php'
};

/* ══════════════════════════════════════════════
   TAB SWITCHING  (Sign in ↔ Create account)
   ══════════════════════════════════════════════ */
function switchTab(tab) {
  const isLogin = tab === 'login';

  document.getElementById('tab-login').classList.toggle('active',  isLogin);
  document.getElementById('tab-signup').classList.toggle('active', !isLogin);
  document.getElementById('panel-login').classList.toggle('active',  isLogin);
  document.getElementById('panel-signup').classList.toggle('active', !isLogin);

  document.getElementById('auth-sub').textContent = isLogin
    ? 'Sign in to continue chatting'
    : 'Create your free account';

  clearMsg('li-msg');
  clearMsg('su-msg');
}

/* ══════════════════════════════════════════════
   SHOW / HIDE PASSWORD
   ══════════════════════════════════════════════ */
function togglePass(inputId, btn) {
  const el   = document.getElementById(inputId);
  const show = el.type === 'password';
  el.type    = show ? 'text' : 'password';

  /* Swap icon between open-eye and crossed-eye */
  btn.innerHTML = show
    ? `<svg width="16" height="16" viewBox="0 0 24 24" fill="none"
          stroke="currentColor" stroke-width="2">
         <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8
                  a18.45 18.45 0 0 1 5.06-5.94"/>
         <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8
                  a18.5 18.5 0 0 1-2.16 3.19"/>
         <line x1="1" y1="1" x2="23" y2="23"/>
       </svg>`
    : `<svg width="16" height="16" viewBox="0 0 24 24" fill="none"
          stroke="currentColor" stroke-width="2">
         <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
         <circle cx="12" cy="12" r="3"/>
       </svg>`;
}

/* ══════════════════════════════════════════════
   PASSWORD STRENGTH METER
   ══════════════════════════════════════════════ */
function checkStrength(val) {
  const wrap  = document.getElementById('strength-wrap');
  const fill  = document.getElementById('strength-fill');
  const label = document.getElementById('strength-label');

  if (!val) {
    wrap.classList.remove('show');
    return;
  }
  wrap.classList.add('show');

  let score = 0;
  if (val.length >= 6)           score++; // minimum length
  if (val.length >= 10)          score++; // longer = better
  if (/[A-Z]/.test(val))         score++; // has uppercase
  if (/[0-9]/.test(val))         score++; // has number
  if (/[^A-Za-z0-9]/.test(val)) score++; // has special char

  const levels = [
    { pct: '20%',  color: '#f87171', text: 'Too weak'    },
    { pct: '40%',  color: '#fb923c', text: 'Weak'        },
    { pct: '60%',  color: '#facc15', text: 'Fair'        },
    { pct: '80%',  color: '#34d399', text: 'Strong'      },
    { pct: '100%', color: '#34d399', text: 'Very strong' },
  ];

  const l               = levels[Math.min(score, 4)];
  fill.style.width      = l.pct;
  fill.style.background = l.color;
  label.textContent     = l.text;
  label.style.color     = l.color;
}

/* ══════════════════════════════════════════════
   MESSAGE HELPERS  (error / success banners)
   ══════════════════════════════════════════════ */
function showMsg(id, text, type) {
  const el       = document.getElementById(id);
  el.textContent = text;
  el.className   = `msg show ${type}`;
}
function clearMsg(id) {
  const el       = document.getElementById(id);
  el.className   = 'msg';
  el.textContent = '';
}

/* ══════════════════════════════════════════════
   BUTTON LOADING SPINNER
   ══════════════════════════════════════════════ */
function setLoading(btnId, on) {
  const btn    = document.getElementById(btnId);
  btn.classList.toggle('loading', on);
  btn.disabled = on;
}

function openConversation(senderId) {
    // ... your existing logic to load messages ...
    markConversationRead(senderId); // from notifications.js
}

/* ══════════════════════════════════════════════
   SIGNUP  — posts to signup.php
   ══════════════════════════════════════════════ */
async function doSignup() {
  clearMsg('su-msg');

  const name     = document.getElementById('su-name').value.trim();
  const email    = document.getElementById('su-email').value.trim().toLowerCase();
  const password = document.getElementById('su-pass').value;

  /* Client-side validation first (saves a round trip) */
  if (!name)
    return showMsg('su-msg', 'Enter your display name.', 'error');
  if (!email.includes('@'))
    return showMsg('su-msg', 'Enter a valid email address.', 'error');
  if (password.length < 6)
    return showMsg('su-msg', 'Password must be at least 6 characters.', 'error');

  setLoading('su-btn', true);

  try {
    const res  = await fetch(API.signup, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({ name, email, password })
    });
    const data = await res.json();

    if (data.success) {
      /* Save session so dashboard knows who is logged in */
      localStorage.setItem('ca_session', JSON.stringify({
        email,
        name,
        id: data.user?.id   // id comes back from PHP if you return it
      }));
      showMsg('su-msg', 'Account created! Redirecting…', 'success');
      setTimeout(() => window.location.href = 'dashboard.html', 1200);
    } else {
      showMsg('su-msg', data.message || 'Signup failed. Try again.', 'error');
    }

  } catch (err) {
    showMsg('su-msg', 'Could not reach the server. Is XAMPP running?', 'error');
  }

  setLoading('su-btn', false);
}

/* ══════════════════════════════════════════════
   LOGIN  — posts to login.php
   ══════════════════════════════════════════════ */
async function doLogin() {
  clearMsg('li-msg');

  const email    = document.getElementById('li-email').value.trim().toLowerCase();
  const password = document.getElementById('li-pass').value;

  if (!email.includes('@'))
    return showMsg('li-msg', 'Enter a valid email address.', 'error');
  if (!password)
    return showMsg('li-msg', 'Enter your password.', 'error');

  setLoading('li-btn', true);

  try {
    const res  = await fetch(API.login, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({ email, password })
    });
    const data = await res.json();

    if (data.success) {
      /* Save session with id so checkSession knows it's a real login */
      localStorage.setItem('ca_session', JSON.stringify({
        id:    data.user.id,
        name:  data.user.name,
        email: data.user.email
      }));
      showMsg('li-msg', 'Welcome back! Redirecting…', 'success');
      setTimeout(() => window.location.href = 'dashboard.html', 1000);
    } else {
      showMsg('li-msg', data.message || 'Login failed. Try again.', 'error');
    }

  } catch (err) {
    showMsg('li-msg', 'Could not reach the server. Is XAMPP running?', 'error');
  }

  setLoading('li-btn', false);
}

/* ══════════════════════════════════════════════
   LOGOUT  — called from dashboard.html
   ══════════════════════════════════════════════ */
function doLogout() {
  localStorage.removeItem('ca_session');
  window.location.href = 'index.html';
}

/* ══════════════════════════════════════════════
   ENTER KEY  — submits whichever form is active
   ══════════════════════════════════════════════ */
document.addEventListener('keydown', function(e) {
  if (e.key !== 'Enter') return;
  const loginActive = document.getElementById('panel-login').classList.contains('active');
  loginActive ? doLogin() : doSignup();
});

/* ══════════════════════════════════════════════
   SESSION CHECK  — runs on page load
   Only redirects to dashboard if a real PHP
   login session exists (has an id from the DB)
   ══════════════════════════════════════════════ */
(function checkSession() {
  const s = localStorage.getItem('ca_session');
  if (!s) return;
  try {
    const session = JSON.parse(s);
    if (session.email && session.id) {
      window.location.href = 'dashboard.html';
    } else {
      localStorage.removeItem('ca_session');
    }
  } catch (_) {
    localStorage.removeItem('ca_session');
  }
})();