document.addEventListener('DOMContentLoaded', function() {
    // Sélection du formulaire et des champs
    const form = document.querySelector('form');
    const nomOrgInput = document.querySelector('#nom_org');
    const representantInput = document.querySelector('#representant');
    
    // Fonction pour créer un message d'erreur
    function createErrorMessage(input, message) {
        // Supprimer les messages d'erreur existants
        const existingError = input.parentElement.querySelector('.error-message');
        if (existingError) {
            existingError.remove();
        }
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.style.color = '#e74c3c';
        errorDiv.style.fontSize = '0.9rem';
        errorDiv.style.marginTop = '0.5rem';
        errorDiv.textContent = message;
        input.parentElement.appendChild(errorDiv);
        
        // Styliser le champ en erreur
        input.style.borderColor = '#e74c3c';
        input.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.2)';
    }
    
    // Fonction pour supprimer les messages d'erreur
    function clearErrorMessages(input) {
        const errorDiv = input.parentElement.querySelector('.error-message');
        if (errorDiv) {
            errorDiv.remove();
        }
        input.style.borderColor = '';
        input.style.boxShadow = '';
    }
    
    // Expression régulière pour valider les caractères autorisés
    // Autorise : lettres (accentuées incluses), chiffres, espaces, tirets, apostrophes
    const validPattern = /^[A-Za-zÀ-ÿ0-9\s'-]+$/;
    
    // Validation du champ Nom Organisation
    function validateNomOrg() {
        const value = nomOrgInput.value.trim();
        
        if (!value) {
            createErrorMessage(nomOrgInput, 'Le nom de l\'organisation est requis');
            return false;
        }
        
        if (!validPattern.test(value)) {
            createErrorMessage(nomOrgInput, 'Le nom de l\'organisation ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
            return false;
        }
        
        if (value.length < 2) {
            createErrorMessage(nomOrgInput, 'Le nom de l\'organisation doit contenir au moins 2 caractères');
            return false;
        }
        
        clearErrorMessages(nomOrgInput);
        return true;
    }
    
    // Validation du champ Représentant
    function validateRepresentant() {
        const value = representantInput.value.trim();
        
        if (value && !validPattern.test(value)) {
            createErrorMessage(representantInput, 'Le nom du représentant ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
            return false;
        }
        
        if (value && value.length < 2) {
            createErrorMessage(representantInput, 'Le nom du représentant doit contenir au moins 2 caractères');
            return false;
        }
        
        clearErrorMessages(representantInput);
        return true;
    }
    
    // Écouteur pour la soumission du formulaire
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        if (!validateNomOrg()) {
            isValid = false;
        }
        
        if (!validateRepresentant()) {
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
    
    // Validation en temps réel
    nomOrgInput.addEventListener('input', validateNomOrg);
    representantInput.addEventListener('input', validateRepresentant);
    
    // Confirmation avant suppression (code existant conservé)
    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                e.preventDefault();
            }
        });
    });
    
    // Animation pour les cartes (code existant conservé)
    document.querySelectorAll('.card').forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 * index);
    });
    
    // Animation pour le bouton d'actualisation (code existant conservé)
    document.querySelector('.btn-refresh').addEventListener('click', function(e) {
        const icon = this.querySelector('i');
        icon.classList.remove('fa-sync-alt');
        icon.classList.add('fa-spinner', 'fa-spin');
        setTimeout(() => {
            icon.classList.remove('fa-spinner', 'fa-spin');
            icon.classList.add('fa-sync-alt');
        }, 1000);
    });
    
    // Masquer le texte "Rechercher" sur mobile (code existant conservé)
    function handleSearchText() {
        const searchTexts = document.querySelectorAll('.search-text');
        if (window.innerWidth < 768) {
            searchTexts.forEach(el => el.style.display = 'none');
        } else {
            searchTexts.forEach(el => el.style.display = 'inline');
        }
    }
    
    window.addEventListener('resize', handleSearchText);
    handleSearchText();
});