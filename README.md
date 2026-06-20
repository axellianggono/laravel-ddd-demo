# Walkthrough: Invariant dan Temporal State di Laravel

We have successfully built a complete demo application to demonstrate the differences between **Anemic Models** and **Guarded/Domain-Driven Models** in Laravel, focusing on protecting **Invariants** and **Temporal States**.

---

## 🛠️ Implementation Summary

### 1. Database Schema
- 2026_06_20_090830_create_orders_table.php: Created table `orders` with columns `id`, `customer_name`, `amount`, and `status`.

### 2. Anemic Model Approach (The "Bad" Way)
- AnemicOrder.php: A model with standard Eloquent fields, completely unprotected. Allows negative amounts (broken invariant) and direct status updates (broken temporal state).

### 3. Rich Eloquent Model Approach (The Encapsulated Way)
- Money.php: A Value Object guarding the invariant `value > 0`.
- MoneyCast.php: Custom Laravel cast mapping the database integer to the `Money` VO.
- OrderStatus.php: PHP Enum representing the states (`pending`, `paid`, `shipped`).
- Order.php: Eloquent Model guarding invariants via custom cast and booted model events, protecting `status` from mass-assignment, and exposing business-domain methods `pay()` and `ship()`.

### 4. Pure DDD Approach (The Decoupled Way)
- Money.php (DDD VO): Decoupled value object for money values.
- OrderStatus.php (DDD Enum): Decoupled enum for states.
- Order.php (Domain Entity): A pure PHP class containing state logic, fully decoupled from database/Eloquent.
- OrderModel.php (Persistence Mapper): Eloquent model used purely for reading/writing data.
- EloquentOrderRepository.php: Repository translating database records into domain models and saving changes back safely.

---

## 🚀 How to Run the Demo

### Manual CLI Command
You can run the interactive CLI demo using:
```bash
php artisan demo:run
```

### Automated Tests
Run the Pest test suite to see the assertions in action:
```bash
php artisan test
```
