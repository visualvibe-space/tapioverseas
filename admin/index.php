<?php
// ============================================
// ADMIN PANEL - TAPI OVERSEAS
// ============================================

// ============================================
// CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'u677332555_tapioverseas');
define('DB_USER', 'u677332555_tapioverseas');        // Change to your database username
define('DB_PASS', 'TapiOverseas@786');            // Change to your database password
define('DB_CHARSET', 'utf8mb4');

// ============================================
// DATABASE CONNECTION
// ============================================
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
// LOGIN HANDLING
// ============================================
$loginError = '';

// Check if user is already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    // User is logged in, proceed
} else {
    // Handle login attempt
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        
        if (empty($username) || empty($password)) {
            $loginError = 'Please enter both username and password.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                // Check password (using password_verify for hashed passwords)
                // For demo, we'll check plain text or hash
                if ($user) {
                    // If password is hashed (use password_verify)
                    if (password_verify($password, $user['password_hash'])) {
                        $_SESSION['admin_logged_in'] = true;
                        $_SESSION['admin_user'] = $user['full_name'] ?? $user['username'];
                        $_SESSION['admin_id'] = $user['id'];
                        $_SESSION['admin_role'] = $user['role'];
                        
                        // Update last login
                        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        
                        // Redirect to avoid form resubmission
                        header('Location: ' . $_SERVER['PHP_SELF']);
                        exit;
                    } else {
                        $loginError = 'Invalid username or password.';
                    }
                } else {
                    $loginError = 'Invalid username or password.';
                }
            } catch (PDOException $e) {
                $loginError = 'Database error occurred. Please try again.';
                error_log("Login error: " . $e->getMessage());
            }
        }
    }
    
    // If not logged in, show login page
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Admin Login - TAPI OVERSEAS</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
            <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
            <style>
                body {
                    font-family: 'Montserrat', sans-serif;
                    background: linear-gradient(135deg, #0b2239 0%, #1a3a5c 100%);
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .login-card {
                    background: white;
                    border-radius: 20px;
                    padding: 50px 40px;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                    max-width: 420px;
                    width: 100%;
                }
                .login-logo {
                    text-align: center;
                    margin-bottom: 30px;
                }
                .login-logo h2 {
                    font-weight: 800;
                    color: #0b2239;
                    font-size: 1.8rem;
                }
                .login-logo p {
                    color: #6c757d;
                    font-size: 0.9rem;
                }
                .login-logo i {
                    font-size: 3rem;
                    color: #0b2239;
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 50%;
                    margin-bottom: 10px;
                }
                .btn-login {
                    background: #0b2239;
                    color: white;
                    border: none;
                    padding: 12px;
                    font-weight: 600;
                    border-radius: 50px;
                    transition: all 0.3s ease;
                }
                .btn-login:hover {
                    background: #1a3a5c;
                    transform: translateY(-2px);
                    box-shadow: 0 5px 15px rgba(11, 34, 57, 0.3);
                }
                .form-control {
                    border-radius: 50px;
                    padding: 12px 20px;
                    border: 2px solid #e9ecef;
                }
                .form-control:focus {
                    border-color: #0b2239;
                    box-shadow: 0 0 0 0.25rem rgba(11, 34, 57, 0.1);
                }
                .alert-custom {
                    border-radius: 50px;
                    padding: 12px 20px;
                }
            </style>
        </head>
        <body>
            <div class="login-card">
                <div class="login-logo">
                    <i class="bi bi-shield-lock-fill"></i>
                    <h2>TAPI OVERSEAS</h2>
                    <p>Administrator Login</p>
                </div>
                
                <?php if ($loginError): ?>
                    <div class="alert alert-danger alert-custom d-flex align-items-center mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div><?php echo htmlspecialchars($loginError); ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Enter username" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-login w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <small class="text-muted">Default: admin / Admin@123</small>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// ============================================
// LOGOUT HANDLING
// ============================================
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// ============================================
// UPDATE STATUS HANDLING
// ============================================
if (isset($_POST['update_status']) && isset($_POST['contact_id']) && isset($_POST['status'])) {
    $contactId = (int)$_POST['contact_id'];
    $status = $_POST['status'];
    $validStatus = ['pending', 'read', 'replied'];
    
    if (in_array($status, $validStatus)) {
        try {
            $stmt = $pdo->prepare("UPDATE contacts SET status = ? WHERE id = ?");
            $stmt->execute([$status, $contactId]);
            
            // Log the action
            $stmt = $pdo->prepare("
                INSERT INTO contact_logs (contact_id, action, ip_address, user_agent) 
                VALUES (?, 'status_updated', ?, ?)
            ");
            $stmt->execute([
                $contactId,
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ]);
            
            $statusMessage = 'Status updated successfully!';
            $statusType = 'success';
        } catch (PDOException $e) {
            $statusMessage = 'Error updating status.';
            $statusType = 'danger';
            error_log("Status update error: " . $e->getMessage());
        }
    }
}

// ============================================
// DELETE CONTACT HANDLING
// ============================================
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $contactId = (int)$_GET['delete'];
    
    // Check for confirmation
    if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
        try {
            // Delete contact logs first (foreign key constraint)
            $stmt = $pdo->prepare("DELETE FROM contact_logs WHERE contact_id = ?");
            $stmt->execute([$contactId]);
            
            // Delete contact
            $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
            $stmt->execute([$contactId]);
            
            $statusMessage = 'Contact deleted successfully!';
            $statusType = 'success';
        } catch (PDOException $e) {
            $statusMessage = 'Error deleting contact.';
            $statusType = 'danger';
            error_log("Delete error: " . $e->getMessage());
        }
    } else {
        // Show confirmation dialog via JavaScript
        echo "<script>
            if (confirm('Are you sure you want to delete this contact entry? This action cannot be undone.')) {
                window.location.href = '?delete={$contactId}&confirm=yes';
            } else {
                window.location.href = '?';
            }
        </script>";
        exit;
    }
}

// ============================================
// FILTER AND PAGINATION
// ============================================
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$whereConditions = [];
$params = [];

if ($statusFilter !== 'all') {
    $whereConditions[] = "status = ?";
    $params[] = $statusFilter;
}

if (!empty($searchQuery)) {
    $whereConditions[] = "(full_name LIKE ? OR email LIKE ? OR company_name LIKE ? OR message LIKE ?)";
    $searchParam = "%{$searchQuery}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM contacts {$whereClause}");
$countStmt->execute($params);
$totalRecords = $countStmt->fetch()['total'];
$totalPages = ceil($totalRecords / $limit);

// Get contacts
$sql = "SELECT * FROM contacts {$whereClause} ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$contacts = $stmt->fetchAll();

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
        SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied
    FROM contacts
");
$stats = $statsStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - TAPI OVERSEAS</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background: #f4f6f9;
        }
        .sidebar {
            background: #0b2239;
            min-height: 100vh;
            padding: 20px 0;
        }
        .sidebar-brand {
            color: white;
            padding: 0 20px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        .sidebar-brand h3 {
            font-weight: 800;
            font-size: 1.5rem;
            margin: 0;
        }
        .sidebar-brand small {
            color: #8ba0b8;
            font-size: 0.7rem;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li {
            padding: 0 20px;
            margin-bottom: 5px;
        }
        .sidebar-menu a {
            color: #8ba0b8;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.9rem;
        }
        .sidebar-menu a i {
            margin-right: 12px;
            font-size: 1.2rem;
            width: 24px;
        }
        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.15);
            color: white;
        }
        .sidebar-menu a .badge {
            margin-left: auto;
            background: #e74c3c;
        }
        .main-content {
            padding: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-left: 4px solid #0b2239;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #0b2239;
        }
        .stat-card .stat-label {
            color: #6c757d;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-card .stat-icon {
            font-size: 2.5rem;
            opacity: 0.2;
            float: right;
        }
        .stat-card.pending { border-left-color: #f39c12; }
        .stat-card.read { border-left-color: #3498db; }
        .stat-card.replied { border-left-color: #2ecc71; }
        
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-top: 30px;
        }
        .table th {
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            border-bottom: 2px solid #e9ecef;
        }
        .table td {
            vertical-align: middle;
            font-size: 0.9rem;
        }
        .status-badge {
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .status-badge.read { background: #cce5ff; color: #004085; }
        .status-badge.replied { background: #d4edda; color: #155724; }
        
        .message-preview {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .btn-action {
            padding: 5px 10px;
            font-size: 0.8rem;
            border-radius: 50px;
        }
        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .top-bar h4 {
            font-weight: 700;
            color: #0b2239;
            margin: 0;
        }
        .pagination-custom .page-link {
            border-radius: 50px;
            margin: 0 3px;
            color: #0b2239;
            border: none;
            padding: 8px 16px;
        }
        .pagination-custom .page-item.active .page-link {
            background: #0b2239;
            color: white;
        }
        .pagination-custom .page-link:hover {
            background: #e9ecef;
        }
        .filter-section {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .filter-section select, .filter-section input {
            border-radius: 50px;
            padding: 8px 20px;
            border: 2px solid #e9ecef;
        }
        .filter-section select:focus, .filter-section input:focus {
            border-color: #0b2239;
            box-shadow: none;
        }
        .btn-logout {
            color: #dc3545;
            border: 2px solid #dc3545;
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            background: transparent;
        }
        .btn-logout:hover {
            background: #dc3545;
            color: white;
        }
        .view-modal .modal-content {
            border-radius: 15px;
        }
        .view-modal .modal-header {
            background: #0b2239;
            color: white;
            border-radius: 15px 15px 0 0;
        }
        .view-modal .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        .detail-label {
            font-weight: 600;
            color: #0b2239;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .detail-value {
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                padding: 10px 0;
            }
            .main-content {
                padding: 15px;
            }
            .top-bar {
                flex-direction: column;
                gap: 15px;
            }
            .filter-section {
                flex-wrap: wrap;
                width: 100%;
            }
            .filter-section select, .filter-section input {
                flex: 1;
                min-width: 120px;
            }
            .stat-card {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    <div class="row g-0">
        
        <!-- ==========================================
        SIDEBAR
        ========================================== -->
        <div class="col-lg-2 col-md-3 sidebar">
            <div class="sidebar-brand">
                <h3><i class="bi bi-box-seam me-2"></i>TAPI</h3>
                <small>Administrator Panel</small>
            </div>
            <ul class="sidebar-menu">
                <li>
                    <a href="#" class="active">
                        <i class="bi bi-envelope"></i>
                        Messages
                        <span class="badge"><?php echo $stats['pending']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="?status=pending">
                        <i class="bi bi-clock"></i>
                        Pending
                        <span class="badge"><?php echo $stats['pending']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="?status=read">
                        <i class="bi bi-eye"></i>
                        Read
                        <span class="badge"><?php echo $stats['read_count']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="?status=replied">
                        <i class="bi bi-check-circle"></i>
                        Replied
                        <span class="badge"><?php echo $stats['replied']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="?logout=1" class="text-danger">
                        <i class="bi bi-box-arrow-right"></i>
                        Logout
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- ==========================================
        MAIN CONTENT
        ========================================== -->
        <div class="col-lg-10 col-md-9 main-content">
            
            <!-- Top Bar -->
            <div class="top-bar">
                <div>
                    <h4><i class="bi bi-envelope me-2"></i>Contact Messages</h4>
                    <small class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_user'] ?? 'Admin'); ?>!</small>
                </div>
                <a href="?logout=1" class="btn-logout">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
            </div>
            
            <!-- Status Messages -->
            <?php if (isset($statusMessage)): ?>
                <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" role="alert">
                    <i class="bi bi-<?php echo $statusType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?> me-2"></i>
                    <?php echo $statusMessage; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="bi bi-inbox stat-icon"></i>
                        <div class="stat-number"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total Messages</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card pending">
                        <i class="bi bi-clock-history stat-icon"></i>
                        <div class="stat-number"><?php echo $stats['pending']; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card read">
                        <i class="bi bi-eye stat-icon"></i>
                        <div class="stat-number"><?php echo $stats['read_count']; ?></div>
                        <div class="stat-label">Read</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card replied">
                        <i class="bi bi-check-circle stat-icon"></i>
                        <div class="stat-number"><?php echo $stats['replied']; ?></div>
                        <div class="stat-label">Replied</div>
                    </div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="table-container">
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <div class="filter-section">
                            <select class="form-select" onchange="window.location.href='?status='+this.value+'&search=<?php echo urlencode($searchQuery); ?>'">
                                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="read" <?php echo $statusFilter === 'read' ? 'selected' : ''; ?>>Read</option>
                                <option value="replied" <?php echo $statusFilter === 'replied' ? 'selected' : ''; ?>>Replied</option>
                            </select>
                            <form method="GET" action="" class="d-flex gap-2 flex-grow-1">
                                <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                                <input type="text" name="search" class="form-control" placeholder="Search by name, email, or message..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                                <button type="submit" class="btn btn-dark rounded-pill px-4">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if (!empty($searchQuery)): ?>
                                    <a href="?status=<?php echo htmlspecialchars($statusFilter); ?>" class="btn btn-outline-secondary rounded-pill px-4">
                                        <i class="bi bi-x-circle"></i> Clear
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <small class="text-muted">Showing <?php echo count($contacts); ?> of <?php echo $totalRecords; ?> entries</small>
                    </div>
                </div>
                
                <!-- Contacts Table -->
                <?php if (empty($contacts)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox display-1 text-muted"></i>
                        <h5 class="mt-3 text-muted">No messages found</h5>
                        <p class="text-muted small">Try adjusting your filters or search terms</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Company</th>
                                    <th>Purpose</th>
                                    <th>Message</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($contacts as $index => $contact): ?>
                                    <tr>
                                        <td><?php echo $offset + $index + 1; ?></td>
                                        <td><strong><?php echo htmlspecialchars($contact['full_name']); ?></strong></td>
                                        <td><a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>"><?php echo htmlspecialchars($contact['email']); ?></a></td>
                                        <td><?php echo htmlspecialchars($contact['company_name'] ?? '—'); ?></td>
                                        <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($contact['purpose']); ?></span></td>
                                        <td>
                                            <div class="message-preview" title="<?php echo htmlspecialchars($contact['message']); ?>">
                                                <?php echo htmlspecialchars(substr($contact['message'], 0, 50)) . (strlen($contact['message']) > 50 ? '...' : ''); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $contact['status']; ?>">
                                                <?php echo ucfirst($contact['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y', strtotime($contact['created_at'])); ?>
                                                <br>
                                                <small><?php echo date('h:i A', strtotime($contact['created_at'])); ?></small>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button class="btn btn-outline-primary btn-action" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#viewModal"
                                                        data-id="<?php echo $contact['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($contact['full_name']); ?>"
                                                        data-email="<?php echo htmlspecialchars($contact['email']); ?>"
                                                        data-company="<?php echo htmlspecialchars($contact['company_name'] ?? 'N/A'); ?>"
                                                        data-purpose="<?php echo htmlspecialchars($contact['purpose']); ?>"
                                                        data-message="<?php echo htmlspecialchars($contact['message']); ?>"
                                                        data-status="<?php echo $contact['status']; ?>"
                                                        data-date="<?php echo date('F d, Y h:i A', strtotime($contact['created_at'])); ?>"
                                                        data-ip="<?php echo htmlspecialchars($contact['ip_address'] ?? 'N/A'); ?>"
                                                        title="View Details">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                
                                                <form method="POST" action="" style="display: inline-block;">
                                                    <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                                    <input type="hidden" name="status" value="<?php echo $contact['status'] === 'pending' ? 'read' : ($contact['status'] === 'read' ? 'replied' : 'read'); ?>">
                                                    <button type="submit" name="update_status" class="btn btn-outline-success btn-action" title="Update Status">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                    </button>
                                                </form>
                                                
                                                <a href="?delete=<?php echo $contact['id']; ?>" class="btn btn-outline-danger btn-action" title="Delete" onclick="return confirm('Are you sure you want to delete this contact?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination pagination-custom justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page-1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>">
                                            <i class="bi bi-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page+1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
VIEW DETAILS MODAL
========================================== -->
<div class="modal fade view-modal" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-envelope me-2"></i>
                    Message Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="detail-label">Full Name</div>
                        <div class="detail-value" id="viewName">—</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Email Address</div>
                        <div class="detail-value" id="viewEmail">—</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Company</div>
                        <div class="detail-value" id="viewCompany">—</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Purpose</div>
                        <div class="detail-value" id="viewPurpose">—</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Status</div>
                        <div class="detail-value" id="viewStatus">—</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Date Submitted</div>
                        <div class="detail-value" id="viewDate">—</div>
                    </div>
                    <div class="col-12">
                        <div class="detail-label">Message</div>
                        <div class="detail-value" id="viewMessage" style="white-space: pre-wrap; max-height: 200px; overflow-y: auto;">—</div>
                    </div>
                    <div class="col-12">
                        <div class="detail-label">IP Address</div>
                        <div class="detail-value" id="viewIP">—</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">
                    Close
                </button>
                <a href="#" class="btn btn-primary rounded-pill px-4" id="viewReplyBtn">
                    <i class="bi bi-reply me-2"></i>Reply
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
SCRIPTS
========================================== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ============================================
// VIEW MODAL DATA POPULATION
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    var viewModal = document.getElementById('viewModal');
    
    viewModal.addEventListener('show.bs.modal', function(event) {
        var button = event.relatedTarget;
        
        // Get data from button attributes
        var id = button.getAttribute('data-id');
        var name = button.getAttribute('data-name');
        var email = button.getAttribute('data-email');
        var company = button.getAttribute('data-company');
        var purpose = button.getAttribute('data-purpose');
        var message = button.getAttribute('data-message');
        var status = button.getAttribute('data-status');
        var date = button.getAttribute('data-date');
        var ip = button.getAttribute('data-ip');
        
        // Populate modal fields
        document.getElementById('viewName').textContent = name;
        document.getElementById('viewEmail').textContent = email;
        document.getElementById('viewEmail').innerHTML = '<a href="mailto:' + email + '">' + email + '</a>';
        document.getElementById('viewCompany').textContent = company;
        document.getElementById('viewPurpose').textContent = purpose;
        document.getElementById('viewMessage').textContent = message;
        document.getElementById('viewDate').textContent = date;
        document.getElementById('viewIP').textContent = ip;
        
        // Status badge
        var statusBadge = document.getElementById('viewStatus');
        var statusText = status.charAt(0).toUpperCase() + status.slice(1);
        statusBadge.innerHTML = '<span class="status-badge ' + status + '">' + statusText + '</span>';
        
        // Reply button
        var replyBtn = document.getElementById('viewReplyBtn');
        replyBtn.href = 'mailto:' + email + '?subject=Re: Your inquiry to TAPI OVERSEAS';
    });
});

// ============================================
// AUTO-HIDE ALERTS
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// ============================================
// CONFIRM DELETE
// ============================================
document.querySelectorAll('.btn-outline-danger').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        if (!confirm('Are you sure you want to delete this contact? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
});
</script>

</body>
</html>