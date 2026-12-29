
```php
      █████╗ ███████╗████████╗██╗  ██╗███████╗██████╗         ██████╗ ██╗  ██╗██████╗
     ██╔══██╗██╔════╝╚══██╔══╝██║  ██║██╔════╝██╔══██╗        ██╔══██╗██║  ██║██╔══██╗
     ███████║█████╗     ██║   ███████║█████╗  ██████╔╝ █████╗ ██████╔╝███████║██████╔╝
     ██╔══██║██╔══╝     ██║   ██╔══██║██╔══╝  ██╔══██╗ ╚════╝ ██╔═══╝ ██╔══██║██╔═══╝
     ██║  ██║███████╗   ██║   ██║  ██║███████╗██║  ██║        ██║     ██║  ██║██║
     ╚═╝  ╚═╝╚══════╝   ╚═╝   ╚═╝  ╚═╝╚══════╝╚═╝  ╚═╝        ╚═╝     ╚═╝  ╚═╝╚═╝
```
<p align="center">
The divine secure and lightweight PHP framework
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3+-4F5B93?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+"/>
  <img src="https://img.shields.io/badge/footprint-%3C_1MB-1a1a2e?style=flat-square" alt="< 1MB"/>
  <img src="https://img.shields.io/badge/dependencies-none-1a1a2e?style=flat-square" alt="Zero deps"/>
  <img src="https://img.shields.io/badge/license-Source--Available-1a1a2e?style=flat-square" alt="License"/>
  <img src="https://img.shields.io/github/stars/Aether-PHP/Aether-PHP?style=flat-square&color=4F5B93" alt="Stars"/>
</p>


<p align="center">
A ground-up PHP 8.3+ framework built for security, speed, and surgical precision.<br/>
No Composer. No runtime dependencies. Just pure PHP.
</p>

---

## What is this

Aether is a self-contained backend framework that ships everything needed to build REST APIs, web applications and SaaS backends in a single directory under 1MB. It has its own autoloader, query builder, session layer, middleware pipeline and HTTP load balancer. Nothing is imported. Everything is strict-typed.

An Aether instance can play one of two roles, both built on the same kernel:

```
                                        ┌─ Aether        →  sessions → middlewares → router → your controllers
public/index.php → autoload.php → Kernel┤
                                        └─ LoadBalancer  →  strategy → backend → proxied response
```

**Contents:** [Quick start](#quick-start) · [Architecture](#architecture) · [Kernel](#kernel-modes-and-states) · [Load balancer](#load-balancer) · [Routing](#routing) · [Middleware](#middleware) · [Database](#database) · [Auth & sessions](#authentication-and-sessions) · [HTTP](#http) · [Cache](#cache) · [Modules](#modules) · [Security](#security-summary)

---

## Quick start

Interactive installer (picks services and modules, fills `.env`):

```bash
curl -fsSL https://raw.githubusercontent.com/Aether-PHP/Aether-PHP/main/install.sh | bash
```

Or manually:

```bash
git clone https://github.com/Aether-PHP/Aether-PHP.git
cd Aether-PHP
cp .env.example .env      # then edit it, and fill SESSION_HMAC and JWT_SECRET (openssl rand -hex 32)
php -S localhost:8000 -t public/
```

No `composer install`. No `npm`. No build step.

**Requirements:** PHP 8.3+, and depending on what you use:

| Extension | Needed for |
|---|---|
| APCu | **Always** (`.env` loading, load balancer, rate limiting, route cache) |
| PDO | Database |
| cURL | HTTP client, load balancer |
| Fileinfo | Uploaded files |
| Redis | Redis cache adapter |

---

## Architecture

```
.
├── public/
│   ├── index.php            # Entry point : picks the role (App or Balancer)
│   ├── .htaccess            # Apache front controller
│   └── views/               # PHP templates
├── app/App/
│   ├── App.php              # Application role : middlewares + modules
│   ├── Balancer.php         # Load balancer role : strategy + backends
│   └── Controller/          # View controllers, and Api/ for API controllers
├── src/Aether/
│   ├── Kernel.php           # Shared boot : state, helpers, .env, services
│   ├── KernelModeEnum.php   # MODE_APP, MODE_LOADBALANCER...
│   ├── KernelStateEnum.php  # Environment state (dev, prod, migrating)
│   ├── Aether.php           # extends Kernel : sessions, middlewares, router
│   ├── LoadBalancer.php     # extends Kernel : strategy + forwarding
│   ├── Balancer/            # Backend, BackendPool, ProxyForwarder, Strategy/
│   ├── Http/                # Router, requests, responses, auth, sessions
│   └── ...                  # Cache, Database, IO, Middleware, Security, View
├── modules/                 # Optional modules (AetherCLI, I18n, Analytics...)
├── bin/                     # CLI entry point and scripts
├── storage/                 # Sessions and file cache
├── tests/                   # PHPUnit tests
├── benchmarks/              # Boot time measurement
└── install.sh               # Interactive installer
```

### Services

Every service is reached through one helper. Each hub is only instantiated on first use:

```php
Aether()->_db()       // Query builder (MySQL, SQLite)
Aether()->_http()     // Requests, responses, context, uploaded files
Aether()->_cache()    // APCu, files, Redis
Aether()->_session()  // Session and authentication state
Aether()->_io()       // Files, streams, folders
Aether()->_config()   // Environment configuration
```

---

## Kernel, modes and states

`Kernel` holds what every role needs: error reporting, core helpers, `.env` loading and the service manager. `Aether` and `LoadBalancer` extend it and add only their own lifecycle, so a load balancer never starts a session nor builds a route table.

You extend the role you want, then choose it in `public/index.php`:

```php
// app/App/App.php
class App extends Aether {

    public function _run() : void {
        $this->_middlewares = [
            SecurityHeadersMiddleware::class,
            CspMiddleware::class,
            MaintenanceMiddleware::class,
            RatelimitMiddleware::class,
            HttpFilteringMiddleware::class,
            CsrfMiddleware::class
        ];

        ModuleFactory::_load([  ]);

        $this->_runCore(KernelStateEnum::STATE_DEV_ENV);
    }
}
```

```php
// public/index.php
require_once '../autoload.php';

$app = new \App\App();          // or new \App\Balancer()
$app->_run();
```

The mode is set by the class you extend. The state is passed to `_runCore()`: `STATE_DEV_ENV` displays every PHP error, so **do not use it in production**.

---

## Load balancer

A layer 7 load balancer, written in PHP, that spreads requests over several servers.

```php
// app/App/Balancer.php
class Balancer extends LoadBalancer {

    public function _run() : void {
        $this->_strategy(RoundRobinStrategy::class);
        $this->_backends([
            ["name" => "AE-SRV-01", "address" => "10.0.0.2", "port" => 80],
            ["name" => "AE-SRV-02", "address" => "10.0.0.3", "port" => 80],
        ]);

        $this->_runCore(KernelStateEnum::STATE_DEV_ENV);
    }
}
```

Then use `new \App\Balancer()` in `public/index.php`.

```
client → LoadBalancer → strategy picks a Backend from the BackendPool → ProxyForwarder → backend
```

### Strategies

| Strategy | Status |
|---|---|
| `RoundRobinStrategy` | Available. Position shared between requests through APCu. |
| `WeightedStrategy` | Work in progress, do not use yet |
| `LeastConnectionsStrategy` | Work in progress, do not use yet |

Write your own by returning a `Backend`:

```php
class RandomStrategy extends AbstractBalancingStrategy {

    public function _balance() : Backend {
        $backends = $this->_getPool()->getPool();
        return $backends[array_rand($backends)];
    }
}
```

### What the forwarder does

- Relays method, URL, headers and body (JSON, forms, file uploads), and streams the response back
- Always targets a backend from the pool, never follows redirects
- Rewrites `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Proto` and `X-Real-IP`, so clients cannot spoof them
- Strips hop-by-hop headers, `Server` and `X-Powered-By`
- Rejects malformed or ambiguous requests (400, 405, 413) and reports dead backends (502) or timeouts (504)

### Good to know

- **Print nothing after a forward.** Extra output (`_debug()`, `echo`, benchmarks) corrupts the next response on keep-alive connections. Use `error_log()`.
- **Keep `public/` free of assets on the balancer**: Apache serves existing files itself instead of forwarding them.
- **Sessions are stored in local files.** Backends need a shared session folder, otherwise users are logged out when they change server.
- **Backends see the balancer's IP** in `REMOTE_ADDR`. `RatelimitMiddleware` relies on it, so all visitors would share the same limit.
- **Uploads**: set `enable_post_data_reading=Off` in the balancer's `php.ini` to relay multipart bodies untouched.
- Requests are cut after 25 seconds. There is no health check or automatic failover yet, and no WebSocket support.

It fits small projects that want to scale without extra infrastructure. For heavy traffic, prefer nginx or HAProxy.

---

## Routing

Routes are native PHP attributes on controller methods. No route files. Aether scans `app/App/Controller/` and `app/App/Controller/Api/`.

```php
#[Base( '/api/v1/users' )]
class UserController extends Controller {

    #[Route( 'GET', '/{id}' )]
    public function show($id){
        // GET /api/v1/users/123 → $id = "123" (raw : escape it when printing HTML)
        Aether()->_http()->_response()->_json(["id" => $id], 200)->_send();
    }

    #[Route( 'POST', '/', [ AuthMiddleware::class ] )]
    public function create(){
        // Requires a logged in user
    }
}
```

- Methods: `GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `OPTIONS`, `QUERY` (`HEAD` uses the `GET` route)
- Unknown route: 404. Known route with the wrong method: 405, with an `Allow` header
- `#[Base]` and `#[Route]` must be the first attribute of the class or method
- The third argument of `#[Route]` lists the middlewares of that route
- With `ENABLE_ROUTE_CACHING=1`, the route table is kept in APCu for one hour. Use `0` during development.

### Views

```php
#[Route( 'GET', '/' )]
public function home(){
    $this->_render("home", ["title" => "Welcome"]);   // public/views/home.php, with $title
}
```

Views are plain PHP: escape user data yourself with `htmlspecialchars()`.

---

## Middleware

A middleware implements a single method. Call `$_next()` to continue, or send a response to stop there.

```php
class LoggingMiddleware implements MiddlewareInterface {

    public function _handle(callable $_next){
        error_log($_SERVER['REQUEST_METHOD'] . ' ' . $_SERVER['REQUEST_URI']);
        $_next();
    }
}
```

Register it globally in `$this->_middlewares` (in `App::_run()`), or on a single route. Keep `SecurityHeadersMiddleware` and `CspMiddleware` first, so that refusals (403, 429, 503...) get their headers too.

| Middleware | Behavior |
|---|---|
| `RatelimitMiddleware` | Limits requests per IP (`RATELIMIT_MAX_LIMIT`, `RATELIMIT_SECOND_INTERVAL`), else 429 with `Retry-After` |
| `HttpFilteringMiddleware` | Blocks (409) strictly identical requests, body included, sent twice within a second by the same client. Safe methods are ignored |
| `CsrfMiddleware` | Exposes a token in the `X-CSRF-Token` response header, expects it back in the `X-CSRF-Token` request header, or as `csrf_token` in a form or JSON body |
| `AuthMiddleware` | Requires a logged in user |
| `JwtMiddleware` | Requires a valid `Authorization: Bearer` token |
| `SecurityHeadersMiddleware` | Frame, MIME sniffing, referrer, permissions and cross-origin headers |
| `CspMiddleware` | Strict same-origin `Content-Security-Policy` |
| `MaintenanceMiddleware` | Returns 503 when `MAINTENANCE=true` |

---

## Database

A fluent query builder over PDO, for MySQL and SQLite.

```php
$db = Aether()->_db()->_mysql('blog');      // or ->_sqlite($path)

// SELECT
$posts = $db->_table('posts')
    ->_select('posts.id', 'posts.title', 'users.name')
    ->_join('users', 'posts.author_id = users.id')
    ->_where('posts.published', 1)
    ->_orderBy('posts.created_at', 'DESC')
    ->_limit(10)
    ->_send();

// INSERT, UPDATE, DELETE
$db->_table('posts')->_insert('title', 'Hello')->_insert('author_id', 1)->_send();
$db->_table('posts')->_set('title', 'Updated')->_where('id', 42)->_send();
$db->_table('posts')->_delete()->_where('id', 42)->_send();

// EXISTS (bool) and COUNT (int)
$taken = $db->_table('users')->_exist()->_where('email', $email)->_send();
$total = $db->_table('users')->_count('id')->_where('active', 1)->_send();
```

An invalid query (missing operation, unsafe column, misplaced clause...) throws a `DatabaseQueryException`.

Values always go through prepared statements. Never build column names or `_raw()` queries from user input.

### Models

A model loads the rows matching its conditions, and exposes columns as properties:

```php
class ActiveUsers extends DatabaseModel {

    public function __construct(){
        parent::__construct(new ModelTemplate('blog', 'users', ['active' => 1]));
    }
}

(new ActiveUsers())->_map(function ($user){
    error_log($user->email);
});
```

---

## Authentication and sessions

Session-based login with Argon2ID password hashing. The users table schema is in `src/Aether/Http/Auth/db_structure.sql`.

```php
$gateway = new LoginAuthGateway($email, $password);

if (!$gateway->_tryAuth())
    error_log($gateway->_getStatus());

if (Aether()->_session()->_auth()->_isLoggedIn()){
    $user = Aether()->_session()->_auth()->_getUser();
    $user->_getUsername();
    $user->_isAdmin();
}

(new RegisterAuthGateway($username, $email, $password))->_tryAuth();
(new LogoutAuthGateway())->_tryAuth();
```

Session values are signed with HMAC-SHA256, so they cannot be altered without the key. They are not encrypted.

```php
Aether()->_session()->_get()->_setValue('theme', 'dark');
Aether()->_session()->_get()->_getValue('theme');
```

### JWT

```php
$token = JWToken::_encode(['uid' => 42]);     // lifetime : JWT_TTL
$payload = JWToken::_decode($token);          // false if invalid or expired
```

---

## HTTP

```php
// Responses
Aether()->_http()->_response()->_json(['ok' => true], 200)->_send();
Aether()->_http()->_response()->_html($html, 200)->_send();   // also _xml, _text, _pdf

// Outbound requests
$response = Aether()->_http()->_request(HttpMethodEnum::GET, 'https://api.example.com/data')->_send();

if (!is_null($response)){
    $response->_getStatus();
    $response->_getBody();
}

// With headers and a body : arrays are sent as JSON, strings as is
Aether()->_http()->_request(HttpMethodEnum::POST, 'https://api.example.com/users')
    ->_header('Authorization', 'Bearer ' . $token)
    ->_body(['name' => 'Alex'])
    ->_send();
```

With `HTTP_ALLOW_PRIVATE=0`, the client refuses private and reserved addresses, on every redirect too, and connects to the exact address it checked (SSRF and DNS rebinding protection). `.env.example` sets it to `1`: **change it to `0`** unless you need to reach internal services.

### Uploaded files

```php
$file = Aether()->_http()->_file('avatar', ['png', 'jpg'], ['image/png', 'image/jpeg'], 1024 * 1024);

// false if the extension, MIME type or size is refused
$saved = $file->_save('../storage/' . $file->_genRandomName() . '.img');
```

The MIME type is detected from the file's content, not from what the client declares. Both lists are required: an empty one refuses every file. The file is moved, not copied: it can only be saved once.

---

## Cache

Three adapters, one interface:

```php
$cache = Aether()->_cache()->_apcu();         // or ->_files(), ->_redis()

$cache->_set('stats', $value, 3600);          // TTL in seconds, 0 = no expiration
$cache->_get('stats', 'default');
$cache->_has('stats');
$cache->_delete('stats');
```

---

## Files

```php
$config = Aether()->_io()->_file('../config.json', IOTypeEnum::JSON)->_readDecoded();

// Line by line, without loading the whole file
Aether()->_io()->_stream('../big.log', IOTypeEnum::TEXT)->_readEachLine(function ($line, $number){
    // return false to stop
});
```

---

## Modules

Modules live in `modules/<Name>/src/`, under the `Aether\Modules\<Name>` namespace.

```php
// modules/Hello/src/Hello.php
namespace Aether\Modules\Hello;

use Aether\Modules\AetherModule;

final class Hello extends AetherModule {

    public function __construct(){
        parent::__construct("Hello", 1.0, "Example module.");
    }

    public function _onLoad() : void {
        // runs when the module is loaded
    }

    public static function _make() : AetherModule { return new self(); }
}
```

Enable it in `App.php` with `ModuleFactory::_load([ Hello::class ]);`

| Module | Purpose |
|---|---|
| `AetherCLI` | Command-line tool |
| `I18n` | Translations through the `__()` helper |
| `Analytics` | Logs HTTP requests to SQLite |
| `Datastructures` | Work in progress |

### CLI

Run it from the `bin/` folder:

```bash
cd bin
php aether make:controller Blog
php aether make:folder ../storage/exports
php aether source:db databases/db_schem.json
```

---

## Environment configuration

```env
PROJECT_NAME=MyApp

# Database
DATABASE_ADDRESS=127.0.0.1
DATABASE_USERNAME=root
DATABASE_PASSWORD=secret

# Authentication
AUTH_DATABASE_GATEWAY=myapp
AUTH_TABLE_GATEWAY=users

# Sessions
COOKIE_SESSION_TTL=10                  # in days
SESSION_FOLDER_PATH=../storage/sessions
SESSION_HMAC=long-random-secret
SESSION_COOKIE_SECURE=1                # 1 on HTTPS, 0 for local HTTP

# Route cache, rate limiting (interval in seconds)
ENABLE_ROUTE_CACHING=1
RATELIMIT_SECOND_INTERVAL=60
RATELIMIT_MAX_LIMIT=100

# Infrastructure
MAINTENANCE=false
REDIS_ADDRESS=127.0.0.1
REDIS_PORT=6379

# JWT (TTL in seconds)
JWT_SECRET=long-random-secret
JWT_TTL=3600

# HTTP client
HTTP_FOLLOW_REDIRECTS=0
HTTP_ALLOW_PRIVATE=0
```

The comments after values are explanations: do not copy them into your `.env`. The file is cached for 10 minutes: restart PHP to apply a change immediately. Never commit it, and generate secrets with `openssl rand -hex 32`.

---

## Tests and benchmarks

Unit tests are in `tests/Unit`. PHPUnit is not bundled; once it is installed, run it from the project root:

```bash
phpunit
```

To measure boot time, wrap the run in `public/index.php`:

```php
$time = \benchmarks\BootTimeBench::_wrap(function (){
    (new \App\App())->_run();
});

error_log($time . " ms");
```

---

## Security summary

| Layer | Implementation |
|---|---|
| Passwords | Argon2ID |
| SQL injection | Prepared statements for every value |
| CSRF | Per-session token, constant-time comparison, regenerated after use |
| Sessions | HMAC-SHA256 signed values, HttpOnly and SameSite=Strict cookies, Secure on HTTPS, new id at login and logout, `SESSION_HMAC` of 32 characters minimum |
| JWT | HS256 only, expiration checked, `JWT_SECRET` of 32 characters minimum |
| SSRF | HTTP(S) only, private addresses blocked with `HTTP_ALLOW_PRIVATE=0` |
| Load balancer | Fixed destinations, rewritten `X-Forwarded-*`, ambiguous requests rejected |
| Headers | CSP, `X-Frame-Options: DENY`, `nosniff`, restrictive permissions policy |
| Rate limiting | Per-IP, configurable |

---

## License

**Source-Available** - not open-source.

You may view, study, use (personal and commercial), and modify Aether-PHP for your own projects.

You may **not** redistribute, sublicense, or sell the framework itself. Branding and license notices must remain intact.

Commercial redistribution licensing available: **alexandre.voisin@epita.fr**

---

## Author

**dawnl3ss** (Alexandre VOISIN)

- [LinkedIn](https://www.linkedin.com/in/alexvsn/)
- [Website](https://dawnless.me)
- [Aether-PHP docs](https://aetherphp.net/en/docs)

---

<p align="center">
<a href="https://github.com/Aether-PHP/Aether-PHP">GitHub</a> · <a href="https://aetherphp.net/en/docs">Documentation</a> · <a href="https://github.com/Aether-PHP/Aether-PHP/issues">Report a bug</a>
</p>
