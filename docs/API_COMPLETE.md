# SI-HUKI Backend API v1 - Complete Documentation

Base URL: `http://localhost`
Prefix: `/api/v1`
Auth: Bearer token via Laravel Sanctum (except register, login, google, payment webhook).

## Conventions
- Content-Type: `application/json`
- Date/time: ISO 8601 (UTC)
- Error codes: 401 Unauthorized, 403 Forbidden, 404 Not Found, 422 Validation Error
- All responses use Laravel API Resources with stable keys

---

## Table of Contents
1. [Authentication](#authentication)
2. [User Profile & Dashboard](#user-profile--dashboard)
3. [Education & Templates](#education--templates)
4. [Legal Cases](#legal-cases)
5. [Consultation System](#consultation-system)
6. [Forum System](#forum-system)
7. [Payment System](#payment-system)
8. [Admin API](#admin-api)
9. [Mitra API](#mitra-api)

---

## Authentication

### 1. Register
- **POST** `/auth/register`
- **Body:** `{ "name": "string", "email": "string", "password": "string", "password_confirmation": "string" }`
- **201 Response:** `{ "token": "...", "user": { "id": 1, "name": "...", "email": "...", "role": "user", "greeting": "Selamat datang, ..." } }`

### 2. Login
- **POST** `/auth/login`
- **Body:** `{ "email": "string", "password": "string" }`
- **200 Response:** `{ "token": "...", "user": { "id": 1, "name": "...", "email": "...", "role": "user" } }`

### 3. Google OAuth
- **POST** `/auth/google`
- **Body:** `{ "token": "google_oauth_token" }`
- **200 Response:** `{ "token": "...", "user": { "id": 1, "name": "...", "email": "...", "role": "user" } }`

### 4. Logout
- **POST** `/auth/logout`
- **Headers:** `Authorization: Bearer {token}`
- **200 Response:** `{ "message": "Logged out successfully" }`

---

## User Profile & Dashboard

### 1. Get Profile
- **GET** `/profile`
- **Headers:** `Authorization: Bearer {token}`
- **200 Response:**
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "user",
    "status_badges": ["VERIFIED", "ACTIVE_USER"]
  },
  "stats": {
    "consultations": 5,
    "legal_cases": 2,
    "forum_posts": 10
  }
}
```

### 2. Update Profile
- **PATCH** `/profile`
- **Headers:** `Authorization: Bearer {token}`
- **Body:** `{ "name": "string", "email": "string" }`
- **200 Response:** Updated user object

### 3. Get Dashboard
- **GET** `/profile/dashboard`
- **Headers:** `Authorization: Bearer {token}`
- **200 Response:**
```json
{
  "greeting": "Selamat datang, John Doe",
  "menu": [
    {"key": "consultation", "label": "Konsultasi Hukum"},
    {"key": "forum", "label": "Forum Komunitas"},
    {"key": "education", "label": "Edukasi & Template"},
    {"key": "cases", "label": "Lacak Pengaduan"}
  ],
  "last_case": {
    "case_number": "CASE-20250920123456-1",
    "status": "in_progress",
    "progress": 75
  },
  "recent_activities": [...]
}
```

### 4. Get Downloaded Templates
- **GET** `/profile/downloaded-templates`
- **Headers:** `Authorization: Bearer {token}`
- **200 Response:**
```json
{
  "downloaded_templates": [
    {
      "id": 1,
      "title": "Template Surat Kuasa",
      "description": "Template untuk membuat surat kuasa",
      "downloaded_at": "2025-09-20T10:00:00Z",
      "file_size": "2.5 MB"
    }
  ]
}
```

---

## Education & Templates

### 1. Get Articles
- **GET** `/articles`
- **Query Parameters:**
  - `trending=true` - Filter artikel trending (berdasarkan view count dan aktivitas 7 hari terakhir)
  - `category_id` - Filter berdasarkan kategori
  - `type` - Filter berdasarkan tipe artikel
- **200 Response:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Panduan Hukum Perdata",
      "slug": "panduan-hukum-perdata",
      "excerpt": "Ringkasan panduan...",
      "type": "article",
      "published_at": "2025-09-20T10:00:00Z",
      "view_count": 1250
    }
  ]
}
```

### 2. Get Templates
- **GET** `/templates`
- **200 Response:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Template Surat Kuasa",
      "slug": "template-surat-kuasa",
      "description": "Template untuk membuat surat kuasa",
      "mime_type": "application/pdf",
      "file_size": 2500000
    }
  ]
}
```

---

## Legal Cases

### 1. Get Case Categories
- **GET** `/cases/categories`
- **200 Response:**
```json
{
  "categories": [
    {
      "id": 1,
      "name": "Perdata",
      "description": "Kasus hukum yang berkaitan dengan hak dan kewajiban perorangan atau badan hukum"
    }
  ]
}
```

### 2. Create Legal Case
- **POST** `/cases`
- **Headers:** `Authorization: Bearer {token}`
- **Body:**
```json
{
  "title": "Kasus Perdata",
  "description": "Deskripsi lengkap kasus hukum",
  "category_id": 1,
  "priority": "medium",
  "contact_method": "email",
  "contact_info": "user@example.com",
  "attachments": ["file1.pdf", "file2.jpg"]
}
```
- **201 Response:**
```json
{
  "data": {
    "id": 1,
    "case_number": "CASE-20250920123456-1",
    "title": "Kasus Perdata",
    "description": "Deskripsi lengkap kasus hukum",
    "status": "submitted",
    "priority": "medium",
    "progress": 10,
    "contact_method": "email",
    "contact_info": "user@example.com",
    "payment_status": "free",
    "attachments": [...],
    "created_at": "2025-09-20T10:00:00Z"
  }
}
```

### 3. Get User's Legal Cases
- **GET** `/cases`
- **Headers:** `Authorization: Bearer {token}`
- **Query Parameters:**
  - `status` - Filter berdasarkan status
  - `priority` - Filter berdasarkan prioritas
- **200 Response:** List of user's legal cases

### 4. Get Legal Case Detail
- **GET** `/cases/{id}`
- **Headers:** `Authorization: Bearer {token}`
- **200 Response:** Detailed legal case information

---

## Consultation System

### 1. Get Categories
- **GET** `/consultation/categories`
- **200 Response:** List of consultation categories

### 2. Get Providers
- **GET** `/consultation/providers`
- **Query Parameters:**
  - `category_id` - Filter berdasarkan kategori
  - `available` - Filter provider yang tersedia
- **200 Response:** List of available providers

### 3. Create Consultation
- **POST** `/consultation`
- **Headers:** `Authorization: Bearer {token}`
- **Body:** `{ "provider_id": 1, "category_id": 1, "message": "string" }`
- **201 Response:** Created consultation object

### 4. Get User Consultations
- **GET** `/consultation`
- **Headers:** `Authorization: Bearer {token}`
- **200 Response:** List of user's consultations

---

## Forum System

### 1. Get Hot Topics
- **GET** `/forum/hot-topics`
- **200 Response:** List of trending forum topics

### 2. Get Forum Threads
- **GET** `/forum/threads`
- **Query Parameters:**
  - `search` - Search threads
  - `category` - Filter by category
- **200 Response:** List of forum threads

### 3. Create Forum Thread
- **POST** `/forum/threads`
- **Headers:** `Authorization: Bearer {token}`
- **Body:** `{ "title": "string", "body": "string" }`
- **201 Response:** Created thread object

---

## Payment System

### 1. Get Payment Methods
- **GET** `/payment/methods`
- **200 Response:**
```json
{
  "methods": [
    {"code": "bank_bca", "name": "Transfer Bank BCA"},
    {"code": "bank_mandiri", "name": "Transfer Bank Mandiri"},
    {"code": "dana", "name": "DANA"},
    {"code": "gopay", "name": "Gopay"},
    {"code": "ovo", "name": "OVO"}
  ]
}
```

### 2. Create Transaction
- **POST** `/payment/transactions`
- **Headers:** `Authorization: Bearer {token}`
- **Body:**
```json
{
  "consultation_id": 1,  // OR
  "legal_case_id": 1,    // Either consultation_id or legal_case_id required
  "payment_method": "bank_bca"
}
```
- **201 Response:**
```json
{
  "data": {
    "id": 1,
    "consultation_id": 1,
    "legal_case_id": null,
    "payment_method": "bank_bca",
    "amount": "150000.00",
    "status": "pending",
    "gateway_ref": "ORDER-20250920123456-1",
    "type": "consultation",
    "created_at": "2025-09-20T10:00:00Z"
  }
}
```

### 3. Payment Webhook
- **POST** `/payment/webhook`
- **Body:** Midtrans webhook payload
- **200 Response:** `{ "ok": true }`

---

## Admin API

### Legal Case Management

#### 1. Get Dashboard
- **GET** `/admin/legal-cases/dashboard`
- **Headers:** `Authorization: Bearer {token}` (Admin only)
- **200 Response:**
```json
{
  "stats": {
    "total_cases": 150,
    "free_submitted": 25,
    "awaiting_payment": 10,
    "paid_unassigned": 5,
    "in_progress": 30,
    "completed": 80
  },
  "recent_free_cases": [...]
}
```

#### 2. List Legal Cases
- **GET** `/admin/legal-cases`
- **Headers:** `Authorization: Bearer {token}` (Admin only)
- **Query Parameters:**
  - `status` - Filter by status
  - `payment_status` - Filter by payment status
  - `free_only=true` - Show only free submitted cases
- **200 Response:** Paginated list of legal cases

#### 3. Get Legal Case Detail
- **GET** `/admin/legal-cases/{id}`
- **Headers:** `Authorization: Bearer {token}` (Admin only)
- **200 Response:** Detailed legal case with user, category, provider info

#### 4. Escalate Case
- **POST** `/admin/legal-cases/{id}/escalate`
- **Headers:** `Authorization: Bearer {token}` (Admin only)
- **Body:**
```json
{
  "service_fee": 500000,
  "admin_notes": "Kasus ini memerlukan penanganan khusus"
}
```
- **200 Response:** Updated case with payment requirement

#### 5. Assign Case to Provider
- **POST** `/admin/legal-cases/{id}/assign`
- **Headers:** `Authorization: Bearer {token}` (Admin only)
- **Body:** `{ "provider_id": 1 }`
- **200 Response:** Updated case with provider assignment

#### 6. Reject Case
- **POST** `/admin/legal-cases/{id}/reject`
- **Headers:** `Authorization: Bearer {token}` (Admin only)
- **Body:** `{ "admin_notes": "Alasan penolakan" }`
- **200 Response:** Rejected case

#### 7. Get Available Providers
- **GET** `/admin/legal-cases/providers/available`
- **Headers:** `Authorization: Bearer {token}` (Admin only)
- **200 Response:** List of available providers for assignment

---

## Mitra API

### Legal Case Management

#### 1. Get Dashboard
- **GET** `/mitra/cases/dashboard`
- **Headers:** `Authorization: Bearer {token}` (Provider only)
- **200 Response:**
```json
{
  "stats": {
    "total_assigned": 15,
    "in_progress": 8,
    "completed": 5,
    "on_hold": 2
  },
  "recent_cases": [...]
}
```

#### 2. List Assigned Cases
- **GET** `/mitra/cases`
- **Headers:** `Authorization: Bearer {token}` (Provider only)
- **Query Parameters:**
  - `status` - Filter by status
  - `priority` - Filter by priority
- **200 Response:** List of cases assigned to the provider

#### 3. Get Case Detail
- **GET** `/mitra/cases/{id}`
- **Headers:** `Authorization: Bearer {token}` (Provider only)
- **200 Response:** Detailed case information

#### 4. Update Case Progress
- **PATCH** `/mitra/cases/{id}/progress`
- **Headers:** `Authorization: Bearer {token}` (Provider only)
- **Body:**
```json
{
  "progress": 75,
  "status": "in_progress",
  "notes": "Dokumen sudah disiapkan, menunggu persetujuan klien"
}
```
- **200 Response:** Updated case with new progress

---

## Error Responses

### Validation Error (422)
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": ["The field name field is required."]
  }
}
```

### Unauthorized (401)
```json
{
  "message": "Unauthenticated."
}
```

### Forbidden (403)
```json
{
  "message": "Forbidden."
}
```

### Not Found (404)
```json
{
  "message": "No query results for model [App\\Models\\ModelName] {id}"
}
```

---

## Business Flow

### Legal Case Workflow
1. **User** submits free legal case via `POST /cases`
2. **Admin** reviews case via `GET /admin/legal-cases/dashboard`
3. **Admin** escalates case via `POST /admin/legal-cases/{id}/escalate` (sets service fee)
4. **User** pays via `POST /payment/transactions` with `legal_case_id`
5. **Admin** assigns case to provider via `POST /admin/legal-cases/{id}/assign`
6. **Provider** updates progress via `PATCH /mitra/cases/{id}/progress`
7. **User** tracks progress via `GET /cases/{id}`

### Consultation Workflow
1. **User** creates consultation via `POST /consultation`
2. **User** pays via `POST /payment/transactions` with `consultation_id`
3. **Provider** accepts via `POST /mitra/consultations/{id}/accept`
4. **Provider** completes via `POST /mitra/consultations/{id}/complete`

---

## Status Codes Reference

- **200** - Success
- **201** - Created
- **400** - Bad Request
- **401** - Unauthorized
- **403** - Forbidden
- **404** - Not Found
- **422** - Validation Error
- **500** - Internal Server Error

---

*Last Updated: September 20, 2025*
*Version: 1.0*
