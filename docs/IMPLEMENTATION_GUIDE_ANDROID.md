## siHuki Implementation Guide: Backend Next Steps & Android Frontend

This document outlines concrete next steps to harden the backend and a complete plan to build the Android client (Kotlin). It aligns with existing API routes in `routes/api.php`.

### Backend: Environment & Bootstrapping
- Configure environment variables in `.env`:
  - APP_URL, APP_ENV, APP_DEBUG=false on prod
  - DB_CONNECTION, DB_DATABASE (SQLite provided), or MySQL credentials
  - SANCTUM_STATEFUL_DOMAINS (if using SPA), not required for pure mobile token auth
  - QUEUE_CONNECTION=database or redis
  - CACHE_STORE=file/redis
  - BROADCAST_DRIVER=reverb or pusher-compatible
  - REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET, REVERB_HOST, REVERB_PORT if using Laravel Reverb
  - MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS
  - PAYMENT_GATEWAY_* keys (per chosen provider)
- Install assets & storage links (if applicable):
  - php artisan storage:link
- Database:
  - php artisan migrate --force
  - php artisan db:seed --class=DatabaseSeeder (optional)
- Queues & scheduler:
  - php artisan queue:table (if not present) → already present migrations
  - php artisan queue:work --queue=default,emails,notifications (supervised)
  - Add cron: * * * * * php artisan schedule:run
- Logging & observability:
  - Set LOG_CHANNEL=stack, daily rotation in `config/logging.php`
- CORS:
  - Configure `config/cors.php` to allow Android app origin schemes if needed; for pure token API, allow desired origins and headers: Authorization, Content-Type

### Backend: Security & Auth
- Sanctum token-based auth (mobile):
  - Endpoints di `api/v1/auth`: register, login, google, logout, me
  - Rate limit login via `throttle:login` (sudah aktif)
- Password policies, email verification (optional), 2FA (later)
- Input validation & 422 responses across controllers
- Ensure DTO/Resource responses (consistent shapes)

### Backend: Realtime (Chat)
- Uses Laravel Reverb (see `config/reverb.php`).
- Start server: php artisan reverb:start --host=0.0.0.0 --port=6001
- Broadcast events for chat messages (`app/Events/MessageSent.php`).
- Android subscribes via Pusher protocol compatible client or native WebSocket.

### Backend: Payments
- Public webhook: POST /api/v1/payment/webhook
- Implement signature verification, idempotency, and queue processing.
- Persist transactions; update consultation status on success.

### Backend: Testing & QA
- Run existing tests: vendor\bin\phpunit
- Add Feature tests for auth, profile update, chat send/history, payments
- Set up CI (GitHub Actions/GitLab CI) to run lint + tests

---

## Android Frontend Plan (Kotlin + Jetpack)

### Tech Stack
- Language: Kotlin
- UI: Jetpack Compose
- Networking: Retrofit 2 + OkHttp 4
- JSON: Moshi (or Kotlinx Serialization)
- DI: Hilt
- Async: Kotlin Coroutines + Flow
- Local cache: Room
- Realtime: Pusher Android client (Pusher protocol) or OkHttp WebSocket if using raw Reverb WS
- Image: Coil

### App Modules (by feature)
- core: network, db, auth store, common ui/theme
- feature-auth: register/login/profile
- feature-consultation: categories, providers, create/list/active consultations
- feature-chat: consultation messages (history + send + realtime)
- feature-forum: list, hot, search, create, like, comment
- feature-content: articles list/search/save, templates list/download
- feature-cases: legal cases list/search/show/create
- feature-payment: methods, create transaction, webhook handling UI feedback
- feature-dashboard: stats, overview

### API Contract (Summary of Routes)
Base URL: {APP_URL}/api/v1
- Auth (public):
  - POST /auth/register
  - POST /auth/login
  - POST /auth/google
- Auth (token required):
  - POST /auth/logout
  - GET  /auth/me
- Public data:
  - GET  /categories
  - GET  /providers
- Protected:
  - GET  /consultations
  - GET  /consultations/active
  - POST /consultations
  - GET  /payment/methods
  - POST /payment/transactions
  - GET  /consultations/{consultation}/messages
  - POST /consultations/{consultation}/messages
  - GET  /forum/hot
  - GET  /forum
  - GET  /forum/search
  - POST /forum
  - POST /forum/{thread}/like
  - POST /forum/{thread}/comment
  - GET  /articles
  - GET  /articles/search
  - POST /articles/{article}/save
  - GET  /templates
  - GET  /templates/{template}/download
  - GET  /cases
  - POST /cases
  - GET  /cases/search
  - GET  /cases/{case}
  - GET  /profile
  - PATCH /profile
  - GET  /profile/stats
  - GET  /dashboard
- Admin (token + is_admin):
  - GET  /admin/dashboard/stats
  - CRUD /admin/content/articles, /admin/content/templates
  - Providers pending/detail/approve/reject
  - Users enable/disable; Forum delete thread/post
- Mitra (token + is_provider):
  - GET/PATCH /mitra/profile; availability online/offline
  - CRUD /mitra/schedule
  - /mitra/consultations new/active/history; accept/decline/complete
  - PATCH /mitra/legal-cases/{case}/progress; GET /mitra/finance/summary
- Webhook (server side):
  - POST /payment/webhook

### Authentication Flow (Mobile Tokens)
- Login → receive `token` (Sanctum personal access token); store securely (EncryptedSharedPreferences or EncryptedFile).
- Attach to every request: Authorization: Bearer {token}
- Handle 401 → refresh flow: logout locally and re-login (no refresh tokens by default with Sanctum PATs).

### Retrofit Setup (example)
- OkHttp Interceptor for Authorization header and logging
- Retrofit instance with baseUrl = APP_URL + "/api/v1/"

```kotlin
@Singleton
class AuthInterceptor @Inject constructor(
    private val tokenStore: TokenStore
) : Interceptor {
    override fun intercept(chain: Interceptor.Chain): Response {
        val original = chain.request()
        val token = tokenStore.getToken()
        val req = if (token.isNullOrBlank()) original else original.newBuilder()
            .addHeader("Authorization", "Bearer $token")
            .build()
        return chain.proceed(req)
    }
}
```

```kotlin
@Module
@InstallIn(SingletonComponent::class)
object NetworkModule {
    @Provides @Singleton
    fun okHttp(authInterceptor: AuthInterceptor): OkHttpClient =
        OkHttpClient.Builder()
            .addInterceptor(authInterceptor)
            .addInterceptor(HttpLoggingInterceptor().apply { level = BODY })
            .build()

    @Provides @Singleton
    fun retrofit(client: OkHttpClient): Retrofit = Retrofit.Builder()
        .baseUrl(BuildConfig.API_BASE_URL)
        .addConverterFactory(MoshiConverterFactory.create())
        .client(client)
        .build()
}
```

### Service Interfaces (map to routes)
```kotlin
interface AuthApi {
    @POST("auth/login") suspend fun login(@Body body: LoginRequest): TokenResponse
    @POST("auth/register") suspend fun register(@Body body: RegisterRequest): TokenResponse
    @POST("auth/logout") suspend fun logout(): Unit
    @GET("auth/me") suspend fun me(): UserDto
}

interface ConsultationApi {
    @GET("categories") suspend fun categories(): List<CategoryDto>
    @GET("providers") suspend fun providers(): List<ProviderDto>
    @GET("consultations") suspend fun list(): List<ConsultationDto>
    @GET("consultations/active") suspend fun active(): ConsultationDto?
    @POST("consultations") suspend fun create(@Body body: CreateConsultationRequest): ConsultationDto
}

interface ChatApi {
    @GET("consultations/{id}/messages")
    suspend fun history(@Path("id") id: Long): List<MessageDto>
    @POST("consultations/{id}/messages")
    suspend fun send(@Path("id") id: Long, @Body body: SendMessageRequest): MessageDto
}

interface ForumApi {
    @GET("forum") suspend fun list(@Query("page") page: Int? = null): Page<ForumThreadDto>
    @GET("forum/hot") suspend fun hot(): List<ForumThreadDto>
    @GET("forum/search") suspend fun search(@Query("q") q: String): List<ForumThreadDto>
    @POST("forum") suspend fun create(@Body body: CreateThreadRequest): ForumThreadDto
    @POST("forum/{id}/like") suspend fun like(@Path("id") id: Long): Unit
    @POST("forum/{id}/comment") suspend fun comment(@Path("id") id: Long, @Body b: CreateCommentRequest): ForumThreadDto
}

interface ContentApi {
    @GET("articles") suspend fun articles(@Query("page") page: Int? = null): Page<ArticleDto>
    @GET("articles/search") suspend fun search(@Query("q") q: String): List<ArticleDto>
    @POST("articles/{id}/save") suspend fun save(@Path("id") id: Long): Unit
    @GET("templates") suspend fun templates(): List<TemplateDto>
    @GET("templates/{id}/download") suspend fun download(@Path("id") id: Long): ResponseBody
}

interface LegalCaseApi {
    @GET("cases") suspend fun list(@Query("page") page: Int? = null): Page<CaseDto>
    @POST("cases") suspend fun create(@Body body: CreateCaseRequest): CaseDto
    @GET("cases/search") suspend fun search(@Query("q") q: String): List<CaseDto>
    @GET("cases/{id}") suspend fun show(@Path("id") id: Long): CaseDto
}

interface ProfileApi {
    @GET("profile") suspend fun profile(): UserDto
    @PATCH("profile") suspend fun update(@Body body: UpdateProfileRequest): UserDto
    @GET("profile/stats") suspend fun stats(): StatsDto
    @GET("dashboard") suspend fun dashboard(): DashboardDto
}

interface PaymentApi {
    @GET("payment/methods") suspend fun methods(): List<PaymentMethodDto>
    @POST("payment/transactions") suspend fun create(@Body body: CreateTransactionRequest): TransactionDto
}
```

### Data & Caching
- Use Room for offline cache (entities mirror DTOs with minimal changes).
- Repository pattern: repositories call APIs, map DTOs to entities, expose Flow for UI.
- Cache-first strategy for read endpoints; write-through on mutations.

### Error Handling
- Convert non-2xx to domain errors; parse Laravel validation errors (422) into field-level messages.
- Global interceptor for 401 → emit auth state logout.
- Expose UIState sealed classes: Loading/Success/Error.

### Login Screen Flow
1. User enters email/password.
2. Call POST /auth/login → TokenResponse { token, user }
3. Store token securely; store basic user in DB.
4. Navigate to Home (Dashboard) and load profile/stats concurrently.

### Chat Realtime
- Option A: Pusher Android Client
  - Configure with Reverb host/port, key
  - Subscribe to private channel: `private-consultation.{id}`
  - Authorize private channels via an auth endpoint (create `/broadcasting/auth` if using Laravel broadcasting auth) or use signed tokens if simplified
  - Listen for `MessageSent` event; append to list
- Option B: Raw WebSocket (OkHttp)
  - Connect to `ws://{REVERB_HOST}:{PORT}/app/{key}?protocol=7&client=android&version=1.0`
  - Implement Pusher-like protocol messages

### File Downloads (Templates)
- Use Retrofit returning `ResponseBody`; stream to disk with proper permissions and SAF.

### Build Config & Environments
- Use build flavors: dev, staging, prod
- Define `API_BASE_URL` and WS keys per flavor via `buildConfigField`.

```gradle
buildTypes {
  release { buildConfigField "String", "API_BASE_URL", '"https://api.example.com/api/v1/"' }
  debug { buildConfigField "String", "API_BASE_URL", '"http://10.0.2.2:8000/api/v1/"' }
}
```

### Navigation & State
- Single-Activity with Compose Navigation
- ViewModel per screen; savedStateHandle for IDs (threadId, consultationId)

### UI Skeleton (Compose)
- Screens: Splash → Login/Register → Home (tabs: Dashboard, Consultations, Forum, Content, Cases, Profile)
- Chat screen with message list (LazyColumn), composer, send button; auto-scroll on new message

### Analytics & Monitoring (Later)
- Firebase Analytics/Crashlytics
- Log backend error codes for debugging

### Minimum Viable Scope (Phased)
- Phase 1: Auth, Dashboard, Consultations (list/create), Chat (history/send), Articles list
- Phase 2: Forum (browse/search/create), Payments (methods/create), Templates (list/download)
- Phase 3: Legal cases (list/create/search/show), Profile update, Saved articles
- Phase 4: Realtime subscriptions, push notifications, polish

### Acceptance Checklist
- Login persists across restarts; 401 triggers logout
- All protected routes include Bearer token
- Form validation errors surfaced inline
- Chat sends and receives messages; history paginates
- Payments create transaction and UI reflects status
- Files download to local storage with progress

---

## Backend Operational Checklist (Production)
- HTTPS enabled; redirect HTTP→HTTPS
- App key set: php artisan key:generate (already done during init)
- Queue workers supervised (systemd/pm2)
- Reverb server supervised
- DB backups scheduled
- Webhook IP allowlist/signature checks enabled
- Error monitoring (Sentry/Bugsnag)

---

## Appendix: Example DTOs (Android)
```kotlin
data class TokenResponse(val token: String, val user: UserDto)

data class UserDto(val id: Long, val name: String, val email: String)

data class CategoryDto(val id: Long, val name: String)

data class ProviderDto(val id: Long, val name: String, val categoryId: Long)

data class ConsultationDto(val id: Long, val providerId: Long, val status: String)

data class MessageDto(val id: Long, val body: String, val senderId: Long, val createdAt: String)

// Generic page wrapper if backend uses pagination
@DataClass
data class Page<T>(val data: List<T>, val currentPage: Int, val lastPage: Int)
```

If your actual response shapes differ, align DTOs and Retrofit signatures accordingly.

