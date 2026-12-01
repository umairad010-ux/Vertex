# Vertex Construction & Engineering

Responsive PHP website and lightweight admin CMS for Vertex Construction & Engineering.

## Public pages
- Home: homepage hero, company introduction, service cards, portfolio highlights, active testimonials and enquiry form
- About
- Services (managed from the admin panel when database is configured; fallback content included)
- Projects (admin-managed published entries)
- Contact (saves enquiries into the admin)

## Admin panel
- Dashboard with enquiry and portfolio overview
- Projects: create/edit/delete, draft/publish, featured, cover image upload, image URL or embed URL
- Enquiries: view submissions and update follow-up status
- Services: edit title, description, order and visibility
- Testimonials: add/edit/show/hide/delete customer feedback
- Settings: business name, email, phone, address/service area, WhatsApp number, tagline

## Hosting setup
1. Upload website to InfinityFree `htdocs/`.
2. Copy `config.example.php` to `config.php` in hosting only. Fill in database host/name/user/password and a random setup key. Do not commit config.php.
3. Import `database/schema.sql` into phpMyAdmin for a new database.
4. If the database already exists, run applicable migrations only once. The new CMS seed migration is `database/migration_cms_seed.sql` (adds initial services and tagline). Other migrations are documented by filename.
5. Visit `/admin/setup.php?key=YOUR_SETUP_KEY` once to create the first admin. Then delete `admin/setup.php` from hosting.
6. Sign in at `/admin/login.php`.

## Deployment
GitHub Actions deploys the main branch via FTP after a PHP syntax-check job. Configure repository secrets `FTP_SERVER`, `FTP_USERNAME`, and `FTP_PASSWORD`. Database files, config example, and GitHub workflow files are excluded from the FTP upload.

## Notes
- PHP 8.2+ recommended.
- Replace all illustrative portfolio images with genuine project imagery.
- Keep business contact settings accurate.
- Only publish testimonials that are authentic and approved for publication.
- PHP lint runs before deployment; a successful lint is not a substitute for testing database connectivity and forms on hosting.
