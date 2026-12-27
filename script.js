'use strict';

/* =====================================================
   HẰNG SỐ VÀ HÀM DÙNG CHUNG
   ===================================================== */
const KEY = 'thuvien-dh-v2';              // dữ liệu thư viện
const SESSION = 'thuvien-dh-session';     // người đang đăng nhập
const THELOAI = ['Công nghệ thông tin', 'Kinh tế', 'Ngoại ngữ', 'Thương mại điện tử'];
const DEFAULT_COVER = 'asset/bia/macdinh.svg';
const ROLE_NAME = { thuthu: 'Thủ thư', sinhvien: 'Sinh viên' };
const $ = id => document.getElementById(id);

function pad(n) { return String(n).padStart(2, '0'); }
function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
function todayISO() { return iso(new Date()); }
function addDays(s, n) { const p = s.split('-').map(Number); return iso(new Date(p[0], p[1] - 1, p[2] + n)); }
function fmt(s) { if (!s) return ''; const p = s.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }
function esc(s) {
  return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
function say(text, isErr) {
  const m = $('msg'); if (!m) return;
  m.textContent = text; m.className = isErr ? 'err' : '';
}

/* Ảnh bìa: tên file trong asset/bia/ hoặc ảnh tải lên (data:) */
function coverSrc(img) {
  if (!img) return DEFAULT_COVER;
  if (img.indexOf('data:') === 0) return img;
  return 'asset/bia/' + encodeURIComponent(img);
}
document.addEventListener('error', e => {
  const t = e.target;
  if (t.tagName === 'IMG' && !t.dataset.fb) { t.dataset.fb = '1'; t.src = DEFAULT_COVER; }
}, true);

/* =====================================================
   DỮ LIỆU (lưu trong localStorage của trình duyệt)
   ===================================================== */
function seed() {
  const t = todayISO();
  return {
    users: [
      { id: 'thuthu', pass: '123456', name: 'Nguyễn Thị Lan', role: 'thuthu' },
      { id: 'SV2026001', pass: '123456', name: 'Trần Văn B', role: 'sinhvien' },
      { id: 'SV2026010', pass: '123456', name: 'Nguyễn Thị C', role: 'sinhvien' },
      { id: '110124077', pass: '110124077', name: 'Ngô Quốc Huy', role: 'sinhvien'},
      { id: '110124092', pass: '110124092', name: 'Kim Bình Khánh', role: 'sinhvien'},
      { id: '110124024', pass: '110124024', name: 'Trương Hồ Tấn Đạt', role: 'sinhvien'},
      { id: '117625040', pass: '117625040', name: 'Lưu Tâm Như', role :'sinhvien'},
      

    ],
    books: [
      { ma: 'S001', ten: 'Lập trình C# căn bản', tl: 'Công nghệ thông tin', nxb: 'NXB Giáo dục', tg: 'Nguyễn Văn An', nam: 2020, tb: 3, img: 's001.svg' },
      { ma: 'S002', ten: 'Kinh tế vi mô', tl: 'Kinh tế', nxb: 'NXB Kinh tế quốc dân', tg: 'Lê Thị Bình', nam: 2018, tb: 5, img: 's002.svg' },
      { ma: 'S003', ten: 'Cơ sở dữ liệu', tl: 'Công nghệ thông tin', nxb: 'NXB Đại học quốc gia', tg: 'Trần Minh Châu', nam: 2022, tb: 1, img: 's003.svg' },
      { ma: 'S004', ten: 'Kĩ thuật lập trình', tl: 'Công nghệ thông tin', nxb: 'NXB Đại học quốc gia', tg: 'Nguyễn Duy Nhật Viễn', nam: 2023, tb: 3, img: 'S004.jpg' },
      { ma: 'S005', ten: 'Lập trình hướng đối tượng', tl: 'Công nghệ thông tin', nxb: 'NXB Đại học Kinh Tế Quốc Dân', tg: 'Phạm Xuân Lâm', nam: 2024, tb: 2, img: 's005.jpg' },
      { ma: 'S006', ten: 'Thiết kế Web', tl: 'Công nghệ thông tin', nxb: 'NXB Thông tin và Truyền thông', tg: 'Lê Viết Tuấn', nam: 2025, tb: 1, img: 's006.jpg' },
      { ma: 'S007', ten: 'Cấu trúc dữ liệu và giải thuật', tl: 'Công nghệ thông tin', nxb: 'NXB Đại học Sư Phạm', tg: 'Đỗ Trung Kiên', nam: 2021, tb: 5, img: 's007.jpg' },
      { ma: 'S008', ten: 'Kiến trúc máy tính', tl: 'Công nghệ thông tin', nxb: 'NXB Cao đẳng Công Thương Tp.Hồ Chí Minh', tg: 'Đặng Hồng Hiệp', nam: 2023, tb: 3, img: 's008.jpg' },
      { ma: 'S009', ten: 'Lý thuyết đồ thị', tl: 'Công nghệ thông tin', nxb: 'NXB Đại học Quốc Gia Tp.Hồ Chí Minh', tg: 'Nguyễn Thanh Hùng', nam: 2008, tb: 18, img: 's009.jpg' },
      { ma: 'S0010', ten: 'Hệ điều hành', tl: 'Công nghệ thông tin', nxb: 'NXB Đại học Quốc Gia Tp.Hồ Chí Minh', tg: 'Nguyễn Anh Tuấn', nam: 2010, tb: 16, img: 's0010.jpg' },
      { ma: 'S0011', ten: 'Pronunciaton in Use (Ngữ âm thực hành)', tl: 'Ngoại ngữ', nxb: 'Cambridge University Press', tg: 'Jonathan Marks', nam: 2017, tb: 9, img: 's0011.jpg' },
      { ma: 'S0012', ten: 'Reseach Methodology(Phương pháp nghiên cứu khoa học)', tl: 'Ngoại ngữ', nxb: 'New Age International (P) Ltd., Publishers (New Delhi)', tg: 'C. R. Kothari (Dr. Chandrasekhar Raj Kothari)', nam: 2004, tb: 22, img: 's0012.jpg' },
      { ma: 'S0013', ten: 'American Literature(Văn học Mỹ)', tl: 'Ngoại ngữ', nxb: 'Nhóm Tôn Phi', tg: 'Tôn Phi', nam: 2022, tb: 4, img: 's0013.jpg' },
      { ma: 'S0014', ten: 'Business Translation(Dịch Kinh tế - Tài chính)', tl: 'Ngoại ngữ', nxb: 'NXB Trường Cao đẳng Công Thương TP. Hồ Chí Minh', tg: 'Nguyễn Thị Phương Linh', nam: 2026, tb: 0, img: 's0014.jpg' },
      { ma: 'S0015', ten: 'World Literature(Văn học thế giới)', tl: 'Ngoại ngữ', nxb: 'NXB Cengage Learning', tg: 'Shirley Geok-lin Lim', nam: 1992, tb: 32, img: 's0015.jpg' },
      { ma: 'S0016', ten: 'Nguyên lý kế toán', tl:'Kinh tế', nxb: 'NXB Chính trị Quốc gia', tg: 'Trần Đình Khôi Nguyên', nam: 2015, tb: 11, img: 's0016.jpg'},
      { ma: 'S0017', ten: 'Marketing căn bản', tl: 'Kinh tế', nxb: 'NXB Giáo dục Việt Nam', tg: 'Trần Minh Đạo', nam: 2011, tb: 15, img: 's0017.jpg'},
      { ma: 'S0018', ten: 'Nguyên lý thống kê kinh tế', tl: 'Kinh tế', nxb: 'NXB Thống kê', tg: 'Nguyễn Văn Vũ An', nam: 2017, tb: 9, img: 's0018.jpg'},
      { ma: 'S0019', ten: 'Marketing TMĐT ', tl: 'Thương mại điện tử', nxb: 'NXB Thống kê', tg: 'Nguyễn Hoàng Việt', nam: 2011, tb: 15, img: 's0019.jpg'},
      { ma: 'S0020', ten: 'Nguyên lý thống kê kinh tế', tl: 'Thương mại điện tử', nxb: 'NXB Thống kê', tg: 'Nguyễn Văn Vũ An', nam: 2017, tb: 9, img: 's0020.jpg'},
      { ma: 'S0021', ten: 'Logistics trong TMĐT ', tl: 'Thương mại điện tử', nxb: 'NXB Công Thương', tg: 'Trịnh Thị Thu Hương', nam: 2020, tb: 6, img: 's0021.jpg'},
      { ma: 'S0022', ten: 'Quản trị học', tl: 'Thương mại điện tử', nxb: 'NXB Tài chính', tg: 'Đoàn Thị Thu Hà', nam: 2013, tb: 13, img: 's0022.jpg'},
      { ma: 'S0023', ten: 'Kinh tế vi/vĩ mô', tl: 'Kinh tế', nxb: 'NXB Khoa học - Công nghệ - Truyền thông', tg: 'Lê Thanh Tùng ', nam: 2025, tb: 1, img: 's0023.jpg'},
      { ma: 'S0024', ten: 'Phát triển hệ thống TMDT ', tl: 'Thương mại điện tử', nxb: 'NXB Thống kê', tg: 'Nguyễn Văn Minh', nam: 2014, tb: 12, img: 's0024.jpg'},
      { ma: 'S0025', ten: 'Xây dựng và thiết kế website TMĐT ', tl: 'Thương mại điện tử', nxb: 'NXB Đại học Huế ', tg: 'Võ Viết Minh Nhật ', nam: 2021, tb: 5, img: 's0025.jpg'},
      { ma: 'S0026', ten: 'Listening and Speaking 1(Nghe nói 1)', tl: 'Ngoại ngữ', nxb: 'NXB Macmillan Education', tg: 'Linda Baker', nam: 2018, tb: 2, img: 's0026.jpg'},
      { ma: 'S0027', ten: 'Academic Writing', tl: 'Ngoại ngữ', nxb: 'Oxford University Press', tg: 'Alice Savage', nam: 2012, tb: 2, img: 's0027.jpg' },
      { ma: 'S0028', ten: 'Listening and Speaking 3(Nghe nói 3)', tl: 'Ngoại ngữ', nxb: 'NXB Macmillan Education', tg: 'Linda Baker', nam: 2018, tb: 2, img: 's0028.jpg'},
      { ma: 'S0029', ten: 'Academic Writing(Viết phát triển 2)', tl: 'Ngoại ngữ', nxb: 'Oxford University Press', tg: 'Alice Savage', nam: 2012, tb: 2, img: 's0029.jpg' },
      { ma: 'S0030', ten: 'Theory of Translation and Interpretation(Dịch cơ bản)', tl: 'Ngoại ngữ', nxb: 'NXB Đại học Huế', tg: 'Nguyễn Văn Tuấn', nam: 2013, tb: 13, img: 's0030.jpg' },
      { ma: 'S0031', ten: 'Kinh tế Chính trị Mác-Lênin', tl: 'Kinh tế', nxb: 'NXB Chính trị quốc gia Sự thật', tg: 'Ngô Tuấn Nghĩa', nam: 2020, tb: 6, img: 's0031.jpg' }
    ],
    shelves: [
      { ma: 'A2', tl: 'Công nghệ thông tin', tang: 1, cap: 200 },
      { ma: 'B1', tl: 'Kinh tế', tang: 2, cap: 150 }
    ],
    loans: [
      { sv: 'SV2026001', ten: 'Trần Văn B', ma: 'S002', muon: addDays(t, -20), han: addDays(t, -6), tra: null }
    ]
  };
}
function load() {
  try {
    const s = localStorage.getItem(KEY);
    if (s) {
      const d = JSON.parse(s);
      if (d && d.users && d.books && d.shelves && d.loans) {
        const s004 = d.books.find(b => b.ma === 'S004');
        if (s004 && (!s004.img || s004.img === 'S004.svg' || s004.img === 's004.svg')) s004.img = 'S004.jpg';
        const s005 = d.books.find(b => b.ma === 'S005');
        if (s005 && (!s005.img || s005.img === 's005.svg')) s005.img = 's005.jpg';
        seed().books.forEach(initialBook => {
          if (!d.books.some(b => b.ma === initialBook.ma)) d.books.push(initialBook);
        });
        const studentsToRepair = ['117625040', '110124092', '110124024'];
        seed().users.forEach(initialUser => {
          const savedUser = d.users.find(u => u.id.toLowerCase() === initialUser.id.toLowerCase());
          if (!savedUser) d.users.push(initialUser);
          else if (studentsToRepair.includes(initialUser.id)) Object.assign(savedUser, initialUser);
        });
        return d;
      }
    }
  } catch (e) { }
  return seed();
}
function save() { try { localStorage.setItem(KEY, JSON.stringify(db)); } catch (e) { } }
let db = load();

function shelfOf(tl) { return db.shelves.find(s => s.tl === tl); }
function shelfText(tl) { const s = shelfOf(tl); return s ? 'Kệ ' + s.ma + ' - Tầng ' + s.tang : 'Chưa xếp kệ'; }
function activeLoan(ma) { return db.loans.find(l => l.ma === ma && !l.tra); }
function fillSelect(el, items, keep) {
  const v = el.value;
  el.innerHTML = items.map(o => '<option value="' + esc(o.v) + '">' + esc(o.t) + '</option>').join('');
  if (keep && items.some(o => o.v === v)) el.value = v;
}

/* =====================================================
   ĐĂNG NHẬP, ĐĂNG XUẤT, PHÂN QUYỀN
   ===================================================== */
function getUser() { try { return JSON.parse(sessionStorage.getItem(SESSION)); } catch (e) { return null; } }
function setUser(u) { sessionStorage.setItem(SESSION, JSON.stringify({ id: u.id, name: u.name, role: u.role })); }
function logout() { sessionStorage.removeItem(SESSION); location.href = 'index.html'; }

const NAV = {
  thuthu: [
    ['trangchu.html', 'Trang chủ', 'home'], ['quanlysach.html', 'Quản lý sách', 'books'],
    ['kesach.html', 'Vị trí kệ sách', 'shelves'], ['muonsach.html', 'Cho mượn sách', 'loans']
  ],
  sinhvien: [
    ['trangchu.html', 'Trang chủ', 'home'], ['quanlysach.html', 'Tra cứu sách', 'books'],
    ['kesach.html', 'Vị trí kệ sách', 'shelves'], ['muonsach.html', 'Sách tôi mượn', 'loans']
  ]
};

function renderShell(user, page) {
  const links = NAV[user.role].map(n =>
    '<a href="' + n[0] + '"' + (n[2] === page ? ' aria-current="page"' : '') + '>' + n[1] + '</a>').join('');
  $('topbar').innerHTML =
    '<div class="bar top"><div class="brand"><img src="asset/logo.png" alt="" width="32" height="32">' +
    '<h1>Quản lý thư viện - Trường đại học</h1></div>' +
    '<div class="who"><span>' + esc(user.name) + '</span><span class="role">' + ROLE_NAME[user.role] + '</span>' +
    '<button type="button" class="btn small" id="btnOut">Đăng xuất</button></div></div>' +
    '<nav class="bar" aria-label="Menu chính">' + links + '</nav>';
  $('btnOut').onclick = logout;
}
function applyRole(user) {
  document.querySelectorAll('[data-only]').forEach(el => { el.hidden = el.dataset.only !== user.role; });
  if (user.role === 'sinhvien') {
    document.querySelectorAll('[data-sv]').forEach(el => { el.textContent = el.dataset.sv; });
  }
}

function initLogin() {
  if (getUser()) { location.replace('trangchu.html'); return; }
  let role = 'sinhvien';
  const tabs = document.querySelectorAll('[data-roletab]');
  tabs.forEach(b => b.addEventListener('click', () => {
    role = b.dataset.roletab;
    tabs.forEach(x => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
    $('lblId').textContent = role === 'thuthu' ? 'Tài khoản thủ thư' : 'Mã sinh viên';
    $('lErr').textContent = ''; $('lId').value = ''; $('lPw').value = ''; $('lId').focus();
  }));
  $('fLogin').addEventListener('submit', e => {
    e.preventDefault();
    const id = $('lId').value.trim(), pw = $('lPw').value;
    if (!id || !pw) { $('lErr').textContent = 'Nhập tài khoản và mật khẩu.'; return; }
    const u = db.users.find(x => x.role === role && x.id.toLowerCase() === id.toLowerCase() && x.pass === pw);
    if (!u) { $('lErr').textContent = 'Sai tài khoản hoặc mật khẩu.'; $('lPw').value = ''; $('lPw').focus(); return; }
    setUser(u);
    location.href = 'trangchu.html';
  });
}

/* =====================================================
   TRANG CHỦ
   ===================================================== */
function initHome(user) {
  $('hello').textContent = 'Xin chào, ' + user.name + '.';
  const open = db.loans.filter(l => !l.tra);
  if (user.role === 'thuthu') {
    const overdue = open.filter(loan => loan.han < todayISO()).sort((a, b) => a.han.localeCompare(b.han));
    $('metricBooks').textContent = db.books.length;
    $('metricShelves').textContent = db.shelves.length;
    $('metricOpenLoans').textContent = open.length;
    $('metricOverdue').textContent = overdue.length;
    $('overdueCount').textContent = overdue.length;

    $('librarianSearch').addEventListener('submit', e => {
      e.preventDefault();
      const query = $('librarianQuery').value.trim();
      if (!query) return;
      const normalized = query.toLowerCase();
      const student = db.users.find(item => item.role === 'sinhvien' &&
        (item.id.toLowerCase().includes(normalized) || item.name.toLowerCase().includes(normalized)));
      location.href = student
        ? 'muonsach.html?q=' + encodeURIComponent(student.id)
        : 'quanlysach.html?q=' + encodeURIComponent(query);
    });

    $('overdueLoans').innerHTML = overdue.length ? overdue.slice(0, 4).map(loan => {
      const book = db.books.find(item => item.ma === loan.ma);
      return '<article class="overdue-entry"><div><strong>' + esc(loan.ten) + '</strong><span>' + esc(loan.sv) + '</span>' +
        '<small>' + esc(book ? book.ten : loan.ma) + ' · Hạn ' + fmt(loan.han) + '</small></div>' +
        '<a href="muonsach.html?q=' + encodeURIComponent(loan.sv) + '&action=return#lReturn">Nhận trả</a></article>';
    }).join('') : '<div class="dashboard-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Không có sách quá hạn.</span></div>';

    const recent = db.loans.slice().sort((a, b) => b.muon.localeCompare(a.muon)).slice(0, 5);
    $('recentLoans').innerHTML = recent.length ? recent.map(loan => {
      const book = db.books.find(item => item.ma === loan.ma);
      const label = loan.tra ? 'Đã trả' : loan.han < todayISO() ? 'Quá hạn' : 'Đang mượn';
      const tag = loan.tra ? 'returned' : loan.han < todayISO() ? 'overdue' : 'active';
      return '<article class="recent-loan"><div class="recent-student"><strong>' + esc(loan.ten) + '</strong><small>' + esc(loan.sv) + '</small></div>' +
        '<div class="recent-book"><span>' + esc(book ? book.ten : loan.ma) + '</span><small>' + fmt(loan.muon) + '</small></div>' +
        '<span class="recent-status ' + tag + '">' + label + '</span></article>';
    }).join('') : '<div class="dashboard-empty"><i class="bi bi-journal" aria-hidden="true"></i><span>Chưa có lượt mượn nào.</span></div>';

    $('shelfStatus').innerHTML = db.shelves.length ? db.shelves.map(shelf => {
      const count = db.books.filter(book => book.tl === shelf.tl).length;
      const percent = shelf.cap ? Math.min(100, Math.round(count * 100 / shelf.cap)) : 0;
      return '<a class="shelf-status" href="kesach.html"><span class="shelf-status-heading"><strong>Kệ ' + esc(shelf.ma) +
        '</strong><small>' + count + ' / ' + shelf.cap + ' cuốn</small></span><span class="shelf-status-category">' + esc(shelf.tl) +
        ' · Tầng ' + shelf.tang + '</span><span class="shelf-progress"><i style="width:' + percent + '%"></i></span></a>';
    }).join('') : '<div class="dashboard-empty"><span>Chưa có dữ liệu kệ.</span></div>';
    return;
  }

  const mine = open.filter(l => l.sv.toLowerCase() === user.id.toLowerCase()).sort((a, b) => a.han.localeCompare(b.han));
  const late = mine.filter(l => l.han < todayISO()).length;

  $('homeSearch').addEventListener('submit', e => {
    e.preventDefault();
    const query = $('homeQuery').value.trim();
    location.href = 'quanlysach.html' + (query ? '?q=' + encodeURIComponent(query) : '');
  });

  $('homeCategories').innerHTML = THELOAI.map(category =>
    '<a class="category-link" href="quanlysach.html?category=' + encodeURIComponent(category) + '">' + esc(category) + '</a>'
  ).join('');

  const recentBooks = db.books.slice(-4).reverse();
  $('homeNewBooks').innerHTML = recentBooks.length ? recentBooks.map(book =>
    '<a class="home-book" href="quanlysach.html?q=' + encodeURIComponent(book.ten) + '">' +
    '<span class="home-book-art"><img src="' + esc(coverSrc(book.img)) + '" alt="Bìa ' + esc(book.ten) + '"></span>' +
    '<span class="home-book-category">' + esc(book.tl) + '</span>' +
    '<strong>' + esc(book.ten) + '</strong>' +
    '<span class="home-book-meta">' + esc(book.tg) + ' · ' + book.nam + '</span></a>'
  ).join('') : '<p class="home-empty">Chưa có sách trong danh mục.</p>';

  $('homeLoans').innerHTML = mine.length ?
    '<div class="loan-summary"><strong>' + mine.length + '</strong><span>cuốn đang mượn</span><span class="loan-overdue">' + (late ? late + ' quá hạn' : 'Không có sách quá hạn') + '</span></div>' +
    '<ul class="home-loan-list">' + mine.map(loan => {
      const book = db.books.find(item => item.ma === loan.ma);
      const isLate = loan.han < todayISO();
      return '<li><a href="muonsach.html"><span class="home-loan-title">' + esc(book ? book.ten : loan.ma) + '</span>' +
        '<span class="home-loan-due">' + (isLate ? 'Quá hạn · ' : 'Hạn trả · ') + fmt(loan.han) + '</span>' +
        '<span class="loan-indicator' + (isLate ? ' is-late' : '') + '" aria-label="' + (isLate ? 'Quá hạn' : 'Đang mượn') + '"></span></a></li>';
    }).join('') + '</ul>' :
    '<div class="loan-empty"><i class="bi bi-journal-bookmark" aria-hidden="true"></i><p>Bạn chưa mượn sách nào.</p><a href="quanlysach.html">Tìm sách <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>';

  $('homeShelves').innerHTML = db.shelves.length ? db.shelves.map(shelf =>
    '<a class="shelf-slot" href="kesach.html"><span class="shelf-code">' + esc(shelf.ma) + '</span>' +
    '<span class="shelf-category">' + esc(shelf.tl) + '</span>' +
    '<span class="shelf-detail">Tầng ' + shelf.tang + ' <span>·</span> ' + shelf.cap + ' chỗ</span></a>'
  ).join('') : '<p class="home-empty">Chưa có thông tin kệ sách.</p>';
}

/* =====================================================
   QUẢN LÝ SÁCH (quanlysach.html)
   ===================================================== */
function initBooks(user) {
  const lib = user.role === 'thuthu';
  const params = new URLSearchParams(location.search);
  let selBook = null, bookData = '';

  function bookImgValue() { return bookData || $('bImg').value.trim(); }
  function setPreview() { const im = $('bCover'); delete im.dataset.fb; im.src = coverSrc(bookImgValue()); }
  function updateVitri() { $('bVt').value = shelfText($('bTl').value); }

  function bookForm() {
    return {
      ma: $('bMa').value.trim(), ten: $('bTen').value.trim(), tl: $('bTl').value, nxb: $('bNxb').value.trim(),
      tg: $('bTg').value.trim(), nam: Number($('bNam').value), tb: Number($('bTb').value), img: bookImgValue()
    };
  }
  function checkBook(b) {
    if (!b.ma) return 'Nhập mã sách.';
    if (!b.ten) return 'Nhập tên sách.';
    if (!Number.isInteger(b.nam) || b.nam < 1900 || b.nam > new Date().getFullYear()) return 'Năm xuất bản không hợp lệ.';
    if (!Number.isInteger(b.tb) || b.tb < 0) return 'Số lần tái bản phải là số nguyên từ 0 trở lên.';
    return '';
  }
  function clearBook() {
    selBook = null; bookData = '';
    ['bMa', 'bTen', 'bNxb', 'bTg', 'bNam', 'bImg'].forEach(i => $(i).value = '');
    $('bTb').value = '0'; $('bFile').value = ''; $('bMa').readOnly = false;
    setPreview(); updateVitri(); renderBooks();
  }

  function renderBooks() {
    if (lib) {
      fillSelect($('bTl'), THELOAI.map(t => ({ v: t, t: t })), true);
      $('nxbList').innerHTML = [...new Set(db.books.map(b => b.nxb).filter(Boolean))]
        .map(n => '<option value="' + esc(n) + '">').join('');
      updateVitri();
    }
    fillSelect($('bCategory'), [{ v: '', t: 'Tất cả thể loại' }].concat(THELOAI.map(t => ({ v: t, t: t }))), true);
    const q = $('bFind').value.trim().toLowerCase();
    const category = $('bCategory').value;
    const list = db.books.filter(b =>
      (!q || b.ten.toLowerCase().includes(q) || b.tg.toLowerCase().includes(q)) &&
      (!category || b.tl === category)
    );
    $('bBody').innerHTML = list.length ? list.map(b =>
      '<tr data-ma="' + esc(b.ma) + '" class="' + (b.ma === selBook ? 'sel' : '') + '">' +
      '<td><img class="thumb" src="' + esc(coverSrc(b.img)) + '" alt=""></td>' +
      '<td>' + esc(b.ma) + '</td><td>' + esc(b.ten) + '</td><td>' + esc(b.tl) + '</td><td>' + esc(b.tg) + '</td>' +
      '<td>' + b.nam + '</td><td>' + b.tb + '</td><td>' + esc(shelfText(b.tl)) + '</td>' +
      '<td>' + (activeLoan(b.ma) ? '<span class="tag done">Đang được mượn</span>' : '<span class="tag">Còn trên kệ</span>') + '</td></tr>'
    ).join('') : '<tr><td colspan="9" class="empty">Không có sách nào phù hợp.</td></tr>';
  }

  $('bFind').addEventListener('input', renderBooks);
  $('bCategory').addEventListener('change', renderBooks);

  if (lib) {
    $('bTl').addEventListener('change', updateVitri);
    $('bImg').addEventListener('input', () => { bookData = ''; $('bFile').value = ''; setPreview(); });
    $('bFile').addEventListener('change', e => {
      const f = e.target.files[0]; if (!f) return;
      if (f.size > 300 * 1024) { say('Ảnh bìa tối đa 300 KB.', true); e.target.value = ''; return; }
      const r = new FileReader();
      r.onload = () => { bookData = r.result; $('bImg').value = ''; setPreview(); };
      r.readAsDataURL(f);
    });

    $('bAdd').onclick = () => {
      const b = bookForm(), err = checkBook(b);
      if (err) return say(err, true);
      if (db.books.some(x => x.ma.toLowerCase() === b.ma.toLowerCase())) return say('Mã sách đã tồn tại.', true);
      db.books.push(b); save(); clearBook(); say('Đã thêm sách ' + b.ten + '.');
    };
    $('bEdit').onclick = () => {
      if (!selBook) return say('Chọn một sách trong bảng để sửa.', true);
      const b = bookForm(); b.ma = selBook;
      const err = checkBook(b);
      if (err) return say(err, true);
      db.books[db.books.findIndex(x => x.ma === selBook)] = b;
      save(); clearBook(); say('Đã cập nhật sách ' + b.ten + '.');
    };
    $('bDel').onclick = () => {
      if (!selBook) return say('Chọn một sách trong bảng để xóa.', true);
      if (activeLoan(selBook)) return say('Sách đang được mượn, chưa thể xóa.', true);
      const b = db.books.find(x => x.ma === selBook);
      if (!confirm('Xóa sách "' + b.ten + '"?')) return;
      db.books = db.books.filter(x => x.ma !== selBook); save(); clearBook(); say('Đã xóa sách.');
    };
    $('bClear').onclick = clearBook;

    $('bBody').addEventListener('click', e => {
      const tr = e.target.closest('tr[data-ma]'); if (!tr) return;
      const b = db.books.find(x => x.ma === tr.dataset.ma); if (!b) return;
      selBook = b.ma;
      bookData = (b.img && b.img.indexOf('data:') === 0) ? b.img : '';
      $('bMa').value = b.ma; $('bMa').readOnly = true; $('bTen').value = b.ten; $('bTl').value = b.tl;
      $('bNxb').value = b.nxb; $('bTg').value = b.tg; $('bNam').value = b.nam; $('bTb').value = b.tb;
      $('bImg').value = bookData ? '' : (b.img || '');
      setPreview(); updateVitri(); renderBooks();
    });
    setPreview();
  }
  $('bFind').value = params.get('q') || '';
  renderBooks();
  const category = params.get('category');
  if (THELOAI.includes(category)) {
    $('bCategory').value = category;
    renderBooks();
  }
}

/* =====================================================
   VỊ TRÍ KỆ SÁCH (kesach.html)
   ===================================================== */
function initShelves(user) {
  const lib = user.role === 'thuthu';
  let selShelf = null;

  function shelfForm() { return { ma: $('sMa').value.trim(), tl: $('sTl').value, tang: Number($('sTang').value), cap: Number($('sCap').value) }; }
  function checkShelf(s) {
    if (!s.ma) return 'Nhập mã kệ.';
    if (!Number.isInteger(s.tang) || s.tang < 1) return 'Tầng phải là số nguyên từ 1 trở lên.';
    if (!Number.isInteger(s.cap) || s.cap < 1) return 'Sức chứa phải là số nguyên từ 1 trở lên.';
    return '';
  }
  function clearShelf() {
    selShelf = null; $('sMa').value = ''; $('sTang').value = ''; $('sCap').value = '';
    $('sTl').disabled = false; renderShelves();
  }

  function renderShelves() {
    if (lib) fillSelect($('sTl'), THELOAI.map(t => ({ v: t, t: t })), true);
    $('sBody').innerHTML = db.shelves.length ? db.shelves.map((s, i) => {
      const n = db.books.filter(b => b.tl === s.tl).length, pct = Math.min(100, Math.round(n * 100 / s.cap));
      return '<tr data-i="' + i + '" class="' + (s === selShelf ? 'sel' : '') + '"><td>' + esc(s.ma) + '</td><td>' + esc(s.tl) +
        '</td><td>' + s.tang + '</td><td>' + n + ' / ' + s.cap + '<div class="meter"><i style="width:' + pct + '%"></i></div></td></tr>';
    }).join('') : '<tr><td colspan="4" class="empty">Chưa có kệ nào.</td></tr>';
  }

  if (lib) {
    $('sAdd').onclick = () => {
      const s = shelfForm(), err = checkShelf(s);
      if (err) return say(err, true);
      if (shelfOf(s.tl)) return say('Thể loại này đã có kệ. Chọn kệ trong bảng rồi bấm Sửa.', true);
      if (db.shelves.some(x => x.ma.toLowerCase() === s.ma.toLowerCase())) return say('Mã kệ đã tồn tại.', true);
      db.shelves.push(s); save(); clearShelf(); say('Đã thêm kệ ' + s.ma + '.');
    };
    $('sEdit').onclick = () => {
      if (!selShelf) return say('Chọn một kệ trong bảng để sửa.', true);
      const s = shelfForm(); s.tl = selShelf.tl;
      const err = checkShelf(s);
      if (err) return say(err, true);
      if (db.shelves.some(x => x !== selShelf && x.ma.toLowerCase() === s.ma.toLowerCase())) return say('Mã kệ đã tồn tại.', true);
      Object.assign(selShelf, s); save(); clearShelf(); say('Đã cập nhật kệ ' + s.ma + '.');
    };
    $('sDel').onclick = () => {
      if (!selShelf) return say('Chọn một kệ trong bảng để xóa.', true);
      if (!confirm('Xóa kệ ' + selShelf.ma + '?')) return;
      db.shelves = db.shelves.filter(x => x !== selShelf); save(); clearShelf(); say('Đã xóa kệ.');
    };
    $('sClear').onclick = clearShelf;
    $('sBody').addEventListener('click', e => {
      const tr = e.target.closest('tr[data-i]'); if (!tr) return;
      const s = db.shelves[Number(tr.dataset.i)]; selShelf = s;
      $('sTl').value = s.tl; $('sTl').disabled = true; $('sMa').value = s.ma; $('sTang').value = s.tang; $('sCap').value = s.cap;
      renderShelves();
    });
  }
  renderShelves();
}

/* =====================================================
   MƯỢN SÁCH (muonsach.html)
   ===================================================== */
function initLoans(user) {
  const lib = user.role === 'thuthu';
  const params = new URLSearchParams(location.search);
  let selLoan = null;

  function resetDates() { $('lMuon').value = todayISO(); $('lHan').value = addDays(todayISO(), 14); }
  function clearLoan() { selLoan = null; if (lib) { $('lSv').value = ''; $('lTen').value = ''; resetDates(); } renderLoans(); }
  function loanState(l) {
    if (l.tra) return '<span class="tag done">Đã trả ' + fmt(l.tra) + '</span>';
    if (l.han < todayISO()) return '<span class="tag late">Quá hạn</span>';
    return '<span class="tag">Đang mượn</span>';
  }

  function renderLoans() {
    if (lib) {
      fillSelect($('lSach'), db.books.filter(b => !activeLoan(b.ma)).map(b => ({ v: b.ma, t: b.ma + ' - ' + b.ten })), true);
      if (!$('lMuon').value) resetDates();
    }
    const query = lib ? $('lFind').value.trim().toLowerCase() : '';
    const visibleLoans = lib ? db.loans : db.loans.filter(l => l.sv.toLowerCase() === user.id.toLowerCase());
    const list = visibleLoans.filter(loan => {
      if (!query) return true;
      const book = db.books.find(item => item.ma === loan.ma);
      return [loan.sv, loan.ten, loan.ma, book ? book.ten : ''].some(value => value.toLowerCase().includes(query));
    });
    $('lBody').innerHTML = list.length ? list.map(l => {
      const b = db.books.find(x => x.ma === l.ma);
      return '<tr data-i="' + db.loans.indexOf(l) + '" class="' + (l === selLoan ? 'sel' : '') + '"><td>' + esc(l.sv) + '</td><td>' + esc(l.ten) +
        '</td><td>' + esc(b ? b.ten : l.ma) + '</td><td>' + fmt(l.muon) + '</td><td>' + fmt(l.han) + '</td><td>' + loanState(l) + '</td></tr>';
    }).join('') : '<tr><td colspan="6" class="empty">' + (query ? 'Không tìm thấy lượt mượn phù hợp.' : lib ? 'Chưa có lượt mượn nào.' : 'Bạn chưa mượn cuốn sách nào.') + '</td></tr>';
  }

  if (lib) {
    $('lFind').value = params.get('q') || '';
    $('lFind').addEventListener('input', renderLoans);
    $('lMuon').addEventListener('change', () => { if ($('lMuon').value) $('lHan').value = addDays($('lMuon').value, 14); });
    $('lAdd').onclick = () => {
      const sv = $('lSv').value.trim(), ten = $('lTen').value.trim(), ma = $('lSach').value, muon = $('lMuon').value, han = $('lHan').value;
      if (!sv) return say('Nhập mã sinh viên.', true);
      if (!ten) return say('Nhập họ tên sinh viên.', true);
      if (!ma) return say('Không có sách nào còn trên kệ để cho mượn.', true);
      if (!muon || !han) return say('Chọn ngày mượn và hạn trả.', true);
      if (han < muon) return say('Hạn trả phải sau ngày mượn.', true);
      db.loans.push({ sv, ten, ma, muon, han, tra: null }); save(); clearLoan();
      say('Đã cho ' + ten + ' mượn sách ' + db.books.find(b => b.ma === ma).ten + '.');
    };
    $('lReturn').onclick = () => {
      if (!selLoan) return say('Chọn một dòng trong bảng để trả sách.', true);
      if (selLoan.tra) return say('Sách này đã được trả.', true);
      selLoan.tra = todayISO(); save(); clearLoan(); say('Đã ghi nhận trả sách.');
    };
    $('lClear').onclick = clearLoan;
    $('lBody').addEventListener('click', e => {
      const tr = e.target.closest('tr[data-i]'); if (!tr) return;
      selLoan = db.loans[Number(tr.dataset.i)]; renderLoans();
    });
    if (params.get('action') === 'return') {
      const query = (params.get('q') || '').toLowerCase();
      const candidates = db.loans.filter(loan => !loan.tra && (!query || loan.sv.toLowerCase().includes(query) || loan.ten.toLowerCase().includes(query)))
        .sort((a, b) => Number(b.han < todayISO()) - Number(a.han < todayISO()) || a.han.localeCompare(b.han));
      selLoan = candidates[0] || null;
    }
  }
  renderLoans();
}

/* =====================================================
   KHỞI ĐỘNG: mỗi trang HTML khai báo data-page ở thẻ body
   ===================================================== */
function main() {
  const page = document.body.dataset.page;
  if (page === 'login') { initLogin(); return; }

  const user = getUser();
  if (!user) { location.replace('index.html'); return; }   // chưa đăng nhập thì quay về trang đăng nhập

  renderShell(user, page);
  applyRole(user);
  const init = { home: initHome, books: initBooks, shelves: initShelves, loans: initLoans }[page];
  if (init) init(user);
}
main();
