<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ทีมงานของเรา - Our Team</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --accent-color: #f093fb;
            --text-dark: #2d3748;
            --text-light: #718096;
            --bg-light: #f7fafc;
            --white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 25px rgba(0,0,0,0.15);
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Kanit', 'Sarabun', sans-serif;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 50%, var(--accent-color) 100%);
            min-height: 100vh;
            padding: 20px;
            line-height: 1.6;
            color: var(--text-dark);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
        }

        /* Header Section */
        .header {
            text-align: center;
            color: var(--white);
            margin-bottom: 60px;
            position: relative;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -20px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-color), var(--primary-color));
            border-radius: 2px;
        }

        .header h1 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            font-weight: 700;
            background: linear-gradient(45deg, var(--white), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header p {
            font-size: 1.3rem;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto;
            font-weight: 300;
        }

        /* Search and Filter Section */
        .controls {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 40px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            min-width: 300px;
        }

        .search-box input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: none;
            border-radius: 25px;
            background: var(--white);
            box-shadow: var(--shadow-md);
            font-size: 1rem;
            transition: var(--transition);
        }

        .search-box input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1), var(--shadow-lg);
        }

        .search-box i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 12px 20px;
            border: 2px solid var(--white);
            background: transparent;
            color: var(--white);
            border-radius: 25px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: var(--white);
            color: var(--primary-color);
            transform: translateY(-2px);
        }

        /* Teams Container */
        .teams-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 40px;
            margin-bottom: 60px;
        }

        .team-card {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 35px;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .team-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color), var(--accent-color));
        }

        .team-card:hover {
            transform: translateY(-15px);
            box-shadow: var(--shadow-xl);
        }

        .team-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .team-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
            color: var(--white);
            box-shadow: var(--shadow-md);
            transition: var(--transition);
        }

        .team-card:hover .team-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .team-title {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .team-subtitle {
            color: var(--text-light);
            font-size: 1.1rem;
            font-weight: 400;
        }

        /* Member Styles */
        .member {
            display: flex;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid #e2e8f0;
            transition: var(--transition);
            position: relative;
        }

        .member:last-child {
            border-bottom: none;
        }

        .member:hover {
            background: var(--bg-light);
            margin: 0 -20px;
            padding: 20px;
            border-radius: 12px;
        }

        .member-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: bold;
            margin-right: 20px;
            flex-shrink: 0;
            overflow: hidden;
            position: relative;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }

        .member:hover .member-avatar {
            transform: scale(1.1);
        }

        .member-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            transition: var(--transition);
        }

        .member-avatar .initials {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.4rem;
            font-weight: 600;
        }

        .member-info {
            flex: 1;
        }

        .member-name {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
            font-size: 1.2rem;
        }

        .member-role {
            color: var(--primary-color);
            font-size: 1rem;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .member-position {
            color: var(--text-light);
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .member-contact {
            display: flex;
            gap: 15px;
            margin-top: 8px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--text-light);
            font-size: 0.85rem;
            text-decoration: none;
            transition: var(--transition);
        }

        .contact-item:hover {
            color: var(--primary-color);
        }

        .contact-item i {
            font-size: 0.9rem;
        }

        /* Stats Section */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 60px;
        }

        .stat-card {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 35px;
            text-align: center;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-xl);
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 700;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
            line-height: 1;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 1.1rem;
            font-weight: 500;
        }

        /* Loading Animation */
        .loading {
            opacity: 0;
            transform: translateY(30px);
        }

        .loaded {
            opacity: 1;
            transform: translateY(0);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .header {
                margin-bottom: 40px;
            }

            .controls {
                flex-direction: column;
                align-items: center;
            }

            .search-box {
                min-width: 280px;
            }

            .teams-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .team-card {
                padding: 25px;
            }

            .member-avatar {
                width: 60px;
                height: 60px;
            }

            .member-info {
                font-size: 0.9rem;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }

            .stat-card {
                padding: 25px;
            }

            .stat-number {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr;
            }

            .member-contact {
                flex-direction: column;
                gap: 5px;
            }
        }

        /* Accessibility */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Focus styles for accessibility */
        button:focus,
        input:focus {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }

        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>ทีมงานของเรา</h1>
            <p>ทีมผู้เชี่ยวชาญที่ทำงานร่วมกันเพื่อสร้างสรรค์ผลงานที่ดีที่สุดให้กับลูกค้า</p>
        </div>

        <!-- Search and Filter Controls -->
        <div class="controls">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="ค้นหาสมาชิกในทีม..." aria-label="ค้นหาสมาชิกในทีม">
            </div>
            <div class="filter-buttons">
                <button class="filter-btn active" data-filter="all">ทั้งหมด</button>
                <button class="filter-btn" data-filter="management">ผู้บริหาร</button>
                <button class="filter-btn" data-filter="event">จัดงาน</button>
                <button class="filter-btn" data-filter="development">พัฒนา</button>
            </div>
        </div>

        <div class="teams-container">
            <!-- ทีมผู้บริหาร -->
            <div class="team-card loading" data-team="management">
                <div class="team-header">
                    <div class="team-icon">👔</div>
                    <h2 class="team-title">ทีมผู้บริหาร</h2>
                    <p class="team-subtitle">ผู้นำที่มีวิสัยทัศน์และประสบการณ์</p>
                </div>
                
                <div class="member" data-name="ศักดิ์สิทธิ์ วัฒนา" data-role="CEO">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&h=150&fit=crop&crop=face" alt="ศักดิ์สิทธิ์ วัฒนา" loading="lazy">
                        <div class="initials">ศ</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">ศักดิ์สิทธิ์ วัฒนา</div>
                        <div class="member-role">ประธานกรรมการบริหาร (CEO)</div>
                        <div class="member-position">ตำแหน่ง: ประธานกรรมการบริหาร</div>
                        <div class="member-contact">
                            <a href="tel:081-234-5678" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>081-234-5678</span>
                            </a>
                            <a href="mailto:ceo@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>ceo@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="นพดล สุขใจ" data-role="COO">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=150&h=150&fit=crop&crop=face" alt="นพดล สุขใจ" loading="lazy">
                        <div class="initials">น</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">นพดล สุขใจ</div>
                        <div class="member-role">ผู้อำนวยการฝ่ายปฏิบัติการ (COO)</div>
                        <div class="member-position">ตำแหน่ง: ผู้อำนวยการฝ่ายปฏิบัติการ</div>
                        <div class="member-contact">
                            <a href="tel:082-345-6789" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>082-345-6789</span>
                            </a>
                            <a href="mailto:coo@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>coo@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="อภิชาติ รุ่งโรจน์" data-role="CFO">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=150&h=150&fit=crop&crop=face" alt="อภิชาติ รุ่งโรจน์" loading="lazy">
                        <div class="initials">อ</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">อภิชาติ รุ่งโรจน์</div>
                        <div class="member-role">ผู้อำนวยการฝ่ายการเงิน (CFO)</div>
                        <div class="member-position">ตำแหน่ง: ผู้อำนวยการฝ่ายการเงิน</div>
                        <div class="member-contact">
                            <a href="tel:083-456-7890" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>083-456-7890</span>
                            </a>
                            <a href="mailto:cfo@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>cfo@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="สมชาย มั่นคง" data-role="CHRO">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?w=150&h=150&fit=crop&crop=face" alt="สมชาย มั่นคง" loading="lazy">
                        <div class="initials">ส</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">สมชาย มั่นคง</div>
                        <div class="member-role">ผู้อำนวยการฝ่ายทรัพยากรบุคคล (CHRO)</div>
                        <div class="member-position">ตำแหน่ง: ผู้อำนวยการฝ่ายทรัพยากรบุคคล</div>
                        <div class="member-contact">
                            <a href="tel:084-567-8901" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>084-567-8901</span>
                            </a>
                            <a href="mailto:hr@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>hr@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ทีมผู้จัดงาน -->
            <div class="team-card loading" data-team="event">
                <div class="team-header">
                    <div class="team-icon">🎪</div>
                    <h2 class="team-title">ทีมผู้จัดงาน</h2>
                    <p class="team-subtitle">ผู้เชี่ยวชาญด้านการจัดงานและอีเวนต์</p>
                </div>
                
                <div class="member" data-name="กมลชนก สร้างสรรค์" data-role="Event Manager">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?w=150&h=150&fit=crop&crop=face" alt="กมลชนก สร้างสรรค์" loading="lazy">
                        <div class="initials">ก</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">กมลชนก สร้างสรรค์</div>
                        <div class="member-role">หัวหน้าทีมจัดงาน (Event Manager)</div>
                        <div class="member-position">ตำแหน่ง: หัวหน้าทีมจัดงาน</div>
                        <div class="member-contact">
                            <a href="tel:085-678-9012" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>085-678-9012</span>
                            </a>
                            <a href="mailto:events@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>events@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="ปิยะดา จัดการ" data-role="Event Coordinator">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=150&h=150&fit=crop&crop=face" alt="ปิยะดา จัดการ" loading="lazy">
                        <div class="initials">ป</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">ปิยะดา จัดการ</div>
                        <div class="member-role">ผู้ประสานงานงาน (Event Coordinator)</div>
                        <div class="member-position">ตำแหน่ง: ผู้ประสานงานงาน</div>
                        <div class="member-contact">
                            <a href="tel:086-789-0123" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>086-789-0123</span>
                            </a>
                            <a href="mailto:coordinator@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>coordinator@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="รุ่งโรจน์ ออกแบบ" data-role="Event Designer">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&h=150&fit=crop&crop=face" alt="รุ่งโรจน์ ออกแบบ" loading="lazy">
                        <div class="initials">ร</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">รุ่งโรจน์ ออกแบบ</div>
                        <div class="member-role">นักออกแบบงาน (Event Designer)</div>
                        <div class="member-position">ตำแหน่ง: นักออกแบบงาน</div>
                        <div class="member-contact">
                            <a href="tel:087-890-1234" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>087-890-1234</span>
                            </a>
                            <a href="mailto:design@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>design@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="ทิพย์สุดา ติดต่อ" data-role="Client Relations">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=150&h=150&fit=crop&crop=face" alt="ทิพย์สุดา ติดต่อ" loading="lazy">
                        <div class="initials">ท</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">ทิพย์สุดา ติดต่อ</div>
                        <div class="member-role">ผู้ประสานงานลูกค้า (Client Relations)</div>
                        <div class="member-position">ตำแหน่ง: ผู้ประสานงานลูกค้า</div>
                        <div class="member-contact">
                            <a href="tel:088-901-2345" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>088-901-2345</span>
                            </a>
                            <a href="mailto:clients@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>clients@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="วรัญญา โลจิสติกส์" data-role="Logistics Manager">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&h=150&fit=crop&crop=face" alt="วรัญญา โลจิสติกส์" loading="lazy">
                        <div class="initials">ว</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">วรัญญา โลจิสติกส์</div>
                        <div class="member-role">ผู้จัดการโลจิสติกส์ (Logistics Manager)</div>
                        <div class="member-position">ตำแหน่ง: ผู้จัดการโลจิสติกส์</div>
                        <div class="member-contact">
                            <a href="tel:089-012-3456" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>089-012-3456</span>
                            </a>
                            <a href="mailto:logistics@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>logistics@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ทีมผู้พัฒนาระบบ -->
            <div class="team-card loading" data-team="development">
                <div class="team-header">
                    <div class="team-icon">💻</div>
                    <h2 class="team-title">ทีมผู้พัฒนาระบบ</h2>
                    <p class="team-subtitle">นักพัฒนาและวิศวกรซอฟต์แวร์</p>
                </div>
                
                <div class="member" data-name="ชัยวัฒน์ พัฒนา" data-role="Lead Developer">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=150&h=150&fit=crop&crop=face" alt="ชัยวัฒน์ พัฒนา" loading="lazy">
                        <div class="initials">ช</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">ชัยวัฒน์ พัฒนา</div>
                        <div class="member-role">หัวหน้าทีมพัฒนา (Lead Developer)</div>
                        <div class="member-position">ตำแหน่ง: หัวหน้าทีมพัฒนา</div>
                        <div class="member-contact">
                            <a href="tel:090-123-4567" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>090-123-4567</span>
                            </a>
                            <a href="mailto:dev@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>dev@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="ณัฐพล โค้ด" data-role="Frontend Developer">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=150&h=150&fit=crop&crop=face" alt="ณัฐพล โค้ด" loading="lazy">
                        <div class="initials">ณ</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">ณัฐพล โค้ด</div>
                        <div class="member-role">นักพัฒนาหน้าเว็บ (Frontend Developer)</div>
                        <div class="member-position">ตำแหน่ง: นักพัฒนาหน้าเว็บ</div>
                        <div class="member-contact">
                            <a href="tel:091-234-5678" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>091-234-5678</span>
                            </a>
                            <a href="mailto:frontend@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>frontend@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="สราวุธ เซิร์ฟเวอร์" data-role="Backend Developer">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?w=150&h=150&fit=crop&crop=face" alt="สราวุธ เซิร์ฟเวอร์" loading="lazy">
                        <div class="initials">ส</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">สราวุธ เซิร์ฟเวอร์</div>
                        <div class="member-role">นักพัฒนาด้านหลัง (Backend Developer)</div>
                        <div class="member-position">ตำแหน่ง: นักพัฒนาด้านหลัง</div>
                        <div class="member-contact">
                            <a href="tel:092-345-6789" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>092-345-6789</span>
                            </a>
                            <a href="mailto:backend@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>backend@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="พงศกร มือถือ" data-role="Mobile Developer">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&h=150&fit=crop&crop=face" alt="พงศกร มือถือ" loading="lazy">
                        <div class="initials">พ</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">พงศกร มือถือ</div>
                        <div class="member-role">นักพัฒนาแอปมือถือ (Mobile Developer)</div>
                        <div class="member-position">ตำแหน่ง: นักพัฒนาแอปมือถือ</div>
                        <div class="member-contact">
                            <a href="tel:093-456-7890" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>093-456-7890</span>
                            </a>
                            <a href="mailto:mobile@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>mobile@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="อภิรักษ์ ฐานข้อมูล" data-role="Database Administrator">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=150&h=150&fit=crop&crop=face" alt="อภิรักษ์ ฐานข้อมูล" loading="lazy">
                        <div class="initials">อ</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">อภิรักษ์ ฐานข้อมูล</div>
                        <div class="member-role">ผู้ดูแลฐานข้อมูล (Database Administrator)</div>
                        <div class="member-position">ตำแหน่ง: ผู้ดูแลฐานข้อมูล</div>
                        <div class="member-contact">
                            <a href="tel:094-567-8901" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>094-567-8901</span>
                            </a>
                            <a href="mailto:dba@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>dba@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="member" data-name="นฤมล ทดสอบ" data-role="QA Engineer">
                    <div class="member-avatar">
                        <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?w=150&h=150&fit=crop&crop=face" alt="นฤมล ทดสอบ" loading="lazy">
                        <div class="initials">น</div>
                    </div>
                    <div class="member-info">
                        <div class="member-name">นฤมล ทดสอบ</div>
                        <div class="member-role">นักทดสอบซอฟต์แวร์ (QA Engineer)</div>
                        <div class="member-position">ตำแหน่ง: นักทดสอบซอฟต์แวร์</div>
                        <div class="member-contact">
                            <a href="tel:095-678-9012" class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span>095-678-9012</span>
                            </a>
                            <a href="mailto:qa@company.com" class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <span>qa@company.com</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- สถิติทีมงาน -->
        <div class="stats">
            <div class="stat-card loading">
                <div class="stat-number" data-count="15">0</div>
                <div class="stat-label">จำนวนสมาชิกทั้งหมด</div>
            </div>
            <div class="stat-card loading">
                <div class="stat-number" data-count="4">0</div>
                <div class="stat-label">ทีมผู้บริหาร</div>
            </div>
            <div class="stat-card loading">
                <div class="stat-number" data-count="5">0</div>
                <div class="stat-label">ทีมผู้จัดงาน</div>
            </div>
            <div class="stat-card loading">
                <div class="stat-number" data-count="6">0</div>
                <div class="stat-label">ทีมผู้พัฒนาระบบ</div>
            </div>
        </div>
    </div>

    <script>
        // Enhanced JavaScript with modern features
        class TeamPage {
            constructor() {
                this.searchInput = document.getElementById('searchInput');
                this.filterButtons = document.querySelectorAll('.filter-btn');
                this.teamCards = document.querySelectorAll('.team-card');
                this.members = document.querySelectorAll('.member');
                this.statNumbers = document.querySelectorAll('.stat-number[data-count]');
                
                this.init();
            }

            init() {
                this.setupEventListeners();
                this.animateOnScroll();
                this.handleImageErrors();
                this.animateStats();
            }

            setupEventListeners() {
                // Search functionality
                this.searchInput.addEventListener('input', (e) => {
                    this.filterMembers(e.target.value.toLowerCase());
                });

                // Filter buttons
                this.filterButtons.forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        this.filterButtons.forEach(b => b.classList.remove('active'));
                        e.target.classList.add('active');
                        this.filterByTeam(e.target.dataset.filter);
                    });
                });

                // Smooth scroll for contact links
                document.querySelectorAll('a[href^="tel:"], a[href^="mailto:"]').forEach(link => {
                    link.addEventListener('click', (e) => {
                        // Add click feedback
                        link.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            link.style.transform = 'scale(1)';
                        }, 150);
                    });
                });
            }

            filterMembers(searchTerm) {
                this.members.forEach(member => {
                    const name = member.dataset.name.toLowerCase();
                    const role = member.dataset.role.toLowerCase();
                    const isVisible = name.includes(searchTerm) || role.includes(searchTerm);
                    
                    member.style.display = isVisible ? 'flex' : 'none';
                    member.style.opacity = isVisible ? '1' : '0';
                });

                // Show/hide team cards based on visible members
                this.teamCards.forEach(card => {
                    const visibleMembers = card.querySelectorAll('.member[style*="display: flex"]').length;
                    card.style.display = visibleMembers > 0 ? 'block' : 'none';
                });
            }

            filterByTeam(teamFilter) {
                this.teamCards.forEach(card => {
                    if (teamFilter === 'all' || card.dataset.team === teamFilter) {
                        card.style.display = 'block';
                        card.classList.add('loaded');
                    } else {
                        card.style.display = 'none';
                    }
                });
            }

            animateOnScroll() {
                const observerOptions = {
                    threshold: 0.1,
                    rootMargin: '0px 0px -50px 0px'
                };

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('loaded');
                        }
                    });
                }, observerOptions);

                // Observe team cards
                this.teamCards.forEach((card, index) => {
                    card.style.transitionDelay = `${index * 0.2}s`;
                    observer.observe(card);
                });

                // Observe stat cards
                document.querySelectorAll('.stat-card').forEach((card, index) => {
                    card.style.transitionDelay = `${index * 0.1}s`;
                    observer.observe(card);
                });
            }

            animateStats() {
                const statObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            this.animateNumber(entry.target);
                        }
                    });
                }, { threshold: 0.5 });

                this.statNumbers.forEach(stat => {
                    statObserver.observe(stat);
                });
            }

            animateNumber(element) {
                const target = parseInt(element.dataset.count);
                const duration = 2000;
                const step = target / (duration / 16);
                let current = 0;

                const timer = setInterval(() => {
                    current += step;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    element.textContent = Math.floor(current);
                }, 16);
            }

            handleImageErrors() {
                document.querySelectorAll('.member-avatar img').forEach(img => {
                    img.addEventListener('error', function() {
                        this.style.display = 'none';
                        this.nextElementSibling.style.display = 'block';
                    });
                });
            }
        }

        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', () => {
            new TeamPage();
        });

        // Add loading state management
        window.addEventListener('load', () => {
            document.body.classList.add('loaded');
        });

        // Add keyboard navigation support
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.getElementById('searchInput').value = '';
                document.querySelectorAll('.member').forEach(member => {
                    member.style.display = 'flex';
                    member.style.opacity = '1';
                });
                document.querySelectorAll('.team-card').forEach(card => {
                    card.style.display = 'block';
                });
            }
        });
    </script>
</body>
</html>
