# HomeZ E-Commerce Platform

HomeZ is a PHP and MySQL web application for an online home appliance store. It was built by a 5-member team at TAR UMT and includes a customer storefront, shopping cart, Stripe checkout, and a role-based admin panel.

## My contribution

I built and maintained the **User Management module**, covering:

- Account registration, email/session login, and logout flows
- Customer profile management and account updates
- Password recovery and reset flow via PHPMailer
- Session state handling and role checks across customer and admin views

## Features

- **Customer storefront:** product catalog, category browsing, product detail pages, and product enquiries with Google reCAPTCHA verification
- **Cart and checkout:** database-backed shopping cart with item selection and Stripe Embedded Checkout integration
- **Admin panel:** product catalog CRUD, category management, order handling, and role-separated admin access (Super Admin and Product Manager)

## Tech stack

- **Backend:** PHP 8+, PDO (MySQL), PHPMailer, Stripe PHP SDK
- **Frontend:** HTML, CSS, JavaScript
- **Database:** MySQL (`database/homez.sql`)

## Local setup

1. Clone the repository:
   ```bash
   git clone https://github.com/chunjie0213-ai/homez-ecommerce.git
   cd homez-ecommerce
   ```
2. Create a MySQL database named `homez` and import `database/homez.sql`.
3. Copy `project/app/config.sample.php` to `project/app/config.php` and set your local database credentials, Stripe test keys, SMTP credentials, and reCAPTCHA keys.
4. Serve the application from `project/app` using XAMPP, MAMP, Laragon, or PHP's built-in server:
   ```bash
   cd project/app
   php -S localhost:8000
   ```
5. Open `http://localhost:8000/login.php` for the customer storefront, or `http://localhost:8000/admin/login.php?secret=123456` for the local admin login page.

> Demo accounts are seeded in `database/homez.sql` for local testing. Register a new account through `/register.php` or update passwords in your local database before running demos.

## Note

Built for academic and portfolio demonstration purposes and intended for local development environments.
