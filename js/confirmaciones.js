// confirmaciones.js - Manejo de confirmaciones para acciones destructivas
(function(){
  "use strict";

  function handleConfirm(e){
    var el = e.target;
    // Buscar botón o enlace con atributo data-confirm en la cadena de eventos
    while(el && el !== document){
      var msg = el.getAttribute && el.getAttribute('data-confirm');
      if (msg) {
        if (!confirm(msg)) {
          e.preventDefault();
          return;
        }
        return;
      }
      el = el.parentNode;
    }
  }

  // Delegación: captura clicks en todo el documento para elementos con data-confirm
  document.addEventListener('click', function(e){
    var target = e.target;
    // revisar elemento y sus padres hasta 3 niveles para encontrar data-confirm
    for (var i=0, el=target; el && i<4; i++, el=el.parentNode) {
      if (!el || el === document) break;
      if (el.getAttribute && el.getAttribute('data-confirm')) {
        if (!confirm(el.getAttribute('data-confirm'))){
          e.preventDefault();
        }
        return;
      }
    }
  }, false);

})();
