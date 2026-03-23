const tabs = document.querySelectorAll('nav button');
const sections = document.querySelectorAll('.tab-content');

tabs.forEach(btn => {
  btn.addEventListener('click', () => {
    tabs.forEach(b => b.classList.remove('active'));
    sections.forEach(s => s.style.display = 'none');
    btn.classList.add('active');
    document.getElementById(btn.dataset.tab).style.display = 'block';
  });
});

document.querySelector('nav button[data-tab="physical"]').click();

async function callPhysical(author, inventory) {
  const params = new URLSearchParams();
  if (author) params.append('author', author);
  if (inventory) params.append('inventory_number', inventory);
  const rsp = await fetch(`/api/physical/books?${params.toString()}`);
  return rsp.json();
}

async function refreshPhysical() {
  const author = document.getElementById('filter-author').value.trim();
  const inv = document.getElementById('filter-inv').value.trim();
  const data = await callPhysical(author, inv);
  const tbody = document.querySelector('#physical-table tbody');
  tbody.innerHTML = '';
  if (!data.books || !data.books.length) {
    tbody.innerHTML = '<tr><td colspan="7">Ничего не найдено</td></tr>';
    return;
  }
  for (const b of data.books) {
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${b.inventory_number || ''}</td><td>${b.title || ''}</td><td>${b.author || ''}</td><td>${b.year || ''}</td><td>${b.location || ''}</td><td>${b.status || ''}</td><td></td>`;
    const btn = document.createElement('button');
    btn.className = 'action';
    btn.textContent = 'Выдать';
    btn.disabled = b.status !== 'available';
    btn.onclick = () => {
      fetch('/api/physical/loan', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ inventory_number: b.inventory_number, reader_card: 'R-12345' }) })
        .then((r) => r.json()).then((resp) => {
          alert(resp.message || JSON.stringify(resp));
          refreshPhysical();
        });
    };
    tr.cells[6].appendChild(btn);
    tbody.appendChild(tr);
  }
}

document.getElementById('search-physical').addEventListener('click', refreshPhysical);

async function refreshDigital() {
  const rsp = await fetch('/api/digital/resources');
  const { resources } = await rsp.json();
  const tbody = document.querySelector('#digital-table tbody');
  tbody.innerHTML = '';
  for (const r of resources) {
    const tr = document.createElement('tr');
    const btn = document.createElement('button');
    btn.className = 'action';
    btn.textContent = 'Скачать';
    btn.onclick = () => {
      fetch('/api/digital/download', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ resourceId: r.id, userId: 'user-1' }) })
        .then((x) => x.json()).then((data) => {
          alert('Ссылка: ' + data.downloadLink);
          refreshDigital();
        });
    };
    tr.innerHTML = `<td>${r.title}</td><td>${r.author}</td><td>${r.format}</td><td>${r.fileSize}</td><td>${r.downloadCount || 0}</td><td></td>`;
    tr.cells[5].appendChild(btn);
    tbody.appendChild(tr);
  }
}

document.querySelector('nav button[data-tab="digital"]').addEventListener('click', refreshDigital);
