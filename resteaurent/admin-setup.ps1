# Run this from the Laravel folder (the one that contains "artisan")

if (!(Test-Path artisan)) { Write-Host "ERREUR: artisan introuvable. Fais cd vers le dossier Laravel." -ForegroundColor Red; exit 1 }

function W($path, $content) {
  $full = Join-Path (Get-Location) $path
  $dir = Split-Path $full
  if (!(Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
  [System.IO.File]::WriteAllText($full, $content, (New-Object System.Text.UTF8Encoding($false)))
  Write-Host "OK  $path"
}

# Sanctum (tokens) - installe seulement si la migration n'existe pas
if (!(Get-ChildItem database\migrations -Filter "*personal_access_tokens*" -ErrorAction SilentlyContinue)) {
  php artisan install:api --no-interaction
}

# ---------------- User model (avec HasApiTokens) ----------------
W "app\Models\User.php" @'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
'@

# ---------------- Admin seeder ----------------
W "database\seeders\AdminSeeder.php" @'
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@fodly.com'],
            ['name' => 'Admin', 'password' => 'admin12345']
        );
    }
}
'@

# ---------------- Auth controller ----------------
W "app\Http\Controllers\Api\AuthController.php" @'
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 422);
        }

        return response()->json([
            'token' => $user->createToken('admin')->plainTextToken,
            'user'  => ['name' => $user->name, 'email' => $user->email],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request)
    {
        return $request->user();
    }
}
'@

# ---------------- Admin orders controller ----------------
W "app\Http\Controllers\Api\AdminOrderController.php" @'
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('items')->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($term = $request->query('q')) {
            $query->where(function ($w) use ($term) {
                $w->where('reference', 'like', "%{$term}%")
                  ->orWhere('customer_name', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        return $query->paginate(15);
    }

    public function stats()
    {
        return [
            'total'     => Order::count(),
            'pending'   => Order::where('status', 'pending')->count(),
            'confirmed' => Order::where('status', 'confirmed')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
            'today'     => Order::whereDate('created_at', today())->count(),
            'revenue'   => (float) Order::where('status', '!=', 'cancelled')->sum('total'),
        ];
    }

    public function show(Order $order)
    {
        return $order->load('items');
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status'         => ['sometimes', 'in:pending,confirmed,delivered,cancelled'],
            'payment_status' => ['sometimes', 'in:pending,paid,failed'],
        ]);

        $order->update($data);

        return $order->load('items');
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
'@

# ---------------- Routes ----------------
W "routes\api.php" @'
<?php

use App\Http\Controllers\Api\AdminOrderController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// ---------- Public (client) ----------
Route::get('/products', [ProductController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');

// ---------- Admin ----------
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/stats', [AdminOrderController::class, 'stats']);
    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
    Route::patch('/orders/{order}', [AdminOrderController::class, 'update']);
    Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy']);
});
'@

# ---------------- Go ----------------
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=AdminSeeder
php artisan route:list --path=api

Write-Host ""
Write-Host "Admin: admin@fodly.com / admin12345" -ForegroundColor Green
