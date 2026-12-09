# Environmental Consultancy & Sustainability Solutions Website

A dynamic, fully responsive corporate website with a **custom PHP admin panel (CMS)**, built with PHP, MySQL and Bootstrap 5. The owner can manage all website content without touching code.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?logo=javascript&logoColor=black)

**Live demo:** https://greencoesg.com/

![Home page](docs/screenshots/home.png)

## About the project

This website was built for an environmental consultancy in Pakistan. The goal was a professional site that builds trust with business clients and generates inquiries, together with an admin panel that a non-technical owner can use.

The design is inspired by the structure of professional European environmental consultancy websites, with an original layout, colors and typography. The company name, logo, photos and contact details are placeholders in this repository.

## Features

### Public website
- Home page with hero, services, featured projects, testimonials, partners strip and latest articles
- About page with mission, vision, values and team preview
- Services: list and detail pages for each service
- Projects and references with category filter and detail pages (client name shown only when authorized)
- Team and partners pages (partners, certifications and affiliations)
- Resources hub with secure PDF downloads and a download counter
- Blog with categories, featured post, pagination, reading time, share buttons and related posts
- Contact page: General inquiry or Consultation request form, WhatsApp, Google Maps
- Floating WhatsApp button, top bar, social links, custom 404 and 500 pages

### Admin panel
- Secure login, dashboard with live counts, idle timeout and a "My Account" page
- Full management (add, edit, delete, hide) of services, projects, team, partners, testimonials, blog posts, categories and resources
- Rich text editor for blog posts, with Draft, Published and Scheduled states
- Image uploads and PDF uploads, with a "remove image" option
- Inquiry inbox: statuses, reply by email or WhatsApp, Spam tab, unread badge
- Settings page: company details, contact info, social links, SEO text, and the Home and About page text

## Screenshots

| | |
|---|---|
| ![Services](docs/screenshots/services.png) | ![Project](docs/screenshots/project.png) |
| ![Blog](docs/screenshots/blog.png) | ![Contact](docs/screenshots/contact.png) |
| ![Admin dashboard](docs/screenshots/admin-dashboard.png) | ![Blog editor](docs/screenshots/admin-blog-editor.png) |

![Inquiry inbox](docs/screenshots/admin-inbox.png)

## Security highlights

- **Prepared statements** (PDO) for every database query
- **Password hashing** with `password_hash()`, and a **change password** page
- **CSRF tokens** on every form, **session hardening** (HttpOnly, SameSite, strict mode, idle timeout)
- **Login protection:** attempts are limited per IP and per username, and response timing does not reveal whether a username exists
- **Output escaping** everywhere (XSS), plus a server-side **HTML sanitizer** for blog content (whitelist of tags, safe links only)
- **Secure uploads:** real file type checks, size limits, random file names, no script execution in `uploads/`
- **Private PDF storage** outside direct web access, served through a script that checks permissions and counts downloads
- **Contact form spam defense:** hidden trap field, minimum fill time, rate limit, link limit, and a Spam folder so real messages are never lost
- Security headers and blocked private folders through `.htaccess`, safe error pages, `APP_ENV` switch to hide errors in production

## SEO and performance

- Unique titles and descriptions, canonical links, Open Graph tags, JSON-LD structured data
- Dynamic `sitemap.xml` and `robots.txt`
- Compression, browser caching, automatic CSS and JS versioning, lazy-loaded images with width and height set
- Mobile-first responsive layout, skip link, keyboard focus styles and reduced-motion support

## Tech stack

| Area | Technology |
|---|---|
| Frontend | HTML5, CSS3 (custom design system), JavaScript, Bootstrap 5, Bootstrap Icons |
| Backend | PHP 8 (no framework), PDO |
| Database | MySQL / MariaDB |
| Editor | Quill (blog editor) |
| Hosting | Apache (Hostinger shared hosting), `.htaccess` |

## Project structure

```
├── index.php, about.php, services.php, service.php, projects.php, project.php,
│   team.php, partners.php, resources.php, download.php, blog.php, blog-post.php,
│   contact.php, 404.php, 500.html, sitemap.php, robots.php
├── admin/                 # Admin panel (login, dashboard, CRUD pages, inbox, settings)
│   └── includes/          # Auth, admin header and footer
├── includes/              # Config, database, session, settings, helpers, shared layout parts
├── assets/                # CSS, JavaScript, images
├── uploads/               # Public uploaded images (ignored by Git)
├── storage/               # Private PDF files (ignored by Git)
└── database/              # schema.sql, seed.sql, create-admin.php
```

## Getting started (local setup with XAMPP)

**Requirements:** PHP 8.x (with `pdo_mysql`, `mbstring`, `fileinfo`, `dom`), MySQL or MariaDB, Apache with `mod_rewrite`.

1. **Clone** the repository into your web folder:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/YOUR-USERNAME/environmental-consultancy-website.git
   cd environmental-consultancy-website
   ```
2. **Create the database** in phpMyAdmin, named `env_consultancy` (collation `utf8mb4_unicode_ci`).
3. **Import** `database/schema.sql`, then `database/seed.sql`.
4. **Connect the database:** copy `includes/db.example.php` to `includes/db.php` and enter your details.
5. **Configure the address:** in `includes/config.php` set `BASE_URL` to your folder, for example `/environmental-consultancy-website`. Update the two `ErrorDocument` lines in `.htaccess` to match.
6. **Create the first admin** (from a terminal in the project folder):
   ```bash
   C:\xampp\php\php.exe database\create-admin.php admin "Site Administrator" "YourStrongPassword1"
   ```
7. Open `http://localhost/environmental-consultancy-website/` for the website, and `/admin/login.php` for the admin panel.

Optional: add your own images to `assets/images/` (see the README in that folder).

## Deployment (shared hosting)

1. Upload the files to `public_html` and import the database with phpMyAdmin.
2. Edit `includes/db.php` and `includes/config.php` on the server: set `APP_ENV` to `production`, `BASE_URL` to `''`, and `SITE_URL` to your domain.
3. Enable the free SSL certificate and force HTTPS.
4. Log in to `/admin`, change the password, and fill in the company settings.

## What I learned

- Designing a database and a complete CRUD admin panel in plain PHP
- Building security in from the start (CSRF, XSS, SQL injection, uploads, brute force, spam)
- Structuring reusable layout components and a small design system with CSS variables
- Making a website SEO-friendly, accessible and fast
- Deploying and configuring a real website on shared hosting

## Roadmap

- [ ] SMTP email sending (PHPMailer)
- [ ] Urdu language version with RTL layout
- [ ] Automated tests
- [ ] Image resizing on upload

## Author

**Muhammad Shahid**, Full-Stack Web Developer

- GitHub: [0xcodeghost](https://github.com/0xcodeghost)
- LinkedIn: [Muhammad Shahid](https://www.linkedin.com/in/shahid-khan-828a78338) 
- Email: sakh82309@gmail.com

## License and notes

The source code is shared for portfolio and learning purposes. Please contact me before reusing it commercially. The company name, branding, photos and content of the original client belong to their owners and are not included.
