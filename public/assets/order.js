const byId = id => document.getElementById(id);
function refresh() {
  const regular = byId('jenis').value === 'reguler';
  const newCustomer = byId('customer').value === 'new';
  byId('baru').hidden = !newCustomer;
  byId('baru').querySelector('[name=nama]').required = newCustomer;
  byId('reguler').hidden = !regular;
  byId('custom').hidden = regular;
  for (const [id, active] of [['reguler', regular], ['custom', !regular]]) {
    byId(id).querySelectorAll('input,textarea').forEach(field => {
      field.disabled = !active;
      field.required = active;
    });
  }
}
function addItem() {
  const row = byId('line').content.firstElementChild.cloneNode(true);
  const select = row.querySelector('select');
  select.onchange = () => row.querySelector('[name="harga[]"]').value = select.selectedOptions[0].dataset.price || '';
  row.querySelector('button').onclick = () => {
    if (byId('items').children.length > 1) row.remove();
  };
  byId('items').append(row);
}
byId('add').onclick = addItem;
byId('jenis').onchange = refresh;
byId('customer').onchange = refresh;
refresh();
addItem();
