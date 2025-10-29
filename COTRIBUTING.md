# Contributing to Laravel Microservices Blueprint

First off, thank you for considering contributing! 🎉

This document provides guidelines for contributing to this project. Following these guidelines helps communicate that you respect the time of the developers managing and developing this open source project.

## 📋 Table of Contents

- [Code of Conduct](#code-of-conduct)
- [How Can I Contribute?](#how-can-i-contribute)
- [Development Setup](#development-setup)
- [Coding Standards](#coding-standards)
- [Commit Guidelines](#commit-guidelines)
- [Pull Request Process](#pull-request-process)
- [Testing Requirements](#testing-requirements)

---

## 📜 Code of Conduct

### Our Pledge

We are committed to providing a welcoming and inspiring community for all. Please be respectful and constructive in all interactions.

### Our Standards

**Examples of behavior that contributes to a positive environment:**
- ✅ Being respectful of differing viewpoints
- ✅ Gracefully accepting constructive criticism
- ✅ Focusing on what is best for the community
- ✅ Showing empathy towards other community members

**Examples of unacceptable behavior:**
- ❌ Trolling, insulting/derogatory comments, and personal attacks
- ❌ Public or private harassment
- ❌ Publishing others' private information
- ❌ Other conduct which could reasonably be considered inappropriate

---

## 🤝 How Can I Contribute?

### Reporting Bugs

**Before submitting a bug report:**
1. Check the [existing issues](https://github.com/YOUR_USERNAME/laravel-microservices-blueprint/issues)
2. Check the [documentation](docs/)
3. Try to reproduce the issue with the latest version

**When submitting a bug report, include:**
- Clear title and description
- Steps to reproduce
- Expected behavior
- Actual behavior
- Screenshots (if applicable)
- Environment details (OS, PHP version, Laravel version)

**Example:**
```markdown
**Bug Description**
Circuit breaker doesn't open after 5 failures

**Steps to Reproduce**
1. Stop User Service
2. Make 10 requests to /api/v1/users/123
3. Check circuit breaker state

**Expected Behavior**
Circuit should open after 5 failures

**Actual Behavior**
Circuit stays closed after 10 failures

**Environment**
- OS: macOS 14
- PHP: 8.2.1
- Laravel: 12.0
- Docker: 24.0.6
```

### Suggesting Features

**Before suggesting a feature:**
1. Check if it's already in the [roadmap](README.md#-roadmap)
2. Search existing [feature requests](https://github.com/YOUR_USERNAME/laravel-microservices-blueprint/issues?q=is%3Aissue+label%3Aenhancement)

**When suggesting a feature:**
- Explain the problem it solves
- Describe the proposed solution
- Provide examples or mockups
- Explain why it benefits the community

**Example:**
```markdown
**Feature Request: GraphQL Support**

**Problem**
REST APIs can be over-fetching or under-fetching data for complex UIs

**Proposed Solution**
Add GraphQL gateway alongside REST API Gateway

**Benefits**
- Flexible data fetching
- Reduces API calls
- Better mobile performance

**Example Use Case**
Mobile app needs user profile + orders + payments in one request
```

### Contributing Code

**Areas where contributions are especially welcome:**
- 🐛 Bug fixes
- 📝 Documentation improvements
- ✨ New features (check roadmap)
- ⚡ Performance optimizations
- 🧪 Test coverage improvements
- 🌍 Translations (coming soon)

---

## 🛠️ Development Setup

### Prerequisites

- PHP 8.2+
- Composer 2.x
- Docker Desktop
- Git

### Setup Steps

```bash
# 1. Fork and clone
git clone https://github.com/YOUR_USERNAME/laravel-microservices-blueprint.git
cd laravel-microservices-blueprint

# 2. Add upstream remote
git remote add upstream https://github.com/ORIGINAL_OWNER/laravel-microservices-blueprint.git

# 3. Start infrastructure
docker-compose up -d

# 4. Install dependencies
make install

# 5. Run migrations
make migrate

# 6. Run tests (should all pass)
make test
```

### Development Workflow

```bash
# 1. Create feature branch
git checkout -b feature/my-awesome-feature

# 2. Make changes
# ... code, code, code ...

# 3. Run tests
make test

# 4. Run code style checks
make lint

# 5. Fix code style issues
make fix

# 6. Commit changes
git add .
git commit -m "feat: add awesome feature"

# 7. Push to your fork
git push origin feature/my-awesome-feature

# 8. Create Pull Request on GitHub
```

---

## 💻 Coding Standards

### PSR-12 Compliance

All PHP code must follow [PSR-12](https://www.php-fig.org/psr/psr-12/) coding standards.

```php
// ✅ Good
class UserService
{
    public function __construct(
        private UserRepository $users,
        private EventPublisher $events
    ) {}
    
    public function createUser(CreateUserDTO $data): User
    {
        // Implementation
    }
}

// ❌ Bad
class UserService {
    private $users;
    private $events;
    
    public function __construct($users, $events) {
        $this->users = $users;
        $this->events = $events;
    }
    
    public function createUser($data) {
        // Implementation
    }
}
```

### Architecture Guidelines

**Domain Layer**
- Pure PHP, no framework dependencies
- Business logic only
- No database queries
- No HTTP calls

**Application Layer**
- Use cases and workflows
- Can use Laravel features
- Orchestrates domain objects

**Infrastructure Layer**
- Framework-specific code
- Database queries
- HTTP requests
- Third-party integrations

### Naming Conventions

```php
// Commands (imperative)
CreateUserCommand
UpdateUserProfileCommand
DeleteOrderCommand

// Events (past tense)
UserCreated
UserProfileUpdated
OrderDeleted

// Handlers
CreateUserHandler
UpdateUserProfileHandler

// DTOs
UserDTO
CreateUserDTO
OrderDTO

// Services
UserService
PaymentService
NotificationService
```

### Documentation Standards

```php
/**
 * Create a new user account.
 *
 * This method validates the user data, creates the user in the database,
 * and publishes a UserCreated event for downstream services.
 *
 * @param CreateUserCommand $command The user creation data
 * @return UserDTO The created user data
 * @throws EmailAlreadyExistsException If email is already registered
 * @throws InvalidEmailException If email format is invalid
 */
public function handle(CreateUserCommand $command): UserDTO
{
    // Implementation
}
```

---

## 📝 Commit Guidelines

We follow [Conventional Commits](https://www.conventionalcommits.org/).

### Commit Message Format

```
<type>(<scope>): <subject>

<body>

<footer>
```

### Types

- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style changes (formatting, semicolons, etc.)
- `refactor`: Code refactoring
- `perf`: Performance improvements
- `test`: Adding or updating tests
- `chore`: Build process or auxiliary tool changes
- `ci`: CI/CD changes

### Examples

```bash
# Feature
git commit -m "feat(auth): add OAuth2 Google login"

# Bug fix
git commit -m "fix(gateway): circuit breaker not opening after failures"

# Documentation
git commit -m "docs(readme): update installation instructions"

# Performance
git commit -m "perf(user): add caching to user profile queries"

# Breaking change
git commit -m "feat(api): change authentication to OAuth2

BREAKING CHANGE: JWT tokens are no longer supported. Use OAuth2 instead."
```

---

## 🔀 Pull Request Process

### Before Submitting

- [ ] Tests pass (`make test`)
- [ ] Code follows PSR-12 (`make lint`)
- [ ] Documentation updated
- [ ] Commit messages follow conventions
- [ ] Branch is up to date with main

### PR Title Format

Follow the same format as commit messages:

```
feat(auth): add OAuth2 Google login
fix(gateway): circuit breaker not opening
docs(readme): update installation guide
```

### PR Description Template

```markdown
## Description
Brief description of changes

## Type of Change
- [ ] Bug fix (non-breaking change which fixes an issue)
- [ ] New feature (non-breaking change which adds functionality)
- [ ] Breaking change (fix or feature that would cause existing functionality to not work as expected)
- [ ] Documentation update

## How Has This Been Tested?
- [ ] Unit tests
- [ ] Feature tests
- [ ] Integration tests
- [ ] Manual testing

## Screenshots (if applicable)

## Checklist
- [ ] My code follows the style guidelines of this project
- [ ] I have performed a self-review of my own code
- [ ] I have commented my code, particularly in hard-to-understand areas
- [ ] I have made corresponding changes to the documentation
- [ ] My changes generate no new warnings
- [ ] I have added tests that prove my fix is effective or that my feature works
- [ ] New and existing unit tests pass locally with my changes
- [ ] Any dependent changes have been merged and published
```

### Review Process

1. **Automated Checks**: CI/CD pipeline runs tests
2. **Code Review**: Maintainer reviews code
3. **Feedback**: Address any requested changes
4. **Approval**: Maintainer approves PR
5. **Merge**: PR is merged to main

---

## 🧪 Testing Requirements

### Test Coverage

- **Minimum**: 80% overall coverage
- **Critical paths**: 95% coverage
- **Domain logic**: 100% coverage

### Test Types Required

**1. Unit Tests**
```php
// tests/Unit/Domain/Users/ValueObjects/EmailTest.php
test('validates email format', function () {
    expect(fn() => new Email('invalid-email'))
        ->toThrow(InvalidEmailException::class);
});

test('accepts valid email', function () {
    $email = new Email('valid@example.com');
    expect($email->toString())->toBe('valid@example.com');
});
```

**2. Feature Tests**
```php
// tests/Feature/Api/Auth/RegistrationTest.php
test('user can register with valid data', function () {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'SecurePass123!',
    ]);
    
    $response->assertStatus(201);
    $response->assertJsonStructure(['token', 'user']);
});
```

**3. Integration Tests**
```php
// tests/Integration/Services/UserServiceIntegrationTest.php
test('user service creates user profile after registration', function () {
    // Publish UserRegistered event
    event(new UserRegistered($userId, $email, $name));
    
    // Wait for async processing
    sleep(2);
    
    // Verify profile created in User Service
    $profile = $this->userService->getProfile($userId);
    expect($profile)->not->toBeNull();
});
```

### Running Tests

```bash
# Run all tests
make test

# Run specific test suite
./vendor/bin/pest --testsuite=unit
./vendor/bin/pest --testsuite=feature
./vendor/bin/pest --testsuite=integration

# Run with coverage
./vendor/bin/pest --coverage

# Run specific test file
./vendor/bin/pest tests/Unit/Domain/Users/ValueObjects/EmailTest.php
```

---

## 🎯 Areas Needing Contributions

### High Priority

- [ ] Order Service implementation
- [ ] Payment Service implementation  
- [ ] Notification Service implementation
- [ ] Load testing suite
- [ ] Performance benchmarks

### Medium Priority

- [ ] GraphQL API Gateway
- [ ] Service generator CLI
- [ ] Interactive API documentation
- [ ] Video tutorials
- [ ] Additional OAuth providers

### Low Priority

- [ ] Translation support
- [ ] Admin dashboard
- [ ] Analytics service
- [ ] Recommendation engine

---

## 💡 Tips for Contributors

### Getting Your PR Merged Faster

1. **Keep PRs small** - Easier to review
2. **Write good descriptions** - Explain the "why"
3. **Add tests** - Prove it works
4. **Update docs** - Help others understand
5. **Be responsive** - Address feedback quickly

### Communication

- Be respectful and constructive
- Ask questions if unclear
- Provide context in discussions
- Thank reviewers for their time

### Learning Resources

- [PSR-12 Coding Standard](https://www.php-fig.org/psr/psr-12/)
- [Laravel Documentation](https://laravel.com/docs)
- [Domain-Driven Design](https://martinfowler.com/bliki/DomainDrivenDesign.html)
- [Microservices Patterns](https://microservices.io/patterns/)

---

## 📞 Getting Help

- **Questions**: Use [GitHub Discussions](https://github.com/YOUR_USERNAME/laravel-microservices-blueprint/discussions)
- **Bugs**: Open an [issue](https://github.com/YOUR_USERNAME/laravel-microservices-blueprint/issues)
- **Chat**: Join our [Discord](https://discord.gg/YOUR_INVITE) (coming soon)

---

## 🙏 Recognition

Contributors will be:
- Listed in [CONTRIBUTORS.md](CONTRIBUTORS.md)
- Thanked in release notes
- Recognized in project README

---

**Thank you for contributing to Laravel Microservices Blueprint! 🚀**