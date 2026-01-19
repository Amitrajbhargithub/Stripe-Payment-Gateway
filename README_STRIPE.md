# Stripe Integration Documentation

## Setup
1. Configure `.env` with your Stripe Keys:
   - `STRIPE_KEY`
   - `STRIPE_SECRET`
2. Run migrations and seeders:
   ```bash
   php artisan migrate:fresh --seed
   ```

## Roles
- **Admin**: Manages commission fees.
- **Vendor**: Sells products, receives splits (98%).
- **Customer**: Buys products.

## API Endpoints

### Authentication
- `POST /api/auth/register`: Register new user.
  - Body: `name`, `email`, `password`, `role` (admin, vendor, customer).
- `POST /api/auth/login`: Login and get JWT.

### Admin
- `POST /api/admin/commission`: Set commission percentage.
  - Body: `percent` (e.g., 2).
- `GET /api/admin/stats`: Get transaction stats.

### Vendor
- `POST /api/products`: Create a product.
- `GET /api/vendor/onboarding`: Get Stripe Connect onboarding link.
- `GET /api/vendor/status`: Check onboarding status.

### Customer / Payment
- `GET /api/products`: List products.
- `POST /api/payment/checkout`: Purchase a product.
  - Body: `product_id`.
  - Returns: `client_secret` (for Stripe frontend) and `order_id`.

## Testing Flow (Postman/Curl)
1. **Login as Vendor**: `auth/login` (email: `vendor@test.com`, password: `password`).
2. **Onboard**: Call `vendor/onboarding` -> Open URL -> Complete Stripe Connect.
3. **Login as Customer**: `auth/login` (email: `customer@test.com`, password: `password`).
4. **List Products**: `products`.
5. **Checkout**: `payment/checkout` with `product_id`.
6. **Verify**: Check Stripe Dashboard. Admin gets fee (2%), Vendor gets rest.
