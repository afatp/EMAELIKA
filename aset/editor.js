(() => {
  if (!window.Quill) return;
  const input = document.querySelector('#content');
  const paper = document.querySelector('#paper');
  const preview = document.querySelector('#preview');
  const prefix = 'EMA-DOC-1:';
  const editor = new Quill(paper, {
    theme: 'snow',
    placeholder: 'Mulai menulis di sini…',
    formats: ['header','size','bold','italic','underline','strike','color','background','align','list','blockquote','link'],
    modules: {
      toolbar: [
        [{header:[false,2,3]}, {size:['small',false,'large','huge']}],
        ['bold','italic','underline','strike'],
        [{color:[]},{background:[]}],
        [{align:[]},{list:'ordered'},{list:'bullet'},'blockquote'],
        ['link','clean']
      ],
      history: {userOnly:true}
    }
  });
  if (input.type === 'hidden') editor.setContents(JSON.parse(input.value.slice(prefix.length)));
  else editor.setText(input.value + '\n');
  editor.history.clear();
  editor.root.setAttribute('aria-labelledby','caption');
  editor.root.setAttribute('role','textbox');
  editor.root.setAttribute('aria-multiline','true');
  const toolbar = editor.getModule('toolbar').container;
  const labels = {bold:'Tebal',italic:'Miring',underline:'Garis bawah',strike:'Coret',blockquote:'Kutipan',link:'Tautan web',clean:'Hapus format',color:'Warna teks',background:'Sorotan',align:'Perataan',header:'Gaya paragraf',size:'Ukuran teks'};
  for (const el of toolbar.querySelectorAll('button,.ql-picker')) {
    const key = Object.keys(labels).find(k=>el.classList.contains('ql-'+k));
    const label = labels[key] || (el.value==='ordered'?'Daftar bernomor':'Daftar berpoin');
    el.title = label;
    (el.querySelector('.ql-picker-label') || el).setAttribute('aria-label',label);
  }
  for (const [key, names] of Object.entries({header:['Paragraf','Judul','Subjudul'],size:['Kecil','Normal','Besar','Sangat besar']})) {
    const picker = toolbar.querySelector('.ql-picker.ql-'+key);
    picker.querySelectorAll('.ql-picker-item').forEach((item,i)=>{
      item.dataset.label = names[i];
      item.setAttribute('aria-label',names[i]);
    });
    picker.querySelector('.ql-picker-label').dataset.label = picker.querySelector('.ql-selected')?.dataset.label || names[0];
  }
  const history = document.createElement('span');
  history.className = 'ql-formats';
  for (const [action,icon,title] of [['undo','↶','Urungkan'],['redo','↷','Ulangi']]) {
    const button = document.createElement('button');
    button.type = 'button';
    button.title = title;
    button.setAttribute('aria-label',title);
    button.textContent = icon;
    button.onclick = () => editor.history[action]();
    history.append(button);
  }
  toolbar.prepend(history);
  input.required = false;
  input.hidden = true;
  document.querySelector('#fallback')?.remove();
  preview.hidden = paper.hidden = false;
  function sync() {
    const text = editor.getText().trim();
    document.querySelector('#count').textContent = (text ? text.split(/\s+/).length : 0)+' kata';
    const ops = editor.getContents().ops;
    const plain = editor.getText().slice(0, -1);
    const rich = plain.startsWith(prefix) || ops.some(op => op.attributes);
    input.value = !text ? '' : rich ? prefix + JSON.stringify(ops) : plain;
  }
  editor.on('text-change',sync);
  sync();
  preview.onclick = () => {
    const reading = editor.isEnabled();
    editor.enable(!reading);
    toolbar.hidden = reading;
    preview.textContent = reading ? 'Kembali menulis' : 'Pratinjau';
    if (!reading) editor.focus();
  };
  input.form.addEventListener('submit', event => {
    sync();
    if (!input.value || new Blob([input.value]).size > 1000000) {
      event.preventDefault();
      if (!editor.isEnabled()) preview.click();
      editor.focus();
      alert(input.value ? 'Ukuran tulisan termasuk format melebihi 1 MB.' : 'Isi tulisan masih kosong.');
    }
  });
})();

const publication = document.querySelector('#status');
publication.addEventListener('change', () => {
  document.querySelector('#save-post').textContent = publication.value === 'published' ? 'Simpan dan terbitkan' : 'Simpan draf';
});
