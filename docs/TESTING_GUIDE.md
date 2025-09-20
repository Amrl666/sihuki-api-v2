# SI-HUKI Testing Guide

## 🧪 Testing Overview

SI-HUKI memiliki comprehensive test suite yang mencakup semua fitur utama dan edge cases. Test suite ini memastikan kualitas dan keandalan sistem.

## 📊 Test Coverage

### **Test Statistics**
- **Total Tests:** 94 tests
- **Passed:** 94 tests ✅
- **Skipped:** 1 test (PHP intl extension requirement)
- **Failed:** 0 tests ❌
- **Total Assertions:** 441 assertions
- **Duration:** ~6 seconds

### **Test Categories**

#### 1. **Unit Tests**
- `Tests\Unit\ExampleTest` - Basic functionality tests

#### 2. **Feature Tests**
- `Tests\Feature\AuthTest` - Authentication flow
- `Tests\Feature\ProfileTest` - User profile management
- `Tests\Feature\UserApiEnhancedTest` - Enhanced user features
- `Tests\Feature\ConsultationTest` - Consultation system
- `Tests\Feature\LegalCaseTest` - Basic legal case functionality
- `Tests\Feature\LegalCaseEnhancedTest` - Enhanced legal case features
- `Tests\Feature\AdminApiTest` - Admin panel functionality
- `Tests\Feature\AdminLegalCaseTest` - Admin legal case management
- `Tests\Feature\MitraApiTest` - Provider/Mitra functionality
- `Tests\Feature\MitraLegalCaseTest` - Provider legal case management
- `Tests\Feature\PaymentFlowTest` - Payment system
- `Tests\Feature\PaymentEnhancedTest` - Enhanced payment features
- `Tests\Feature\ForumTest` - Forum system

## 🚀 Running Tests

### **Run All Tests**
```bash
php artisan test
```

### **Run Specific Test Suite**
```bash
# Authentication tests
php artisan test --filter=AuthTest

# Legal case tests
php artisan test --filter=LegalCaseTest

# Admin tests
php artisan test --filter=AdminTest

# Payment tests
php artisan test --filter=PaymentTest
```

### **Run Specific Test Method**
```bash
php artisan test --filter=test_can_create_legal_case
```

### **Run Tests with Coverage**
```bash
php artisan test --coverage
```

### **Run Tests in Parallel**
```bash
php artisan test --parallel
```

## 📋 Test Structure

### **Test Database**
- Tests use `RefreshDatabase` trait
- Each test runs in isolation
- Database is reset between tests
- Uses SQLite in-memory for speed

### **Test Factories**
All models have corresponding factories for easy test data creation:

```php
// User factory
$user = User::factory()->create();

// Legal case with relationships
$case = LegalCase::factory()
    ->for(User::factory())
    ->for(CaseCategory::factory())
    ->create();

// Provider with user
$provider = Provider::factory()
    ->for(User::factory())
    ->create();
```

### **Authentication in Tests**
```php
// Acting as authenticated user
$this->actingAs($user)
    ->getJson('/api/v1/profile')
    ->assertOk();

// Acting as admin
$admin = User::factory()->create(['role' => 'admin']);
$this->actingAs($admin)
    ->getJson('/api/v1/admin/dashboard')
    ->assertOk();

// Acting as provider
$provider = Provider::factory()->create();
$this->actingAs($provider->user)
    ->getJson('/api/v1/mitra/dashboard')
    ->assertOk();
```

## 🔍 Test Scenarios

### **1. Authentication Tests**
- User registration
- User login
- Token validation
- Logout functionality

### **2. User API Tests**
- Profile management
- Dashboard data
- Badge calculation
- Downloaded templates
- Articles with trending filter

### **3. Legal Case Tests**
- Case creation with validation
- File upload handling
- Category management
- Priority and contact method validation
- User access control

### **4. Admin Tests**
- Dashboard statistics
- Case escalation workflow
- Provider assignment
- Case rejection
- Available providers list

### **5. Mitra/Provider Tests**
- Provider dashboard
- Assigned cases management
- Progress updates
- Case completion
- Access control

### **6. Payment Tests**
- Transaction creation
- Payment validation
- Webhook handling
- Status updates
- Error handling

## 🛠️ Test Development

### **Creating New Tests**

#### 1. **Test File Structure**
```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_feature_works_correctly(): void
    {
        // Arrange
        $user = User::factory()->create();
        
        // Act
        $response = $this->actingAs($user)
            ->postJson('/api/v1/endpoint', [
                'field' => 'value'
            ]);
        
        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'field'
                ]
            ]);
    }
}
```

#### 2. **Test Naming Convention**
- `test_can_create_resource` - Positive test cases
- `test_cannot_create_resource_without_auth` - Negative test cases
- `test_validation_requires_field` - Validation tests
- `test_user_can_only_access_own_data` - Authorization tests

#### 3. **Assertion Methods**
```php
// Status assertions
$response->assertOk();           // 200
$response->assertCreated();      // 201
$response->assertUnauthorized(); // 401
$response->assertForbidden();    // 403
$response->assertNotFound();     // 404
$response->assertUnprocessable(); // 422

// JSON assertions
$response->assertJsonStructure(['data' => ['id', 'name']]);
$response->assertJsonPath('data.name', 'Expected Value');
$response->assertJson(['data' => ['status' => 'active']]);

// Database assertions
$this->assertDatabaseHas('table', ['field' => 'value']);
$this->assertDatabaseMissing('table', ['field' => 'value']);
$this->assertDatabaseCount('table', 5);
```

### **Mocking External Services**

#### 1. **Payment Gateway Mocking**
```php
public function test_payment_webhook_handles_success(): void
{
    // Mock external payment service
    Http::fake([
        'payment-gateway.com/*' => Http::response([
            'status' => 'success',
            'transaction_id' => 'test_123'
        ])
    ]);
    
    $response = $this->postJson('/api/v1/payment/webhook', [
        'transaction_status' => 'settlement',
        'order_id' => 'ORDER-123'
    ]);
    
    $response->assertOk();
}
```

#### 2. **File Upload Testing**
```php
public function test_can_upload_file(): void
{
    Storage::fake('public');
    
    $file = UploadedFile::fake()->create('document.pdf', 1000);
    
    $response = $this->actingAs($user)
        ->postJson('/api/v1/cases', [
            'title' => 'Test Case',
            'attachments' => [$file]
        ]);
    
    $response->assertCreated();
    Storage::disk('public')->assertExists('legal-cases/attachments/' . $file->hashName());
}
```

## 📈 Test Performance

### **Optimization Tips**

#### 1. **Database Optimization**
```php
// Use RefreshDatabase sparingly
use RefreshDatabase; // Only when needed

// Use DatabaseTransactions for faster tests
use DatabaseTransactions;

// Use specific database connections
protected $connectionsToTransact = ['testing'];
```

#### 2. **Factory Optimization**
```php
// Create minimal data
$user = User::factory()->create(['name' => 'Test User']);

// Use make() instead of create() when possible
$user = User::factory()->make();

// Batch create for multiple records
$users = User::factory()->count(10)->create();
```

#### 3. **Parallel Testing**
```bash
# Run tests in parallel (requires pcntl extension)
php artisan test --parallel

# Specify number of processes
php artisan test --parallel --processes=4
```

## 🐛 Debugging Tests

### **Common Issues and Solutions**

#### 1. **Database Connection Issues**
```bash
# Check database configuration
php artisan config:show database

# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();
```

#### 2. **Authentication Issues**
```php
// Debug authentication
$this->actingAs($user)
    ->getJson('/api/v1/profile')
    ->dump(); // Dump response for debugging
```

#### 3. **Validation Errors**
```php
// Debug validation errors
$response = $this->postJson('/api/v1/endpoint', $data);
if ($response->status() === 422) {
    dump($response->json('errors'));
}
```

### **Test Debugging Tools**

#### 1. **Laravel Debugbar**
```bash
composer require barryvdh/laravel-debugbar --dev
```

#### 2. **Test Output**
```php
// Dump response
$response->dump();

// Dump specific data
$response->dump('data');

// Dump headers
$response->dumpHeaders();
```

## 📊 Test Reports

### **Generate Test Reports**
```bash
# HTML coverage report
php artisan test --coverage-html coverage/

# XML coverage report
php artisan test --coverage-clover coverage.xml

# Text coverage report
php artisan test --coverage-text
```

### **CI/CD Integration**
```yaml
# GitHub Actions example
name: Tests
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
      - name: Install dependencies
        run: composer install
      - name: Run tests
        run: php artisan test
```

## 🎯 Best Practices

### **1. Test Organization**
- Group related tests in the same file
- Use descriptive test names
- Follow AAA pattern (Arrange, Act, Assert)
- Keep tests independent and isolated

### **2. Test Data**
- Use factories for consistent test data
- Create minimal data needed for tests
- Use realistic test data
- Clean up after tests

### **3. Assertions**
- Test both positive and negative cases
- Verify database state changes
- Check response structure and content
- Test edge cases and error conditions

### **4. Performance**
- Run tests frequently during development
- Use parallel testing when possible
- Optimize slow tests
- Monitor test execution time

---

## 📚 Additional Resources

- [Laravel Testing Documentation](https://laravel.com/docs/testing)
- [PHPUnit Documentation](https://phpunit.readthedocs.io/)
- [Laravel Factories](https://laravel.com/docs/eloquent-factories)
- [HTTP Testing](https://laravel.com/docs/http-tests)

---

*Last Updated: September 20, 2025*
