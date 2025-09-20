# SI-HUKI Documentation

## 📚 Dokumentasi API

### 🎯 **Dokumentasi Utama (Recommended)**
- **[API_COMPLETE.md](./API_COMPLETE.md)** - 📖 **Dokumentasi API Lengkap dan Terpadu**
  - Semua endpoint dalam satu dokumen
  - Termasuk fitur original dan enhancement
  - Business flow dan workflow
  - Error handling lengkap

### 📋 **Dokumentasi Terpisah (Legacy)**
- **[API.md](./API.md)** - Dokumentasi API Original
  - Endpoint-endpoint dasar (Auth, Profile, Consultation, Forum)
  - Fitur-fitur core yang sudah ada sebelumnya

- **[API_ENHANCEMENTS.md](./API_ENHANCEMENTS.md)** - Dokumentasi Fitur Baru
  - Enhanced User API (trending articles, badges, downloaded templates)
  - Legal Complaint System (pengaduan hukum)
  - Admin Legal Case Management
  - Mitra Legal Case Management
  - Enhanced Payment System

### 📱 **Panduan Implementasi**
- **[IMPLEMENTATION_GUIDE_ANDROID.md](./IMPLEMENTATION_GUIDE_ANDROID.md)** - Panduan Lengkap untuk Android Development
  - Backend setup dan konfigurasi
  - Android client development dengan Kotlin
  - Integration guide
  - Best practices

- **[DEPLOYMENT_GUIDE.md](./DEPLOYMENT_GUIDE.md)** - Panduan Deployment Production
  - Server setup dan konfigurasi
  - Environment configuration
  - Security dan performance optimization
  - Monitoring dan backup strategy

### 🧪 **Testing & Development**
- **[TESTING_GUIDE.md](./TESTING_GUIDE.md)** - Panduan Testing Lengkap
  - Test coverage dan statistics
  - Running tests dan debugging
  - Best practices dan optimization
  - CI/CD integration

- **[postman/siHuki.postman_collection.json](./postman/siHuki.postman_collection.json)** - Postman Collection
  - Semua endpoint dalam format Postman
  - Environment variables
  - Test scenarios
  - Ready to import

---

## 🚀 **Quick Start**

### Untuk Developer Backend:
1. Baca **[API_COMPLETE.md](./API_COMPLETE.md)** untuk referensi lengkap
2. Import **[Postman Collection](./postman/siHuki.postman_collection.json)** untuk testing

### Untuk Developer Frontend/Android:
1. Baca **[API_COMPLETE.md](./API_COMPLETE.md)** untuk endpoint reference
2. Ikuti **[IMPLEMENTATION_GUIDE_ANDROID.md](./IMPLEMENTATION_GUIDE_ANDROID.md)** untuk development guide

### Untuk Testing:
1. Import **[Postman Collection](./postman/siHuki.postman_collection.json)**
2. Setup environment variables
3. Run test scenarios

---

## 📊 **API Coverage**

### ✅ **Core Features**
- Authentication & Authorization
- User Profile & Dashboard
- Education & Templates
- Consultation System
- Forum System
- Payment System

### ✅ **Enhanced Features**
- Legal Complaint System
- Admin Legal Case Management
- Mitra Legal Case Management
- Enhanced User Experience (badges, trending, etc.)

### ✅ **Business Workflows**
- Legal Case: Free Submission → Admin Review → Payment → Assignment → Progress Tracking
- Consultation: Create → Payment → Provider Acceptance → Completion

---

## 🔧 **Technical Details**

### **Base Configuration**
- **Base URL:** `http://localhost`
- **API Prefix:** `/api/v1`
- **Authentication:** Laravel Sanctum (Bearer Token)
- **Content-Type:** `application/json`
- **Date Format:** ISO 8601 (UTC)

### **Response Format**
- All responses use Laravel API Resources
- Consistent error handling
- Pagination support
- Resource relationships

### **Security**
- Bearer token authentication
- Role-based access control (User, Admin, Provider)
- Input validation
- CORS configuration

---

## 📈 **Version History**

### **v1.0** (Current)
- Core API implementation
- Enhanced legal case system
- Admin and Mitra workflows
- Payment integration
- Comprehensive testing

---

## 🤝 **Support**

Untuk pertanyaan atau bantuan:
1. Periksa dokumentasi lengkap di **[API_COMPLETE.md](./API_COMPLETE.md)**
2. Gunakan Postman collection untuk testing
3. Ikuti implementation guide untuk development

---

*Last Updated: September 20, 2025*
