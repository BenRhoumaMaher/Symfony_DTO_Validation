# Symfony DTO-First Validation Examples

**This project is a demonstration of advanced validation techniques in Symfony, following the "DTO-First" approach.** The core idea is to move all validation logic from Entities (database classes) into Data Transfer Objects (DTOs) that represent incoming requests.

This keeps Entities clean and focused only on database mapping, while DTOs become responsible for defining the shape and rules of API inputs.

## I. Core Concepts Demonstrated

The project is built to demonstrate four distinct, powerful validation strategies in a modern Symfony API.

* **DTO-First API Validation:** The primary "register" endpoint uses a DTO (`UserOnboardingDto`) to validate all incoming data. Validation rules (`#[Assert]`) are placed in the DTO, not the Entity.

* **Dynamic Logic with Group Sequences:** The registration DTO implements `GroupSequenceProviderInterface` to conditionally change its *own* validation rules based on the data it receives (e.g., requiring a `companyName` only for "corporate" accounts).

* **Nested Object Validation (`#[Valid]`):** The "order" endpoint shows how to validate a DTO that contains an array of *other* DTOs (a `PurchaseOrderDto` with many `OrderItemDto`s) using the `#[Valid]` attribute.

* **Key-Value Array Validation (`#[Collection]`):** The "settings" endpoint shows how to manually validate a plain JSON array *without* a DTO, using the `#[Collection]` constraint to define a strict key-value structure.

## II. Getting Started

Follow these steps to set up the project locally for development or testing.

1.  **Clone the repository:**
    ```bash
    git clone <your-repo-url>
    cd <project-directory>
    ```

2.  **Install Dependencies:**
    ```bash
    composer install
    ```

3.  **Configure Database:**
    * Create your local environment file:
        ```bash
        cp .env .env.local
        ```
    * Open `.env.local` and set your `DATABASE_URL` (e.g., `DATABASE_URL="mysql://root:pass@127.0.0.1:3306/dto_project?serverVersion=8"`)

4.  **Run Migrations:**
    * This will create the `user`, `purchase_order`, and `order_item` tables.
    ```bash
    symfony console doctrine:migrations:diff
    symfony console doctrine:migrations:migrate
    ```

5.  **Start the Server:**
    ```bash
    symfony server:start
    ```

## III. Implementation Details

Here is a brief look at the logic for each core concept.

### 1. DTO-First API Validation

The controller uses `#[MapRequestPayload]` to automatically validate the request against the DTO. If validation fails, Symfony automatically sends a 422 error *before* any code in the method runs.

* **Files:** `src/Dto/UserOnboardingDto.php`, `src/Entity/User.php`, `src/Controller/RegistrationController.php`

```php
// src/Controller/RegistrationController.php

#[Route('/api/register', name: 'api_register', methods: ['POST'])]
public function register(
    // This attribute automatically validates the request against the DTO
    #[MapRequestPayload] UserOnboardingDto $dto,
    EntityManagerInterface $em,
    UserPasswordHasherInterface $passwordHasher
): JsonResponse {
    
    // This code only runs if the DTO is valid
    $user = new User();
    // ... (copy data from DTO to Entity)
}
```

### 2. Dynamic Logic with Group Sequences

The DTO's `getGroupSequence()` method checks `$this->accountType`. If it's `"corporate"`, it adds the `CORPORATE` validation group to the list, activating the validation for `companyName`.

* **Files:** `src/Dto/UserOnboardingDto.php`, `src/Validator/OnboardingGroups.php`

```php
// src/Dto/UserOnboardingDto.php

public function getGroupSequence(): array
{
    // 1. Always check the 'Default' group
    $sequence = [OnboardingGroups::DEFAULT];

    // 2. If accountType is 'corporate', ALSO check the 'Corporate' group
    if ($this->accountType === self::TYPE_CORPORATE) {
        $sequence[] = OnboardingGroups::CORPORATE;
    }

    return $sequence;
}
```

### 3. Validating Nested Objects (`#[Valid]`)

The key is the `#[Assert\Valid]` attribute on the `$items` property. It tells Symfony to "validate this object, and also go inside each item in this array and validate them, too."

* **Files:** `src/Dto/PurchaseOrderDto.php`, `src/Dto/OrderItemDto.php`, `src/Controller/OrderController.php`

```php
// src/Dto/PurchaseOrderDto.php

#[Assert\Count(min: 1, minMessage: 'An order must contain at least one item.')]
#[Assert\Valid] // <-- This is the magic!
#[Type('array')]
public array $items = [];
```

### 4. Validating Key-Value Arrays (`#[Collection]`)

The `SettingsController` does this manually by building a `new Assert\Collection` constraint and running `$validator->validate($data, $constraint)`.

* **File:** `src/Controller/SettingsController.php`

```php
// src/Controller/SettingsController.php

$constraint = new Assert\Collection([
    'fields' => [
        'theme' => [ new Assert\NotBlank(), ... ],
        'notifications' => new Assert\Collection([ ... ]),
        'language' => new Assert\Required([ ... ]),
    ],
    'allowExtraFields' => false,
]);

$violations = $validator->validate($data, $constraint);
// ... (check if count($violations) > 0)
```

## IV. How to Test (API Endpoints)

Use Postman (or any API client) to send the following JSON payloads to the endpoints.

### Registration (Dynamic Groups)

**Endpoint:** `POST /api/register`

**Test 1: Bad Request (Invalid Email)**

```json
{
  "email": "not-an-email",
  "password": "Pswd0000!",
  "accountType": "individual",
  "name": "Maher bnr"
}
```

**Result:** 422 Validation Failed (on `email`).

**Test 2: Bad Request (Corporate User, Missing Company Name)**

```json
{
  "email": "corporate@test.com",
  "password": "Password123",
  "accountType": "corporate",
  "name": "Maher bnr",
  "companyName": ""
}
```

**Result:** 422 Validation Failed (on `companyName` because of `CORPORATE` group).

**Test 3: Good Request (Corporate User)**

```json
{
  "email": "corporate@test.com",
  "password": "Password123",
  "accountType": "corporate",
  "name": "Maher bnr",
  "companyName": "My Big Company"
}
```

**Result:** 201 Created.

### Order (Nested Objects)

**Endpoint:** `POST /api/order`

**Test 1: Bad Request (Invalid Nested Item)**

```json
{
  "orderId": "PO-2025-10",
  "items": [
    {
      "sku": "ABC-123",
      "quantity": 2
    },
    {
      "sku": "XY",
      "quantity": 200
    }
  ]
}
```

**Result:** 422 Validation Failed (on `items[1].sku` and `items[1].quantity`).

**Test 2: Good Request**

```json
{
  "orderId": "PO-2025-11",
  "items": [
    {
      "sku": "ABC-123",
      "quantity": 2
    },
    {
      "sku": "DEF-456",
      "quantity": 10
    }
  ]
}
```

**Result:** 201 Created.

### Settings (`#[Collection]`)

**Endpoint:** `POST /api/settings`

**Test 1: Bad Request (Missing/Extra Fields)**

```json
{
  "theme": "dark",
  "notifications": {
    "email": "daily",
    "push": true
  },
  "unknown_field": "some value"
}
```

**Result:** 422 Validation Failed (`[language]` is missing, `[unknown_field]` is not allowed).

**Test 2: Good Request**

```json
{
  "theme": "light",
  "notifications": {
    "email": "weekly",
    "push": false
  },
  "language": "en"
}
```

**Result:** 200 OK.

## V. Project Structure

```
src/
├── Controller/
│   ├── RegistrationController.php    # User registration with DTO validation
│   ├── OrderController.php           # Order creation with nested DTOs
│   └── SettingsController.php        # Settings with Collection validation
├── Dto/
│   ├── UserOnboardingDto.php         # Main registration DTO with groups
│   ├── PurchaseOrderDto.php          # Order DTO with nested items
│   └── OrderItemDto.php              # Individual order item DTO
├── Entity/
│   ├── User.php                      # Clean entity (no validation)
│   ├── PurchaseOrder.php             # Order entity
│   └── OrderItem.php                 # Order item entity
└── Validator/
    └── OnboardingGroups.php          # Validation group constants
```

## VI. Requirements

* PHP 8.2+
* Symfony 6.4+
* Doctrine ORM
* Symfony Validator component
```
