// Confirmation avant suppression définitive (espace d'administration).
document.addEventListener('submit', (e) => {
  if (e.target.matches('[data-confirm]') && !confirm('Supprimer définitivement cette demande ? Cette action est irréversible.')) e.preventDefault();
});
