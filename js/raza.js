document.addEventListener('DOMContentLoaded', function(){
  const breeds = {
    'Perro': [
      'Pastor alemán', 'Husky siberiano', 'Golden retriever', 'Bulldog francés', 'Chihuahua',
      'Pitbull terrier americano', 'Beagle', 'Mucuchíes', 'San Bernando', 'Poodle'
    ],
    'Gato': [
      'Mestizo Atigrado', 'Persa', 'Siamés', 'Azul Ruso', 'Angora Turco',
      'Maine Coon', 'Bengalí', 'Siberiano', 'Bobtail Americano', 'Ocigato'
    ]
  };

  function ensureSelect(name){
    return document.querySelector('[name="' + name + '"]');
  }

  const especie = ensureSelect('especie');
  const raza = ensureSelect('raza');
  if (!especie || !raza) return;

  function populate(selected){
    const list = breeds[especie.value] || [];
    raza.innerHTML = '';
    // add empty option
    const empty = document.createElement('option');
    empty.value = '';
    empty.textContent = '-- Seleccionar raza --';
    raza.appendChild(empty);
    list.forEach(function(b){
      const o = document.createElement('option');
      o.value = b;
      o.textContent = b;
      if (selected && selected === b) o.selected = true;
      raza.appendChild(o);
    });
  }

  // initial populate using current value
  populate(raza.getAttribute('data-current') || raza.value || '');

  especie.addEventListener('change', function(){
    populate('');
  });
});
