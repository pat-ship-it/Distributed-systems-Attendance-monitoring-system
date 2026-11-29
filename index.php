<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Attendance System — A unified platform for students, instructors, parents, and administrators.">
    <title>Attendance System — Welcome</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
    <style>
        /* =====================================================
           RESET & BASE
        ===================================================== */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --navy: #0a1628;
            --navy-light: #1a2942;
            --gold: #c9a961;
            --gold-bright: #e5c778;
            --cream: #faf7f0;
            --text: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --shadow-sm: 0 2px 8px rgba(10, 22, 40, 0.06);
            --shadow-md: 0 8px 24px rgba(10, 22, 40, 0.10);
            --shadow-lg: 0 20px 60px rgba(10, 22, 40, 0.15);
            --shadow-xl: 0 30px 80px rgba(10, 22, 40, 0.25);
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--cream);
            color: var(--text);
            line-height: 1.6;
            overflow-x: hidden;
            min-height: 100vh;
        }

        /* =====================================================
           ANIMATED BACKGROUND
        ===================================================== */
        .bg-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background:
                radial-gradient(circle at 15% 25%, rgba(201, 169, 97, 0.08) 0%, transparent 45%),
                radial-gradient(circle at 85% 75%, rgba(201, 169, 97, 0.06) 0%, transparent 45%),
                linear-gradient(135deg, #faf7f0 0%, #f4f0e6 50%, #faf7f0 100%);
        }

        .bg-shape {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            z-index: -1;
            opacity: 0.4;
            pointer-events: none;
        }

        .bg-shape-1 {
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(201, 169, 97, 0.35) 0%, transparent 70%);
            top: -200px;
            right: -200px;
            animation: float 20s ease-in-out infinite;
        }

        .bg-shape-2 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(10, 22, 40, 0.15) 0%, transparent 70%);
            bottom: -150px;
            left: -150px;
            animation: float 25s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%      { transform: translate(40px, -40px) scale(1.08); }
        }

        /* =====================================================
           TOP BAR (Presidential accent)
        ===================================================== */
        .top-bar {
            height: 4px;
            background: linear-gradient(90deg,
                var(--navy) 0%, var(--navy) 25%,
                var(--gold) 25%, var(--gold) 50%,
                var(--navy) 50%, var(--navy) 75%,
                var(--gold) 75%, var(--gold) 100%);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }

        /* =====================================================
           HEADER / NAV
        ===================================================== */
        .header {
            position: relative;
            padding: 60px 40px 40px;
            text-align: center;
        }

        .crest {
            width: 90px;
            height: 90px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-light) 100%);
            border-radius: 50%;
            font-size: 2.8rem;
            box-shadow:
                0 0 0 8px rgba(201, 169, 97, 0.15),
                0 0 0 16px rgba(201, 169, 97, 0.08),
                var(--shadow-lg);
            animation: crestIn 1s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .crest::before {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), transparent, var(--gold));
            z-index: -1;
            animation: rotate 8s linear infinite;
        }

        @keyframes crestIn {
            from { opacity: 0; transform: scale(0.5) rotate(-180deg); }
            to   { opacity: 1; transform: scale(1) rotate(0deg); }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to   { transform: rotate(360deg); }
        }

        .institution-name {
            font-family: 'Playfair Display', serif;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 6px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 12px;
            animation: fadeInUp 0.8s 0.2s both;
        }

        .main-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.5rem, 6vw, 4.5rem);
            font-weight: 900;
            color: var(--navy);
            letter-spacing: -1px;
            line-height: 1.05;
            margin-bottom: 16px;
            animation: fadeInUp 0.8s 0.3s both;
        }

        .main-title .accent {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-bright) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-style: italic;
        }

        .main-subtitle {
            font-size: clamp(1rem, 1.5vw, 1.15rem);
            color: var(--text-muted);
            max-width: 700px;
            margin: 0 auto;
            font-weight: 400;
            animation: fadeInUp 0.8s 0.4s both;
        }

        .main-subtitle strong {
            color: var(--navy);
            font-weight: 600;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .divider {
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
            margin: 32px auto;
            animation: fadeInUp 0.8s 0.5s both;
        }

        /* =====================================================
           MAIN PORTAL GRID
        ===================================================== */
        .portals-section {
            padding: 20px 40px 80px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .section-label {
            text-align: center;
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 12px;
            animation: fadeInUp 0.8s 0.6s both;
        }

        .section-title {
            text-align: center;
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.8rem, 3vw, 2.4rem);
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 48px;
            animation: fadeInUp 0.8s 0.7s both;
        }

        .portals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 28px;
            max-width: 1300px;
            margin: 0 auto;
        }

        /* =====================================================
           PORTAL CARD
        ===================================================== */
        .portal-card {
            position: relative;
            background: var(--white);
            border-radius: 20px;
            padding: 40px 32px;
            text-decoration: none;
            color: var(--text);
            overflow: hidden;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(10, 22, 40, 0.06);
            display: flex;
            flex-direction: column;
            animation: fadeInUp 0.8s both;
        }

        .portal-card:nth-child(1) { animation-delay: 0.8s; }
        .portal-card:nth-child(2) { animation-delay: 0.9s; }
        .portal-card:nth-child(3) { animation-delay: 1.0s; }
        .portal-card:nth-child(4) { animation-delay: 1.1s; }

        .portal-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--accent-color, var(--gold));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .portal-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, var(--accent-color, var(--gold)) 0%, transparent 60%);
            opacity: 0;
            transition: opacity 0.5s ease;
            pointer-events: none;
        }

        .portal-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
            border-color: var(--accent-color, var(--gold));
        }

        .portal-card:hover::before {
            transform: scaleX(1);
        }

        .portal-card:hover::after {
            opacity: 0.05;
        }

        .portal-card:hover .portal-icon {
            transform: scale(1.15) rotate(-5deg);
            background: var(--accent-color, var(--gold));
            color: var(--white);
        }

        .portal-card:hover .portal-arrow {
            transform: translateX(6px);
            color: var(--accent-color, var(--gold));
        }

        /* Card accent colors per role */
        .portal-card.student    { --accent-color: #14b8a6; }
        .portal-card.instructor { --accent-color: #ea580c; }
        .portal-card.parent     { --accent-color: #7c3aed; }
        .portal-card.admin      { --accent-color: #1e293b; }

        .portal-icon {
            width: 72px;
            height: 72px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            background: rgba(201, 169, 97, 0.12);
            color: var(--accent-color, var(--gold));
            margin-bottom: 24px;
            transition: var(--transition);
            position: relative;
            z-index: 1;
        }

        .portal-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }

        .portal-desc {
            font-size: 0.92rem;
            color: var(--text-muted);
            margin-bottom: 24px;
            flex-grow: 1;
            position: relative;
            z-index: 1;
        }

        .portal-features {
            list-style: none;
            margin-bottom: 24px;
            position: relative;
            z-index: 1;
        }

        .portal-features li {
            font-size: 0.82rem;
            color: var(--text-muted);
            padding: 4px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .portal-features li::before {
            content: '✓';
            color: var(--accent-color, var(--gold));
            font-weight: 700;
            font-size: 0.75rem;
        }

        .portal-cta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 20px;
            border-top: 1px solid rgba(10, 22, 40, 0.08);
            position: relative;
            z-index: 1;
        }

        .portal-cta span {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--navy);
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .portal-arrow {
            font-size: 1.3rem;
            color: var(--text-muted);
            transition: var(--transition);
        }

        /* =====================================================
           FOOTER
        ===================================================== */
        .footer {
            text-align: center;
            padding: 40px 24px;
            border-top: 1px solid rgba(10, 22, 40, 0.08);
            margin-top: 40px;
        }

        .footer-crest {
            font-size: 1.5rem;
            margin-bottom: 12px;
            opacity: 0.7;
        }

        .footer-text {
            font-size: 0.82rem;
            color: var(--text-muted);
            letter-spacing: 0.5px;
        }

        .footer-text strong {
            color: var(--navy);
            font-weight: 600;
        }

        .footer-gold-bar {
            width: 60px;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
            margin: 16px auto;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */
        @media (max-width: 768px) {
            .header {
                padding: 40px 20px 20px;
            }
            .crest {
                width: 72px;
                height: 72px;
                font-size: 2.2rem;
            }
            .institution-name {
                font-size: 0.8rem;
                letter-spacing: 4px;
            }
            .portals-section {
                padding: 20px 20px 60px;
            }
            .section-title {
                margin-bottom: 32px;
            }
            .portals-grid {
                gap: 20px;
            }
            .portal-card {
                padding: 32px 24px;
            }
        }

        @media (max-width: 480px) {
            .main-title {
                font-size: 2.2rem;
            }
            .portals-grid {
                grid-template-columns: 1fr;
            }
            .divider {
                margin: 24px auto;
            }
        }

        /* =====================================================
           UTILITY
        ===================================================== */
        .no-underline { text-decoration: none; }

        /* Reduced motion */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>

    <!-- Animated background -->
    <div class="bg-canvas"></div>
    <div class="bg-shape bg-shape-1"></div>
    <div class="bg-shape bg-shape-2"></div>

    <!-- Presidential top accent bar -->
    <div class="top-bar"></div>

    <!-- Header -->
    <header class="header">
        <div class="crest">🎓</div>
        <div class="institution-name">The Institution of Excellence</div>
        <h1 class="main-title">
            Attendance <span class="accent">System</span>
        </h1>
        <p class="main-subtitle">
            A unified platform for <strong>students</strong>, <strong>instructors</strong>,
            <strong>parents</strong>, and <strong>administrators</strong> — designed with
            precision, security, and elegance.
        </p>
        <div class="divider"></div>
    </header>

    <!-- Portal section -->
    <main class="portals-section">
        <div class="section-label">Choose Your Portal</div>
        <h2 class="section-title">Access the Platform</h2>

        <div class="portals-grid">

            <!-- Student -->
            <a href="student/login.php" class="portal-card student">
                <div class="portal-icon">🎓</div>
                <h3 class="portal-name">Student</h3>
                <p class="portal-desc">
                    Enroll in classes, mark attendance with session codes, and track your academic journey.
                </p>
                <ul class="portal-features">
                    <li>View attendance history</li>
                    <li>Enroll in classes</li>
                    <li>Mark attendance by code</li>
                </ul>
                <div class="portal-cta">
                    <span>Enter Portal</span>
                    <span class="portal-arrow">→</span>
                </div>
            </a>

            <!-- Instructor -->
            <a href="instructor/login.php" class="portal-card instructor">
                <div class="portal-icon">🧑‍🏫</div>
                <h3 class="portal-name">Instructor</h3>
                <p class="portal-desc">
                    Manage your classes, generate session codes, and record attendance with ease.
                </p>
                <ul class="portal-features">
                    <li>Manage assigned classes</li>
                    <li>Generate session codes</li>
                    <li>View attendance reports</li>
                </ul>
                <div class="portal-cta">
                    <span>Enter Portal</span>
                    <span class="portal-arrow">→</span>
                </div>
            </a>

            <!-- Parent -->
            <a href="parent/login.php" class="portal-card parent">
                <div class="portal-icon">👨‍👩‍👧</div>
                <h3 class="portal-name">Parent / Guardian</h3>
                <p class="portal-desc">
                    Monitor your child's attendance, receive alerts, and stay connected with their progress.
                </p>
                <ul class="portal-features">
                    <li>View child's attendance</li>
                    <li>Receive absence alerts</li>
                    <li>Track class progress</li>
                </ul>
                <div class="portal-cta">
                    <span>Enter Portal</span>
                    <span class="portal-arrow">→</span>
                </div>
            </a>

            <!-- Admin -->
            <a href="admin/login.php" class="portal-card admin">
                <div class="portal-icon">🛡️</div>
                <h3 class="portal-name">Administrator</h3>
                <p class="portal-desc">
                    Manage users, classes, and devices. Oversee the entire system with comprehensive tools.
                </p>
                <ul class="portal-features">
                    <li>Manage all users</li>
                    <li>Assign instructors</li>
                    <li>Review audit logs</li>
                </ul>
                <div class="portal-cta">
                    <span>Enter Portal</span>
                    <span class="portal-arrow">→</span>
                </div>
            </a>

        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-crest">🎓</div>
        <div class="footer-gold-bar"></div>
        <p class="footer-text">
            &copy; <span id="year"></span> <strong>Attendance System</strong> ·
            All Rights Reserved · Version 1.0
        </p>
    </footer>

    <script>
        // Auto-update copyright year
        document.getElementById('year').textContent = new Date().getFullYear();

        // Smooth entrance animation for cards on scroll (fallback)
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.portal-card').forEach(card => {
                observer.observe(card);
            });
        }
    </script>

</body>
</html>