<?php
// includes/footer.php
?>
</main>

<footer class="main-footer">
    <div class="container">
        <p>&copy; 2025 GSTOCK. Tous droits réservés. Par FilsBargoLeMinistre |
            +225 0173752789</p>
    </div>
</footer>

<script src="/assets/js/main.js"></script>
</body>

<style>
    /* Style du pied de page */
    .main-footer {
        background-color: #343a40;
        /* Couleur de fond sombre pour contraster avec le corps de la page */
        color: #ffffff;
        /* Texte blanc pour une bonne lisibilité */
        padding: 1.5rem 0;
        /* Espacement intérieur */
        text-align: center;
        /* Centrage du texte */
        margin-top: 2rem;
        /* Espace au-dessus du pied de page pour le séparer du contenu */
        font-size: 0.9rem;
        /* Taille de police légèrement plus petite */
    }

    .main-footer .container {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
    }

    .main-footer p {
        margin: 0;
    }

    /* Styles pour les liens dans le pied de page (si vous en ajoutez) */
    .main-footer a {
        color: #ffffff;
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .main-footer a:hover {
        color: #007bff;
        /* Changement de couleur au survol */
    }

    /* Responsive design pour les petits écrans */
    @media (max-width: 768px) {
        .main-footer {
            text-align: center;
        }
    }
</style>

</html>