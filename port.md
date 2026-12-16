---
etiqueta: "PHP (Laravel)"
---
E-commerce e API REST de moda urbana sustentável construídos com Laravel 12, projetados em colaboração com estudantes de design da universidade Belas Artes e evoluídos com foco em engenharia de backend, confiabilidade transacional e automação de qualidade.

**Engenharia & Arquitetura:**
- **API REST v1 & Segurança:** Exposição de endpoints versionados com Laravel Sanctum (Bearer Tokens), Form Requests, API Resources, `OrderPolicy` contra IDOR, rate limiting e documentação OpenAPI automática via Scramble (`/docs/api`).
- **Checkout Atômico & Filas:** Reserva e estorno de estoque em `DB::transaction()` com *pessimistic locking* (`lockForUpdate()`), suporte a `Idempotency-Key` e disparo assíncrono de confirmação por e-mail em fila Redis (`SendOrderConfirmationJob` + Mailpit).
- **Qualidade, Testes & Infraestrutura:** Cobertura automatizada de testes unitários e de feature com Pest, análise estática com Larastan (PHPStan nível 5), Laravel Pint, CI com MySQL 8 no GitHub Actions e stack reproduzível via Docker Compose.
