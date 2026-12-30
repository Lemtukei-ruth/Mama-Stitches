# Mama Stitches Website & Enterprise Management System (MSEMS)

A unified Laravel platform for **Mama Stitches**, combining a public-facing website with an internal Enterprise Management System (MSEMS) to support artisan development, inventory, production, sales, finance, partnerships and funding management.

## About Mama Stitches

Mama Stitches is an artisan-focused social enterprise working to create economic opportunities for women through traditional and contemporary craftsmanship.

The enterprise works with artisans in communities including Pokot, Turkana, Samburu and Maasai, with an initial focus on beadwork and crochet.

Through artisan training, product development, market access and sustainable supplier relationships, Mama Stitches aims to support women in building independent livelihoods while preserving and reimagining traditional craftsmanship.

## Project Overview

The platform consists of two interconnected interfaces within a single Laravel application.

### 1. Public Website

The public website will serve as the digital face of Mama Stitches, providing visitors with information about the enterprise, its artisans, products and impact.

Planned sections include:

- Home
- Our Story
- Our Artisans
- Shop
- Our Impact
- Partnerships
- Journal
- Contact

The website will support product discovery, customer enquiries, artisan storytelling and partnership engagement.

### 2. Mama Stitches Enterprise Management System (MSEMS)

The private management portal will provide centralised tools for managing the enterprise's internal operations.

Planned modules include:

| Module | Description |
|---|---|
| Dashboard | Overview of enterprise activities and key operational indicators. |
| Artisan Management | Artisan profiles, skills, development stages and supplier records. |
| Training Management | Training programmes, attendance, assessments and skills progression. |
| Inventory Management | Raw materials, finished products, stock locations and stock movements. |
| Production Management | Production orders, artisan assignments, material issuance and quality control. |
| Product Management | Product catalogue, categories, variants, pricing and publication. |
| Sales & Orders | Customer records, orders, sales channels and order fulfilment. |
| Finance & Payments | Product costing, expenses, artisan payment tracking and approvals. |
| Partnerships & Funding | Partner relationships, funding opportunities, applications and funded projects. |
| Reports & Impact | Operational reporting, artisan development and project impact monitoring. |
| Website Content Management | Management of public website pages, stories, banners and journal content. |
| System Administration | User accounts, roles, permissions, settings and audit logs. |

## Technology Stack

| Component | Technology |
|---|---|
| Backend | Laravel |
| Programming Language | PHP |
| Database | MySQL |
| Frontend | Blade Templates |
| CSS Framework | Bootstrap 5 |
| JavaScript | Alpine.js |
| Charts & Visualisations | Chart.js |
| Local Development Environment | WAMP |
| Production Hosting | Shared Hosting |
| Version Control | Git & GitHub |
| Testing | PHPUnit / Pest |

The Laravel version will be selected based on compatibility with the local WAMP environment and production hosting requirements.

## System Architecture

The application follows a **modular monolithic architecture**.

Both interfaces share one Laravel codebase and one central MySQL database while maintaining separate routes, layouts and access controls.

```text
                    MAMA STITCHES PLATFORM
                             |
                 Laravel Application
                             |
             +---------------+---------------+
             |                               |
       PUBLIC WEBSITE                   MSEMS PORTAL
             |                               |
       Public Pages                    Admin Dashboard
       Product Catalogue               Artisan Management
       Artisan Stories                 Training Management
       Impact & Journal                Inventory Management
       Contact & Enquiries             Production Management
       Customer Orders                 Sales & Orders
                                       Finance & Payments
                                       Partnerships & Funding
                                       Reports & Impact
                                       Website CMS
             |                               |
             +---------------+---------------+
                             |
                       MySQL Database
```

## User Roles

The initial implementation will support two internal user roles.

### Founder
- Full system access.
- Business and operational oversight.
- Financial oversight and payment approvals.
- Partnership and funding management.
- Website content and brand approval.
- User and permission administration.
- Reports and performance monitoring.

### Operations Manager
- Artisan registration and management.
- Training coordination and tracking.
- Inventory and materials management.
- Production coordination and quality control.
- Artisan payment preparation and coordination.
- Operational reporting and field updates.

Additional roles may be introduced as the enterprise grows.

## Artisan Development Workflow

The system will support a structured artisan development pathway:

```text
Learner
   |
   v
Trainee
   |
   v
Artisan
   |
   v
Supplier
```

Progression will be based on assessed skills, practical capability and readiness to undertake production assignments.

Artisans will be treated as independent suppliers. Payments will be based on agreed rates and accepted work, rather than being dependent on the eventual sale of finished products.

## Key Business Workflows

### Inventory and Production

1. Receive raw materials into inventory.
2. Create production orders.
3. Assign qualified artisans.
4. Issue materials and record stock movements.
5. Record completed work.
6. Conduct quality inspection.
7. Receive accepted products into finished-goods inventory.
8. Calculate and process artisan payments.

### Sales and Orders

1. Create or publish products.
2. Receive orders through the website or record direct sales.
3. Confirm orders and reserve available stock.
4. Process and fulfil orders.
5. Record payments and update order status.

### Partnerships and Funding

1. Register partner organisations.
2. Record engagement history.
3. Identify funding opportunities.
4. Assess eligibility.
5. Prepare and submit funding applications.
6. Track application outcomes.
7. Convert approved applications into funded projects.
8. Monitor project budgets, milestones and reporting.

## Project Structure

The application will follow Laravel conventions, with logical separation of public and administrative functionality.

```text
mama-stitches/
├── app/
│   ├── Enums/
│   ├── Events/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Public/
│   │   │   └── Admin/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   └── Services/
│       ├── Inventory/
│       ├── Production/
│       ├── Orders/
│       ├── Payments/
│       └── Funding/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   └── views/
│       ├── admin/
│       ├── auth/
│       ├── components/
│       ├── layouts/
│       └── public/
├── routes/
│   ├── web.php
│   └── admin.php
├── storage/
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env.example
├── artisan
└── composer.json
```

*Note: The structure is a proposed organisation and will be refined in accordance with the selected Laravel version.*

## Getting Started

### Prerequisites

Ensure the following are installed:

- WAMP Server
- PHP version compatible with the selected Laravel release
- MySQL
- Composer
- Git
- Node.js and npm

### 1. Clone the Repository

```bash
git clone <repository-url>
```

Navigate into the project directory:

```bash
cd mama-stitches
```

### 2. Install Dependencies

Install PHP dependencies:

```bash
composer install
```

Install frontend dependencies:

```bash
npm install
```

### 3. Configure Environment

Copy the example environment file:

```bash
cp .env.example .env
```

On Windows Command Prompt, you can use:

```cmd
copy .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 4. Configure the Database

Create a MySQL database, for example:

```sql
CREATE DATABASE mama_stitches;
```

Update the database configuration in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mama_stitches
DB_USERNAME=root
DB_PASSWORD=
```

Use the credentials configured in your local WAMP environment.

### 5. Run Database Migrations

```bash
php artisan migrate
```

Seed initial reference data when seeders are available:

```bash
php artisan db:seed
```

### 6. Build Frontend Assets

```bash
npm run build
```

For development:

```bash
npm run dev
```

### 7. Start the Application

```bash
php artisan serve
```

Open the application:

```text
http://127.0.0.1:8000
```

## Development Roadmap

Development will follow an incremental implementation approach.

| Phase | Focus |
|---|---|
| Phase 1 | Laravel foundation, authentication and permissions |
| Phase 2 | Artisan and training management |
| Phase 3 | Inventory management |
| Phase 4 | Production management and quality control |
| Phase 5 | Product catalogue and costing |
| Phase 6 | Sales and order management |
| Phase 7 | Finance and artisan payments |
| Phase 8 | Partnerships and funding management |
| Phase 9 | Public website and content management |
| Phase 10 | Reporting, testing and deployment |

## Security and Data Integrity

The application will implement the following principles:

- Authenticated access to the MSEMS portal.
- Role-based permissions and server-side authorisation.
- Secure password storage and session management.
- CSRF protection and server-side input validation.
- Private storage for sensitive documents.
- Audit trails for important operational and financial activities.
- Transaction-safe stock and payment operations.
- Database backups and recovery procedures.
- Separation of public artisan information from private operational records.

Stock movements and financial transactions must remain traceable. Posted transactions should not be silently overwritten or deleted.

## Deployment

The application is intended for deployment on shared hosting, subject to verification of the hosting provider's PHP, MySQL and Laravel requirements.

Production deployment will require:

- A secure Laravel application directory.
- A web-accessible Laravel `public` directory only.
- Production environment configuration.
- HTTPS/SSL.
- Database and file backups.
- Correct storage permissions.
- Scheduled task configuration where required.
- Production testing before switching the live domain.

The existing WordPress website will remain untouched while the Laravel replacement is being developed and tested.

## Documentation

Project documentation is maintained separately and includes:

1. Project Requirements Document.
2. Software Requirements Specification.
3. System Design Document.
4. Database Design Document.
5. UI/UX Design Specification.
6. Project Implementation Plan.
7. Testing and Quality Assurance Plan.

These documents serve as the baseline for development and will be updated as requirements and design decisions are refined.

## Contributing and Development Guidelines

This repository is currently maintained for the Mama Stitches platform development.

Development guidelines:

- Follow Laravel coding conventions.
- Keep controllers focused and move complex business logic into service classes.
- Use Form Requests for input validation.
- Use policies and permissions for access control.
- Create database migrations for schema changes.
- Write automated tests for critical business workflows.
- Avoid committing environment files, credentials or private documents.
- Keep commits focused and descriptive.
- Do not introduce unrelated UI or business-logic changes.

## Project Status

**Status:** Initial development / planning.

The application architecture and core requirements have been established. Development will proceed incrementally, with the existing website screenshots informing the public website redesign as they are provided.

---

**Mama Stitches**  
*Stitching skills, opportunity and independence into every story.*

Website: https://mamastitches.com
