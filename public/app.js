const app = document.querySelector('#app');
const paths = {
  heart: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/><path d="M5 12h4l2-3 2 5 2-2h4"/>',
  arrow: '<path d="M4 12h15m-6-6 6 6-6 6"/>',
  shield: '<path d="M12 22s7-4 7-11V5l-7-3-7 3v6c0 7 7 11 7 11Z"/><path d="m9 12 2 2 4-4"/>',
  book: '<path d="M12 5v16M3 4c4-1 7 0 9 2 2-2 5-3 9-2v15c-4-1-7 0-9 2-2-2-5-3-9-2Z"/>',
  clipboard: '<rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h6"/>',
  chat: '<path d="M21 11.5a9 9 0 0 1-9 9 10 10 0 0 1-4-.9L3 21l1.4-4.7a9 9 0 1 1 16.6-4.8Z"/><path d="M8 11h8m-8 4h5"/>',
  user: '<circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/>',
  settings: '<path d="M4 7h16M4 17h16"/><circle cx="9" cy="7" r="2" fill="white"/><circle cx="15" cy="17" r="2" fill="white"/>',
  logout: '<path d="M11 4H5v16h6m1-8h9m-4-4 4 4-4 4"/>',
  grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'
};
const icon = name => `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name] || paths.clipboard}</svg>`;
const brand = () => `<a href="#/" class="brand"><img alt="" src="assets/ruang-pulih.svg?v=3" width="29" height="29">Ruang Pulih</a>`;
const link = (href, label, style = 'primary') => `<a class="button ${style}" href="#${href}">${label}</a>`;
const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const publicNav = [['/','Beranda'],['/informasi','Informasi'],['/pengetahuan','Pengetahuan'],['/berita','Berita']];
const roles = { mahasiswa:'Mahasiswa', admin:'Admin', pakar:'Pakar' };
const menus = {
  mahasiswa: [['dashboard','Dashboard','grid'],['skrining','Skrining mandiri','clipboard'],['riwayat','Riwayat skrining','clipboard'],['bantuan','Dukungan kampus','chat'],['pengaturan','Pengaturan','shield']],
  admin: [['dashboard','Dashboard','grid'],['laporan','Laporan','clipboard'],['data-master','Data master','book'],['pengguna','Pengguna','chat'],['konten','Artikel dan berita','book'],['riwayat','Riwayat aktivitas','clipboard'],['pengaturan','Pengaturan','shield']],
  pakar: [['dashboard','Dashboard','grid'],['basis','Basis pengetahuan','book'],['gejala','Gejala','clipboard'],['bobot','Bobot','clipboard'],['diagnosis','Diagnosis','heart'],['solusi','Saran khusus','chat'],['umum','Saran umum','book'],['konten','Artikel pengetahuan','book'],['riwayat','Riwayat revisi','clipboard'],['pengaturan','Pengaturan','shield']]
};
const tables = {
  konten:{columns:['Slug','Judul','Ringkasan','Isi','Rubrik']},
  'data-master': {columns:['Kode','Fakultas','Status']},
  pengguna:{columns:['ID','Nama','Peran','Status','Username']},
  basis:{columns:['Kesimpulan','Kondisi alternatif (IF)'],readonly:true},
  gejala:{columns:['Kode','Pernyataan','Kelompok']},
  bobot:{columns:['Bobot','Frekuensi'],readonly:true},
  diagnosis:{columns:['Kode','Normal','Ringan','Sedang','Berat','Sangat Berat']},
  solusi:{columns:['Kode','Saran edukatif','Kelompok','Tingkat']},
  umum:{columns:['Kode','Saran edukatif','Tingkat']}
};
let state = {step:0,answers:[],result:null,names:{},history:[],logs:[],tables:{}};
let questions=[], options=[], activeRole;
async function sync(action, payload={}) {
  const response = await fetch(action==='install'?'api.php?install=1':'api.php',action ? {
    method:'POST',headers:{'Content-Type':'application/json','X-CSRF':state.token},
    body:JSON.stringify({...payload,action})
  } : {});
  const data=await response.json();
  if(data.install) {
    state.token=data.token;
    state.install=true;
    throw Error('Basis data belum terhubung.');
  }
  if(!response.ok) throw Error(data.error);
  if(action==='logout') return;
  activeRole=data.user?.role;
  Object.assign(state,data,{names:{[activeRole]:data.user?.name}});
  questions=data.questions?.map(([code,text])=>code+' · '+text) || [];
  options=data.options || [];
  if(activeRole==='pakar') {
    const rules=state.tables.diagnosis;
    state.tables.diagnosis=state.tables.basis.map(([code])=>[code,...rules.filter(r=>r[0]===code).map(r=>r[3])]);
  }
}
let loginDestination = '';
const titles = {dashboard:'Dashboard', skrining:'Skrining mandiri', laporan:'Laporan skrining', riwayat:'Riwayat', bantuan:'Dukungan kampus', pengaturan:'Pengaturan akun'};
const tile = (symbol,title,desc,href,action='Selengkapnya') => `<article class="card"><span class="tileIcon">${icon(symbol)}</span><h3>${title}</h3><p>${desc}</p>${href ? `<a href="#${href}">${action} ${icon('arrow')}</a>` : ''}</article>`;
const header = route => `<header class="top"><div class="wrap">${brand()}<nav class="nav" aria-label="Navigasi utama">${publicNav.map(([path,label]) => `<a href="#${path}" ${route === path ? 'aria-current="page"' : ''}>${label}</a>`).join('')}</nav><div class="actions">${activeRole ? link('/'+activeRole+'/dashboard','Dashboard') : link('/masuk','Masuk','plain')+link('/daftar','Daftar')}</div></div></header>`;
const footer = () => `<footer><div class="wrap"><p>Ruang Pulih · Kesehatan mental mahasiswa</p><p><a href="#/bantuan">Dukungan kampus</a> · <a href="#/informasi">Tentang skrining</a></p></div></footer>`;
const moods=[
  ['Sedih','M15 32Q24 22 33 32','Coba kirim pesan singkat kepada seseorang yang membuatmu nyaman. Kamu boleh meminta ditemani tanpa menjelaskan semuanya.'],
  ['Cemas','M15 31Q19 26 23 30T33 29','Rasakan kaki menapak di lantai. Lihat sekeliling dan sebutkan tiga benda yang bisa kamu lihat.'],
  ['Biasa saja','M17 30H31','Ambil jeda sebentar. Perhatikan apakah kamu perlu minum, makan, atau beristirahat.'],
  ['Tenang','M15 27Q24 37 33 27','Apa yang membantumu merasa tenang? Sisihkan sedikit waktu untuk mengulanginya besok.'],
  ['Senang','M14 27H34Q24 44 14 27Z','Ingat satu hal kecil yang membuatmu senang hari ini. Kamu bisa membagikannya kepada teman.']
];
function face(i) {
  const [label,mouth]=moods[i];
  return `<button data-action="mood" data-index="${i}" aria-pressed="false"><svg viewBox="0 0 48 48" aria-hidden="true">
    <circle cx="24" cy="24" r="22" stroke="currentColor" stroke-width="2" fill="none"/>
    <g fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
    <path d="${i>2?'M12 20q4 -6 8 0M28 20q4 -6 8 0':'M16 18v3M32 18v3'}"/>
    <path d="${mouth}" fill="${i===4?'currentColor':'none'}"/></g></svg>${label}</button>`;
}
function home() {
  const articles=(state.posts||[]).filter(r=>r[4]==='pengetahuan').slice(0,3);
  return `<main id="main"><section class="screening-intro">
    <div class="wrap">
      <h1>Skrining kesehatan mental</h1>
      <p>Jawab 21 pertanyaan tentang dua minggu terakhir untuk mengenali tanda stres, depresi, dan kecemasan.</p>
      <div class="actions">${link('/mahasiswa/skrining',`Mulai skrining ${icon('arrow')}`)}${link('/informasi','Cara kerja','secondary')}</div>
      <small>${icon('shield')} Hasil pribadi · Bukan diagnosis medis</small>
    </div>
  </section>
  <section class="pulse wrap"><div><h2>Apa yang kamu rasakan hari ini?</h2><p>Pilihanmu tidak disimpan.</p></div>
    <div class="moods" role="group" aria-label="Suasana hati">${moods.map((_,i)=>face(i)).join('')}</div>
    <div id="reflection" role="status"></div>
  </section>
  ${articles.length?`<section class="library wrap"><div class="between"><h2>Bacaan</h2><a class="textlink" href="#/pengetahuan">Lihat semua ${icon('arrow')}</a></div>
    <div class="reading-list">${articles.map(([slug,title,intro])=>`<a href="#/pengetahuan/${encodeURIComponent(slug)}"><strong>${escape(title)}</strong><p>${escape(intro)}</p>${icon('arrow')}</a>`).join('')}</div></section>`:''}
  <section class="support"><div class="wrap between"><div><h2>Konseling kampus</h2><p>Cari tahu cara menghubungi konselor di kampusmu.</p></div>${link('/bantuan','Dukungan kampus','secondary')}</div></section>
  </main>`;
}
function help() {
  return `<section class="panel reading"><h2>Layanan konseling kampus</h2><p>Hubungi bagian kemahasiswaan untuk meminta informasi tentang jadwal konseling, cara membuat janji, dan kerahasiaan layanan.</p><h2>Saat butuh bantuan segera</h2><p>Jika kamu merasa keselamatanmu terancam, hubungi orang yang kamu percaya dan cari bantuan langsung ke IGD terdekat atau layanan darurat setempat.</p></section>`;
}
function publicPage(route) {
  if (route === '/') return home();
  const [, page, slug] = route.split('/');
  const data = Object.fromEntries((state.posts||[]).filter(r=>r[4]===page).map(([slug,...content])=>[slug,content.map(escape)]));
  let title, description, body;
  if (page === 'informasi') {
    title = 'Tentang skrining mandiri';
    description = 'Kenali alurnya sebelum menjawab pertanyaan.';
    body = `<div class="grid">${tile('clipboard','Jawab 21 pertanyaan','Pilih frekuensi yang paling sesuai dengan pengalamanmu selama dua minggu terakhir.')}${tile('heart','Baca ringkasan','Baca ringkasan jawaban dan saran tindak lanjut.')}${tile('chat','Tentukan langkah','Pertimbangkan bantuan dari orang tepercaya atau konselor kampus.')}</div><section class="panel reading"><details><summary>Apakah hasil skrining merupakan diagnosis?</summary><p>Hasil skrining merangkum jawaban yang kamu pilih. Diagnosis memerlukan asesmen oleh tenaga profesional.</p></details><details><summary>Bagaimana jawaban saya digunakan?</summary><p>Jawaban dan hasil disimpan dalam riwayat pribadi setelah kamu menyelesaikan skrining. Admin melihat jumlah skrining secara agregat.</p></details>${link('/mahasiswa/skrining','Mulai skrining')}</section>`;
  } else if (page === 'pengetahuan' || page === 'berita') {
    title = page === 'berita' ? 'Berita kampus' : 'Pusat pengetahuan';
    description = page === 'berita' ? 'Kegiatan dan informasi kesejahteraan mahasiswa.' : 'Panduan singkat tentang kesehatan mental dalam keseharian mahasiswa.';
    if (slug && Object.hasOwn(data,slug)) {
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
    return authPage(register);
  } else {
    title = 'Halaman tidak ditemukan';
    description = 'Pilih menu untuk kembali menjelajahi Ruang Pulih.';
    body = link('/','Kembali ke beranda');
  }
  return `<main id="main" class="page"><div class="wrap"><h1>${title}</h1><p class="intro">${description}</p>${body}</div></main>`;
}
function authPage(register) {
  const form = register
    ? `<label>Nama lengkap<input name="name" autocomplete="name" maxlength="60" required></label><label>Fakultas (opsional)<select name="faculty"><option value="">Tidak dipilih</option>${state.faculties.map(([code,label])=>`<option value="${escape(code)}">${escape(label)}</option>`).join('')}</select></label><label>Username<input name="username" autocomplete="username" maxlength="60" required></label><label>Kata sandi<input name="password" type="password" autocomplete="new-password" minlength="8" required></label>`
    : `<label>Username<input name="username" autocomplete="username" required></label><label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label>`;
  return `<main id="main" class="page"><div class="wrap"><div class="auth">
    <h1>${register ? 'Daftar sebagai mahasiswa' : 'Masuk ke Ruang Pulih'}</h1>
    <p class="intro">${register ? 'Buat akun untuk menyimpan hasil skriningmu.' : 'Gunakan username dan kata sandi akunmu.'}</p>
    <form id="auth" class="panel" data-register="${register}">
      <div class="fields">${form}</div>
      <button class="button primary" type="submit">${register ? 'Buat akun' : 'Masuk'}</button>
      <p id="auth-status" class="status" role="status"></p>
      <small>${register ? 'Gunakan kata sandi minimal 8 karakter.' : 'Keluar dari akun setelah menggunakan perangkat bersama.'}</small>
      <a class="textlink" href="#/${register ? 'masuk' : 'daftar'}">${register ? 'Sudah punya akun? Masuk' : 'Daftar sebagai mahasiswa'}</a>
    </form></div></div></main>`;
}
function accountMenu(role) {
  return `<div class="account"><button type="button" class="avatar" aria-label="Menu profil" aria-expanded="false" aria-controls="account-menu" data-action="account">${icon('user')}</button><div class="account-popover" id="account-menu"><div class="account-heading"><strong>${escape(state.names[role] || roles[role])}</strong><small>${roles[role]}</small></div><a href="#/${role}/profil">${icon('user')} Profil</a><a href="#/${role}/pengaturan">${icon('settings')} Pengaturan</a><button type="button" data-action="logout">${icon('logout')} Keluar</button></div></div>`;
}
function table(columns, rows) {
  return `<div class="tablewrap"><table><thead><tr>${columns.map(label => `<th scope="col">${label}</th>`).join('')}</tr></thead><tbody>${rows.map(row => `<tr>${row.map((value,index) => `<td>${columns[index] === 'Status' ? `<span class="badge">${escape(value)}</span>` : escape(value)}</td>`).join('')}</tr>`).join('') || `<tr><td colspan="${columns.length}">Belum ada data.</td></tr>`}</tbody></table></div>`;
}
const stats = values => `<div class="grid">${values.map(([label,value,description]) => `<section class="card"><p>${label}</p><div class="stat">${value}</div><p>${description}</p></section>`).join('')}</div>`;
const activityChart = () => {
  const days = state.daily.map(row=>row[0]);
  const counts = state.daily.map(row=>row[1]);
  return `<section class="panel"><div class="between"><h2>Skrining per hari</h2><span class="badge">7 hari</span></div><div class="chart">${days.map((day,i) => `<div class="bar"><b>${counts[i]}</b><i style="height:${counts[i]*85/Math.max(1,...counts)}px" aria-hidden="true"></i><span>${day}</span></div>`).join('')}</div></section>`;
};
function report(item) {
  const {kb,results,answers}=item;
  return `<p>Hasil ini membantu kamu memahami pola keluhan, bukan diagnosis. Diagnosis hanya dapat ditetapkan oleh tenaga profesional.</p>
    <div class="grid">${results.map(r=>`<article class="card"><span class="badge">${escape(r.group)} · ${escape(r.level)}</span>
    <h3>${escape(r.name)}</h3><div class="stat">${r.score} <small>/ 42</small></div><progress value="${r.score}" max="42" aria-label="Skor ${escape(r.name)}"></progress><p>${escape(r.tip||r.advice)}</p>${r.tip?`<p class="general">${escape(r.advice)}</p>`:''}
    <details><summary>Perhitungan</summary><p>2 × (${Object.values(r.weights).join(' + ')}) = ${r.score}</p>${r.minimum!==undefined?`<p>Rentang ${escape(r.level)} · ${r.minimum}–${r.maximum}</p>`:''}
    <p>Gejala dengan bobot positif<br>${escape(r.matched.join(', ')||'Tidak ada')}</p></details></article>`).join('')}</div>
    <p class="notice">Jika kamu merasa tidak aman atau terpikir untuk menyakiti diri, segera hubungi orang tepercaya dan cari bantuan di IGD terdekat atau layanan darurat setempat.</p>
    <details><summary>Lihat 21 jawaban</summary>${table(['Gejala','Kelompok','Jawaban'],kb.questions.map(([code,q,g],i)=>[code+' · '+q,g,kb.options[answers[i]][1]]))}</details>`;
}
const history = () => `<section class="panel"><h2>Riwayat pribadi</h2>${state.history.map(item=>`<details><summary>${escape(item.date)} UTC · ${item.results.map(r=>escape(r.name)+' '+r.score).join(' · ')}</summary>${report(item)}</details>`).join('') || '<p>Belum ada skrining.</p>'}</section>`;
function dashboard(role) {
  if (role === 'mahasiswa') {
    const recent=state.history[0];
    const latest=recent?`<section class="panel latest"><div class="between"><h2>Hasil terakhir</h2><a href="#/mahasiswa/riwayat">${escape(recent.date)} UTC ${icon('arrow')}</a></div>
      <div class="grid">${recent.results.map(r=>`<div><strong>${escape(r.name)}</strong><progress value="${r.score}" max="42"></progress>${r.score} / 42 · ${escape(r.level)}</div>`).join('')}</div></section>`:'';
    return `<section class="panel welcome" ><h2>Selamat datang, ${escape(state.names.mahasiswa || 'Mahasiswa')}</h2><p>Luangkan waktu sejenak untuk memeriksa bagaimana perasaanmu.</p>${link('/mahasiswa/skrining',`Mulai skrining ${icon('arrow')}`)}</section>${latest}<div class="grid">${tile('clipboard','Riwayat skrining','Lihat ringkasan skrining yang kamu selesaikan.','/mahasiswa/riwayat')}${tile('book','Pusat pengetahuan','Baca panduan tentang pengalaman yang umum di masa kuliah.','/pengetahuan')}${tile('chat','Dukungan kampus','Cari tahu cara menjadwalkan konseling.','/mahasiswa/bantuan')}</div>`;
  }
  if (role === 'admin') {
    return `${stats([['Skrining selesai',state.daily.reduce((n,r)=>n+r[1],0),'Dalam 7 hari'],['Mahasiswa',rowsFor('pengguna').filter(r=>r[2]==='mahasiswa' && r[3]==='Aktif').length,'Akun aktif'],['Pakar',rowsFor('pengguna').filter(r=>r[2]==='pakar' && r[3]==='Aktif').length,'Akun aktif']])}${activityChart()}`;
  }
  return `${stats([['Aturan',rowsFor('basis').length+rowsFor('diagnosis').length*5,'3 kelompok dan 15 tingkatan'],['Gejala',rowsFor('gejala').length,'Entri pada katalog'],['Rekomendasi',rowsFor('solusi').length,'Entri pada katalog']])}<section class="panel"><h2>Basis pengetahuan</h2><p>Kelola aturan, gejala, bobot, kategori diagnosis, dan rekomendasi.</p><a class="textlink" href="#/pakar/basis">Buka basis pengetahuan ${icon('arrow')}</a></section>`;
}
function screening() {
  if (state.result) {
    return `<section class="panel"><h2>Ringkasan skrining</h2>${report(state.result)}<div class="actions">${link('/mahasiswa/bantuan','Dukungan kampus')}<button class="button secondary" data-action="restart">Ulangi skrining</button></div></section>`;
  }
  const i = state.step;
  return `<form id="screen" class="panel screen"><span class="muted">Pertanyaan ${i+1} dari ${questions.length}</span><progress value="${i+1}" max="${questions.length}" aria-label="Posisi pertanyaan"></progress><p>Pikirkan pengalamanmu selama <strong>dua minggu terakhir</strong>.</p>${i===0?'<p class="notice">Hasil skrining bukan diagnosis. Jawabanmu disimpan di riwayat akunmu saat kamu memilih Lihat hasil.</p>':''}<fieldset><legend>${escape(questions[i])}</legend>${options.map((option,index) => `<label class="answer"><input type="radio" name="answer" value="${index}" required ${state.answers[i] === index ? 'checked' : ''}>${escape(option)}</label>`).join('')}</fieldset><div class="between"><button type="button" class="button secondary" data-action="back" ${i === 0 ? 'disabled' : ''}>Kembali</button><button class="button primary" type="submit">${i+1 === questions.length ? 'Lihat hasil' : 'Lanjut'} ${icon('arrow')}</button></div></form>`;
}
function rowsFor(page) { return state.tables[page] || []; }
function manage(page) {
  const {columns} = tables[page];
  const rows = rowsFor(page);
  const notes = {konten:'Artikel pengetahuan tampil di Pusat pengetahuan. Berita tampil di Berita kampus. Pakar hanya mengelola rubrik pengetahuan.',gejala:'Pernyataan dapat diubah. Instrumen tetap 21 butir dengan 7 butir per kelompok sesuai makalah, sehingga butir tidak ditambah atau dihapus.',basis:'P1 = Stres · P2 = Depresi · P3 = Gangguan kecemasan. Setiap gejala dengan bobot positif mengaktifkan kelompoknya. Skor = 2 × jumlah bobot per kelompok.',diagnosis:'P1 = Stres · P2 = Depresi · P3 = Gangguan kecemasan. Setiap angka adalah skor minimum inklusif. Perubahan berlaku untuk skrining baru.',solusi:'Saran untuk setiap kombinasi kelompok dan tingkat. Tinjau sebelum digunakan.',umum:'Saran per tingkat berlaku untuk ketiga kelompok.',pengguna:'Pengguna mendaftar sebagai mahasiswa. Periksa identitas sebelum memberikan akses khusus.'};
  if(page==='basis') {
    const levels=tables.diagnosis.columns.slice(1);
    const rules=rowsFor('diagnosis').flatMap(([code,...limits])=>limits.map((min,i)=>[
      code, min+'–'+(i===4?42:limits[i+1]-1),levels[i],code+'-'+(i+1)
    ]));
    return `<section class="panel"><h2>1. Kelompok gejala</h2><p>${notes.basis}</p>
      ${table(columns,rows)}</section><section class="panel"><h2>2. Tingkat dan saran</h2>
      <p>Skor nol tetap ditampilkan. Kode saran merujuk ke menu Saran khusus.</p>
      ${table(['Kelompok','Skor','Tingkat','Kode saran'],rules)}</section>`;
  }
  if(tables[page].readonly) return `<section class="panel"><p>${notes[page]||'Bobot jawaban sesuai makalah.'}</p>${table(columns,rows)}</section>`;
  return `<section class="panel"><div class="between"><h2>Daftar entri</h2>${['data-master','konten'].includes(page)?'<button class="button primary" data-action="new">Tambah entri</button>':''}</div><p>${notes[page]||""}</p><div class="fields"><label>Cari entri<input id="search" type="search" placeholder="Cari berdasarkan isi tabel"></label></div><div id="records">${records(page, rows)}</div></section><dialog id="editor"></dialog>`;
}
function records(page, rows, query = '') {
  const {columns} = tables[page];
  const deletable = ['konten','data-master'].includes(page);
  const values = rows.map((row, i) => ({row, i})).filter(({row}) => row.join(' ').toLowerCase().includes(query));
  return `<div class="tablewrap"><table><thead><tr>${columns.map(column => `<th scope="col">${column}</th>`).join('')}<th scope="col">Aksi</th></tr></thead><tbody>${values.map(({row,i}) => `<tr>${row.map(value => `<td>${escape(String(value).length>140 ? String(value).slice(0,137)+'…' : value)}</td>`).join('')}<td class="row-actions"><button class="button plain" data-action="edit" data-index="${i}" aria-label="Ubah ${escape(row[0])}">Ubah</button>${deletable ? `<button class="button plain" data-action="delete" data-index="${i}" aria-label="Hapus ${escape(row[0])}">Hapus</button>` : ''}</td></tr>`).join('') || `<tr><td colspan="${columns.length+1}">Entri tidak ditemukan.</td></tr>`}</tbody></table></div>`;
}
function workspace(role, page) {
  const entry = page === 'profil' ? ['profil','Profil'] : menus[role].find(item => item[0] === page);
  const title = entry ? (titles[page] && page !== 'riwayat' ? titles[page] : entry[1]) : 'Halaman tidak ditemukan';
  let body = link(`/${role}/dashboard`,'Kembali ke dashboard');
  if (entry) {
    if (page === 'dashboard') body = dashboard(role);
    if (page === 'bantuan') body = help();
    if (page === 'skrining') body = screening();
    if (page === 'riwayat') body = role === 'mahasiswa' ? history() : `<section class="panel"><h2>Perubahan saya</h2>${table(['Waktu','Aksi','Area','Kode'],state.logs)}</section>`;
    if (page === 'laporan') body = `${activityChart()}<section class="panel"><div class="between"><h2>Ringkasan mingguan</h2><button class="button secondary" data-action="download">Unduh CSV</button></div>${table(['Periode','Skrining selesai'],state.weekly)}</section>`;
    if (Object.hasOwn(tables,page)) body = manage(page);
    if (page === 'profil') body = `<section class="panel screen profile-card"><span class="tileIcon">${icon('user')}</span><div><h2>${escape(state.names[role] || roles[role])}</h2><p>${roles[role]}${state.user.faculty?' · '+escape(state.user.faculty):''}</p></div>${link(`/${role}/pengaturan`,'Edit profil','secondary')}</section>`;
    if (page === 'pengaturan') body = `<form id="settings" class="panel screen"><h2>Nama tampilan</h2><div class="fields"><label>Nama lengkap<input name="name" autocomplete="name" value="${escape(state.names[role] || roles[role])}" maxlength="60" required></label></div><button class="button primary" type="submit">Simpan perubahan</button><p id="status" class="status" role="status"></p></form><form id="password" class="panel screen"><h2>Ubah kata sandi</h2><div class="fields"><label>Kata sandi saat ini<input type="password" name="current" autocomplete="current-password" required></label><label>Kata sandi baru<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required></label></div><button class="button primary" type="submit">Ubah kata sandi</button><p class="status" role="status"></p><small>Sesi di perangkat lain akan berakhir setelah kata sandi diubah.</small></form>`;
  }
  const description = page === 'skrining' ? 'Refleksi singkat tentang kondisi mentalmu.' : '';
  return `<div class="workspace"><aside class="side">${brand()}<small>Ruang ${roles[role].toLowerCase()}</small><nav aria-label="Menu ${roles[role]}">${menus[role].map(([key,label,symbol]) => `<a href="#/${role}/${key}" ${page === key ? 'aria-current="page"' : ''}>${icon(symbol)}${label}</a>`).join('')}</nav></aside><div><header class="worktop"><a href="#/${role}/dashboard" class="work-label">Ruang ${roles[role].toLowerCase()}</a>${accountMenu(role)}</header><main class="workmain" id="main"><h1>${title}</h1>${description ? `<p class="intro">${description}</p>` : ''}${body}</main></div></div>`;
}
function getRoute() {
  const route = location.hash.startsWith('#/') ? location.hash.slice(1) : '/';
  const [, role, page = 'dashboard'] = route.split('/');
  return {route, role, page};
}
function render() {
  const {route, role, page} = getRoute();
  if(activeRole && (['masuk','daftar'].includes(role) || (Object.hasOwn(roles,role) && role!==activeRole))) {
    location.replace('#/'+activeRole+'/dashboard');
    return;
  }
  if (Object.hasOwn(roles, role) && role !== activeRole) {
    loginDestination = route;
    location.replace('#/masuk');
    return;
  }
  if(state.offline && ['masuk','daftar','berita','pengetahuan'].includes(role)) {
    app.innerHTML=header(route)+`<main id="main" class="page"><div class="wrap"><section class="panel screen">
      <h1>Hubungkan basis data</h1>
      <p>Aktifkan MySQL di XAMPP untuk membuka akun, artikel, dan skrining.</p>
      ${state.install?'<p>Untuk XAMPP lokal dengan pengaturan standar, siapkan basis data dan akun aplikasi. Tabel yang sudah ada tidak akan ditimpa.</p><button class="button primary" data-action="install">Siapkan database lokal</button>':''}
      <button class="button secondary" data-action="retry">Coba lagi</button>
      <p class="status" role="status">${escape(state.offline)}</p></section></div></main>`+footer();
    return;
  }
  app.innerHTML = Object.hasOwn(roles, role) ? workspace(role, page) : header(route) + publicPage(route) + footer();
}
window.addEventListener('hashchange', () => {
  if (!state.token && !state.offline) return;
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
function toggleAccount(account, open) {
  if (!account) return;
  account.classList.toggle('open',open);
  account.querySelector('.avatar').setAttribute('aria-expanded', String(open));
}
app.addEventListener('pointerover', event => {
  const account = event.target.closest('.account');
  if (event.pointerType === 'mouse' && account && !account.contains(event.relatedTarget)) toggleAccount(account,true);
});
app.addEventListener('pointerout', event => {
  const account = event.target.closest('.account');
  if (event.pointerType === 'mouse' && account && !account.contains(event.relatedTarget) && !account.contains(document.activeElement)) {
    toggleAccount(account,false);
  }
});
app.addEventListener('focusout', event => {
  const account = event.target.closest('.account');
  if (account && !account.contains(event.relatedTarget)) toggleAccount(account,false);
});
document.addEventListener('keydown', event => {
  const account = document.querySelector('.account.open');
  if (event.key === 'Escape' && account) {
    toggleAccount(account,false);
    account.querySelector('.avatar').focus();
  }
});
document.addEventListener('click', event => {
  const account = document.querySelector('.account.open');
  if (account && !account.contains(event.target)) toggleAccount(account,false);
});
app.addEventListener('input', event => {
  if (event.target.id !== 'search') return;
  const {page} = getRoute();
  document.querySelector('#records').innerHTML = records(page,rowsFor(page),event.target.value.trim().toLowerCase());
});
function refreshScreen() {
  render();
  const focus = document.querySelector('.screen legend, .panel h2');
  focus.tabIndex = -1;
  focus.focus();
}
app.addEventListener('submit', async event => {
  event.preventDefault();
  const form=event.target;
  if(form.dataset.busy) return;
  const values=Object.fromEntries(new FormData(form));
  const {page}=getRoute();
  form.dataset.busy='1';
  try {
    if(form.id==='auth') {
      await sync(form.dataset.register==='true'?'register':'login',values);
      location.hash=activeRole==='mahasiswa' && loginDestination==='/mahasiswa/skrining' ? loginDestination : '/'+activeRole+'/dashboard';
      loginDestination='';
    } else if(form.id==='settings') {
      await sync('profile',values);
      render();
      document.querySelector('#status').textContent='Perubahan disimpan.';
    } else if(form.id==='screen') {
      state.answers[state.step]=Number(values.answer);
      if(state.step<questions.length-1) state.step++;
      else {
        await sync('screen',{answers:state.answers,version:state.version});
        state.result=state.history[0];
      }
      refreshScreen();
    } else if(form.id==='password') {
      await sync('password',values);
      form.reset();
      form.querySelector('.status').textContent='Kata sandi diperbarui. Sesi di perangkat lain telah diakhiri.';
    } else if(form.id==='edit-entry') {
      const row=tables[page].columns.map((_,i)=>values['field'+i].trim());
      await sync('record',{area:page,mode:Number(form.dataset.index)<0?'create':'update',row});
      render();
    }
  } catch(error) {
    const status=form.querySelector('.status');
    if(status) status.textContent=error.message;
    else alert(error.message);
  } finally { delete form.dataset.busy; }
});
app.addEventListener('click', async event => {
  const button = event.target.closest('[data-action]');
  if (!button) return;
  const {page} = getRoute();
  const {action,index} = button.dataset;
  if(action==='mood') {
    const selected=button.getAttribute('aria-pressed')==='false';
    document.querySelectorAll('.moods button').forEach(el=>el.setAttribute('aria-pressed',String(el===button && selected)));
    document.querySelector('#reflection').textContent=selected ? moods[index][2] : '';
  }
  if(action==='retry') location.reload();
  if(action==='install') {
    button.disabled=true;
    try {
      await sync('install');
      location.reload();
    } catch(error) {
      const status=document.querySelector('.status');
      if(status) status.textContent=error.message+' Jika MySQL memakai kata sandi khusus, ikuti konfigurasi manual di README.';
      button.disabled=false;
    }
    return;
  }
  if (action === 'account') {
    const account = button.closest('.account');
    toggleAccount(account,event.pointerType === 'mouse' || !account.classList.contains('open'));
  }
  if (action === 'logout') {
    try {
      await sync('logout');
      window.history.replaceState(null,'',location.pathname+'#/masuk');
      location.reload();
    } catch(error) { alert(error.message); }
  }
  if (action === 'back') { state.step--; refreshScreen(); }
  if (action === 'restart') {
    Object.assign(state,{step:0,answers:[],result:null});
    refreshScreen();
  }
  if (action === 'new' || action === 'edit') {
    const selected = action === 'new' ? -1 : Number(index);
    const row = rowsFor(page)[selected] || [];
    const editor = document.querySelector('#editor');
    editor.innerHTML = `<form id="edit-entry" data-index="${selected}"><h2>${selected < 0 ? 'Tambah entri' : 'Edit entri'}</h2><div class="fields">${tables[page].columns.map((label,i)=>{
      const val=escape(row[i]??'');
      const choices=label==='Rubrik'?(activeRole==='admin'?['berita','pengetahuan']:['pengetahuan']):label==='Status'?['Aktif','Nonaktif']:label==='Peran'?Object.keys(roles):null;
      const locked=(i===0 && selected>=0) || ['Kelompok','Tingkat','Username','Normal'].includes(label);
      const input=['Isi','Saran edukatif','Pernyataan'].includes(label) ? `<textarea name="field${i}" maxlength="${label==='Isi'?5000:label==='Pernyataan'?250:500}" rows="6" required>${val}</textarea>` : choices ? `<select name="field${i}">${choices.map(v=>`<option ${v===val?'selected':''}>${v}</option>`).join('')}</select>` :
        `<input name="field${i}" value="${val}" maxlength="${label==='Ringkasan'?220:page==='solusi'?500:page==='gejala'?250:120}" required ${locked?'readonly':''}>`;
      return `<label>${label}${input}</label>`;
    }).join('')}</div><div class="actions"><button class="button primary" type="submit">Simpan</button><button class="button secondary" type="button" data-action="cancel">Batal</button></div><p class="status" role="status"></p></form>`;
    editor.showModal();
  }
  if (action === 'delete') {
    const row = rowsFor(page)[Number(index)];
    if (!row || !confirm(`Hapus ${row[0]}? Tindakan ini tidak dapat dibatalkan.`)) return;
    try {
      await sync('record',{area:page,mode:'delete',code:String(row[0])});
      render();
    } catch(error) { alert(error.message); }
  }
  if (action === 'cancel') document.querySelector('#editor').close();
  if (action === 'download') {
    const content = ['Periode,Skrining selesai',...state.weekly.map(row=>row.join(','))].join('\n');
    const url = URL.createObjectURL(new Blob([content],{type:'text/csv;charset=utf-8'}));
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = 'laporan-skrining.csv';
    anchor.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
});
sync().catch(error=>{state.offline=error.message;}).then(render);
