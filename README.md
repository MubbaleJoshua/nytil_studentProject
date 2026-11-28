# NYTIL (Southern Range Nyanza Limited) - Dynamic Web Application
**Department:** Computer Science, Mountains of the Moon University  
**Paper Code:** BIT 2103 - Internet Technologies & Advanced Web Development  
**Examiner:** Mr. Mwanje Derrick  
**Technology Stack:** Custom Dynamic PHP + Native MySQL (InnoDB) + Bootstrap 5  
**Hosting Environment:** WampServer 3.4.0 (Apache 2.4, PHP 8.2/8.5, MySQL 8.4 on Port 3306)

---

## 1. Project Overview & Deliverables
This web application is a dynamic, fully editable clone of the official corporate web presence of **Southern Range Nyanza Limited (NYTIL)**, East Africa's largest integrated textile manufacturer.

In strict compliance with the **BIT 2103 Practical Examination instructions** and **BIT 1203 Advanced Website Development course outline**:
- Built with **pure PHP & MySQL** (no WordPress dependencies for execution).
- Utilizes **Bootstrap 5** for modern responsive grids, alert messaging, utility classes, and admin cards.
- Powered by a relational **MySQL (InnoDB)** database (`nytil_db`) with primary and foreign key constraints, relational `JOIN` queries, audit logs, and Prepared Statements (PDO) to protect against SQL injection (OWASP Top 10).
- Includes a client-accessible front end and an administrative **Staff / Examiner Portal** (`/admin`) for complete CRUD operations (Create, Read, Update, Delete) on products, quotations, site metadata, and messages.

---

## 2. Directory Structure

```text
C:\wamp64\www\nytil\ (and D:\nytil website project\)
├── admin/                           # Administrative & Examiner Management Portal
│   ├── index.php                    # Operational KPI dashboard, metrics, recent activities
│   ├── login.php                    # Secure authentication (password_verify, CSRF tokens)
│   ├── logout.php                   # Session destruction & cookie invalidation
│   ├── messages.php                 # Customer inquiry inbox (Read, mark read, delete)
│   ├── pages.php                    # Dynamic page content and SEO editor
│   ├── products.php                 # Complete CRUD module for catalog products & categories
│   ├── quotes.php                   # Order processing, status updates & audit trail logs
│   └── settings.php                 # Global contact coordinates & credential management
├── css/
│   └── styles.css                   # Custom brand stylesheets + Bootstrap 5 integration
├── js/
│   └── script.js                    # Sliders, mobile menu toggle, modals & UI dynamics
├── images/                          # Brand assets, products, factory and gallery imagery
├── includes/
│   ├── config.php                   # PDO database connection, error logging, CSRF, security helpers
│   ├── header.php                   # Global modular header with Bootstrap topbar & navigation
│   └── footer.php                   # Global modular footer with dynamic database coordinates
├── about.php                        # Corporate history & manufacturing infrastructure
├── contact-us.php                   # Inbound client messaging (saved dynamically to MySQL)
├── gallery.php                      # Factory floor and product line photo showcase
├── index.php                        # Dynamic homepage with DB featured products & testimonials
├── nytil_db.sql                     # Full MySQL schema dump with sample client data
├── portfolio.php                    # Government, healthcare, and educational case studies
├── products.php                     # Complete product catalog with interactive modal sliders
├── quote.php                        # Dynamic quote calculator & order inquiry form
├── resources.php                    # Newsroom, health press releases & publications
├── services.php                     # Spinning, weaving, dyeing, tailoring solutions
└── social-responsibility.php        # CSR initiatives & community sustainability
```

---

## 3. Database Architecture (`nytil_db`)

The relational database is configured on **native MySQL (Port 3306)** using the `InnoDB` storage engine for ACID compliance and foreign key enforcement:

1. **`users`**: Administrative credentials, roles (`admin`, `examiner`, `staff`), and `password_hash()` strings.
2. **`categories`**: Product classifications (Bedsheets, Uniforms, T-Shirts, PPE, Industrial Fabrics).
3. **`products`**: Full product details, SKU codes, minimum order quantities (MOQ), estimated price points, features, and `is_featured` flags.
4. **`quotes`**: Customer order requests linked to products via foreign key (`ON DELETE SET NULL`).
5. **`quote_logs`**: Relational audit trail capturing status shifts, admin notes, timestamps, and operator identity.
6. **`messages`**: Inbound inquiries submitted from `contact-us.php`.
7. **`site_settings`**: Global business variables (phones, emails, address) manageable via GUI.
8. **`pages`**: Editable page headlines, SEO descriptions, and intro copy.
9. **`testimonials`**: Client reviews dynamically populated on the homepage.

---

## 4. How to Run & Test on WampServer

1. Start **WampServer** (ensure the taskbar icon is green).
2. Ensure MySQL is running on port **3306**.
3. Open your browser and navigate to:
   - **Public Website:** `http://localhost/nytil/index.php`
   - **Products Catalog:** `http://localhost/nytil/products.php`
   - **Request a Quote:** `http://localhost/nytil/quote.php`
   - **Contact Us:** `http://localhost/nytil/contact-us.php`
   - **Examiner / Staff Portal:** `http://localhost/nytil/admin/login.php`

---

## 5. Examiner & Administrator Login Credentials

| Role | Username | Password | Access Level |
|---|---|---|---|
| **Examiner** | `examiner_mwanje` | `examiner123` | Full CRUD, Quotes, Logs & System Review |
| **Administrator** | `mubbale_admin` | `admin123` | Full System Administration |

---

## 6. Migration & Submission Files
- Complete database dump ready for cPanel/phpMyAdmin import: `nytil_db.sql`.
- Self-contained project directory: `D:\nytil website project\` and deployed directory `C:\wamp64\www\nytil\`.
