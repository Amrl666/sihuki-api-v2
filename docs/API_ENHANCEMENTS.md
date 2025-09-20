# API SI-HUKI - Enhanced Features Documentation

## Overview
Dokumentasi ini menjelaskan fitur-fitur baru yang telah diimplementasikan pada API SI-HUKI untuk ketiga peran: Pengguna, Admin, dan Mitra (Advokat).

## 1. Enhanced User API

### 1.1 Articles dengan Filter Trending
**Endpoint:** `GET /api/v1/articles`

**Query Parameters:**
- `trending=true` - Filter artikel trending (berdasarkan view count dan aktivitas 7 hari terakhir)
- `category_id` - Filter berdasarkan kategori
- `type` - Filter berdasarkan tipe artikel

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Judul Artikel",
      "excerpt": "Ringkasan artikel...",
      "view_count": 150,
      "published_at": "2025-09-20T10:00:00Z"
    }
  ]
}
```

### 1.2 Profile dengan Badges
**Endpoint:** `GET /api/v1/profile`

**Response:**
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "user",
    "status_badges": ["VERIFIED", "ACTIVE_USER", "COMMUNITY_HELPER"]
  },
  "stats": {
    "consultations": 5,
    "articles_read": 25,
    "forum_posts": 12
  }
}
```

**Badge Types:**
- `VERIFIED` - Email terverifikasi
- `PRO_USER` - Admin atau Provider
- `ACTIVE_USER` - 5+ konsultasi
- `POWER_USER` - 20+ konsultasi
- `COMMUNITY_HELPER` - 10+ forum posts

### 1.3 Downloaded Templates
**Endpoint:** `GET /api/v1/profile/downloaded-templates`

**Response:**
```json
{
  "downloaded_templates": [
    {
      "id": 1,
      "title": "Template Kontrak Kerja",
      "description": "Template untuk kontrak kerja standar",
      "downloaded_at": "2025-09-15T14:30:00Z",
      "file_size": "2.5 MB"
    }
  ]
}
```

## 2. Legal Complaint System

### 2.1 Case Categories
**Endpoint:** `GET /api/v1/cases/categories`

**Response:**
```json
{
  "categories": [
    {
      "id": 1,
      "name": "Perdata",
      "description": "Kasus hukum yang berkaitan dengan hak dan kewajiban perorangan atau badan hukum"
    },
    {
      "id": 2,
      "name": "Pidana",
      "description": "Kasus hukum yang berkaitan dengan tindak pidana dan pelanggaran hukum"
    }
  ]
}
```

### 2.2 Enhanced Case Creation
**Endpoint:** `POST /api/v1/cases`

**Request Body:**
```json
{
  "title": "Judul Pengaduan",
  "description": "Deskripsi lengkap pengaduan",
  "category_id": 1,
  "priority": "high",
  "contact_method": "whatsapp",
  "contact_info": "+6281234567890",
  "attachments": [file1, file2]
}
```

**Response:**
```json
{
  "data": {
    "id": 1,
    "case_number": "CASE-20250920100000-1",
    "title": "Judul Pengaduan",
    "status": "submitted",
    "payment_status": "free",
    "progress": 10
  }
}
```

## 3. Admin Panel Workflow

### 3.1 Legal Case Management Dashboard
**Endpoint:** `GET /api/v1/admin/legal-cases/dashboard`

**Response:**
```json
{
  "stats": {
    "total_cases": 150,
    "pending_review": 25,
    "pending_payment": 10,
    "assigned_cases": 30,
    "in_progress": 45,
    "completed": 35,
    "rejected": 5
  },
  "recent_cases": [...]
}
```

### 3.2 List Legal Cases
**Endpoint:** `GET /api/v1/admin/legal-cases`

**Query Parameters:**
- `status` - Filter berdasarkan status
- `payment_status` - Filter berdasarkan status pembayaran
- `priority` - Filter berdasarkan prioritas

### 3.3 Escalate Case (Free to Paid)
**Endpoint:** `POST /api/v1/admin/legal-cases/{case}/escalate`

**Request Body:**
```json
{
  "service_fee": 500000,
  "admin_notes": "Kasus memerlukan penanganan khusus"
}
```

**Response:**
```json
{
  "message": "Kasus berhasil dieskalasi. Pengguna akan menerima notifikasi untuk pembayaran.",
  "case": {
    "id": 1,
    "status": "pending_payment",
    "service_fee": 500000,
    "payment_status": "pending"
  }
}
```

### 3.4 Assign Case to Provider
**Endpoint:** `POST /api/v1/admin/legal-cases/{case}/assign`

**Request Body:**
```json
{
  "provider_id": 5,
  "admin_notes": "Ditugaskan ke advokat spesialis perdata"
}
```

### 3.5 Get Available Providers
**Endpoint:** `GET /api/v1/admin/legal-cases/providers/available`

**Response:**
```json
{
  "providers": [
    {
      "id": 5,
      "name": "Dr. Ahmad Hukum",
      "specialization": "Hukum Perdata",
      "experience_years": 10,
      "active_cases": 3
    }
  ]
}
```

## 4. Mitra (Advokat) API

### 4.1 Cases Dashboard
**Endpoint:** `GET /api/v1/mitra/cases/dashboard`

**Response:**
```json
{
  "stats": {
    "total_assigned": 15,
    "in_progress": 8,
    "completed": 5,
    "pending_review": 2
  },
  "recent_cases": [...]
}
```

### 4.2 List Assigned Cases
**Endpoint:** `GET /api/v1/mitra/cases`

**Query Parameters:**
- `status` - Filter berdasarkan status
- `priority` - Filter berdasarkan prioritas

**Note:** Hanya menampilkan kasus berbayar yang telah ditugaskan

### 4.3 Update Case Progress
**Endpoint:** `PATCH /api/v1/mitra/cases/{case}/progress`

**Request Body:**
```json
{
  "progress": 75,
  "status": "in_progress",
  "notes": "Dokumen telah disiapkan, menunggu persetujuan klien"
}
```

**Response:**
```json
{
  "message": "Progress berhasil diperbarui",
  "case": {
    "id": 1,
    "progress": 75,
    "status": "in_progress",
    "provider_notes": "Dokumen telah disiapkan, menunggu persetujuan klien"
  }
}
```

## 5. Payment Integration

### 5.1 Create Payment for Legal Case
**Endpoint:** `POST /api/v1/payment/transactions`

**Request Body:**
```json
{
  "legal_case_id": 1,
  "payment_method": "bank_bca"
}
```

### 5.2 Payment Webhook
**Endpoint:** `POST /api/v1/payment/webhook`

**Process:**
1. Verifikasi signature dari payment gateway
2. Update status transaksi
3. Jika pembayaran berhasil:
   - Update `payment_status` menjadi `paid`
   - Update `status` menjadi `paid`
   - Kirim notifikasi ke admin untuk assignment

## 6. Business Flow

### 6.1 Free Submission Flow
1. User submit pengaduan gratis
2. Admin review pengaduan
3. Admin dapat:
   - Reject pengaduan
   - Escalate ke layanan berbayar

### 6.2 Paid Service Flow
1. Admin escalate pengaduan dengan tarif
2. User menerima notifikasi pembayaran
3. User melakukan pembayaran
4. Admin assign ke provider setelah pembayaran confirmed
5. Provider update progress
6. User dapat melihat progress real-time

### 6.3 Provider Workflow
1. Provider hanya melihat kasus berbayar yang ditugaskan
2. Provider update progress secara berkala
3. User menerima notifikasi update progress
4. Kasus selesai ketika progress mencapai 100%

## 7. Database Schema Changes

### 7.1 Legal Cases Table
- `category_id` - Foreign key ke case_categories
- `provider_id` - Foreign key ke providers
- `description` - Deskripsi lengkap kasus
- `priority` - Prioritas kasus (low, medium, high, urgent)
- `contact_method` - Metode kontak (email, phone, whatsapp)
- `contact_info` - Informasi kontak
- `service_fee` - Tarif layanan
- `payment_status` - Status pembayaran (free, pending, paid, failed)
- `attachments` - JSON array file attachments
- `admin_notes` - Catatan admin
- `provider_notes` - Catatan provider
- `assigned_at` - Waktu penugasan
- `completed_at` - Waktu penyelesaian

### 7.2 Case Categories Table
- `name` - Nama kategori
- `description` - Deskripsi kategori
- `is_active` - Status aktif
- `sort_order` - Urutan tampil

### 7.3 Transactions Table
- `user_id` - Foreign key ke users
- `legal_case_id` - Foreign key ke legal_cases
- `type` - Tipe transaksi (consultation, legal_case)

### 7.4 Articles Table
- `view_count` - Jumlah view artikel

## 8. Security & Validation

### 8.1 Authorization
- User hanya dapat mengakses kasus miliknya
- Admin dapat mengakses semua kasus
- Provider hanya dapat mengakses kasus yang ditugaskan

### 8.2 File Upload
- Maksimal 10MB per file
- Format yang diizinkan: PDF, DOC, DOCX, JPG, JPEG, PNG
- File disimpan di storage/app/public/legal-cases/attachments

### 8.3 Payment Security
- Signature verification untuk webhook
- Transaction status mapping yang aman
- Database transaction untuk konsistensi data

## 9. Notification System (TODO)
Sistem notifikasi akan diintegrasikan untuk:
- Notifikasi pembayaran kepada user
- Notifikasi assignment kepada provider
- Notifikasi progress update kepada user
- Notifikasi completion kepada user dan admin
