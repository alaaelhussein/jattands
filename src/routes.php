<?php

declare(strict_types=1);

use App\Controllers\AdminController as Admin;
use App\Controllers\ApplicationController as Applications;
use App\Controllers\AuthController as AuthC;
use App\Controllers\ChatController as Chat;
use App\Controllers\IdentityController as Identity;
use App\Controllers\NotificationController as Notifications;
use App\Controllers\PageController as Pages;
use App\Controllers\ProfileController as Profile;
use App\Controllers\ReportController as Reports;
use App\Controllers\RestaurantController as Restaurants;
use App\Controllers\TableController as Tables;
use App\Core\Router;

/*
 * Middlewares : guest, auth (connecté), email (e-mail confirmé),
 * verified (identité vérifiée : publier, candidater, chat), admin.
 * Le jeton CSRF est vérifié sur toute requête autre que GET (Kernel).
 */

$r = new Router();

// ---------- Pages publiques ----------
$r->get('/', [Pages::class, 'home']);
$r->get('/cgu', [Pages::class, 'terms']);
$r->get('/confidentialite', [Pages::class, 'privacy']);
$r->get('/mentions-legales', [Pages::class, 'legal']);
$r->get('/securite', [Pages::class, 'safety']);

// ---------- Authentification ----------
$r->get('/inscription', [AuthC::class, 'registerPage'], ['guest']);
$r->get('/connexion', [AuthC::class, 'loginPage'], ['guest']);
$r->post('/deconnexion', [AuthC::class, 'logout'], ['auth']);
$r->get('/confirmer-email', [AuthC::class, 'verifyEmail']);

// ---------- Pages membres ----------
$r->get('/tables', [Tables::class, 'index'], ['auth']);
$r->get('/tables/nouvelle', [Tables::class, 'createPage'], ['verified']);
$r->get('/tables/{id}', [Tables::class, 'show'], ['auth']);
$r->get('/tables/{id}/modifier', [Tables::class, 'editPage'], ['verified']);
$r->get('/tables/{id}/chat', [Chat::class, 'page'], ['verified']);
$r->get('/mes-tables', [Tables::class, 'mine'], ['auth']);
$r->get('/profil', [Profile::class, 'editPage'], ['auth']);
$r->get('/profil/verification', [Identity::class, 'page'], ['auth']);
$r->get('/membres/{id}', [Profile::class, 'show'], ['auth']);
$r->get('/notifications', [Notifications::class, 'page'], ['auth']);

// ---------- API ----------
$r->post('/api/auth/register', [AuthC::class, 'register']);
$r->post('/api/auth/login', [AuthC::class, 'login']);
$r->post('/api/auth/resend', [AuthC::class, 'resend'], ['auth']);

$r->get('/api/me', [Profile::class, 'me'], ['auth']);
$r->put('/api/me', [Profile::class, 'update'], ['auth']);
$r->delete('/api/me', [Profile::class, 'destroy'], ['auth']);
$r->get('/api/me/export', [Profile::class, 'export'], ['auth']);
$r->post('/api/me/photo', [Profile::class, 'photo'], ['auth']);
$r->put('/api/me/languages', [Profile::class, 'languages'], ['auth']);
$r->post('/api/me/identity', [Identity::class, 'submit'], ['email']);

$r->get('/api/tables', [Tables::class, 'apiIndex'], ['auth']);
$r->post('/api/tables', [Tables::class, 'store'], ['verified']);
$r->get('/api/tables/{id}', [Tables::class, 'apiShow'], ['auth']);
$r->put('/api/tables/{id}', [Tables::class, 'update'], ['verified']);
$r->post('/api/tables/{id}/cancel', [Tables::class, 'cancel'], ['verified']);
$r->post('/api/tables/{id}/apply', [Applications::class, 'apply'], ['verified']);
$r->post('/api/tables/{id}/withdraw', [Applications::class, 'withdraw'], ['auth']);
$r->get('/api/tables/{id}/applications', [Applications::class, 'index'], ['verified']);
$r->post('/api/applications/{id}/accept', [Applications::class, 'accept'], ['verified']);
$r->post('/api/applications/{id}/refuse', [Applications::class, 'refuse'], ['verified']);
$r->get('/api/tables/{id}/messages', [Chat::class, 'index'], ['verified']);
$r->post('/api/tables/{id}/messages', [Chat::class, 'store'], ['verified']);
$r->post('/api/tables/{id}/attendance', [Tables::class, 'attendance'], ['verified']);

$r->post('/api/reports', [Reports::class, 'store'], ['auth']);
$r->post('/api/blocks/{userId}', [Reports::class, 'toggleBlock'], ['auth']);

$r->get('/api/restaurants', [Restaurants::class, 'index'], ['auth']);
$r->post('/api/restaurants', [Restaurants::class, 'store'], ['verified']);

$r->get('/api/notifications', [Notifications::class, 'index'], ['auth']);
$r->post('/api/notifications/read', [Notifications::class, 'markRead'], ['auth']);

// ---------- Admin (auth + rôle admin) ----------
$r->get('/admin', [Admin::class, 'dashboard'], ['admin']);
$r->get('/admin/identity', [Admin::class, 'identity'], ['admin']);
$r->get('/admin/identity/{id}/document', [Admin::class, 'identityDocument'], ['admin']);
$r->get('/admin/identity/{id}/selfie', [Admin::class, 'identitySelfie'], ['admin']);
$r->get('/admin/users', [Admin::class, 'users'], ['admin']);
$r->get('/admin/users/{id}', [Admin::class, 'user'], ['admin']);
$r->get('/admin/tables', [Admin::class, 'tables'], ['admin']);
$r->get('/admin/restaurants', [Admin::class, 'restaurants'], ['admin']);
$r->get('/admin/reports', [Admin::class, 'reports'], ['admin']);
$r->get('/admin/logs', [Admin::class, 'logs'], ['admin']);

$r->get('/api/admin/stats', [Admin::class, 'stats'], ['admin']);
$r->get('/api/admin/users', [Admin::class, 'usersApi'], ['admin']);
$r->get('/api/admin/users/export', [Admin::class, 'exportUsers'], ['admin']);
$r->post('/api/admin/users/{id}/suspend', [Admin::class, 'moderateUser'], ['admin']);
$r->delete('/api/admin/users/{id}', [Admin::class, 'deleteUser'], ['admin']);
$r->get('/api/admin/identity', [Admin::class, 'identityApi'], ['admin']);
$r->post('/api/admin/identity/{id}/approve', [Admin::class, 'approveIdentity'], ['admin']);
$r->post('/api/admin/identity/{id}/reject', [Admin::class, 'rejectIdentity'], ['admin']);
$r->get('/api/admin/tables', [Admin::class, 'tablesApi'], ['admin']);
$r->post('/api/admin/tables/{id}/cancel', [Admin::class, 'cancelTable'], ['admin']);
$r->get('/api/admin/restaurants', [Admin::class, 'restaurantsApi'], ['admin']);
$r->post('/api/admin/restaurants', [Admin::class, 'createRestaurant'], ['admin']);
$r->post('/api/admin/restaurants/{id}', [Admin::class, 'updateRestaurant'], ['admin']);
$r->get('/api/admin/reports', [Admin::class, 'reportsApi'], ['admin']);
$r->post('/api/admin/reports/{id}', [Admin::class, 'updateReport'], ['admin']);
$r->get('/api/admin/logs', [Admin::class, 'logsApi'], ['admin']);

return $r;
