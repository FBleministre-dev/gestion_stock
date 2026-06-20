// public/assets/js/main.js

document.addEventListener("DOMContentLoaded", function () {
  // Exemple simple: Log dans la console quand la page est chargée
  console.log("Application GStock chargée.");

  // Vous pouvez ajouter ici des scripts JavaScript interactifs:
  // - Effets visuels
  // - Validations de formulaire côté client
  // - Requêtes AJAX (si vous décidez d'en utiliser)
  // - Interactivité des tableaux de bord (ex: filtres, tri)

  // Exemple: Masquer les messages d'alerte après quelques secondes
  const alerts = document.querySelectorAll(".alert");
  if (alerts.length > 0) {
    alerts.forEach((alert) => {
      setTimeout(() => {
        alert.style.transition = "opacity 0.5s ease-out";
        alert.style.opacity = "0";
        setTimeout(() => alert.remove(), 500); // Supprime l'élément après la transition
      }, 5000); // 5 secondes
    });
  }

  // Ajoutez d'autres fonctions JavaScript ici au fur et à mesure que votre application grandit
});
