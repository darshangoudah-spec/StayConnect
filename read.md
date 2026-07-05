# 🏡 StayConnect - Premium Housing & Accommodation Portal

StayConnect is a state-of-the-art, feature-rich web application designed to connect students and premium renters with vetted landlords. It provides a secure, intuitive, and modern platform for discovering co-living spaces, hostels, and private luxury suites.

---

## 🌟 Key Features

### 🔐 1. Multi-Role Authentication & Security
* **Triple-Tier Roles**: Dedicated portals and dashboards for **Customers**, **Owners (Landlords)**, and **Administrators**.
* **OTP-Vetted Registration**: Safe signup with SMTP-enabled Email OTP verification (`verify_otp.php`).
* **Cryptographic Sessions**: Secure CSRF protections and HttpOnly cookie hardening natively integrated (`config.php`).
* **Safe Password Reset**: Secure password recovery via encrypted tokens and OTP validation.

### 🔍 2. Renter Portal (Customer Experience)
* **Advanced Search Filters**: Filter accommodations based on budget tiers, landmarks proximity, and luxury amenities.
* **Property Compare**: Side-by-side comparison tool for contrasting rates, sizing, and features (`compare.php`).
* **Interactive Maps**: Local landmarks proximity mapping built for university students (`map.php`).
* **Pledge Guarantee (Triad Shield)**:
  * *Host Verification*: 100% manual review of listing deeds.
  * *24h Check-in Escrow*: Deposit protection held safely until 24 hours after check-in.
  * *Stay & Utility Planner*: Interactive slider-based tool for calculating lease terms and escrow.

### 📈 3. Landlord Portal (Host Center)
* **Visual Listings Builder**: Upload listings with multiple high-definition photos and video showcases (`add_property.php`).
* **Real-Time Booking Management**: Accept, pending, or decline client reservation requests instantly.
* **Success & Earning Estimator**: Interactive calculator tool to project monthly revenue based on listed rooms and comfort tiers.
* **Dispute Appeals Center**: Defend flagged listings by submitting formal justifications directly to the admin.

### 💬 4. Real-Time Telemetry & Interactions
* **Live Landlord Chats**: Peer-to-peer real-time private chat channels for negotiating stays (`chat.php`).
* **Firebase Cloud Messaging (FCM)**: Real-time push notifications for instant booking updates (`fcm_setup.js`, `firebase-messaging-sw.js`).
* **Review & Rating Gateway**: Star-based verification reviews for property feedback.

---

## 🛠️ Technology Stack

* **Frontend**: Vanilla CSS3 (glassmorphic theme, responsive layouts), modern typography, custom animations, HTML5 templates.
* **Backend**: PHP 8.x (object-oriented database querying, secure prepared statements).
* **Database**: MariaDB / MySQL (optimized relational tables).
* **Real-time Notifications**: Firebase Cloud Messaging (FCM) v8 SDK.
* **Mailer Services**: PHPMailer / Secure SMTP gateway.

---

## 📁 Repository Structure

```plaintext
stayconnect/
├── 📂 src/                      # Helper core files and business logic
├── 📂 uploads/                  # User profile images and property listings
│   └── 📂 profiles/             # User avatar uploads
├── index.php                    # Application landing page
├── login.html                   # Secured client login layout
├── register.html                # Multi-field customer and host signup form
├── config.php                   # Database connection settings & CSRF session provisions
├── customer_dashboard.php       # Premium customer hub and search console
├── owner_dashboard.php          # Vetted landlord controls and occupancy analytics
├── admin.php                    # Host verification and dispute moderation panel
├── chat.php                     # Live peer-to-peer messaging layout
├── map.php                      # Geo-location proximity navigation system
├── compare.php                  # Property side-by-side compare layout
├── add_property.php             # Media listing uploader interface
├── view_properties.php          # Visual gallery catalog of accommodations
├── fcm_setup.js                 # Firebase push notifications client gateway
├── firebase-messaging-sw.js     # Firebase background worker registration
├── mail_helper.php              # Automated email verification logic
├── smtp_credentials.php         # SMTP mail host credentials
├── style.css                    # Premium visual aesthetics stylesheet
└── theme.js                     # Dark/Light mode theme switcher script
```

---

## 🚀 Installation & Local Setup

### 📋 Prerequisites
1. **XAMPP** (includes Apache & MariaDB/MySQL).
2. **PHP 8.0 or higher** installed on your system.

### 💻 Step-by-Step Setup

1. **Clone/Copy Project**:
   Place the `stayconnect` folder in your server's root directory:
   ```bash
   C:\xampp\htdocs\stayconnect
   ```

2. **Database Provisioning**:
   * Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
   * Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin) in your web browser.
   * Create a new database named `stayconnect`.
   * Import the database schema (SQL file) if available, or configure the app to auto-generate the base table spaces.

3. **Mail Gateway Configuration**:
   * Open `smtp_credentials.php`.
   * Fill in your SMTP server credentials (e.g., Gmail App Password) to enable email verification OTPs:
     ```php
     define('SMTP_HOST', 'smtp.gmail.com');
     define('SMTP_USER', 'your-email@gmail.com');
     define('SMTP_PASS', 'your-app-password');
     ```

4. **Run Application**:
   * Launch the app in your browser at: [http://localhost/stayconnect/index.php](http://localhost/stayconnect/index.php)

---

## 🔒 Security Best Practices Implemented

* **SQL Injection Shield**: Dynamic queries utilize parameterized prepared statements to neutralize malicious query attacks.
* **XSS Neutralization**: Outputs are protected via explicit `htmlspecialchars()` encoding before page rendering.
* **CSRF Defenses**: Actions are secured using high-entropy session-bound anti-forgery tokens.
* **Session Hardening**: Natively provisions `HttpOnly` and `SameSite` flags on authentication cookies.
