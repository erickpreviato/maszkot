<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public landing gateway & Public Interactive Map of Partner Establishments
$routes->get('/', 'Auth::gateway');
$routes->get('/mapa', 'Storefront::publicMap');
$routes->get('/logout', 'Auth::logout');

// Webhooks (CSRF-exempt; validated via gateway token header)
$routes->post('webhooks/asaas', 'Webhooks::asaas');

// Secure file delivery (stored outside public/)
$routes->get('files/pets/(:segment)', 'Files::petPhoto/$1');
$routes->get('files/vaccines/(:segment)', 'Files::vaccineProof/$1');
$routes->get('files/logos/(:segment)', 'Files::tenantLogo/$1');
$routes->get('files/gallery/(:segment)', 'Files::galleryPhoto/$1');
$routes->get('files/updates/(:segment)', 'Files::petUpdatePhoto/$1');

// App-Ready Mobile REST API v1 (Bearer Token, JSON)
$routes->group('api/v1', function ($routes) {
    $routes->post('auth/login', 'ApiTutor::login');
    $routes->get('explore', 'ApiTutor::explore'); // Public geo-search of Maszkot establishments
    $routes->group('', ['filter' => 'apiauth'], function ($routes) {
        $routes->post('auth/logout', 'ApiTutor::logout');
        $routes->get('me', 'ApiTutor::me');
        $routes->put('me', 'ApiTutor::updateMe');
        $routes->delete('me', 'ApiTutor::deleteMe');
        $routes->get('pets', 'ApiTutor::pets');
        $routes->post('pets', 'ApiTutor::createPet');
        $routes->get('pets/(:num)/vaccines', 'ApiTutor::petVaccines/$1');
        $routes->get('stores', 'ApiTutor::stores');
        $routes->get('stores/(:num)/timeline', 'ApiTutor::storeTimeline/$1');
        $routes->get('stores/(:num)/bills', 'ApiTutor::storeBills/$1');
    });
});

// Public authentication portals & isolated portal logouts
$routes->group('', function ($routes) {
    // Super Admin login & logout
    $routes->match(['get', 'post'], 'super-admin/login', 'Auth::superAdminLogin');
    $routes->get('super-admin/logout', 'Auth::superAdminLogout');

    // Business login, logout & simplified OTP registration (14-day Free Trial)
    $routes->match(['get', 'post'], 'business/login', 'Auth::businessLogin');
    $routes->get('business/logout', 'Auth::businessLogout');
    $routes->match(['get', 'post'], 'business/register', 'Auth::businessRegister');
    $routes->match(['get', 'post'], 'business/verify-otp', 'Auth::verifyBusinessOtp');

    // Tutor login, logout & registration
    $routes->match(['get', 'post'], 'meu-pet/login', 'Auth::clientLogin');
    $routes->get('meu-pet/logout', 'Auth::clientLogout');
    $routes->match(['get', 'post'], 'meu-pet/register', 'Auth::clientRegister');
});

// Super Admin Portal (Protected by SuperAdminFilter)
$routes->group('super-admin', ['filter' => 'superadmin'], function ($routes) {
    $routes->get('/', 'SuperAdmin::dashboard');
    $routes->get('dashboard', 'SuperAdmin::dashboard');

    // Tenants 360 Management, Trial Extension, Impersonation & Asaas Charges
    $routes->match(['get', 'post'], 'tenants', 'SuperAdmin::tenants');
    $routes->get('tenants/(:num)', 'SuperAdmin::tenantDetail/$1');
    $routes->post('tenants/toggle/(:num)', 'SuperAdmin::toggleTenant/$1');
    $routes->post('tenants/verify/(:num)', 'SuperAdmin::toggleVerifyTenant/$1');
    $routes->post('tenants/extend-trial/(:num)', 'SuperAdmin::extendTrial/$1');
    $routes->post('tenants/charge-asaas/(:num)', 'SuperAdmin::chargeTenantAsaas/$1');
    $routes->post('tenants/impersonate/(:num)', 'SuperAdmin::impersonateTenant/$1');

    // Plans CRUD
    $routes->get('plans', 'SuperAdmin::plans');
    $routes->match(['get', 'post'], 'plans/new', 'SuperAdmin::newPlan');
    $routes->match(['get', 'post'], 'plans/edit/(:num)', 'SuperAdmin::editPlan/$1');
    $routes->post('plans/delete/(:num)', 'SuperAdmin::deletePlan/$1');

    // Financial Global Report & SaaS Invoices
    $routes->get('financial', 'SuperAdmin::financial');
    $routes->post('invoices/mark-paid/(:num)', 'SuperAdmin::markInvoicePaid/$1');

    // Asaas SaaS Settings, Alert Email, AI Moderation Settings, Review Moderation, Global Email Queue & Audit Logs
    $routes->match(['get', 'post'], 'settings', 'SuperAdmin::settings');
    $routes->post('settings/test-alert', 'SuperAdmin::sendTestAlertEmail');
    $routes->get('reviews', 'SuperAdmin::reviews');
    $routes->post('reviews/moderate/(:num)', 'SuperAdmin::moderateReview/$1');
    $routes->get('emails', 'SuperAdmin::emails');
    $routes->get('emails/preview/(:num)', 'SuperAdmin::emailPreview/$1');
    $routes->post('emails/process', 'SuperAdmin::processEmailQueueNow');
    $routes->post('emails/resend/(:num)', 'SuperAdmin::resendEmail/$1');
    $routes->get('audit', 'SuperAdmin::auditLogs');
});

// Business Tenant Portal (Protected by BusinessFilter + real per-route RBAC PermissionFilter)
$routes->group('business', ['filter' => 'business'], function ($routes) {
    // First-login guided onboarding
    $routes->match(['get', 'post'], 'onboarding', 'Business::onboarding');

    // Multi-company management
    $routes->get('companies', 'Business::companies');
    $routes->match(['get', 'post'], 'companies/new', 'Business::newCompany');
    $routes->post('companies/switch', 'Business::switchCompany');

    // Interactive Manual & Guided Tour progress (available to all authenticated business users)
    $routes->get('help', 'Business::help');
    $routes->post('tour/dismiss', 'Business::dismissTour');
    $routes->post('tour/reset', 'Business::resetTours');

    // Whitelabel Branding, Social Links, Portfolio Gallery & Public Mini-site settings
    $routes->match(['get', 'post'], 'branding', 'Business::branding', ['filter' => 'perm:branding.manage']);
    $routes->post('branding/gallery', 'Business::uploadGalleryPhoto', ['filter' => 'perm:branding.manage']);
    $routes->post('branding/gallery/delete/(:num)', 'Business::deleteGalleryPhoto/$1', ['filter' => 'perm:branding.manage']);

    // Multi-Gateway Payment Config (BYOK: Asaas, Mercado Pago, Stripe, InfinitePay, Pix Manual)
    $routes->match(['get', 'post'], 'payments', 'Business::paymentGateways', ['filter' => 'perm:payments.manage']);

    $routes->get('/', 'Business::dashboard');
    $routes->get('dashboard', 'Business::dashboard');
    $routes->match(['get', 'post'], 'dashboard/customize', 'Business::customizeDashboard');
    $routes->post('dashboard/reset-layout', 'Business::resetDashboardLayout');

    // Phase 3: Appointments & Hotel/Daycare Reservations
    $routes->get('appointments', 'Business::appointments', ['filter' => 'perm:appointments.manage']);
    $routes->match(['get', 'post'], 'appointments/new', 'Business::newAppointment', ['filter' => 'perm:appointments.manage']);
    $routes->post('appointments/status/(:num)', 'Business::updateAppointmentStatus/$1', ['filter' => 'perm:appointments.manage']);
    $routes->post('appointments/capacity', 'Business::updateHotelCapacity', ['filter' => 'perm:appointments.manage']);

    // Phase 3: Packages & Session Balances
    $routes->get('packages', 'Business::packages', ['filter' => 'perm:packages.manage']);
    $routes->match(['get', 'post'], 'packages/new', 'Business::newPackage', ['filter' => 'perm:packages.manage']);
    $routes->post('packages/consume/(:num)', 'Business::consumePackageSession/$1', ['filter' => 'perm:packages.manage']);

    // Phase 3: Real Cashier & Staff Commissions
    $routes->match(['get', 'post'], 'cashier', 'Business::cashier', ['filter' => 'perm:cashier.manage']);

    // Phase 5: Inventory, Quick POS (Balcão), Verified Reviews & Automated Return Reminders
    $routes->get('products', 'Business::products', ['filter' => 'perm:products.manage']);
    $routes->match(['get', 'post'], 'products/new', 'Business::newProduct', ['filter' => 'perm:products.manage']);
    $routes->match(['get', 'post'], 'products/edit/(:num)', 'Business::editProduct/$1', ['filter' => 'perm:products.manage']);
    $routes->match(['get', 'post'], 'products/adjust/(:num)', 'Business::adjustStock/$1', ['filter' => 'perm:products.manage']);
    $routes->post('products/delete/(:num)', 'Business::deleteProduct/$1', ['filter' => 'perm:products.manage']);
    $routes->match(['get', 'post'], 'pos', 'Business::pos', ['filter' => 'perm:products.manage']);

    $routes->get('reviews', 'Business::reviews', ['filter' => 'perm:reviews.manage']);
    $routes->post('reviews/reply/(:num)', 'Business::replyReview/$1', ['filter' => 'perm:reviews.manage']);
    $routes->post('reviews/report/(:num)', 'Business::reportReview/$1', ['filter' => 'perm:reviews.manage']);

    // Phase 6: Tenant Email Audit Log & Preview
    $routes->get('emails', 'Business::emails', ['filter' => 'perm:whatsapp.view']);
    $routes->get('emails/preview/(:num)', 'Business::emailPreview/$1', ['filter' => 'perm:whatsapp.view']);
    $routes->post('emails/resend/(:num)', 'Business::resendEmail/$1', ['filter' => 'perm:whatsapp.view']);

    $routes->get('reminders', 'Business::reminders', ['filter' => 'perm:reminders.manage']);
    $routes->post('reminders/send', 'Business::sendReminder', ['filter' => 'perm:reminders.manage']);
    $routes->post('reminders/send-all', 'Business::sendAllReminders', ['filter' => 'perm:reminders.manage']);

    // RBAC (Employees) CRUD
    $routes->get('employees', 'Business::employees', ['filter' => 'perm:employees.manage']);
    $routes->match(['get', 'post'], 'employees/new', 'Business::newEmployee', ['filter' => 'perm:employees.manage']);
    $routes->match(['get', 'post'], 'employees/edit/(:num)', 'Business::editEmployee/$1', ['filter' => 'perm:employees.manage']);
    $routes->post('employees/delete/(:num)', 'Business::deleteEmployee/$1', ['filter' => 'perm:employees.manage']);

    // Custom Roles & Permissions CRUD
    $routes->get('roles', 'Business::roles', ['filter' => 'perm:roles.manage']);
    $routes->match(['get', 'post'], 'roles/new', 'Business::newRole', ['filter' => 'perm:roles.manage']);
    $routes->match(['get', 'post'], 'roles/edit/(:num)', 'Business::editRole/$1', ['filter' => 'perm:roles.manage']);
    $routes->post('roles/delete/(:num)', 'Business::deleteRole/$1', ['filter' => 'perm:roles.manage']);
    $routes->match(['get', 'post'], 'roles/default/(:segment)', 'Business::editDefaultRole/$1', ['filter' => 'perm:roles.manage']);

    // Services catalog CRUD
    $routes->get('services', 'Business::services', ['filter' => 'perm:services.manage']);
    $routes->match(['get', 'post'], 'services/new', 'Business::newService', ['filter' => 'perm:services.manage']);
    $routes->match(['get', 'post'], 'services/edit/(:num)', 'Business::editService/$1', ['filter' => 'perm:services.manage']);
    $routes->post('services/delete/(:num)', 'Business::deleteService/$1', ['filter' => 'perm:services.manage']);

    // Clients CRUD
    $routes->get('clients', 'Business::clients', ['filter' => 'perm:clients.manage']);
    $routes->match(['get', 'post'], 'clients/new', 'Business::newClient', ['filter' => 'perm:clients.manage']);
    $routes->match(['get', 'post'], 'clients/edit/(:num)', 'Business::editClient/$1', ['filter' => 'perm:clients.manage']);

    // Pets CRUD
    $routes->get('pets', 'Business::pets', ['filter' => 'perm:pets.manage']);
    $routes->match(['get', 'post'], 'pets/new', 'Business::newPet', ['filter' => 'perm:pets.manage']);
    $routes->match(['get', 'post'], 'pets/edit/(:num)', 'Business::editPet/$1', ['filter' => 'perm:pets.manage']);
    $routes->post('pets/delete/(:num)', 'Business::deletePet/$1', ['filter' => 'perm:pets.manage']);

    // Billing & Service Consumption + Online Checkout Link Generation
    $routes->match(['get', 'post'], 'billing', 'Business::billing', ['filter' => 'perm:billing.manage']);
    $routes->post('billing/close/(:num)', 'Business::closeBill/$1', ['filter' => 'perm:billing.manage']);
    $routes->post('billing/pay/(:num)', 'Business::payBill/$1', ['filter' => 'perm:billing.manage']);
    $routes->post('billing/checkout/(:num)', 'Business::generateBillCheckout/$1', ['filter' => 'perm:billing.manage']);

    // Real-time Check-in/Check-out & Pet Care Diary Updates with Photos
    $routes->match(['get', 'post'], 'checkin', 'Business::checkin', ['filter' => 'perm:checkin.manage']);
    $routes->post('checkin/out/(:num)', 'Business::checkoutPet/$1', ['filter' => 'perm:checkin.manage']);
    $routes->post('checkin/update', 'Business::postPetUpdate', ['filter' => 'perm:checkin.manage']);

    // Notification Center (Email active + Evolution API ready)
    $routes->match(['get', 'post'], 'whatsapp', 'Business::whatsapp', ['filter' => 'perm:whatsapp.view']);

    // Reports
    $routes->get('reports', 'Business::reports', ['filter' => 'perm:reports.view']);
});

// Client Portal (Protected by ClientFilter)
$routes->group('meu-pet', ['filter' => 'client'], function ($routes) {
    $routes->get('/', 'Client::dashboard');
    $routes->get('dashboard', 'Client::dashboard');

    // Multi-tenant Switcher
    $routes->post('switch-tenant', 'Client::switchTenant');

    // Unified Pet Passport (Global - belongs to tutor)
    $routes->match(['get', 'post'], 'pet/new', 'Client::newPet');
    $routes->match(['get', 'post'], 'pet/edit/(:num)', 'Client::editPet/$1');

    // Digital Vaccination Card (Global)
    $routes->get('vaccines', 'Client::vaccines');
    $routes->match(['get', 'post'], 'vaccines/new', 'Client::newVaccine');
    $routes->post('vaccines/delete/(:num)', 'Client::deleteVaccine/$1');

    // Timeline, Spending, Self-Booking, Verified Reviews & Interactive Map
    $routes->get('mapa', 'Client::map');
    $routes->get('appointments', 'Client::appointments');
    $routes->post('appointments/cancel/(:num)', 'Client::cancelAppointment/$1');
    $routes->match(['get', 'post'], 'reviews', 'Client::reviews');
    $routes->get('timeline', 'Client::timeline');
    $routes->get('spending', 'Client::spending');

    // Phase 5: PWA Push Subscription endpoint
    $routes->post('push/subscribe', 'Client::subscribePush');

    // Phase 4: Account & LGPD Privacy (Change password, update profile, delete/anonymize account)
    $routes->match(['get', 'post'], 'account', 'Client::account');
    $routes->post('account/delete', 'Client::deleteAccount');

    // Interactive Quick Guide & Guided Tour progress
    $routes->get('help', 'Client::help');
    $routes->post('tour/dismiss', 'Client::dismissTour');
    $routes->post('tour/reset', 'Client::resetTours');
});

// Dynamic Public Storefront / Whitelabel Mini-site & Online Self-Scheduling (must remain LAST)
$routes->get('(:segment)/horarios-disponiveis', 'Storefront::availableSlots/$1');
$routes->match(['get', 'post'], '(:segment)/agendar', 'Storefront::book/$1');
$routes->post('(:segment)/vincular', 'Storefront::linkTutor/$1');
$routes->get('(:segment)', 'Storefront::show/$1');
