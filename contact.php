<?php
// ============================================
// SINGLE PAGE CONTACT & RFQ FORM WITH DATABASE
// ============================================

// ============================================
// CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'u677332555_tapioverseas');
define('DB_USER', 'u677332555_tapioverseas');      
define('DB_PASS', 'TapiOverseas@786');          
define('DB_CHARSET', 'utf8mb4');

// ============================================
// DATABASE CONNECTION
// ============================================

// define('DB_HOST', 'localhost:3308');
// define('DB_NAME', 'tapi_overseas');
// define('DB_USER', 'root');      
// define('DB_PASS', '');          
// define('DB_CHARSET', 'utf8mb4');




try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// ============================================
// SESSION START
// ============================================
session_start();

// ============================================
// CSRF TOKEN
// ============================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ============================================
// FORM HANDLING
// ============================================
$message = '';
$messageType = '';
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    
    // CSRF Validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = 'Security validation failed. Please try again.';
        $messageType = 'danger';
    } else {
        
        // Sanitize and collect form data
        $formData = [
            'full_name' => trim(htmlspecialchars($_POST['full_name'] ?? '')),
            'email' => trim(htmlspecialchars($_POST['email'] ?? '')),
            'company_name' => trim(htmlspecialchars($_POST['company_name'] ?? '')),
            'purpose' => trim(htmlspecialchars($_POST['purpose'] ?? '')),
            'message' => trim(htmlspecialchars($_POST['message'] ?? ''))
        ];
        
        // ============================================
        // VALIDATION
        // ============================================
        $errors = [];
        
        // Validate Name
        if (empty($formData['full_name']) || strlen($formData['full_name']) < 2) {
            $errors[] = 'Please enter a valid name (minimum 2 characters).';
        }
        
        // Validate Email
        if (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        // Validate Purpose
        if (empty($formData['purpose'])) {
            $errors[] = 'Please select a purpose of contact.';
        }
        
        // Validate Message
        if (empty($formData['message']) || strlen($formData['message']) < 10) {
            $errors[] = 'Please provide a detailed message (minimum 10 characters).';
        }
        
        // Spam Check
        $spamWords = ['viagra', 'casino', 'porn', 'lottery', 'click here', 'bitcoin', 'crypto'];
        $messageLower = strtolower($formData['message']);
        foreach ($spamWords as $spam) {
            if (strpos($messageLower, $spam) !== false) {
                $errors[] = 'Your message contains inappropriate content. Please revise.';
                break;
            }
        }
        
        // ============================================
        // RATE LIMITING
        // ============================================
        if (empty($errors)) {
            $ip = $_SERVER['REMOTE_ADDR'];
            $rateLimitMinutes = 60;
            $maxMessages = 10;
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM contacts 
                WHERE ip_address = ? 
                AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
            ");
            $stmt->execute([$ip, $rateLimitMinutes]);
            $result = $stmt->fetch();
            
            if ($result['count'] >= $maxMessages) {
                $errors[] = 'You have exceeded the maximum number of messages. Please try again later.';
            }
        }
        
        // ============================================
        // INSERT INTO DATABASE
        // ============================================
        if (empty($errors)) {
            try {
                // Begin transaction
                $pdo->beginTransaction();
                
                // Insert contact
                $stmt = $pdo->prepare("
                    INSERT INTO contacts (
                        full_name, 
                        email, 
                        company_name, 
                        purpose, 
                        message, 
                        ip_address,
                        status
                    ) VALUES (?, ?, ?, ?, ?, ?, 'pending')
                ");
                
                $stmt->execute([
                    $formData['full_name'],
                    $formData['email'],
                    $formData['company_name'] ?: null,
                    $formData['purpose'],
                    $formData['message'],
                    $ip
                ]);
                
                $contactId = $pdo->lastInsertId();
                
                // Log the submission
                $stmt = $pdo->prepare("
                    INSERT INTO contact_logs (contact_id, action, ip_address, user_agent) 
                    VALUES (?, 'submitted', ?, ?)
                ");
                $stmt->execute([
                    $contactId,
                    $ip,
                    $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
                ]);
                
                // Commit transaction
                $pdo->commit();
                
                // ============================================
                // SEND EMAIL NOTIFICATION
                // ============================================
                $adminEmail = 'admin@tapioverseas.com';
                $subject = "New Contact Request - TAPI OVERSEAS LLP";
                
                $emailMessage = "
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; }
                            .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa; }
                            .header { background: #0b2239; color: white; padding: 15px; text-align: center; }
                            .content { padding: 20px; background: white; }
                            .field { margin-bottom: 15px; }
                            .label { font-weight: bold; color: #0b2239; }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                            <div class='header'>
                                <h2>New Contact Request</h2>
                            </div>
                            <div class='content'>
                                <div class='field'>
                                    <div class='label'>Name:</div>
                                    <div>{$formData['full_name']}</div>
                                </div>
                                <div class='field'>
                                    <div class='label'>Email:</div>
                                    <div>{$formData['email']}</div>
                                </div>
                                <div class='field'>
                                    <div class='label'>Company:</div>
                                    <div>" . ($formData['company_name'] ?: 'Not provided') . "</div>
                                </div>
                                <div class='field'>
                                    <div class='label'>Purpose:</div>
                                    <div>{$formData['purpose']}</div>
                                </div>
                                <div class='field'>
                                    <div class='label'>Message:</div>
                                    <div>" . nl2br(htmlspecialchars($formData['message'])) . "</div>
                                </div>
                                <hr>
                                <p style='font-size: 12px; color: #6c757d;'>
                                    This request was submitted from IP: {$ip}
                                </p>
                            </div>
                        </div>
                    </body>
                    </html>
                ";
                
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                $headers .= "From: " . $adminEmail . "\r\n";
                $headers .= "Reply-To: " . $formData['email'] . "\r\n";
                
                @mail($adminEmail, $subject, $emailMessage, $headers);
                
                // Success message
                $message = 'Your message has been sent successfully! We will get back to you within 24 hours.';
                $messageType = 'success';
                
                // Clear form data
                $formData = [];
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Contact submission error: " . $e->getMessage());
                $message = 'An error occurred while submitting your request. Please try again later.';
                $messageType = 'danger';
            }
        } else {
            // Display validation errors
            $message = implode('<br>', $errors);
            $messageType = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us & RFQ | TAPI OVERSEAS LLP</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- Google Fonts: Montserrat -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/responsive.css">
    
    <style>
        /* Custom styles for notifications and form */
        .alert-custom {
            border-radius: 50px;
            padding: 15px 25px;
            font-weight: 500;
            border: none;
        }
        .alert-custom i {
            font-size: 1.2rem;
            margin-right: 10px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #0b2239;
            box-shadow: 0 0 0 0.25rem rgba(11, 34, 57, 0.1);
        }
        .btn-outline-custom {
            color: #0b2239;
            border: 2px solid #0b2239;
            background: transparent;
            transition: all 0.3s ease;
        }
        .btn-outline-custom:hover {
            background: #0b2239;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(11, 34, 57, 0.3);
        }
        .btn-outline-custom:active {
            transform: translateY(0);
        }
        .hero {
            position: relative;
            min-height: 60vh;
            display: flex;
            align-items: center;
            overflow: hidden;
        }
        .hero-video-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }
        .hero-video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1;
        }
        .hero-content {
            position: relative;
            z-index: 2;
            color: white;
        }
        .hero-heading {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.2;
        }
        .hero-description {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 600px;
        }
        .custom-navbar {
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            padding: 12px 0;
        }
        .brand-title {
            font-weight: 800;
            font-size: 1.2rem;
            color: #0b2239;
            display: block;
            line-height: 1.2;
        }
        .brand-tagline {
            font-size: 0.7rem;
            color: #6c757d;
            font-weight: 500;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .nav-link {
            font-weight: 600;
            color: #333 !important;
            padding: 8px 16px !important;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            color: #0b2239 !important;
        }
        .nav-link.active {
            color: #0b2239 !important;
            border-bottom: 3px solid #0b2239;
        }
        .footer-links a {
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .footer-links a:hover {
            color: #0b2239;
            padding-left: 5px;
        }
        .footer-col-title {
            font-size: 0.85rem;
            font-weight: 700;
            color: #0b2239;
            letter-spacing: 1px;
        }
        @media (max-width: 768px) {
            .hero-heading {
                font-size: 2.2rem;
            }
            .hero-description {
                font-size: 1rem;
            }
        }
    </style>
    <!-- Favicon -->
<link rel="icon" type="image/png" sizes="32x32" href="images/favicon.png">
<link rel="apple-touch-icon" sizes="180x180" href="images/favicon.png">
</head>
<body>

    <!-- ============================================
    MAIN NAVBAR
    ============================================ -->
    <nav class="navbar navbar-expand-lg fixed-top custom-navbar">
        <div class="container">

            <!-- Logo & Branding -->
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="images/logo.png" class="logo" alt="TAPI Overseas Logo" style="height: 40px; width: auto;" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'><circle cx=\'20\' cy=\'20\' r=\'18\' fill=\'%230b2239\'/></svg>'">
                <div class="brand-text-group">
                    <span class="brand-title">TAPI OVERSEAS LLP</span>
                    <span class="brand-tagline">Trade Beyond Boundaries</span>
                </div>
            </a>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler border-0 shadow-none" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbar"
                aria-controls="navbar" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list text-dark fs-2 hamburger-icon"></i>
            </button>

            <!-- Menu Links -->
            <div class="collapse navbar-collapse justify-content-end" id="navbar">
                <ul class="navbar-nav align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="commodities.html">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a class="btn btn-outline-custom rounded-pill px-4" href="contact.php">Start RFQ</a>
                    </li>
                </ul>
            </div>

        </div>
    </nav>

    <!-- ============================================
    CONTACT HERO SECTION
    ============================================ -->
    <section class="hero product-hero">
        <div class="hero-video-container">
            <video autoplay muted loop playsinline class="hero-video">
                <source src="assets/videos/product page/product page video.mp4" type="video/mp4">
                Your browser does not support HTML5 video.
            </video>
        </div>

        <div class="overlay"></div>

        <div class="container hero-content h-100">
            <div class="row h-100 align-items-center">
                <div class="col-lg-8">
                    <span class="badge bg-light text-dark mb-3 px-3 py-2 rounded-pill fw-semibold">Get In Touch</span>
                    <h1 class="hero-heading">
                        Contact Us &<br>
                        Request for Quotation
                    </h1>
                    <p class="hero-description">
                        Connect with our global trading and procurement specialists. Share your requirements and we will craft a prompt, tailored solution for your business.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================
    CONTACT & RFQ FORM SECTION
    ============================================ -->
    <section class="py-5 bg-white">
        <div class="container py-lg-4">
            
            <!-- Display Messages -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-custom d-flex align-items-center mb-4 shadow-sm" role="alert">
                    <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?>"></i>
                    <div><?php echo $message; ?></div>
                </div>
            <?php endif; ?>
            
            <div class="row g-5">
                
                <!-- ==========================================
                LEFT COLUMN: COMPANY INFO
                ========================================== -->
                <div class="col-lg-4">
                    <div class="p-4 bg-light rounded-4 shadow-sm h-100">
                        <h3 class="fw-bold text-dark mb-4 text-uppercase fs-4 border-bottom pb-3">Corporate Office</h3>

                        <!-- Address -->
                        <div class="mb-4">
                            <div class="d-flex align-items-start mb-2">
                                <i class="bi bi-geo-alt-fill text-primary fs-5 me-2 mt-1"></i>
                                <h5 class="fw-bold text-dark mb-0 pt-1">Surat Headquarters</h5>
                            </div>
                            <p class="text-muted small ps-4 mb-0">SHOP NO. G-25, RAJ MAHEL COMPLEX, VIP Road, Vesu, Surat - 395007 Gujarat, India</p>
                        </div>

                        <!-- Email -->
                        <div class="mb-4">
                            <div class="d-flex align-items-start mb-2">
                                <i class="bi bi-envelope-fill text-primary fs-5 me-2 mt-1"></i>
                                <h5 class="fw-bold text-dark mb-0 pt-1">Email Support</h5>
                            </div>
                            <p class="text-muted small ps-4 mb-0"><a href="mailto:info.tapioverseas@gmail.com" class="text-decoration-none text-muted">info.tapioverseas@gmail.com</a></p>
                        </div>

                        <!-- Branch Locations -->
                        <div class="mb-2">
                            <div class="d-flex align-items-start mb-2">
                                <i class="bi bi-building text-primary fs-5 me-2 mt-1"></i>
                                <h5 class="fw-bold text-dark mb-0 pt-1">Branch Locations</h5>
                            </div>
                            <p class="text-muted small ps-4 mb-0"><strong>Surat:</strong> G-25, RAJ MAHEL COMPLEX, VIP Road, Vesu, Surat - 395007 Gujarat, India</p>  
                            <p class="text-muted small ps-4 mb-2"><strong>Dubai:</strong> Ajman One Tower , Ajman, UAE</p>
                            <p class="text-muted large ps-4 mb-0"><strong>Contact us:</strong></p>
                            <p class="text-muted large ps-4 mb-0"><strong></strong><b> Mr Mukesh Kumar (CEO)</b></p>
                            <p class="text-muted large ps-4 mb-0"><strong></strong><b> Mr Vikram Shetty (HoIS)</b></p>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                RIGHT COLUMN: RFQ FORM
                ========================================== -->
                <div class="col-lg-8">
                    <div class="p-4 p-lg-5 bg-light rounded-4 shadow-sm">
                        <h2 class="fw-bold text-dark mb-3 text-uppercase fs-3">Send Us a Message / RFQ</h2>
                        <p class="text-muted mb-4 small">Please fill out the details below. Fields marked with an asterisk (<span class="text-danger">*</span>) are required.</p>

                        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" class="needs-validation" novalidate>
                            
                            <!-- CSRF Token -->
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            
                            <div class="row g-3">
                                
                                <!-- Full Name -->
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control rounded-pill px-3 py-2" id="full_name" name="full_name" placeholder="Enter your full name" value="<?php echo htmlspecialchars($formData['full_name'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">Please provide your name.</div>
                                </div>

                                <!-- Email -->
                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control rounded-pill px-3 py-2" id="email" name="email" placeholder="name@example.com" value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">Please provide a valid email address.</div>
                                </div>

                                <!-- Company Name (Optional) -->
                                <div class="col-md-6">
                                    <label for="company_name" class="form-label fw-semibold small">Company Name <span class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="text" class="form-control rounded-pill px-3 py-2" id="company_name" name="company_name" placeholder="Enter company name" value="<?php echo htmlspecialchars($formData['company_name'] ?? ''); ?>">
                                </div>

                                <!-- Purpose of Contact -->
                                <div class="col-md-6">
                                    <label for="purpose" class="form-label fw-semibold small">Purpose of Contact <span class="text-danger">*</span></label>
                                    <select class="form-select rounded-pill px-3 py-2" id="purpose" name="purpose" required>
                                        <option value="" <?php echo empty($formData['purpose']) ? 'selected' : ''; ?> disabled>Select purpose...</option>
                                        <option value="RFQ" <?php echo isset($formData['purpose']) && $formData['purpose'] === 'RFQ' ? 'selected' : ''; ?>>Request for Quotation (RFQ)</option>
                                        <option value="ImportExport" <?php echo isset($formData['purpose']) && $formData['purpose'] === 'ImportExport' ? 'selected' : ''; ?>>Import / Export Inquiry</option>
                                        <option value="Partnership" <?php echo isset($formData['purpose']) && $formData['purpose'] === 'Partnership' ? 'selected' : ''; ?>>Strategic Partnership</option>
                                        <option value="General" <?php echo isset($formData['purpose']) && $formData['purpose'] === 'General' ? 'selected' : ''; ?>>General Inquiry</option>
                                    </select>
                                    <div class="invalid-feedback">Please select a purpose of contact.</div>
                                </div>

                                <!-- Message -->
                                <div class="col-12">
                                    <label for="message" class="form-label fw-semibold small">Message <span class="text-danger">*</span></label>
                                    <textarea class="form-control rounded-4 p-3" id="message" name="message" rows="5" placeholder="Write anything you want us to know before we connect (commodities required, quantities, destination ports, specifications, etc.)..." required><?php echo htmlspecialchars($formData['message'] ?? ''); ?></textarea>
                                    <div class="invalid-feedback">Please write a message (minimum 10 characters).</div>
                                </div>

                                <!-- Submit Button -->
                                <div class="col-12 mt-4 text-end">
                                    <button type="submit" name="submit_contact" class="btn btn-outline-custom rounded-pill px-5 py-3 fw-bold shadow-sm">
                                        Submit Request <i class="bi bi-arrow-right ms-2"></i>
                                    </button>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- ============================================
    FOOTER SECTION
    ============================================ -->
    <footer class="footer-section pt-5 pb-4 bg-white border-top">
        <div class="container py-lg-4">
            <div class="row g-4 justify-content-between">
                <div class="col-6 col-md-3 col-lg-2">
                    <h5 class="footer-col-title text-uppercase mb-3">Quick Links</h5>
                    <ul class="list-unstyled footer-links">
                        <li class="mb-2"><a href="index.php">Home</a></li>
                        <li class="mb-2"><a href="commodities.html">Products</a></li>
                        <li class="mb-2"><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <h5 class="footer-col-title text-uppercase mb-3">Site Information</h5>
                    <ul class="list-unstyled footer-links">
                        <li class="mb-2"><a href="terms-condition.html">Terms & Conditions</a></li>
                        <li class="mb-2"><a href="privacy-policy.html">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-6 col-lg-5">
                    <h5 class="footer-col-title text-uppercase mb-3">Locations</h5>
                    <div class="location-item mb-3">
                        <p class="fw-bold mb-1 text-dark">📍 Surat, Gujarat</p>
                        <p class="text-muted small mb-0">SHOP NO. G-25, RAJ MAHEL COMPLEX, VIP Road, Vesu, Surat - 395007 Gujarat, India</p>
                    </div>
                    <div class="location-item mb-3">
                        <p class="fw-bold mb-1 text-dark">📍 Dubai, UAE</p>
                        <p class="text-muted small mb-0">Ajman One Tower , Ajman, UAE</p>
                    </div>
                </div>
            </div>
            <div class="row mt-5 pt-4 border-top">
                <div class="col-12 text-center">
                    <p class="text-muted small mb-0">&copy; 2026 TAPI OVERSEAS LLP. All Rights Reserved.</p>
                </div>
            </div>
        </div>
    </footer>
    <!-- ============================================
    SCRIPTS
    ============================================ -->
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Form Validation -->
    <script>
        (function() {
            'use strict';
            var forms = document.querySelectorAll('.needs-validation');
            Array.prototype.slice.call(forms).forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
        
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 500);
                }, 5000);
            });
        });
    </script>
    
    <!-- Custom JS -->
    <script src="js/script.js"></script>
    <!-- WhatsApp Floating Widget -->
    <a href="https://wa.me/+917830126220" target="_blank" class="whatsapp-float">
        <i class="bi bi-whatsapp"></i>
    </a>
</body>
</html>