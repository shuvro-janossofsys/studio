<?php
include 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Studio89 - Professional Video Resume Platform</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --bg-black: #000000;
            --text-white: #FFFFFF;
            --accent-silver: #C0C0C0;
            --matte-gray: #1a1a1a;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-black);
            color: var(--text-white);
            margin: 0;
            padding: 0;
        }
        
        .navbar {
            background-color: rgba(26, 26, 26, 0.95) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--accent-silver);
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--bg-black) 0%, var(--matte-gray) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 50%, rgba(192, 192, 192, 0.1) 0%, transparent 50%);
        }
        
        .section-title {
            color: var(--text-white);
            font-weight: 600;
            margin-bottom: 2rem;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--accent-silver);
        }
        
        .card-custom {
            background: var(--matte-gray);
            border: 1px solid var(--accent-silver);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card-custom:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(192, 192, 192, 0.2);
        }
        
        .btn-custom {
            background: linear-gradient(45deg, var(--accent-silver), #ffffff);
            color: var(--bg-black);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(192, 192, 192, 0.3);
        }
        
        .testimonial-card {
            background: var(--matte-gray);
            border: 1px solid var(--accent-silver);
            border-radius: 15px;
            padding: 2rem;
            margin: 1rem 0;
        }
        
        .video-slider {
            background: var(--matte-gray);
            border-radius: 15px;
            padding: 2rem;
            border: 1px solid var(--accent-silver);
        }
        
        footer {
            background: var(--matte-gray);
            border-top: 1px solid var(--accent-silver);
            padding: 3rem 0 1rem;
        }
        
        .glass-effect {
            background: rgba(26, 26, 26, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(192, 192, 192, 0.2);
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">
            <i class="fas fa-video me-2"></i>Studio89
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">About Us</a></li>
                <li class="nav-item"><a class="nav-link" href="#mission">Mission</a></li>
                <li class="nav-item"><a class="nav-link" href="#vision">Vision</a></li>
            </ul>
            
            <div class="d-flex">
                <a href="auth/login.php" class="btn btn-outline-light me-2">Login</a>
                <a href="auth/register.php" class="btn btn-custom">Get Started</a>
            </div>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section id="home" class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Create Your Professional Video Resume</h1>
                <p class="lead mb-4">Stand out from the crowd with HR-validated scripts, professional video production, and career-boosting video resumes.</p>
                <div class="d-flex gap-3">
                    <a href="auth/register.php" class="btn btn-custom btn-lg">Get Started</a>
                    <a href="#about" class="btn btn-outline-light btn-lg">Learn More</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="video-slider glass-effect">
                    <h4 class="text-center mb-4">Our Recent Projects</h4>
                    <div class="text-center">
                        <i class="fas fa-play-circle fa-5x text-silver mb-3"></i>
                        <p>Professional video resumes that get results</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="py-5">
    <div class="container">
        <h2 class="section-title">About Us</h2>
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card-custom p-4">
                    <p class="mb-3">Studio89 is a pioneering platform dedicated to revolutionizing the job application process through professional video resumes.</p>
                    <p class="mb-3">We combine HR expertise with professional video production to create compelling video resumes that showcase your unique personality and skills.</p>
                    <p>Our team of HR professionals and video editors work together to ensure your video resume meets industry standards while highlighting your strengths.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision -->
<section id="mission" class="py-5 bg-dark">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 mb-4">
                <h2 class="section-title">Our Mission</h2>
                <div class="card-custom p-4">
                    <p>To democratize access to professional video resume creation, making it easy for job seekers to showcase their talents and personality to potential employers.</p>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <h2 class="section-title">Our Vision</h2>
                <div class="card-custom p-4">
                    <p>To become the global standard for video resume creation, bridging the gap between traditional resumes and modern digital recruitment practices.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section id="testimonials" class="py-5">
    <div class="container">
        <h2 class="section-title text-center">What Our Clients Say</h2>
        <div class="row" id="testimonials-container">
            <!-- Testimonials will be loaded via AJAX -->
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5><i class="fas fa-video me-2"></i>Studio89</h5>
                <p>Professional Video Resume Creation Platform</p>
            </div>
            <div class="col-lg-4 mb-4">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="#home" class="text-light">Home</a></li>
                    <li><a href="#about" class="text-light">About Us</a></li>
                    <li><a href="#mission" class="text-light">Mission & Vision</a></li>
                    <li><a href="#testimonials" class="text-light">Testimonials</a></li>
                </ul>
            </div>
            <div class="col-lg-4 mb-4">
                <h5>Contact Info</h5>
                <p><i class="fas fa-phone me-2"></i> +1 234 567 890</p>
                <p><i class="fas fa-envelope me-2"></i> info@studio89.com</p>
            </div>
        </div>
        <hr class="bg-silver">
        <div class="text-center">
            <p>&copy; 2024 Studio89. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    // Load testimonials
    $.get('includes/get_testimonials.php', function(data) {
        $('#testimonials-container').html(data);
    }).fail(function() {
        console.log('Failed to load testimonials');
        $('#testimonials-container').html('<div class="col-12 text-center"><p class="text-silver">Testimonials coming soon...</p></div>');
    });
    
    // Safe smooth scrolling
    $('a[href^="#"]').on('click', function(e) {
        e.preventDefault();
        
        var target = $(this).attr('href');
        var $target = $(target);
        
        // Check if target exists and has position
        if ($target.length && $target.offset()) {
            var navbarHeight = $('.navbar').outerHeight() || 70;
            
            $('html, body').animate({
                scrollTop: $target.offset().top - navbarHeight
            }, 500);
        }
    });

    // Handle navbar active states
    $(window).scroll(function() {
        var scrollPos = $(document).scrollTop();
        
        $('.navbar-nav .nav-link').each(function() {
            var currLink = $(this);
            var refElement = $(currLink.attr('href'));
            
            if (refElement.length && refElement.position().top <= scrollPos + 100 && 
                refElement.position().top + refElement.height() > scrollPos) {
                $('.navbar-nav .nav-link').removeClass('active');
                currLink.addClass('active');
            }
        });
    });
});
</script>

</body>
</html>