// Validaciones del lado del cliente
document.addEventListener('DOMContentLoaded', function() {
    // Validación de formulario de registro
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Las contraseñas no coinciden');
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('La contraseña debe tener al menos 8 caracteres');
                return false;
            }
            
            // Validar fortaleza de contraseña
            const hasLetter = /[A-Za-z]/.test(password);
            const hasNumber = /\d/.test(password);
            
            if (!hasLetter || !hasNumber) {
                e.preventDefault();
                alert('La contraseña debe contener letras y números');
                return false;
            }
        });
    }
    
    // Validación de formulario de mascota
    const mascotaForm = document.querySelector('form');
    if (mascotaForm && mascotaForm.contains(document.getElementById('nivel_energia'))) {
        mascotaForm.addEventListener('submit', function(e) {
            const nivelEnergia = parseInt(document.getElementById('nivel_energia').value);
            const cuidadorId = document.getElementById('cuidador_id').value;
            
            // Si hay cuidador asignado y energía alta, mostrar advertencia
            if (cuidadorId && nivelEnergia > 8) {
                const confirmar = confirm(
                    '¡Advertencia!\n\n' +
                    'Esta mascota tiene alta energía (>8).\n' +
                    'Se aplicarán las siguientes reglas:\n' +
                    '1. El cuidador no debe tener más de 2 mascotas\n' +
                    '2. Debe tener al menos 10m² de espacio\n\n' +
                    '¿Desea continuar?'
                );
                
                if (!confirmar) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    }
    
    // Confirmación de eliminación
    document.querySelectorAll('.btn-delete').forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('¿Está seguro de eliminar este registro?\nEsta acción no se puede deshacer.')) {
                e.preventDefault();
                return false;
            }
        });
    });
    
    // Validación en tiempo real para nivel de energía
    const nivelEnergiaInput = document.getElementById('nivel_energia');
    if (nivelEnergiaInput && nivelEnergiaInput.type === 'range') {
        const energyValue = document.getElementById('energy-value');
        nivelEnergiaInput.addEventListener('input', function() {
            const value = parseInt(this.value);
            energyValue.textContent = value;
            
            // Cambiar color según valor
            if (value > 8) {
                energyValue.style.color = '#e53e3e';
                energyValue.style.fontWeight = 'bold';
            } else if (value > 5) {
                energyValue.style.color = '#dd6b20';
            } else {
                energyValue.style.color = '#38a169';
            }
        });
    }
});

// Función para validar fecha futura
function validarFechaFutura(inputId) {
    const input = document.getElementById(inputId);
    if (input) {
        const fecha = new Date(input.value);
        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);
        
        if (fecha > hoy) {
            alert('La fecha no puede ser futura');
            input.value = '';
            return false;
        }
        return true;
    }
}