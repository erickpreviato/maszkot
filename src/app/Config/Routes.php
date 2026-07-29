<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public landing gateway
$routes->get('/', 'Auth::gateway');
$routes->get('/logout', 'Auth::logout');

// Public authentication portals
$routes->group('', function($routes) {
    // Super Admin login
    $routes->match(['get', 'post'], 'super-admin/login', 'Auth::superAdminLogin');
    
    // Business login & registration
    $routes->match(['get', 'post'], 'business/login', 'Auth::businessLogin');
    $routes->match(['get', 'post'], 'business/register', 'Auth::businessRegister');
    
    // Tutor login & registration
    $routes->match(['get', 'post'], 'meu-pet/login', 'Auth::clientLogin');
    $routes->match(['get', 'post'], 'meu-pet/register', 'Auth::clientRegister');
});

// Super Admin Portal (Protected by SuperAdminFilter)
$routes->group('super-admin', ['filter' => 'superadmin'], function($routes) {
    $routes->get('/', 'SuperAdmin::dashboard');
    $routes->get('dashboard', 'SuperAdmin::dashboard');
    
    // Tenants CRUD / Management
    $routes->match(['get', 'post'], 'tenants', 'SuperAdmin::tenants');
    $routes->post('tenants/toggle/(:num)', 'SuperAdmin::toggleTenant/$1');
    
    // Plans CRUD (Separate Pages)
    $routes->get('plans', 'SuperAdmin::plans');
    $routes->match(['get', 'post'], 'plans/new', 'SuperAdmin::newPlan');
    $routes->match(['get', 'post'], 'plans/edit/(:num)', 'SuperAdmin::editPlan/$1');
    $routes->post('plans/delete/(:num)', 'SuperAdmin::deletePlan/$1');
    
    // Financial Global Report
    $routes->get('financial', 'SuperAdmin::financial');
});

// Business Tenant Portal (Protected by BusinessFilter)
$routes->group('business', ['filter' => 'business'], function($routes) {
    $routes->get('/', 'Business::dashboard');
    $routes->get('dashboard', 'Business::dashboard');
    
    // RBAC (Employees) CRUD (Separate Pages)
    $routes->get('employees', 'Business::employees');
    $routes->match(['get', 'post'], 'employees/new', 'Business::newEmployee');
    $routes->match(['get', 'post'], 'employees/edit/(:num)', 'Business::editEmployee/$1');
    $routes->post('employees/delete/(:num)', 'Business::deleteEmployee/$1');
    
    // Custom Roles CRUD (Separate Pages)
    $routes->get('roles', 'Business::roles');
    $routes->match(['get', 'post'], 'roles/new', 'Business::newRole');
    $routes->match(['get', 'post'], 'roles/edit/(:num)', 'Business::editRole/$1');
    $routes->post('roles/delete/(:num)', 'Business::deleteRole/$1');
    
    // Services catalog CRUD (Separate Pages)
    $routes->get('services', 'Business::services');
    $routes->match(['get', 'post'], 'services/new', 'Business::newService');
    $routes->match(['get', 'post'], 'services/edit/(:num)', 'Business::editService/$1');
    $routes->post('services/delete/(:num)', 'Business::deleteService/$1');
    
    // Clients CRUD (Separate Pages)
    $routes->get('clients', 'Business::clients');
    $routes->match(['get', 'post'], 'clients/new', 'Business::newClient');
    $routes->match(['get', 'post'], 'clients/edit/(:num)', 'Business::editClient/$1');
    
    // Pets CRUD (Separate Pages)
    $routes->get('pets', 'Business::pets');
    $routes->match(['get', 'post'], 'pets/new', 'Business::newPet');
    $routes->match(['get', 'post'], 'pets/edit/(:num)', 'Business::editPet/$1');
    $routes->post('pets/delete/(:num)', 'Business::deletePet/$1');
    
    // Billing & Service Consumption
    $routes->match(['get', 'post'], 'billing', 'Business::billing');
    $routes->post('billing/close/(:num)', 'Business::closeBill/$1');
    $routes->post('billing/pay/(:num)', 'Business::payBill/$1');
    
    // Real-time Check-in/Check-out
    $routes->match(['get', 'post'], 'checkin', 'Business::checkin');
    $routes->post('checkin/out/(:num)', 'Business::checkoutPet/$1');
    
    // Simulated WhatsApp Alerts
    $routes->get('whatsapp', 'Business::whatsapp');
    
    // Reports
    $routes->get('reports', 'Business::reports');
});

// Client Portal (Protected by ClientFilter)
$routes->group('meu-pet', ['filter' => 'client'], function($routes) {
    $routes->get('/', 'Client::dashboard');
    $routes->get('dashboard', 'Client::dashboard');
    
    // Multi-tenant Switcher
    $routes->post('switch-tenant', 'Client::switchTenant');
    
    // Pet Profile editing
    $routes->match(['get', 'post'], 'pet/edit/(:num)', 'Client::editPet/$1');
    
    // Digital Vaccination Card (Separate Pages)
    $routes->get('vaccines', 'Client::vaccines');
    $routes->match(['get', 'post'], 'vaccines/new', 'Client::newVaccine');
    $routes->post('vaccines/delete/(:num)', 'Client::deleteVaccine/$1');
    
    // Timeline of services
    $routes->get('timeline', 'Client::timeline');
    
    // Spend tracker
    $routes->get('spending', 'Client::spending');
});
