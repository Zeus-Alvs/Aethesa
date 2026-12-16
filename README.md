# Aethesa — E-commerce & REST API (Laravel 12)

[![CI](https://github.com/Zeus-Alvs/Aethesa/actions/workflows/ci.yml/badge.svg)](https://github.com/Zeus-Alvs/Aethesa/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Pest](https://img.shields.io/badge/Tests-Pest-00A98F)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

Plataforma de e-commerce focada em moda urbana sustentável, evoluída para arquitetura full-stack + **API REST v1** com autenticação **Laravel Sanctum**, **reserva atômica de estoque** via *pessimistic locking* (`SELECT ... FOR UPDATE`), **processamento assíncrono de pedidos em fila (Redis)**, documentação **OpenAPI (Scramble)**, **análise estática (Larastan)** e **CI automatizado no GitHub Actions**.

---

## Arquitetura & Fluxo de Checkout Atômico

```mermaid
flowchart LR
    Client["Cliente Web / REST API"] -->|"Bearer Token (Sanctum) + Idempotency-Key"| API["OrderController (API v1)"]
    API --> Service["CheckoutService"]
    Service -->|"DB::transaction + lockForUpdate() ordenado por ID"| MySQL[("MySQL 8")]
    MySQL -->|"Rollback 409 se estoque insuficiente"| API
    Service -->|"DB::afterCommit()"| Redis[("Redis Queue")]
    Redis --> Worker["Queue Worker (SendOrderConfirmationJob)"]
    Worker --> Mailpit["Mailpit SMTP (:8025)"]
```

### Decisões Técnicas de Engenharia
- **Prevenção de *race condition* e *deadlock* no estoque:** `CheckoutService` e `CancelOrderService` travam os registros de `products` com `lockForUpdate()` sempre ordenados por `id` dentro de `DB::transaction()`. Se qualquer item não tiver estoque suficiente, toda a transação sofre rollback (`409 Conflict`).
- **Idempotência no checkout:** suporte ao header `Idempotency-Key` em `POST /api/v1/orders`, evitando pedidos duplicados em retries de rede.
- **Snapshot financeiro no pedido:** `order_items` persiste `product_name` e `unit_price` no momento da compra, preservando o histórico mesmo se o catálogo mudar depois.
- **Desacoplamento por fila:** `SendOrderConfirmationJob` só é despachado em `DB::afterCommit()`, garantindo que nenhum e-mail seja enviado para transações revertidas.
- **Segurança:** proteção contra IDOR com `OrderPolicy`, rate limiting dedicado (`api` e `login`), `$fillable` explícito em todos os Models e mutações web protegidas por `POST`/`DELETE` + CSRF.

---

## Stack Tecnológica

| Camada | Tecnologia |
| :--- | :--- |
| **Backend** | PHP 8.2+ · Laravel 12 · Eloquent ORM |
| **Autenticação API** | Laravel Sanctum (Bearer Tokens) |
| **Documentação API** | Dedoc Scramble (OpenAPI 3.1 em `/docs/api`) |
| **Banco & Fila** | MySQL 8.0 · Redis 7 |
| **Testes & Qualidade** | Pest PHP · Laravel Pint · Larastan (PHPStan nível 5) |
| **Infraestrutura & CI** | Docker Compose (PHP-FPM, Nginx, MySQL, Redis, Queue, Mailpit) · GitHub Actions |

---

## Como Rodar com Docker Compose (Recomendado)

### 1. Subir os containers
```bash
cp .env.example .env
docker compose up -d --build
```

### 2. Gerar chave, rodar migrations e popular catálogo
```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

### 3. Acessar os serviços
- **Vitrine Web:** `http://localhost:8000`
- **Documentação OpenAPI (Scramble):** `http://localhost:8000/docs/api`
- **Mailpit (e-mails de confirmação disparados pelo worker):** `http://localhost:8025`
- **Usuário demo (Seeder):** `demo@aethesa.com` / `Aethesa@123`

---

## Como Rodar Testes e Qualidade Localmente

```bash
# Suíte completa de testes (Unit + Feature com Pest)
php artisan test

# Análise estática (Larastan nível 5)
./vendor/bin/phpstan analyse --memory-limit=512M

# Verificação de code style (Laravel Pint)
./vendor/bin/pint --test
```

---

## Endpoints da API REST (`/api/v1`)

| Método | Endpoint | Auth | Descrição |
| :--- | :--- | :---: | :--- |
| `POST` | `/api/v1/auth/register` | Não | Cria conta e retorna token Sanctum |
| `POST` | `/api/v1/auth/login` | Não | Autentica e emite Bearer token |
| `GET` | `/api/v1/auth/me` | Sim | Retorna usuário autenticado |
| `POST` | `/api/v1/auth/logout` | Sim | Revoga token atual |
| `GET` | `/api/v1/products` | Não | Lista paginada (`search`, `in_stock`, `sort=newest\|best_sellers\|price_asc\|price_desc`) |
| `GET` | `/api/v1/products/{product}` | Não | Detalhes do produto |
| `GET` | `/api/v1/favorites` | Sim | Lista favoritos do usuário |
| `POST` | `/api/v1/favorites/{product}` | Sim | Adiciona aos favoritos |
| `DELETE` | `/api/v1/favorites/{product}` | Sim | Remove um favorito |
| `DELETE` | `/api/v1/favorites` | Sim | Limpa favoritos |
| `GET` | `/api/v1/cart` | Sim | Lista itens do carrinho e total calculado no servidor |
| `POST` | `/api/v1/cart/items` | Sim | Adiciona/incrementa item no carrinho |
| `PATCH` | `/api/v1/cart/items/{product}` | Sim | Atualiza quantidade do item |
| `DELETE` | `/api/v1/cart/items/{product}` | Sim | Remove item do carrinho |
| `DELETE` | `/api/v1/cart` | Sim | Limpa carrinho |
| `GET` | `/api/v1/orders` | Sim | Histórico de pedidos do usuário |
| `POST` | `/api/v1/orders` | Sim | Checkout atômico com reserva de estoque + Job de e-mail (`Idempotency-Key` opcional) |
| `GET` | `/api/v1/orders/{order}` | Sim | Detalhes do pedido (protegido por `OrderPolicy`) |
| `POST` | `/api/v1/orders/{order}/cancel` | Sim | Cancela pedido e estorna estoque atomicamente |

---

## Estrutura do Projeto

```text
app/
├── Enums/OrderStatus.php
├── Exceptions/          # EmptyCartException, InsufficientStockException, OrderCannotBeCancelledException
├── Http/
│   ├── Controllers/Api/V1/   # Auth, Product, Cart, Favorite, Order
│   ├── Controllers/Web/      # Auth, Cart, Favorite (CSRF-safe)
│   ├── Requests/             # Form Requests dedicados
│   └── Resources/            # API Resources (contrato JSON)
├── Jobs/SendOrderConfirmationJob.php
├── Mail/OrderConfirmationMail.php
├── Models/                   # User, Product, Cart, Favorite, Order, OrderItem
├── Policies/OrderPolicy.php
└── Services/                 # CheckoutService, CancelOrderService
```
