<?php
/**
 * Site Footer
 * Includes closing HTML tags and scripts
 */
?>
        </div>
        <!-- /.container -->
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-hand-holding-heart text-warning"></i> <?php echo SITE_NAME; ?></h5>
                    <p class="text-white-50">
                        Dedicated to fighting hunger and building a stronger, healthier community through food assistance programs.
                    </p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/about.php">About Us</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/request-food.php">Request Food</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h5>Get Involved</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/auth/register.php">Volunteer</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/contact.php">Donate Food</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/about.php">Partner With Us</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/auth/register.php">Become a Member</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h5>Contact Info</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt text-warning"></i> 123 Main St, City, ST 12345</li>
                        <li><i class="fas fa-phone text-warning"></i> <?php echo SITE_PHONE; ?></li>
                        <li><i class="fas fa-envelope text-warning"></i> <?php echo SITE_EMAIL; ?></li>
                        <li><i class="fas fa-clock text-warning"></i> Mon-Fri: 9am - 5pm</li>
                    </ul>
                </div>
            </div>
            
            <hr class="bg-light">
            
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
        
        // Confirm before delete
        $('.delete-confirm').on('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
        
        // Enable tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>