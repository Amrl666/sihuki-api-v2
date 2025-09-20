<p align="center">
  <a href="https://laravel.com" target="_blank">
    <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo">
  </a>
</p>

<p align="center">
  <a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# SI-HUKI Documentation

## 📚 Dokumentasi API

### 🎯 Dokumentasi Utama
- [API_COMPLETE.md](docs/API_COMPLETE.md) – Dokumentasi lengkap semua endpoint, fitur original & enhancement, business flow, dan error handling.

### 📋 Dokumentasi Terpisah
- [API.md](docs/API.md) – Dokumentasi API original (Auth, Profile, Consultation, Forum).
- [API_ENHANCEMENTS.md](docs/API_ENHANCEMENTS.md) – Dokumentasi fitur tambahan (pengaduan hukum, manajemen kasus, sistem pembayaran).

### 📱 Panduan Implementasi
- [IMPLEMENTATION_GUIDE_ANDROID.md](docs/IMPLEMENTATION_GUIDE_ANDROID.md) – Panduan Android (setup backend, integrasi Kotlin, best practices).
- [DEPLOYMENT_GUIDE.md](docs/DEPLOYMENT_GUIDE.md) – Panduan deployment (server, environment, keamanan, monitoring).

### 🧪 Testing & Development
- [TESTING_GUIDE.md](docs/TESTING_GUIDE.md) – Panduan testing (coverage, debugging, CI/CD).
- [Postman Collection](postman/siHuki.postman_collection.json) – Semua endpoint siap diimpor ke Postman.

---

## 🚀 Quick Start

### Backend Developer
1. Baca [API_COMPLETE.md](docs/API_COMPLETE.md)
2. Import [Postman Collection](postman/siHuki.postman_collection.json)

### Frontend/Android Developer
1. Baca [API_COMPLETE.md](docs/API_COMPLETE.md)
2. Ikuti [IMPLEMENTATION_GUIDE_ANDROID.md](docs/IMPLEMENTATION_GUIDE_ANDROID.md)

### Testing
1. Import Postman Collection
2. Setup environment variables
3. Jalankan skenario test

---

## 📊 API Coverage

### ✅ Core Features
- Authentication & Authorization  
- User Profile & Dashboard  
- Education & Templates  
- Consultation System  
- Forum System  
- Payment System  

### ✅ Enhanced Features
- Legal Complaint System  
- Admin & Mitra Legal Case Management  
- User Experience Enhancements (badges, trending, dll)  

### ✅ Business Workflows
- Legal Case: Free Submission → Admin Review → Payment → Assignment → Progress Tracking  
- Consultation: Create → Payment → Provider Acceptance → Completion  

---

## 🔧 Technical Details

- **Base URL:** `http://localhost`  
- **API Prefix:** `/api/v1`  
- **Authentication:** Laravel Sanctum (Bearer Token)  
- **Content-Type:** `application/json`  
- **Date Format:** ISO 8601 (UTC)  

### Response Format
- Laravel API Resources  
- Konsistensi error handling  
- Pagination & relationships  

### Security
- Bearer token authentication  
- Role-based access control  
- Input validation  
- CORS configuration  

---

## 📈 Version History

### v1.0 (Current)
- Core API implementation  
- Enhanced legal case system  
- Admin & Mitra workflows  
- Payment integration  
- Comprehensive testing  

---

## 🤝 Support

Untuk pertanyaan atau bantuan:
- Baca [API_COMPLETE.md](docs/API_COMPLETE.md)
- Gunakan Postman Collection untuk testing
- Ikuti panduan implementasi sesuai platform

---

_Last Updated: September 20, 2025_
