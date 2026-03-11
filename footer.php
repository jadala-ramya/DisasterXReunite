<!-- Footer Section -->
<footer style="background: #0d1b2a; color: white; padding: 3rem 5% 1rem; margin-top: 4rem;">
    <div style="max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
        
        <!-- About Section -->
        <div>
            <h3 style="color: #e63946; margin-bottom: 1rem; font-size: 1.3rem;">About DisasterX</h3>
            <p style="color: #ccc; line-height: 1.6;">A platform to help reunite families affected by natural disasters across India. Report missing persons and help find your loved ones.</p>
            <div style="margin-top: 1.5rem;">
                <a href="#" style="color: white; margin-right: 1rem; font-size: 1.5rem;"><i class="fab fa-facebook"></i></a>
                <a href="#" style="color: white; margin-right: 1rem; font-size: 1.5rem;"><i class="fab fa-twitter"></i></a>
                <a href="#" style="color: white; margin-right: 1rem; font-size: 1.5rem;"><i class="fab fa-instagram"></i></a>
                <a href="#" style="color: white; font-size: 1.5rem;"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
        
        <!-- Quick Links -->
        <div>
            <h3 style="color: #e63946; margin-bottom: 1rem; font-size: 1.3rem;">Quick Links</h3>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 0.8rem;"><a href="index.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;"><i class="fas fa-chevron-right" style="font-size: 0.8rem; margin-right: 0.5rem; color: #e63946;"></i> Home</a></li>
                <li style="margin-bottom: 0.8rem;"><a href="report-missing.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;"><i class="fas fa-chevron-right" style="font-size: 0.8rem; margin-right: 0.5rem; color: #e63946;"></i> Report Missing</a></li>
                <li style="margin-bottom: 0.8rem;"><a href="found-report.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;"><i class="fas fa-chevron-right" style="font-size: 0.8rem; margin-right: 0.5rem; color: #e63946;"></i> Report Found</a></li>
                <li style="margin-bottom: 0.8rem;"><a href="missing-list.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;"><i class="fas fa-chevron-right" style="font-size: 0.8rem; margin-right: 0.5rem; color: #e63946;"></i> Missing Persons</a></li>
                <li style="margin-bottom: 0.8rem;"><a href="search.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;"><i class="fas fa-chevron-right" style="font-size: 0.8rem; margin-right: 0.5rem; color: #e63946;"></i> Search</a></li>
            </ul>
        </div>
        
        <!-- Contact Info -->
        <div>
            <h3 style="color: #e63946; margin-bottom: 1rem; font-size: 1.3rem;">Contact Info</h3>
            <p style="color: #ccc; margin-bottom: 0.8rem;"><i class="fas fa-map-marker-alt" style="color: #e63946; margin-right: 0.5rem;"></i> Disaster Management Office, New Delhi</p>
            <p style="color: #ccc; margin-bottom: 0.8rem;"><i class="fas fa-phone" style="color: #e63946; margin-right: 0.5rem;"></i> Helpline: 1078 (Toll Free)</p>
            <p style="color: #ccc; margin-bottom: 0.8rem;"><i class="fas fa-envelope" style="color: #e63946; margin-right: 0.5rem;"></i> support@disasterx.gov.in</p>
            <p style="color: #ccc;"><i class="fas fa-clock" style="color: #e63946; margin-right: 0.5rem;"></i> 24/7 Emergency Support</p>
        </div>
        
        <!-- Emergency Numbers -->
        <div>
            <h3 style="color: #e63946; margin-bottom: 1rem; font-size: 1.3rem;">Emergency</h3>
            <div style="background: rgba(230, 57, 70, 0.1); padding: 1rem; border-radius: 10px; border-left: 4px solid #e63946;">
                <p style="color: white; margin-bottom: 0.5rem;"><strong>National Disaster Response Force</strong></p>
                <p style="color: #e63946; font-size: 1.5rem; font-weight: bold;">011-24363260</p>
                <p style="color: #ccc; margin-top: 0.5rem; font-size: 0.9rem;">24x7 Emergency Helpline</p>
            </div>
        </div>
    </div>
    
    <!-- Copyright Line -->
    <div style="max-width: 1200px; margin: 2rem auto 0; padding-top: 2rem; border-top: 1px solid #333; text-align: center; color: #888;">
        <p>&copy; <?php echo date('Y'); ?> DisasterX ReUnite Portal. All rights reserved. | Developed for Disaster Management</p>
        <p style="margin-top: 0.5rem; font-size: 0.9rem;">
            <i class="fas fa-heart" style="color: #e63946;"></i> 
            Helping families reunite during natural disasters
            <i class="fas fa-heart" style="color: #e63946;"></i>
        </p>
    </div>
</footer>

<!-- Floating Back to Top Button -->
<button onclick="scrollToTop()" id="backToTop" style="display: none; position: fixed; bottom: 30px; right: 30px; background: #e63946; color: white; width: 50px; height: 50px; border: none; border-radius: 50%; cursor: pointer; box-shadow: 0 4px 15px rgba(230,57,70,0.3); z-index: 99; font-size: 1.2rem; transition: all 0.3s;">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- Floating Back Button (for navigation) -->
<a href="javascript:history.back()" class="back-btn-floating" style="position: fixed; bottom: 90px; right: 30px; background: #415a77; color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; box-shadow: 0 4px 15px rgba(0,0,0,0.3); z-index: 99; font-size: 1.2rem; transition: all 0.3s;" title="Go Back">
    <i class="fas fa-arrow-left"></i>
</a>

<!-- Floating Home Button -->
<a href="index.php" class="home-btn-floating" style="position: fixed; bottom: 150px; right: 30px; background: #2a9d8f; color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; box-shadow: 0 4px 15px rgba(0,0,0,0.3); z-index: 99; font-size: 1.2rem; transition: all 0.3s;" title="Go Home">
    <i class="fas fa-home"></i>
</a>

<script>
// Back to Top Button functionality
window.onscroll = function() {
    const backToTop = document.getElementById('backToTop');
    if (document.body.scrollTop > 300 || document.documentElement.scrollTop > 300) {
        backToTop.style.display = 'block';
    } else {
        backToTop.style.display = 'none';
    }
};

function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Hover effects for floating buttons
document.querySelectorAll('.back-btn-floating, .home-btn-floating, #backToTop').forEach(btn => {
    btn.addEventListener('mouseenter', function() {
        this.style.transform = 'scale(1.1)';
    });
    btn.addEventListener('mouseleave', function() {
        this.style.transform = 'scale(1)';
    });
});

// Hide back button on home page (optional)
if (window.location.pathname.endsWith('index.php') || window.location.pathname === '/DisasterX/') {
    document.querySelector('.back-btn-floating').style.display = 'none';
}

// Debug
console.log('✅ Footer loaded with floating buttons');
</script>

<!-- Add Font Awesome if not already included -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

</body>
</html>