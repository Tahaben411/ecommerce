    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>À propos</h3>
                    <p>Votre boutique en ligne de confiance pour tous vos besoins. Des produits de qualité à des prix compétitifs.</p>
                    <div class="social-links">
                        <a href="#" title="Facebook">📘</a>
                        <a href="#" title="Instagram">📷</a>
                        <a href="#" title="Twitter">🐦</a>
                        <a href="#" title="LinkedIn">💼</a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Liens rapides</h3>
                    <ul>
                        <li><a href="/public/index.php">Accueil</a></li>
                        <li><a href="/public/index.php?featured=1">Promotions</a></li>
                        <li><a href="#about">À propos</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Service client</h3>
                    <ul>
                        <li><a href="#faq">FAQ</a></li>
                        <li><a href="#shipping">Livraison</a></li>
                        <li><a href="#returns">Retours</a></li>
                        <li><a href="#privacy">Politique de confidentialité</a></li>
                        <li><a href="#terms">Conditions d'utilisation</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact</h3>
                    <ul class="contact-info">
                        <li>📍 123 Rue du Commerce, 75001 Paris</li>
                        <li>📞 +33 1 23 45 67 89</li>
                        <li>✉️ contact@ecommerce.fr</li>
                        <li>🕐 Lun-Ven: 9h00 - 18h00</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div class="payment-methods">
                    <span>Paiements acceptés:</span>
                    <span>💳 Visa</span>
                    <span>💳 Mastercard</span>
                    <span>💳 PayPal</span>
                    <span>💳 Amex</span>
                </div>
                <p>&copy; <?php echo date('Y'); ?> E-Commerce. Tous droits réservés.</p>
            </div>
        </div>
    </footer>
    
    <script>
        // Menu dropdown
        document.addEventListener('DOMContentLoaded', function() {
            const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
            
            dropdownToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    const dropdown = this.parentElement;
                    dropdown.classList.toggle('active');
                });
            });
            
            // Fermer le dropdown quand on clique ailleurs
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown')) {
                    document.querySelectorAll('.dropdown').forEach(dropdown => {
                        dropdown.classList.remove('active');
                    });
                }
            });
        });
    </script>
</body>
</html>