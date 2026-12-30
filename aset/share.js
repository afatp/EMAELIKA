(() => {
  const button = document.querySelector('#copy-link');
  const field = document.querySelector('#share-url');
  const status = document.querySelector('#copy-status');
  const url = document.querySelector('link[rel="canonical"]').href;
  button.hidden = false;
  let timer;
  button.addEventListener('click', async () => {
    clearTimeout(timer);
    field.hidden = true;
    try {
      await navigator.clipboard.writeText(url);
      status.textContent = 'Tautan tersalin!';
      timer = setTimeout(() => { status.textContent = ''; }, 3000);
    } catch {
      field.value = url;
      field.hidden = false;
      field.focus();
      field.select();
      status.textContent = 'Salin tautan yang dipilih di bawah ini.';
    }
  });
})();
