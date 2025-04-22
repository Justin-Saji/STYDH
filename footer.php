<footer class="footer mt-5">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5>About STYDH</h5>
                <p>Straight To Your Dream Home (STYDH) is your trusted partner in finding the perfect home. We connect tenants with landlords to make the home-finding process simple and stress-free.</p>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="home.php">Home</a></li>
                    <li><a href="aboutus.html">About Us</a></li>
                    <li><a href="contact.html">Contact Us</a></li>
                    <?php if (isset($_SESSION['tenant_id'])): ?>
                    <li><a href="favourites.php">My Favourites</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Contact Us</h5>
                <address>
                    <p><i class="fas fa-map-marker-alt"></i> 123 Main Street, Anytown, ST 12345</p>
                    <p><i class="fas fa-phone"></i> (123) 456-7890</p>
                    <p><i class="fas fa-envelope"></i> info@stydh.com</p>
                </address>
                <div class="social-icons">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12 text-center">
                <p class="copyright">&copy; <?php echo date('Y'); ?> Straight To Your Dream Home. All rights reserved.</p>
            </div>
        </div>
    </div>
</footer>

<style>
    .footer {
        background-color: #222;
        color: #fff;
        padding: 40px 0 20px;
    }
    
    .footer h5 {
        margin-bottom: 20px;
        color: #2193b0;
        font-weight: bold;
    }
    
    .footer a {
        color: #ccc;
        text-decoration: none;
        transition: color 0.3s;
    }
    
    .footer a:hover {
        color: #2193b0;
        text-decoration: none;
    }
    
    .footer ul li {
        margin-bottom: 10px;
    }
    
    .footer address p {
        margin-bottom: 8px;
    }
    
    .social-icons {
        margin-top: 20px;
    }
    
    .social-icons a {
        display: inline-block;
        margin-right: 15px;
        font-size: 20px;
    }
    
    .copyright {
        margin-top: 30px;
        border-top: 1px solid #444;
        padding-top: 20px;
        font-size: 14px;
        color: #888;
    }
</style> 