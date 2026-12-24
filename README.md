# DeepTouch ISP-ERP

DeepTouch ISP-ERP is a multi-tenant ISP operations platform for subscriber management, billing, network automation and OLT/ONU monitoring.

It provides owner, tenant and reseller workflows while integrating subscribers, services, MikroTik routers, FreeRADIUS/NAS and multiple GPON/EPON OLT vendors.

## Core capabilities

- Multi-tenant ISP, owner and reseller portals
- Customer, package, invoice, payment and collection workflows
- MikroTik RouterOS integration for PPPoE/Hotspot services and active sessions
- FreeRADIUS/NAS authentication, accounting and CoA support
- OLT fleet management with manual and scheduled synchronization
- ONU inventory, PON mapping, online/offline status, optical readings and learned MAC data where supported
- Vendor/model-specific OLT driver compatibility through a registered driver catalog
- IP pools, VLANs, network maps, support tickets, field operations and audit trails
- Bengali and English localization
- Responsive Blade UI with shared tables, forms and validation states

## OLT driver architecture

OLT integrations are resolved through OltDriverManager. A driver is selected by its registered driver key and compatible catalog model; vendor name alone is not the protocol contract because two models from the same vendor may require different drivers.

The owner OLT Driver Catalog is the source of truth for verified driver profiles and model compatibility. Tenant administrators select a registered driver and model when creating or editing an OLT.

Current driver keys include:

| Driver key | Transport / family | Typical compatibility |
|---|---|---|
| bdcom | FastCGI | BDCOM/DN-10G compatible profiles |
| goahead_p3310d | HTTP / GoAhead-Webs | BDCOM P3310D |
| fastcgi | FastCGI | Compatible FastCGI OLTs |
| corelink | FastCGI | CoreLink models |
| dn_optic | FastCGI | DN Optic models |
| c_data_epon | FastCGI | C-DATA EPON models |
| unimars | FastCGI | UniMars models |
| hsgq | FastCGI | HSGQ models |
| legacy_cgi | Legacy CGI | Legacy CGI EPON models |
| ecom_cgi_https | HTTPS CGI | ECOM CGI HTTPS models |
| ecom_optic | HTTPS | ECOM optical API models |
| vsol_https | HTTPS | VSOL HTTPS models |

Unsupported capabilities remain unavailable. A failed optional optical or MAC capability must not mark a reachable OLT offline or overwrite valid inventory with an empty response.

## Technology stack

| Area | Technology |
|---|---|
| Backend | Laravel 13.x |
| Runtime | PHP 8.3+ |
| Database | MySQL 8+ |
| Frontend | Blade, Alpine.js and Tailwind CSS 4 |
| Asset build | Vite 8 |
| Cache / queue | File, database or Redis according to environment configuration |
| Network | MikroTik RouterOS API, RADIUS/CoA and vendor-specific OLT HTTP/HTTPS/FastCGI/CGI transports |

## Requirements

- PHP 8.3 or newer
- Composer 2.x
- Node.js 20+ and npm
- MySQL 8.x or a compatible supported database
- PHP extensions: bcmath, curl, gd, intl, mbstring, openssl, pdo_mysql, redis, sockets, xml and zip
- Network access to required MikroTik, RADIUS and OLT management endpoints

## Local installation

~~~bash
git clone https://github.com/deeptouchit/deeptouchit-isp-erp.git
cd deeptouchit-isp-erp

composer install --no-interaction --prefer-dist --optimize-autoloader
cp .env.example .env
php artisan key:generate

npm install
npm run build

php artisan migrate --force
php artisan db:seed --class=OltDriverCatalogSeeder --force
php artisan storage:link
php artisan optimize:clear
~~~

Configure .env with environment-specific application, database, cache, queue, mail, payment and network integration values. Never commit .env, passwords, API keys, private keys or session tokens.

## Production deployment

~~~text
Local source review
  -> focused tests and diff review
  -> Git commit on main
  -> GitHub push
  -> configured webhook deployment
  -> SSH deployed-HEAD verification
  -> cache/build checks and controlled runtime smoke tests
~~~

Typical post-deployment checks:

~~~bash
php artisan view:cache
php artisan route:list
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan test
~~~

Database migrations require an explicit production change plan and must not be run blindly.

## Scheduling and synchronization

~~~cron
* * * * * cd /path/to/isp-management && php artisan schedule:run >> /dev/null 2>&1
~~~

Useful commands:

~~~bash
php artisan network:sync-olts
php artisan network:sync-olts --olt=1
php artisan network:olt-drivers
php artisan network:olt-drivers --probe
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
~~~

## Data and security principles

- Tenant and OLT identity boundaries are preserved during synchronization.
- OLT and ONU integrations are read-only unless a capability is explicitly implemented and authorized.
- Empty, malformed or incomplete device responses must not delete or overwrite valid ONU inventory.
- Credentials and shared secrets must not appear in source, logs or fixtures.
- Global TLS verification must not be disabled; device-specific compatibility must be narrowly scoped.
- Destructive actions require authorization, confirmation and auditability.
- Production customer, invoice, payment, MikroTik and RADIUS data must remain isolated from driver testing.

## Testing

~~~bash
php artisan test
php artisan test tests/Unit/OltDriverManagerTest.php
php artisan test tests/Unit/GoAheadP3310DDriverTest.php
php artisan test tests/Unit/EcomOpticAuthenticationAdapterTest.php
git diff --check
~~~

Hardware integration tests require a controlled environment and sanitized fixtures. Never commit live credentials, tokens, cookies or unsanitized device responses.

## Project structure

~~~text
app/Services/Network/Olt/       OLT driver implementations and manager
app/Http/Controllers/           HTTP controllers
database/seeders/               Catalog and application seeders
resources/views/                Blade UI views
routes/                         Owner, tenant and application routes
tests/                          Unit and feature tests
deploy/                         Deployment-related configuration
~~~

## License

This is proprietary software developed by DeepTouch IT. All rights reserved. Redistribution, commercial use or deployment outside an authorized environment requires written permission.

For authorized support and integration work, visit [DeepTouch IT](https://deeptouchit.com).
