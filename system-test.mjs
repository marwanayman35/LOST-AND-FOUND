// System test cases TC-01..TC-37 and SEC-01..SEC-10 from the Testing Document, run as real HTTP requests
// against the local XAMPP site (http://localhost/lost-and-found) with the seed data.
//
// The run changes the database (it registers a user, reports items, adds categories...). Back it up first and restore it after:
//   macOS:   /Applications/XAMPP/xamppfiles/bin/mysqldump -u root --skip-triggers lost_found_db > /tmp/lost_found_db.backup.sql
//            node tests/System/system-test.mjs /tmp/system-test-results.json
//            /Applications/XAMPP/xamppfiles/bin/mysql -u root lost_found_db < /tmp/lost_found_db.backup.sql
//   Windows: C:\xampp\mysql\bin\mysqldump -u root --skip-triggers lost_found_db > %TEMP%\lost_found_db.backup.sql
//            node tests/System/system-test.mjs %TEMP%\system-test-results.json
//            C:\xampp\mysql\bin\mysql -u root lost_found_db < %TEMP%\lost_found_db.backup.sql
// The database must hold the seed data (database/lost_found_db.sql) when the run starts.
//
// Other set-ups can change the defaults with environment variables:
//   LAF_PATH (default /lost-and-found), LAF_DB (lost_found_db), LAF_MYSQL (the mysql program),
//   LAF_UPLOADS (the uploads folder of the site).
//
// Needs Node.js 22+ (built-in fetch, FormData and File).
import { execFileSync } from 'node:child_process';
import { writeFileSync, readdirSync } from 'node:fs';

const WINDOWS = process.platform === 'win32';
const XAMPP = WINDOWS ? 'C:/xampp' : '/Applications/XAMPP/xamppfiles';
const HOST = 'http://localhost';
const PATH = process.env.LAF_PATH ?? '/lost-and-found';
const BASE = HOST + PATH;
const DB = process.env.LAF_DB ?? 'lost_found_db';
const MYSQL = process.env.LAF_MYSQL ?? (WINDOWS ? `${XAMPP}/mysql/bin/mysql.exe` : `${XAMPP}/bin/mysql`);
const UPLOADS = process.env.LAF_UPLOADS ?? `${XAMPP}/htdocs/lost-and-found/uploads`;
const OUT = process.argv[2];

const sql = q => execFileSync(MYSQL, ['-u', 'root', '-N', '-B', '--default-character-set=utf8mb4', DB, '-e', q]).toString().replace(/\r/g, '').trim(); // \r: Windows line ends
const one = q => sql(q).split('\n')[0] ?? '';

class Client {
  constructor(name) { this.name = name; this.jar = new Map(); this.token = null; }
  cookie() { return [...this.jar].map(([k, v]) => `${k}=${v}`).join('; '); }
  keep(r) { r.headers.getSetCookie().forEach(c => { const [kv] = c.split(';'); const i = kv.indexOf('='); this.jar.set(kv.slice(0, i), kv.slice(i + 1)); }); }
  async req(method, path, { form, multipart, raw = false } = {}) {
    const headers = { cookie: this.cookie() };
    let body;
    if (form) { body = new URLSearchParams(form); }
    if (multipart) { body = new FormData(); for (const [k, v] of Object.entries(multipart)) body.append(k, v); }
    const r = await fetch((raw ? HOST : BASE) + path, { method, headers, body, redirect: 'manual' });
    this.keep(r);
    const text = await r.text();
    const loc = r.headers.get('location') ?? '';
    const m = text.match(/name="_token" value="([^"]+)"/);
    if (m) this.token = m[1];
    return { status: r.status, location: loc.replace(PATH, '') || '', body: text };
  }
  get(path, o) { return this.req('GET', path, o); }
  async post(path, form = {}, { withToken = true } = {}) {
    if (withToken && !this.token) await this.get('/login');
    return this.req('POST', path, { form: withToken ? { _token: this.token, ...form } : form });
  }
  async postFiles(path, fields) {
    if (!this.token) await this.get('/login');
    return this.req('POST', path, { multipart: { _token: this.token, ...fields } });
  }
  async login(email, password) {
    await this.get('/login');
    const r = await this.post('/login', { email, password });
    if (r.location) await this.get(r.location); // use up the welcome message
    return r;
  }
  sessionId() { return [...this.jar].map(([k, v]) => `${k}=${v}`).join(';'); }
}

const results = [];
async function tc(id, fr, title, steps, expected, run) {
  let actual, pass;
  try { [pass, actual] = await run(); } catch (e) { pass = false; actual = 'Error: ' + e.message; }
  results.push({ id, fr, title, steps, expected, actual, pass });
  console.log(`${pass ? 'PASS' : 'FAIL'} ${id} ${title} -> ${actual}`);
}
const has = (r, s) => r.body.includes(s);

// ---------------------------------------------------------------------------
const guest = new Client('guest');
const newbie = new Client('newbie');
const sara = new Client('sara');
const student = new Client('student');
const admin = new Client('admin');
await sara.login('sara@campus.edu', 'student123');
await student.login('student@campus.edu', 'student123');
await admin.login('admin@campus.edu', 'admin123');
const NEW_EMAIL = 'tc.student@campus.edu';
let itemId, item2Id;

// FR-01 Register
await tc('TC-01', 'FR-01', 'Register a new student account',
  'As a visitor, submit the register form with a new email and matching passwords (6+ characters).',
  'Redirect to the login page; the account is a student and the password is stored as a bcrypt hash.',
  async () => {
    const r = await guest.post('/register', { full_name: 'Test Case Student', student_id: '2026999', email: NEW_EMAIL, phone: '0100', password: 'secret12', password_confirm: 'secret12' });
    const row = one(`SELECT CONCAT(role,' ',LEFT(password_hash,4)) FROM users WHERE email='${NEW_EMAIL}'`);
    return [r.status === 302 && r.location === '/login' && row === 'student $2y$', `${r.status} to ${r.location}; account saved as "${row}"`];
  });
await tc('TC-02', 'FR-01', 'Register with an email that is already used',
  'Register again with student@campus.edu.',
  'Form shown again with "This email is already registered. Please log in instead."; no new account.',
  async () => {
    const r = await guest.post('/register', { full_name: 'Copy', email: 'student@campus.edu', password: 'secret12', password_confirm: 'secret12' });
    const n = one(`SELECT COUNT(*) FROM users WHERE email='student@campus.edu'`);
    return [r.status === 200 && has(r, 'already registered') && n === '1', `${r.status}, message shown: ${has(r, 'already registered')}, accounts with that email: ${n}`];
  });
await tc('TC-03', 'FR-01', 'Register with passwords that do not match',
  'Register with password "secret12" and confirmation "secret13".',
  'Form shown again with "The two passwords do not match."',
  async () => {
    const r = await guest.post('/register', { full_name: 'X', email: 'nomatch@campus.edu', password: 'secret12', password_confirm: 'secret13' });
    return [r.status === 200 && has(r, 'do not match'), `${r.status}, message shown: ${has(r, 'do not match')}`];
  });

// FR-02 Log in / out
await tc('TC-04', 'FR-02', 'Log in with the correct password',
  'Log in as the new student.',
  'Redirect to the home page; the navbar shows Logout and the session id changes.',
  async () => {
    await newbie.get('/login');
    const before = newbie.sessionId();
    const r = await newbie.post('/login', { email: NEW_EMAIL, password: 'secret12' });
    const changed = newbie.sessionId() !== before;
    const home = await newbie.get('/');
    return [r.status === 302 && r.location === '/' && has(home, 'Logout') && changed, `${r.status} to ${r.location}; Logout shown: ${has(home, 'Logout')}; new session id: ${changed}`];
  });
await tc('TC-05', 'FR-02', 'Log in with a wrong password',
  'Log in as student@campus.edu with password "wrong".',
  'Login form shown again with "Wrong email or password."',
  async () => {
    const c = new Client('x'); await c.get('/login');
    const r = await c.post('/login', { email: 'student@campus.edu', password: 'wrong' });
    return [r.status === 200 && has(r, 'Wrong email or password.'), `${r.status}, message shown: ${has(r, 'Wrong email or password.')}`];
  });
await tc('TC-06', 'FR-02', 'Log out',
  'Log in as Sara in a fresh browser, press Logout, then open My items.',
  'Redirect home with "You have logged out."; My items now asks to log in.',
  async () => {
    const c = new Client('sara2'); await c.login('sara@campus.edu', 'student123');
    const r = await c.post('/logout');
    const home = await c.get('/');
    const mine = await c.get('/my-items');
    return [r.location === '/' && has(home, 'You have logged out.') && mine.location === '/login', `logout to ${r.location}; message: ${has(home, 'You have logged out.')}; My items redirects to ${mine.location}`];
  });

// FR-03 Report
await tc('TC-07', 'FR-03', 'Report a found item',
  'As the new student, report a found item "Test umbrella" (category 1, location 1, date 2026-12-12, no photo).',
  'Redirect to My items with "Report sent!"; saved as Pending; not shown in public search.',
  async () => {
    const r = await newbie.postFiles('/items', { type: 'found', title: 'Test umbrella', category_id: '1', location_id: '1', location_details: 'Near the door', item_date: '2026-12-12', description: 'Black umbrella with a wooden handle.' });
    itemId = one(`SELECT id FROM items WHERE title='Test umbrella'`);
    const status = one(`SELECT status FROM items WHERE id=${itemId}`);
    const mine = await newbie.get('/my-items');
    const search = await guest.get('/search?q=umbrella');
    return [r.location === '/my-items' && has(mine, 'Report sent!') && status === 'pending' && !has(search, 'Test umbrella'),
      `redirect to ${r.location}; status ${status}; in public search: ${has(search, 'Test umbrella')}`];
  });
await tc('TC-08', 'FR-03', 'Report with a 2-character title',
  'Submit the report form with title "ab".',
  'Form shown again with "The title must be between 3 and 150 characters."; nothing saved.',
  async () => {
    const n0 = one('SELECT COUNT(*) FROM items');
    const r = await newbie.postFiles('/items', { type: 'lost', title: 'ab', category_id: '1', location_id: '1', item_date: '2026-12-12', description: 'Long enough description.' });
    const n1 = one('SELECT COUNT(*) FROM items');
    return [r.status === 200 && has(r, 'between 3 and 150') && n0 === n1, `${r.status}, message shown: ${has(r, 'between 3 and 150')}, items before/after: ${n0}/${n1}`];
  });
await tc('TC-09', 'FR-03', 'Report with a date in the future',
  'Submit the report form with date 2026-12-31 (after today, 2026-12-13).',
  'Form shown again with an error on the date; nothing saved.',
  async () => {
    const n0 = one('SELECT COUNT(*) FROM items');
    const r = await newbie.postFiles('/items', { type: 'lost', title: 'Future thing', category_id: '1', location_id: '1', item_date: '2026-12-31', description: 'Long enough description.' });
    const n1 = one('SELECT COUNT(*) FROM items');
    return [r.status === 200 && n0 === n1, `${r.status} (form shown again), items before/after: ${n0}/${n1}`];
  });
await tc('TC-10', 'FR-03', 'Upload a PHP file as the photo, by name and disguised as a PNG',
  'Attach "evil.php" (PHP code) to a valid report; then attach the same PHP code renamed "evil.png".',
  'First refused with "Only JPG, PNG, GIF, WEBP photos are allowed.", then with "The chosen file is not a real image."; no file saved in uploads/.',
  async () => {
    const files0 = readdirSync(UPLOADS).length;
    const fields = { type: 'lost', title: 'Evil photo', category_id: '1', location_id: '1', item_date: '2026-12-12', description: 'Long enough description.' };
    const a = await newbie.postFiles('/items', { ...fields, photo: new File(['<?php echo "hacked"; ?>'], 'evil.php', { type: 'application/x-php' }) });
    const b = await newbie.postFiles('/items', { ...fields, photo: new File(['<?php echo "hacked"; ?>'], 'evil.png', { type: 'image/png' }) });
    const files1 = readdirSync(UPLOADS).length;
    const msgA = (a.body.match(/Only [A-Z, ]+ photos are allowed\./) ?? [''])[0];
    return [a.status === 200 && msgA !== '' && has(b, 'not a real image') && files0 === files1,
      `.php refused with "${msgA}"; .png with PHP inside refused as not a real image: ${has(b, 'not a real image')}; files in uploads/ before/after: ${files0}/${files1}`];
  });

// FR-14 verify, FR-12 notifications
await tc('TC-11', 'FR-14', 'Admin verifies a pending report',
  'As admin, press Verify on "Test umbrella" in Manage items.',
  'Status becomes Verified; the item appears in public search; one audit row "item.verified".',
  async () => {
    const r = await admin.post(`/admin/items/${itemId}/verify`, { back: 'admin/items' });
    const status = one(`SELECT status FROM items WHERE id=${itemId}`);
    const search = await guest.get('/search?q=umbrella');
    const audit = one(`SELECT COUNT(*) FROM audit_log WHERE action='item.verified' AND subject_id=${itemId}`);
    return [status === 'verified' && has(search, 'Test umbrella') && audit === '1', `redirect to ${r.location}; status ${status}; in search: ${has(search, 'Test umbrella')}; audit rows: ${audit}`];
  });
await tc('TC-12', 'FR-12', 'Owner is notified of the verification',
  'As the new student, open the home page, then Notifications.',
  'Navbar shows 1 unread notification; the list names "Test umbrella"; after opening, the count is gone.',
  async () => {
    const home = await newbie.get('/');
    const badge = (home.body.match(/class="nav-count"[^>]*>(\d+)</) ?? [])[1];
    const list = await newbie.get('/notifications');
    const again = await newbie.get('/');
    return [badge === '1' && has(list, 'Test umbrella') && !has(again, 'class="nav-count"'), `badge ${badge}; message lists the item: ${has(list, 'Test umbrella')}; badge after reading: ${has(again, 'class="nav-count"')}`];
  });

// FR-04 edit
await tc('TC-13', 'FR-04', 'Owner edits a verified report',
  'As the owner, change the title to "Test umbrella (black)" and save.',
  'Redirect to My items with "Changes saved..."; status goes back to Pending.',
  async () => {
    const r = await newbie.postFiles(`/items/${itemId}`, { type: 'found', title: 'Test umbrella (black)', category_id: '1', location_id: '1', location_details: 'Near the door', item_date: '2026-12-12', description: 'Black umbrella with a wooden handle.' });
    const status = one(`SELECT status FROM items WHERE id=${itemId}`);
    return [r.location === '/my-items' && status === 'pending', `redirect to ${r.location}; status ${status}`];
  });
await tc('TC-14', 'FR-04', 'Another student opens the edit page',
  'As Sara, open /items/{id}/edit for the new student\'s item.',
  'Redirect to My items with "Item not found, or it is not yours."',
  async () => {
    const r = await sara.get(`/items/${itemId}/edit`);
    const page = await sara.get('/my-items');
    return [r.location === '/my-items' && has(page, 'not yours'), `redirect to ${r.location}; message shown: ${has(page, 'not yours')}`];
  });

// FR-14 reject with reason
await tc('TC-15', 'FR-14', 'Admin rejects a report with a reason',
  'As admin, reject the item with the reason "Please add where you left it".',
  'Status Rejected, the reason is saved, and the owner gets a notification that quotes it.',
  async () => {
    await admin.post(`/admin/items/${itemId}/reject`, { note: 'Please add where you left it', back: 'admin/items' });
    const row = one(`SELECT CONCAT(status,'|',admin_note) FROM items WHERE id=${itemId}`);
    const note = one(`SELECT COUNT(*) FROM notifications n JOIN users u ON u.id=n.user_id WHERE u.email='${NEW_EMAIL}' AND n.message LIKE '%Please add where you left it%'`);
    return [row === 'rejected|Please add where you left it' && note === '1', `saved as "${row}"; notifications quoting the reason: ${note}`];
  });
await tc('TC-16', 'FR-08', 'A visitor opens a rejected report',
  'As a visitor, open /items/{id} of the rejected item.',
  '404 page: "This item does not exist or is not available."',
  async () => {
    const r = await guest.get(`/items/${itemId}`);
    return [r.status === 404 && has(r, 'not available'), `${r.status}, message shown: ${has(r, 'not available')}`];
  });
await tc('TC-17', 'FR-14', 'Admin verifies a rejected report; the "back" field cannot leave the site',
  'As admin, verify the rejected item with the hidden field back = "https://evil.example".',
  'Status Verified; the redirect goes to admin/items, not to the outside address.',
  async () => {
    const r = await admin.post(`/admin/items/${itemId}/verify`, { back: 'https://evil.example' });
    const status = one(`SELECT status FROM items WHERE id=${itemId}`);
    return [status === 'verified' && r.location === '/admin/items', `status ${status}; redirect to ${r.location}`];
  });

// FR-06 mark returned
await tc('TC-18', 'FR-06', 'Owner marks a verified item as returned',
  'As the owner, press "Mark as returned".',
  'Status Resolved with "Great! The item is marked as returned."',
  async () => {
    const r = await newbie.post(`/items/${itemId}/resolve`);
    const page = await newbie.get(r.location);
    const status = one(`SELECT status FROM items WHERE id=${itemId}`);
    return [status === 'resolved' && has(page, 'marked as returned'), `status ${status}; message shown: ${has(page, 'marked as returned')}`];
  });
await tc('TC-19', 'FR-04', 'Owner tries to edit a returned item',
  'As the owner, open the edit page of the returned item.',
  'Redirect to My items with "Returned items cannot be edited."',
  async () => {
    const r = await newbie.get(`/items/${itemId}/edit`);
    const page = await newbie.get('/my-items');
    return [r.location === '/my-items' && has(page, 'cannot be edited'), `redirect to ${r.location}; message shown: ${has(page, 'cannot be edited')}`];
  });
await tc('TC-20', 'FR-14', 'Admin tries to verify a returned item',
  'As admin, send Verify for the resolved item.',
  'Refused with "A resolved item cannot become verified."; status stays Resolved.',
  async () => {
    const r = await admin.post(`/admin/items/${itemId}/verify`, { back: 'admin/items' });
    const page = await admin.get(r.location);
    const status = one(`SELECT status FROM items WHERE id=${itemId}`);
    return [status === 'resolved' && has(page, 'cannot become verified'), `status ${status}; message shown: ${has(page, 'cannot become verified')}`];
  });

// FR-05 delete own
await tc('TC-21', 'FR-05', 'Owner deletes their own report',
  'As the owner, press Delete on the item and confirm.',
  'Redirect to My items with "The item was deleted."; the row is gone.',
  async () => {
    const r = await newbie.post(`/items/${itemId}/delete`);
    const n = one(`SELECT COUNT(*) FROM items WHERE id=${itemId}`);
    return [r.location === '/my-items' && n === '0', `redirect to ${r.location}; rows left: ${n}`];
  });

// FR-07 search
await tc('TC-22', 'FR-07', 'Search by word and filter by type',
  'As a visitor, search "Samsung", then search "Samsung" with type = Found.',
  'First search shows both Samsung items; with the filter only "Samsung phone in a clear case".',
  async () => {
    const a = await guest.get('/search?q=Samsung');
    const b = await guest.get('/search?q=Samsung&type=found');
    const both = has(a, 'Black Samsung Galaxy phone') && has(a, 'Samsung phone in a clear case');
    const onlyFound = has(b, 'Samsung phone in a clear case') && !has(b, 'Black Samsung Galaxy phone');
    return [both && onlyFound, `both in first search: ${both}; only the found one with the filter: ${onlyFound}`];
  });
await tc('TC-23', 'FR-07', 'Pending reports stay out of search',
  'As a visitor, search "hoodie" (the only hoodie report is Pending).',
  'No result for "Grey hoodie with university logo".',
  async () => {
    const r = await guest.get('/search?q=hoodie');
    return [r.status === 200 && !has(r, 'Grey hoodie'), `${r.status}; pending item shown: ${has(r, 'Grey hoodie')}`];
  });

// FR-08, FR-09, FR-10
await tc('TC-24', 'FR-09', 'Contact details only after login',
  'Open item 1 as a visitor, then as Sara.',
  'Visitor sees no email address and a prompt to log in; Sara sees student@campus.edu.',
  async () => {
    const g = await guest.get('/items/1');
    const s = await sara.get('/items/1');
    return [g.status === 200 && !has(g, 'student@campus.edu') && has(s, 'student@campus.edu'), `visitor sees email: ${has(g, 'student@campus.edu')}; Sara sees email: ${has(s, 'student@campus.edu')}`];
  });
await tc('TC-25', 'FR-10', 'Possible matches on the item page',
  'Open item 1 ("Black Samsung Galaxy phone", lost, Phones, Main Library).',
  'A "Possible matches" section lists "Samsung phone in a clear case" (found, same category and place, 1 day apart).',
  async () => {
    const r = await guest.get('/items/1');
    const part = r.body.split('Possible matches')[1] ?? '';
    return [part.includes('Samsung phone in a clear case'), `matches section present: ${has(r, 'Possible matches')}; lists the found phone: ${part.includes('Samsung phone in a clear case')}`];
  });

// FR-11
await tc('TC-26', 'FR-11', 'My items lists every own report, any status',
  'As student@campus.edu, open My items.',
  'Shows own reports including the Pending "Grey hoodie with university logo"; shows none of Sara\'s.',
  async () => {
    const r = await student.get('/my-items');
    return [has(r, 'Grey hoodie') && has(r, 'Black Samsung Galaxy phone') && !has(r, 'Toyota car keys'), `pending hoodie shown: ${has(r, 'Grey hoodie')}; another user's item shown: ${has(r, 'Toyota car keys')}`];
  });

// FR-13
await tc('TC-27', 'FR-13', 'Admin dashboard and its protection',
  'Open /admin/dashboard as admin, then as a student.',
  'Admin sees the counts and "Waiting for your check" with the hoodie; the student is sent home with "You are not allowed to open that page."',
  async () => {
    const a = await admin.get('/admin/dashboard');
    const s = await student.get('/admin/dashboard');
    const home = await student.get('/');
    return [has(a, 'Waiting for your check') && has(a, 'Grey hoodie') && s.location === '/' && has(home, 'not allowed'),
      `admin sees list: ${has(a, 'Grey hoodie')}; student redirected to ${s.location}, message: ${has(home, 'not allowed')}`];
  });

// FR-15
await tc('TC-28', 'FR-15', 'Admin deletes another user\'s report',
  'The new student reports "Test bottle"; the admin deletes it from Manage items.',
  'Redirect to admin/items; row gone; owner notified; audit row "item.deleted".',
  async () => {
    await newbie.postFiles('/items', { type: 'lost', title: 'Test bottle', category_id: '1', location_id: '1', item_date: '2026-12-12', description: 'Blue metal water bottle.' });
    item2Id = one(`SELECT id FROM items WHERE title='Test bottle'`);
    const r = await admin.post(`/items/${item2Id}/delete`);
    const n = one(`SELECT COUNT(*) FROM items WHERE id=${item2Id}`);
    const note = one(`SELECT COUNT(*) FROM notifications n JOIN users u ON u.id=n.user_id WHERE u.email='${NEW_EMAIL}' AND n.item_id IS NULL AND n.message LIKE '%Test bottle%'`);
    const audit = one(`SELECT COUNT(*) FROM audit_log WHERE action='item.deleted' AND subject_id=${item2Id}`);
    return [r.location === '/admin/items' && n === '0' && note === '1' && audit === '1', `redirect to ${r.location}; rows left ${n}; owner notified ${note}; audit rows ${audit}`];
  });

// FR-16
await tc('TC-29', 'FR-16', 'Block a student who is logged in, then unblock',
  'As admin, block the new student; the student opens My items and then tries to log in; admin unblocks; student logs in.',
  'Next page logs the student out with "Your account is blocked..."; login refused; after unblock, login works.',
  async () => {
    const uid = one(`SELECT id FROM users WHERE email='${NEW_EMAIL}'`);
    await admin.post(`/admin/users/${uid}/toggle`);
    const kicked = await newbie.get('/my-items');
    const c = new Client('again'); await c.get('/login');
    const refused = await c.post('/login', { email: NEW_EMAIL, password: 'secret12' });
    await admin.post(`/admin/users/${uid}/toggle`);
    const ok = await c.post('/login', { email: NEW_EMAIL, password: 'secret12' });
    return [kicked.location === '/login' && has(refused, 'blocked') && ok.status === 302,
      `blocked user sent to ${kicked.location}; login refused: ${has(refused, 'blocked')}; after unblock login status ${ok.status}`];
  });
await tc('TC-30', 'FR-16', 'Admin tries to block an admin account',
  'As admin, send Block for the admin account.',
  'Refused with "Admins cannot be blocked."',
  async () => {
    const aid = one(`SELECT id FROM users WHERE email='admin@campus.edu'`);
    const r = await admin.post(`/admin/users/${aid}/toggle`);
    const page = await admin.get(r.location);
    const active = one(`SELECT is_active FROM users WHERE id=${aid}`);
    return [has(page, 'Admins cannot be blocked.') && active === '1', `message shown: ${has(page, 'Admins cannot be blocked.')}; still active: ${active === '1'}`];
  });

// FR-17 categories
await tc('TC-31', 'FR-17', 'Add, rename and delete a category',
  'Add "Umbrellas", rename it to "Umbrellas and rain gear", then delete it.',
  'Each step succeeds with its message; the category is gone at the end.',
  async () => {
    const a = await admin.post('/admin/categories', { name: 'Umbrellas' });
    const id = one(`SELECT id FROM categories WHERE name='Umbrellas'`);
    await admin.post(`/admin/categories/${id}`, { name: 'Umbrellas and rain gear' });
    const renamed = one(`SELECT name FROM categories WHERE id=${id}`);
    await admin.post(`/admin/categories/${id}/delete`);
    const left = one(`SELECT COUNT(*) FROM categories WHERE id=${id}`);
    return [id !== '' && renamed === 'Umbrellas and rain gear' && left === '0', `added id ${id}; renamed to "${renamed}"; rows left ${left}`];
  });
await tc('TC-32', 'FR-17', 'Duplicate category name in another case',
  'Add "phones" (a "Phones" category exists).',
  'Refused with "\\"phones\\" already exists."; no new row.',
  async () => {
    const r = await admin.post('/admin/categories', { name: 'phones' });
    const n = one(`SELECT COUNT(*) FROM categories WHERE LOWER(name)='phones'`);
    return [r.status === 200 && has(r, 'already exists') && n === '1', `${r.status}, page shown again with the message: ${has(r, 'already exists')}; rows named phones: ${n}`];
  });
await tc('TC-33', 'FR-17', 'Delete a category that items use',
  'Send Delete for "Phones" (2 items use it).',
  'Refused with "\\"Phones\\" is used by 2 items..."; the category stays.',
  async () => {
    const id = one(`SELECT id FROM categories WHERE name='Phones'`);
    const r = await admin.post(`/admin/categories/${id}/delete`);
    const page = await admin.get(r.location);
    const n = one(`SELECT COUNT(*) FROM categories WHERE id=${id}`);
    return [has(page, 'is used by 2 items') && n === '1', `message shown: ${has(page, 'is used by 2 items')}; category still there: ${n === '1'}`];
  });

// FR-18 locations
await tc('TC-34', 'FR-18', 'Add, rename and delete a location; refuse an empty name',
  'Add "Test Hall", rename it to "Test Hall B", try to rename it to an empty name, then delete it.',
  'Add and rename succeed; the empty name is refused with "Please write a name."; delete succeeds.',
  async () => {
    await admin.post('/admin/locations', { name: 'Test Hall' });
    const id = one(`SELECT id FROM locations WHERE name='Test Hall'`);
    await admin.post(`/admin/locations/${id}`, { name: 'Test Hall B' });
    const renamed = one(`SELECT name FROM locations WHERE id=${id}`);
    const e = await admin.post(`/admin/locations/${id}`, { name: '   ' });
    const page = await admin.get(e.location);
    await admin.post(`/admin/locations/${id}/delete`);
    const left = one(`SELECT COUNT(*) FROM locations WHERE id=${id}`);
    return [renamed === 'Test Hall B' && has(page, 'Please write a name.') && left === '0', `renamed to "${renamed}"; empty name refused: ${has(page, 'Please write a name.')}; rows left ${left}`];
  });

// FR-19 menu
await tc('TC-35', 'FR-19', 'Menu item visible to admins only',
  'Add a menu item "Admin test link" (url: search, visible to: admin).',
  'The admin navbar shows it; the visitor navbar does not.',
  async () => {
    await admin.get('/admin/menus/create');
    await admin.post('/admin/menus', { title: 'Admin test link', url: 'search', parent_id: '', sort_order: '90', visible_to: 'admin', is_active: '1' });
    const a = await admin.get('/');
    const g = await guest.get('/');
    return [has(a, 'Admin test link') && !has(g, 'Admin test link'), `admin sees it: ${has(a, 'Admin test link')}; visitor sees it: ${has(g, 'Admin test link')}`];
  });
await tc('TC-36', 'FR-19', 'A menu item cannot be moved under its own sub-item',
  'Edit the "Admin" menu item and choose one of its own sub-items as its parent.',
  'Form shown again with "An item cannot be placed under itself or under one of its own sub-items."',
  async () => {
    const parent = one(`SELECT id FROM menus WHERE title='Admin' AND parent_id IS NULL`);
    const child = one(`SELECT id FROM menus WHERE parent_id=${parent} ORDER BY id LIMIT 1`);
    const p = one(`SELECT CONCAT_WS('|', title, IFNULL(url,''), sort_order, visible_to, is_active) FROM menus WHERE id=${parent}`).split('|');
    const r = await admin.post(`/admin/menus/${parent}`, { title: p[0], url: p[1], parent_id: child, sort_order: p[2], visible_to: p[3], is_active: p[4] });
    const still = one(`SELECT IFNULL(parent_id,'none') FROM menus WHERE id=${parent}`);
    return [r.status === 200 && has(r, 'cannot be placed under itself') && still === 'none', `${r.status}, message shown: ${has(r, 'cannot be placed under itself')}; parent unchanged: ${still === 'none'}`];
  });

// FR-20
await tc('TC-37', 'FR-20', 'Activity log lists the admin actions',
  'As admin, open Activity log after the cases above.',
  'Rows for the verify, reject, delete, block and unblock actions, newest first, each with the admin\'s name.',
  async () => {
    const r = await admin.get('/admin/activity');
    const actions = sql(`SELECT action FROM audit_log ORDER BY id`).split('\n');
    const need = ['item.verified', 'item.rejected', 'item.resolved', 'item.deleted', 'user.blocked', 'user.unblocked'];
    const all = need.every(a => actions.includes(a));
    return [r.status === 200 && all && has(r, 'System Admin'), `${r.status}; actions logged: ${[...new Set(actions)].join(', ')}`];
  });

// ---------------------------------------------------------------- security
const sec = [];
async function sc(id, threat, steps, expected, run) {
  let actual, pass;
  try { [pass, actual] = await run(); } catch (e) { pass = false; actual = 'Error: ' + e.message; }
  sec.push({ id, threat, steps, expected, actual, pass });
  console.log(`${pass ? 'PASS' : 'FAIL'} ${id} ${threat} -> ${actual}`);
}
await sc('SEC-01', 'Cross-site request forgery', 'As the owner, POST /items/1/delete without the _token field.',
  '403 "Your session expired..."; the item is not deleted.',
  async () => {
    const r = await student.post('/items/1/delete', {}, { withToken: false });
    const n = one('SELECT COUNT(*) FROM items WHERE id=1');
    return [r.status === 403 && n === '1', `${r.status}; item still there: ${n === '1'}`];
  });
await sc('SEC-02', 'Broken access control (role)', 'As a student, POST /admin/items/7/verify with a valid token.',
  'Sent home with "You are not allowed to open that page."; item 7 stays Pending.',
  async () => {
    const r = await student.post('/admin/items/7/verify', { back: 'admin/items' });
    const s = one('SELECT status FROM items WHERE id=7');
    return [r.location === '/' && s === 'pending', `redirect to ${r.location}; item 7 status ${s}`];
  });
await sc('SEC-03', 'Broken access control (ownership)', 'As Sara, POST /items/1/delete (an item of student@campus.edu) with a valid token.',
  'Refused with "You cannot delete this item."; the item stays.',
  async () => {
    const r = await sara.post('/items/1/delete');
    const page = await sara.get(r.location);
    const n = one('SELECT COUNT(*) FROM items WHERE id=1');
    return [has(page, 'You cannot delete this item.') && n === '1', `message shown: ${has(page, 'You cannot delete this item.')}; item still there: ${n === '1'}`];
  });
await sc('SEC-04', 'Pages that need a login', 'As a visitor, open /my-items, /items/create and /notifications.',
  'Each redirects to /login with "Please log in first."',
  async () => {
    const paths = ['/my-items', '/items/create', '/notifications'];
    const locs = [];
    for (const p of paths) locs.push((await guest.get(p)).location);
    return [locs.every(l => l === '/login'), `redirects: ${locs.join(', ')}`];
  });
await sc('SEC-05', 'Cross-site scripting (stored)', 'As a student, report an item titled "<script>alert(1)</script> bag", then open Manage items as admin.',
  'The title is shown as text (&lt;script&gt;); no script tag reaches the page.',
  async () => {
    await student.postFiles('/items', { type: 'lost', title: '<script>alert(1)</script> bag', category_id: '1', location_id: '1', item_date: '2026-12-12', description: 'Testing output escaping.' });
    const r = await admin.get('/admin/items');
    return [has(r, '&lt;script&gt;alert(1)&lt;/script&gt; bag') && !has(r, '<script>alert(1)</script>'), `escaped text shown: ${has(r, '&lt;script&gt;')}; raw script tag present: ${has(r, '<script>alert(1)</script>')}`];
  });
await sc('SEC-06', 'SQL injection', "As a visitor, search for: ' OR '1'='1",
  'Normal page with no results and no database error; the pending item does not leak.',
  async () => {
    const r = await guest.get("/search?q=" + encodeURIComponent("' OR '1'='1"));
    return [r.status === 200 && !has(r, 'SQLSTATE') && !has(r, 'Grey hoodie'), `${r.status}; database error shown: ${has(r, 'SQLSTATE')}; pending item leaked: ${has(r, 'Grey hoodie')}`];
  });
await sc('SEC-07', 'Password storage', 'Read users.password_hash for every account in MySQL.',
  'Every value is a bcrypt hash ($2y$...); no plain passwords.',
  async () => {
    const total = one('SELECT COUNT(*) FROM users');
    const hashed = one("SELECT COUNT(*) FROM users WHERE password_hash LIKE '$2y$%' AND LENGTH(password_hash)=60");
    return [total === hashed, `${hashed} of ${total} accounts hashed with bcrypt`];
  });
await sc('SEC-08', 'Private files exposed', 'As a visitor, request app/routes.php, config/app.php, database/lost_found_db.sql, vendor/autoload.php, tests/, composer.json and .git/config.',
  'Every request answers 403 Forbidden.',
  async () => {
    const paths = ['app/routes.php', 'config/app.php', 'database/lost_found_db.sql', 'vendor/autoload.php', 'tests/', 'composer.json', '.git/config'];
    const codes = [];
    for (const p of paths) codes.push((await guest.req('GET', `${PATH}/${p}`, { raw: true })).status);
    return [codes.every(c => c === 403), paths.map((p, i) => `${p} ${codes[i]}`).join(', ')];
  });
await sc('SEC-09', 'Session fixation', 'Note the session cookie before login, log in, compare.',
  'The session id changes at login.',
  async () => {
    const c = new Client('fix'); await c.get('/login');
    const before = c.sessionId();
    await c.post('/login', { email: 'sara@campus.edu', password: 'student123' });
    return [before !== c.sessionId(), `session id changed: ${before !== c.sessionId()}`];
  });
await sc('SEC-10', 'Unknown address', 'As a visitor, open /no-such-page.',
  '404 page with the site layout; no PHP error text.',
  async () => {
    const r = await guest.get('/no-such-page');
    return [r.status === 404 && !has(r, 'Fatal error') && !has(r, 'Warning:'), `${r.status}; PHP error text shown: ${has(r, 'Fatal error') || has(r, 'Warning:')}`];
  });

// The JSON file is optional: only written when a path was given on the command line
if (OUT) {
  writeFileSync(OUT, JSON.stringify({ ranAt: new Date().toISOString(), results, sec }, null, 2));
}
const all = [...results, ...sec];
console.log(`\n${all.filter(r => r.pass).length} of ${all.length} passed`);
