<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\ApiKeyAdminController;
use App\Controllers\AuthController;
use App\Controllers\OwnerController;
use App\Controllers\PublicController;
use App\Router;

$router = new Router();

// ---------------------------------------------------------------------------
// Public
// ---------------------------------------------------------------------------
$router->get('/', [PublicController::class, 'home']);
$router->get('/shops', [PublicController::class, 'directory']);
$router->get('/shop/{id}', [PublicController::class, 'shop']);
$router->post('/shop/{id}/review', [PublicController::class, 'storeReview']);
$router->get('/map', [PublicController::class, 'map']);
$router->get('/about', [PublicController::class, 'about']);
$router->get('/api/shops', [PublicController::class, 'apiShops']);

// Versioned JSON API. The public /api/shops endpoint above remains available
// for the existing map/directory JavaScript; /api/v1 requires authentication.
$router->get('/api/v1/health', [ApiController::class, 'health']);
$router->get('/api/v1/me', [ApiController::class, 'me']);
$router->get('/api/v1/categories', [ApiController::class, 'categories']);
$router->get('/api/v1/shops', [ApiController::class, 'listShops']);
$router->post('/api/v1/shops', [ApiController::class, 'createShop']);
$router->get('/api/v1/shops/{id}', [ApiController::class, 'showShop']);
$router->put('/api/v1/shops/{id}', [ApiController::class, 'updateShop']);
$router->patch('/api/v1/shops/{id}', [ApiController::class, 'updateShop']);
$router->delete('/api/v1/shops/{id}', [ApiController::class, 'deleteShop']);

// ---------------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------------
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/list-your-shop', [AuthController::class, 'showOwnerRegister']);
$router->post('/list-your-shop', [AuthController::class, 'ownerRegister']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/dashboard', static function (): void {
    if (!is_logged_in()) {
        redirect('/login');
    }
    redirect(dashboard_url());
});

// ---------------------------------------------------------------------------
// Shop owner dashboard
// ---------------------------------------------------------------------------
$router->get('/owner', [OwnerController::class, 'dashboard']);
$router->get('/owner/reviews', [OwnerController::class, 'reviews']);
$router->get('/owner/profile', [OwnerController::class, 'profile']);
$router->post('/owner/profile', [OwnerController::class, 'updateProfile']);

$router->get('/owner/shops/new', [OwnerController::class, 'createShop']);
$router->post('/owner/shops', [OwnerController::class, 'storeShop']);
$router->get('/owner/shops/{id}/edit', [OwnerController::class, 'editShop']);
$router->post('/owner/shops/{id}', [OwnerController::class, 'updateShop']);
$router->post('/owner/shops/{id}/delete', [OwnerController::class, 'deleteShop']);
$router->post('/owner/shops/{id}/submit', [OwnerController::class, 'submitShop']);

$router->post('/owner/shops/{id}/services', [OwnerController::class, 'storeService']);
$router->post('/owner/services/{id}', [OwnerController::class, 'updateService']);
$router->post('/owner/services/{id}/delete', [OwnerController::class, 'deleteService']);

$router->post('/owner/shops/{id}/photos', [OwnerController::class, 'uploadPhotos']);
$router->post('/owner/photos/{id}', [OwnerController::class, 'updatePhotoCaption']);
$router->post('/owner/photos/{id}/cover', [OwnerController::class, 'setCoverPhoto']);
$router->post('/owner/photos/{id}/delete', [OwnerController::class, 'deletePhoto']);

// ---------------------------------------------------------------------------
// Administrator dashboard
// ---------------------------------------------------------------------------
$router->get('/admin', [AdminController::class, 'dashboard']);

$router->get('/admin/owners', [AdminController::class, 'owners']);
$router->post('/admin/owners/{id}/approve', [AdminController::class, 'approveOwner']);
$router->post('/admin/owners/{id}/reject', [AdminController::class, 'rejectOwner']);

$router->get('/admin/shops', [AdminController::class, 'shops']);
$router->get('/admin/shops/new', [AdminController::class, 'createShop']);
$router->post('/admin/shops', [AdminController::class, 'storeShop']);
$router->get('/admin/shops/{id}/edit', [AdminController::class, 'editShop']);
$router->post('/admin/shops/{id}', [AdminController::class, 'updateShop']);
$router->post('/admin/shops/{id}/delete', [AdminController::class, 'deleteShop']);
$router->post('/admin/shops/{id}/approve', [AdminController::class, 'approveShop']);
$router->post('/admin/shops/{id}/reject', [AdminController::class, 'rejectShop']);
$router->post('/admin/shops/{id}/feature', [AdminController::class, 'toggleFeatured']);

$router->post('/admin/shops/{id}/services', [AdminController::class, 'storeService']);
$router->post('/admin/services/{id}', [AdminController::class, 'updateService']);
$router->post('/admin/services/{id}/delete', [AdminController::class, 'deleteService']);

$router->post('/admin/shops/{id}/photos', [AdminController::class, 'uploadPhotos']);
$router->post('/admin/photos/{id}', [AdminController::class, 'updatePhotoCaption']);
$router->post('/admin/photos/{id}/cover', [AdminController::class, 'setCoverPhoto']);
$router->post('/admin/photos/{id}/delete', [AdminController::class, 'deletePhoto']);

$router->get('/admin/categories', [AdminController::class, 'categories']);
$router->post('/admin/categories', [AdminController::class, 'storeCategory']);
$router->post('/admin/categories/{id}', [AdminController::class, 'updateCategory']);
$router->post('/admin/categories/{id}/delete', [AdminController::class, 'deleteCategory']);

$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users/{id}/status', [AdminController::class, 'toggleUserStatus']);
$router->post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);

$router->get('/admin/reviews', [AdminController::class, 'reviews']);
$router->post('/admin/reviews/{id}/status', [AdminController::class, 'setReviewStatus']);
$router->post('/admin/reviews/{id}/delete', [AdminController::class, 'deleteReview']);

$router->get('/admin/map', [AdminController::class, 'map']);

$router->get('/admin/api-keys', [ApiKeyAdminController::class, 'index']);
$router->post('/admin/api-keys', [ApiKeyAdminController::class, 'store']);
$router->post('/admin/api-keys/{id}/revoke', [ApiKeyAdminController::class, 'revoke']);

$router->dispatch();
