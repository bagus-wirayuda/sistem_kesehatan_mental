const app = document.querySelector('#app');
const paths = {
  heart: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/><path d="M5 12h4l2-3 2 5 2-2h4"/>',
  arrow: '<path d="M4 12h15m-6-6 6 6-6 6"/>',
  shield: '<path d="M12 22s7-4 7-11V5l-7-3-7 3v6c0 7 7 11 7 11Z"/><path d="m9 12 2 2 4-4"/>',
  book: '<path d="M12 5v16M3 4c4-1 7 0 9 2 2-2 5-3 9-2v15c-4-1-7 0-9 2-2-2-5-3-9-2Z"/>',
  clipboard: '<rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h6"/>',
  chat: '<path d="M21 11.5a9 9 0 0 1-9 9 10 10 0 0 1-4-.9L3 21l1.4-4.7a9 9 0 1 1 16.6-4.8Z"/><path d="M8 11h8m-8 4h5"/>',
  grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'
};
const icon = name => `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name] || paths.clipboard}</svg>`;
const brand = () => `<a href="#/" class="brand"><span class="mark">${icon('heart')}</span>Ruang Pulih</a>`;
const link = (href, label, style = 'primary') => `<a class="button ${style}" href="#${href}">${label}</a>`;
const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const publicNav = [['/','Beranda'],['/informasi','Informasi'],['/pengetahuan','Pengetahuan'],['/berita','Berita']];
const roles = { mahasiswa:'Mahasiswa', admin:'Admin', pakar:'Pakar' };
const menus = {
  mahasiswa: [['dashboard','Dashboard','grid'],['skrining','Skrining mandiri','clipboard'],['riwayat','Riwayat skrining','clipboard'],['bantuan','Dukungan kampus','chat'],['pengaturan','Pengaturan','shield']],
  admin: [['dashboard','Dashboard','grid'],['laporan','Laporan','clipboard'],['data-master','Data master','book'],['pengguna','Pengguna','chat'],['riwayat','Riwayat aktivitas','clipboard'],['pengaturan','Pengaturan','shield']],
  pakar: [['dashboard','Dashboard','grid'],['basis','Basis pengetahuan','book'],['gejala','Gejala','clipboard'],['bobot','Bobot','clipboard'],['diagnosis','Diagnosis','heart'],['solusi','Solusi','chat'],['riwayat','Riwayat revisi','clipboard'],['pengaturan','Pengaturan','shield']]
};
const articles = {
  'stres-akademik':['Mengenali stres akademik','Kenali perubahan yang muncul saat tuntutan kuliah terasa berat.','Perubahan pada pola tidur, konsentrasi, atau energi bisa menjadi tanda bahwa kamu membutuhkan waktu untuk beristirahat atau berbicara dengan seseorang. Catat situasi yang terasa berat dan bawa catatan itu bila kamu ingin berdiskusi dengan konselor.'],
  'rutinitas-tidur':['Menjaga rutinitas tidur','Coba langkah kecil agar waktu istirahat lebih teratur.','Mulai dengan jam bangun yang konsisten. Jika memungkinkan, sisihkan waktu untuk beralih dari aktivitas kuliah ke rutinitas yang menenangkan sebelum tidur.'],
  'konseling-kampus':['Memulai percakapan dengan konselor','Apa yang bisa kamu siapkan sebelum konseling pertama.','Kamu bisa menulis hal yang ingin dibahas atau pertanyaan tentang kerahasiaan layanan. Hubungi bagian kemahasiswaan untuk menanyakan cara membuat janji dengan konselor kampus.']
};
const news = {
  'pekan-kesejahteraan':['Pekan Kesejahteraan Mahasiswa','Contoh agenda kampus · 12 Oktober 2026','Ilustrasi agenda berisi lokakarya manajemen stres dan sesi pengenalan layanan konseling. Jadwal ini adalah data demo.'],
  'ruang-cerita':['Ruang cerita mahasiswa','Contoh berita kampus · 5 Oktober 2026','Ilustrasi kegiatan kelompok kecil untuk membahas pengalaman beradaptasi dengan perkuliahan. Kegiatan ini adalah data demo.']
};
const tables = {
  'data-master': {columns:['Kode','Nama','Status'], rows:[['F01','Fakultas Teknik','Aktif'],['F02','Fakultas Ilmu Sosial','Aktif'],['F03','Fakultas Pendidikan','Aktif']]},
  pengguna:{columns:['ID','Nama demo','Peran','Status'],rows:[['U-102','Dina Putri','Mahasiswa','Aktif'],['U-103','Bima Aji','Pakar','Aktif'],['U-104','Nara Sari','Admin','Aktif']]},
  basis:{columns:['Kode','Aturan contoh','Versi','Status'],rows:[['R01','Keluhan tidur dan konsentrasi','0.1','Draf'],['R02','Keluhan terkait beban akademik','0.1','Perlu ditinjau']]},
  gejala:{columns:['Kode','Gejala','Status'],rows:[['G01','Kesulitan berkonsentrasi','Draf'],['G02','Perubahan pola tidur','Draf'],['G03','Rasa terbebani oleh tugas','Draf']]},
  bobot:{columns:['Kode','Gejala','Bobot contoh','Status'],rows:[['B01','G01','0,40','Draf'],['B02','G02','0,45','Draf'],['B03','G03','0,35','Draf']]},
  diagnosis:{columns:['Kode','Kategori untuk ditinjau','Status'],rows:[['D01','Keluhan terkait stres akademik','Draf'],['D02','Keluhan terkait tidur','Draf']]},
  solusi:{columns:['Kode','Rekomendasi','Status'],rows:[['S01','Berdiskusi dengan konselor kampus','Draf'],['S02','Mencatat pola keluhan','Draf']]}
};
const questions = [
  'Seberapa sering kamu merasa kewalahan menghadapi tuntutan kuliah?',
  'Seberapa sering kekhawatiran mengganggu aktivitas harianmu?',
  'Seberapa sering kamu sulit tidur atau merasa kurang beristirahat?',
  'Seberapa sering kamu merasa sulit berkonsentrasi?',
  'Seberapa sering kamu kehilangan minat pada aktivitas yang biasanya kamu nikmati?'
];
const options = ['Tidak pernah','Beberapa hari','Lebih dari separuh hari','Hampir setiap hari'];
const state = {step:0, answers:[], result:null, history:[], edits:{}, logs:[], names:{}, settings:{}};
const titles = {dashboard:'Dashboard', skrining:'Skrining mandiri', laporan:'Laporan skrining', riwayat:'Riwayat', bantuan:'Dukungan kampus', pengaturan:'Pengaturan akun'};
const tile = (symbol,title,desc,href,action='Selengkapnya') => `<article class="card"><span class="tileIcon">${icon(symbol)}</span><h3>${title}</h3><p>${desc}</p>${href ? `<a href="#${href}">${action} ${icon('arrow')}</a>` : ''}</article>`;
const header = route => `<header class="top"><div class="wrap">${brand()}<nav class="nav" aria-label="Navigasi utama">${publicNav.map(([path,label]) => `<a href="#${path}" ${route === path ? 'aria-current="page"' : ''}>${label}</a>`).join('')}</nav><div class="actions">${link('/masuk','Masuk','plain')}${link('/daftar','Daftar')}</div></div></header>`;
const footer = () => `<footer><div class="wrap"><p>Ruang Pulih · Kesehatan mental mahasiswa</p><p><a href="#/bantuan">Dukungan kampus</a> · <a href="#/informasi">Tentang skrining</a></p></div></footer>`;
function home() {
  return `<main id="main"><section class="hero"><div class="wrap"><div><div class="eyebrow">Kesehatan mental mahasiswa</div><h1>Kenali apa yang<br>kamu <span>rasakan.</span></h1><p>Luangkan waktu untuk memahami kondisi mentalmu, mengenali tanda awal, dan menemukan langkah yang bisa kamu ambil.</p><div class="actions">${link('/mahasiswa/skrining',`Mulai skrining ${icon('arrow')}`)}${link('/informasi','Cara kerja','secondary')}</div><div class="note">${icon('shield')} Jawaban demo hanya digunakan selama halaman terbuka</div></div><div class="photo"><img src="assets/mahasiswa.webp" alt="Mahasiswa menulis di perpustakaan kampus" width="600" height="435"><div class="glass"><span class="tileIcon">${icon('heart')}</span><div><strong>Skrining mandiri</strong><small>5 pertanyaan · sekitar 2 menit</small></div></div></div></div></section>
  <section class="section"><div class="wrap"><h2>Pilih langkah pertamamu</h2><p class="intro">Mulai dari hal yang paling kamu butuhkan hari ini.</p><div class="grid">
  ${tile('clipboard','Cek kondisimu','Jawab pertanyaan singkat seputar pengalamanmu dalam dua minggu terakhir.','/mahasiswa/skrining','Mulai skrining')}
  ${tile('book','Pahami gejalanya','Baca tentang stres akademik, kebiasaan tidur, dan cara mencari bantuan.','/pengetahuan','Baca panduan')}
  ${tile('chat','Temukan dukungan','Cari tahu cara menghubungi layanan konseling di kampusmu.','/bantuan','Lihat dukungan')}
  </div></div></section><section class="section band"><div class="wrap"><div class="between"><div><h2>Kabar kampus</h2><p>Contoh agenda dan kegiatan kesejahteraan mahasiswa.</p></div>${link('/berita','Lihat berita','secondary')}</div></div></section></main>`;
}
function help() {
  return `<section class="panel reading"><h2>Layanan konseling kampus</h2><p>Hubungi bagian kemahasiswaan untuk meminta informasi tentang jadwal konseling, cara membuat janji, dan kerahasiaan layanan.</p><h2>Saat butuh bantuan segera</h2><p>Jika kamu merasa keselamatanmu terancam, hubungi orang yang kamu percaya dan cari bantuan langsung ke IGD terdekat atau layanan darurat setempat.</p></section>`;
}
function publicPage(route) {
  if (route === '/') return home();
  const [, page, slug] = route.split('/');
  const data = page === 'berita' ? news : articles;
  let title, description, body;
  if (page === 'informasi') {
    title = 'Tentang skrining mandiri';
    description = 'Kenali alurnya sebelum menjawab pertanyaan.';
    body = `<div class="grid">${tile('clipboard','Jawab 5 pertanyaan','Pilih frekuensi yang paling sesuai dengan pengalamanmu selama dua minggu terakhir.')}${tile('heart','Baca ringkasan','Lihat jawaban dan saran berdasarkan contoh alur skrining ini.')}${tile('chat','Tentukan langkah','Pertimbangkan bantuan dari orang tepercaya atau konselor kampus.')}</div><section class="panel reading"><details><summary>Apakah hasil skrining merupakan diagnosis?</summary><p>Skrining demo memberikan ringkasan jawaban. Diagnosis memerlukan asesmen oleh tenaga profesional.</p></details><details><summary>Bagaimana jawaban saya digunakan?</summary><p>Jawaban demo berada di memori halaman. Muat ulang halaman untuk menghapus sesi demo.</p></details>${link('/mahasiswa/skrining','Mulai skrining')}</section>`;
  } else if (page === 'pengetahuan' || page === 'berita') {
    title = page === 'berita' ? 'Berita kampus' : 'Pusat pengetahuan';
    description = page === 'berita' ? 'Contoh berita dan agenda kesejahteraan mahasiswa.' : 'Panduan singkat tentang kesehatan mental dalam keseharian mahasiswa.';
    if (slug && data[slug]) {
      const [name, intro, content] = data[slug];
      title = name;
      description = intro;
      body = `<div class="panel reading"><p>${content}</p><a class="textlink" href="#/${page}">Kembali</a></div>`;
    } else {
      body = `<div class="grid">${Object.entries(data).map(([id,[name,intro]]) => tile('book',name,intro,`/${page}/${id}`,'Baca')).join('')}</div>`;
    }
  } else if (page === 'bantuan') {
    title = 'Dukungan kampus';
    description = 'Temukan langkah untuk menghubungi orang yang bisa membantu.';
    body = help();
  } else if (page === 'masuk' || page === 'daftar') {
    const register = page === 'daftar';
    return `<main id="main" class="page"><div class="wrap"><div class="auth"><h1>${register ? 'Daftar sebagai mahasiswa' : 'Masuk ke Ruang Pulih'}</h1><p class="intro">Gunakan akun contoh untuk menjelajahi prototipe.</p><form id="auth" class="panel" data-register="${register}"><div class="fields">${register ? '<label>Nama tampilan<input name="name" maxlength="60" placeholder="Contoh Mahasiswa" required></label>' : ''}<label>Email contoh<input name="email" type="email" value="demo@example.com" required></label>${register ? '' : `<label>Peran demo<select name="role">${Object.entries(roles).map(([key,value]) => `<option value="${key}">${value}</option>`).join('')}</select></label>`}</div><button class="button primary" type="submit">${register ? 'Buat akun demo' : 'Masuk demo'}</button><small>Formulir demo tanpa kata sandi. Gunakan data contoh.</small><a class="textlink" href="#/${register ? 'masuk' : 'daftar'}">${register ? 'Sudah pernah mencoba? Masuk' : 'Coba pendaftaran mahasiswa'}</a></form></div></div></main>`;
  } else {
    title = 'Halaman tidak ditemukan';
    description = 'Pilih menu untuk kembali menjelajahi Ruang Pulih.';
    body = link('/','Kembali ke beranda');
  }
  return `<main id="main" class="page"><div class="wrap"><h1>${title}</h1><p class="intro">${description}</p>${body}</div></main>`;
}
function table(columns, rows) {
  return `<div class="tablewrap"><table><thead><tr>${columns.map(label => `<th scope="col">${label}</th>`).join('')}</tr></thead><tbody>${rows.map(row => `<tr>${row.map((value,index) => `<td>${columns[index] === 'Status' ? `<span class="badge">${escape(value)}</span>` : escape(value)}</td>`).join('')}</tr>`).join('') || `<tr><td colspan="${columns.length}">Belum ada data.</td></tr>`}</tbody></table></div>`;
}
const stats = values => `<div class="grid">${values.map(([label,value,description]) => `<section class="card"><p>${label}</p><div class="stat">${value}</div><p>${description}</p></section>`).join('')}</div>`;
const activityChart = () => {
  const days = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
  const counts = [8,12,10,16,13,7,5];
  return `<section class="panel"><div class="between"><h2>Skrining per hari</h2><span class="badge">Data contoh</span></div><div class="chart">${days.map((day,i) => `<div class="bar"><b>${counts[i]}</b><i style="height:${counts[i]*5}px" aria-hidden="true"></i><span>${day}</span></div>`).join('')}</div></section>`;
};
const history = () => `<section class="panel"><h2>Skrining sesi ini</h2>${table(['Tanggal','Ringkasan','Jawaban terisi'],state.history.map(item => [item.date,item.title,questions.length]))}</section>`;
function dashboard(role) {
  if (role === 'mahasiswa') {
    return `<section class="panel welcome"><h2>Selamat datang, ${escape(state.names.mahasiswa || 'Mahasiswa')}</h2><p>Luangkan waktu sejenak untuk memeriksa bagaimana perasaanmu.</p>${link('/mahasiswa/skrining',`Mulai skrining ${icon('arrow')}`)}</section><div class="grid">${tile('clipboard','Riwayat skrining','Lihat ringkasan skrining yang kamu selesaikan di sesi ini.','/mahasiswa/riwayat')}${tile('book','Pusat pengetahuan','Baca panduan tentang pengalaman yang umum di masa kuliah.','/pengetahuan')}${tile('chat','Dukungan kampus','Cari tahu cara menjadwalkan konseling.','/mahasiswa/bantuan')}</div>`;
  }
  if (role === 'admin') {
    return `${stats([['Skrining demo','71','Dalam 7 hari'],['Mahasiswa demo','48','Akun aktif'],['Pakar demo','3','Akun aktif']])}${activityChart()}`;
  }
  return `${stats([['Aturan',rowsFor('basis').length,'Contoh basis pengetahuan'],['Gejala',rowsFor('gejala').length,'Entri pada katalog'],['Rekomendasi',rowsFor('solusi').length,'Entri pada katalog']])}<section class="panel"><h2>Basis pengetahuan</h2><p>Kelola aturan, gejala, bobot, kategori diagnosis, dan rekomendasi dalam sesi demo.</p><a class="textlink" href="#/pakar/basis">Buka basis pengetahuan ${icon('arrow')}</a></section>`;
}
function screening() {
  if (state.result) {
    const {title, recommendations} = state.result;
    return `<section class="panel screen"><span class="badge">Hasil simulasi skrining</span><h2 style="margin:12px 0 8px">${title}</h2><p>Ringkasan ini berasal dari frekuensi yang kamu pilih. Pertanyaan dan aturan masih berupa contoh. Diagnosis memerlukan asesmen profesional.</p><h3 style="margin-top:18px">Langkah yang bisa kamu coba</h3><ul class="result-list">${recommendations.map(item => `<li>${item}</li>`).join('')}</ul><details><summary>Lihat ringkasan jawaban</summary>${table(['Pertanyaan','Jawaban'],questions.map((question,i) => [question,options[state.answers[i]]]))}</details><div class="actions">${link('/mahasiswa/bantuan','Lihat dukungan kampus')}<button class="button secondary" type="button" data-action="restart">Ulangi skrining</button></div></section>`;
  }
  const i = state.step;
  return `<form id="screen" class="panel screen"><span class="muted">Pertanyaan ${i+1} dari ${questions.length}</span><progress value="${i+1}" max="${questions.length}" aria-label="Posisi pertanyaan"></progress><p>Pikirkan pengalamanmu selama <strong>dua minggu terakhir</strong>.</p><fieldset><legend>${questions[i]}</legend>${options.map((option,index) => `<label class="answer"><input type="radio" name="answer" value="${index}" required ${state.answers[i] === index ? 'checked' : ''}>${option}</label>`).join('')}</fieldset><div class="between"><button type="button" class="button secondary" data-action="back" ${i === 0 ? 'disabled' : ''}>Kembali</button><button class="button primary" type="submit">${i+1 === questions.length ? 'Lihat hasil' : 'Lanjut'} ${icon('arrow')}</button></div></form>`;
}
function rowsFor(page) { return state.edits[page] || tables[page].rows; }
function manage(page) {
  const {columns} = tables[page];
  const rows = rowsFor(page);
  return `<section class="panel"><div class="between"><h2>Daftar entri</h2><button class="button primary" data-action="new">Tambah entri</button></div><div class="fields"><label>Cari entri<input id="search" type="search" placeholder="Cari berdasarkan isi tabel"></label></div><div id="records">${records(columns, rows)}</div></section><dialog id="editor"></dialog>`;
}
function records(columns, rows, query = '') {
  const values = rows.map((row, i) => ({row, i})).filter(({row}) => row.join(' ').toLowerCase().includes(query));
  return `<div class="tablewrap"><table><thead><tr>${columns.map(column => `<th scope="col">${column}</th>`).join('')}<th scope="col">Aksi</th></tr></thead><tbody>${values.map(({row,i}) => `<tr>${row.map(value => `<td>${escape(value)}</td>`).join('')}<td><button class="button plain" data-action="edit" data-index="${i}" aria-label="Edit ${escape(row[0])}">Edit</button></td></tr>`).join('') || `<tr><td colspan="${columns.length+1}">Entri tidak ditemukan.</td></tr>`}</tbody></table></div>`;
}
function workspace(role, page) {
  const entry = menus[role].find(item => item[0] === page);
  const title = entry ? (titles[page] && page !== 'riwayat' ? titles[page] : entry[1]) : 'Halaman tidak ditemukan';
  let body = link(`/${role}/dashboard`,'Kembali ke dashboard');
  if (entry) {
    if (page === 'dashboard') body = dashboard(role);
    if (page === 'bantuan') body = help();
    if (page === 'skrining') body = screening();
    if (page === 'riwayat') body = role === 'mahasiswa' ? history() : `<section class="panel"><h2>Perubahan sesi ini</h2>${table(['Waktu','Aktivitas','Kode'],state.logs.filter(log => log.role === role).map(log => log.row))}</section>`;
    if (page === 'laporan') body = `${activityChart()}<section class="panel"><div class="between"><h2>Ringkasan mingguan</h2><button class="button secondary" data-action="download">Unduh CSV contoh</button></div>${table(['Periode','Skrining selesai'],[['19–25 Oktober 2026',71],['12–18 Oktober 2026',63],['5–11 Oktober 2026',56]])}</section>`;
    if (tables[page]) body = manage(page);
    if (page === 'pengaturan') body = `<form id="settings" class="panel screen"><h2>Profil demo</h2><div class="fields"><label>Nama tampilan<input name="name" value="${escape(state.names[role] || roles[role])}" maxlength="60" required></label><label>Tampilkan penanda mode demo<select name="summary"><option value="ya">Tampilkan</option><option value="tidak" ${state.settings[role] === 'tidak' ? 'selected' : ''}>Sembunyikan</option></select></label></div><button class="button primary" type="submit">Simpan perubahan</button><p id="status" class="status" role="status"></p></form>`;
  }
  const description = page === 'skrining' ? 'Refleksi singkat tentang kondisi mentalmu.' : page === 'pengaturan' ? 'Kelola nama tampilan dan penanda mode demo.' : tables[page] ? 'Data contoh dapat ditambah dan diubah selama sesi demo.' : '';
  return `<div class="workspace"><aside class="side">${brand()}<small>Ruang ${roles[role].toLowerCase()}</small><nav aria-label="Menu ${roles[role]}">${menus[role].map(([key,label,symbol]) => `<a href="#/${role}/${key}" ${page === key ? 'aria-current="page"' : ''}>${icon(symbol)}${label}</a>`).join('')}</nav></aside><div><header class="worktop"><div>${state.settings[role] !== 'tidak' ? '<span class="badge">Mode demo</span>' : ''}</div><div class="actions"><select id="role" class="filter" aria-label="Ganti peran demo">${Object.entries(roles).map(([key,label]) => `<option value="${key}" ${key === role ? 'selected' : ''}>${label}</option>`).join('')}</select>${link('/','Keluar','plain')}</div></header><main class="workmain" id="main"><h1>${title}</h1><p class="intro">${description}</p>${body}</main></div></div>`;
}
function getRoute() {
  const route = location.hash.startsWith('#/') ? location.hash.slice(1) : '/';
  const [, role, page = 'dashboard'] = route.split('/');
  return {route, role, page};
}
function render() {
  const {route, role, page} = getRoute();
  app.innerHTML = Object.hasOwn(roles, role) ? workspace(role, page) : header(route) + publicPage(route) + footer();
}
window.addEventListener('hashchange', () => {
  if (location.hash === '#main') return;
  render();
  window.scrollTo(0,0);
});
document.querySelector('.skip').addEventListener('click', event => {
  event.preventDefault();
  const main = document.querySelector('#main');
  main.tabIndex = -1;
  main.focus();
});
app.addEventListener('change', event => {
  if (event.target.id === 'role' && Object.hasOwn(roles,event.target.value)) location.hash = `#/${event.target.value}/dashboard`;
});
app.addEventListener('input', event => {
  if (event.target.id !== 'search') return;
  const {page} = getRoute();
  document.querySelector('#records').innerHTML = records(tables[page].columns,rowsFor(page),event.target.value.trim().toLowerCase());
});
function refreshScreen() {
  render();
  const focus = document.querySelector('.screen legend, .screen h2');
  focus.tabIndex = -1;
  focus.focus();
}
app.addEventListener('submit', event => {
  event.preventDefault();
  const form = event.target;
  const values = new FormData(form);
  const {role,page} = getRoute();
  if (form.id === 'auth') {
    const target = form.dataset.register === 'true' ? 'mahasiswa' : values.get('role');
    if (values.get('name')) state.names.mahasiswa = values.get('name').trim();
    location.hash = `#/${target}/dashboard`;
  }
  if (form.id === 'settings') {
    state.names[role] = values.get('name').trim();
    state.settings[role] = values.get('summary');
    render();
    document.querySelector('#status').textContent = 'Perubahan disimpan untuk sesi ini.';
    document.querySelector('#settings button').focus();
  }
  if (form.id === 'screen') {
    state.answers[state.step] = Number(values.get('answer'));
    if (state.step < questions.length - 1) {
      state.step++;
    } else {
      const frequent = state.answers.some(answer => answer >= 2);
      state.result = {
        title: frequent ? 'Ada keluhan yang cukup sering muncul' : 'Keluhan yang dipilih muncul lebih jarang',
        recommendations: frequent ? ['Catat kapan keluhan muncul dan bagaimana pengaruhnya pada kegiatan kuliah.','Pertimbangkan membuat janji dengan konselor kampus untuk membahas keluhanmu.'] : ['Perhatikan perubahan dalam rutinitas tidur, energi, dan kegiatan yang kamu nikmati.','Hubungi konselor kampus jika keluhan mulai mengganggu keseharianmu.']
      };
      state.history.unshift({date:new Date().toLocaleDateString('id-ID'),title:state.result.title});
    }
    refreshScreen();
  }
  if (form.id === 'edit-entry') {
    const index = Number(form.dataset.index);
    const rows = rowsFor(page).map(row => [...row]);
    const row = tables[page].columns.map((_,i) => values.get(`field${i}`).trim());
    if (row.some(value => !value)) {
      form.querySelector('.status').textContent = 'Isi semua kolom.';
      return;
    }
    if (rows.some((item,i) => i !== index && item[0].toLowerCase() === row[0].toLowerCase())) {
      form.querySelector('.status').textContent = 'Kode atau ID sudah dipakai.';
      return;
    }
    if (index < 0) rows.push(row);
    else rows[index] = row;
    state.edits[page] = rows;
    state.logs.unshift({role,row:[new Date().toLocaleString('id-ID'),`${index < 0 ? 'Tambah' : 'Ubah'} entri ${menus[role].find(item => item[0] === page)[1]}`,row[0]]});
    render();
    document.querySelector('[data-action="new"]').focus();
  }
});
app.addEventListener('click', event => {
  const button = event.target.closest('[data-action]');
  if (!button) return;
  const {page} = getRoute();
  const {action,index} = button.dataset;
  if (action === 'back') { state.step--; refreshScreen(); }
  if (action === 'restart') {
    Object.assign(state,{step:0,answers:[],result:null});
    refreshScreen();
  }
  if (action === 'new' || action === 'edit') {
    const selected = action === 'new' ? -1 : Number(index);
    const row = rowsFor(page)[selected] || [];
    const editor = document.querySelector('#editor');
    editor.innerHTML = `<form id="edit-entry" data-index="${selected}"><h2>${selected < 0 ? 'Tambah entri' : 'Edit entri'}</h2><div class="fields">${tables[page].columns.map((label,i) => `<label>${label}<input name="field${i}" value="${escape(row[i])}" maxlength="120" required></label>`).join('')}</div><div class="actions"><button class="button primary" type="submit">Simpan</button><button class="button secondary" type="button" data-action="cancel">Batal</button></div><p class="status" role="status"></p></form>`;
    editor.showModal();
  }
  if (action === 'cancel') document.querySelector('#editor').close();
  if (action === 'download') {
    const content = 'Periode,Skrining selesai\n19–25 Oktober 2026,71\n12–18 Oktober 2026,63\n5–11 Oktober 2026,56\n';
    const url = URL.createObjectURL(new Blob([content],{type:'text/csv;charset=utf-8'}));
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = 'laporan-skrining-demo.csv';
    anchor.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
});
render();
