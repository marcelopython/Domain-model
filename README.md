# Mentoria — Cadastro de Produtos com Estoque e Variações

Desafio de arquitetura em PHP usando **Domain Model + Repository Pattern** dentro de um projeto Laravel 12. O objetivo é mostrar como isolar regras de negócio do framework, mantendo um domínio rico, testável e independente de Eloquent/HTTP.

## Stack

- PHP 8.2+ · Laravel 12 · PHPUnit 11
- SQLite (default) — substituível por MySQL trocando `.env` sem mudar o domínio

## Arquitetura em camadas

Dependências apontam sempre para dentro: HTTP → Application → Domain. A infraestrutura (Eloquent) implementa interfaces declaradas no domínio, então o domínio não conhece Laravel.

```
app/
├── Domain/Product/                      # regras de negócio puras (sem Laravel)
│   ├── Product.php                      # AGGREGATE ROOT — controla variações e invariantes
│   ├── ProductVariation.php             # entidade filha (sku, atributos, preço, estoque)
│   ├── ProductRepository.php            # INTERFACE de persistência
│   ├── ValueObjects/                    # Sku, Price, Stock, Color, Size, VariationAttributes
│   └── Exceptions/                      # exceções de domínio tipadas
│
├── Application/Product/                 # casos de uso (orquestram o domínio)
│   ├── CreateProduct, AddStock, RemoveStock, FindProduct, ListProducts
│   ├── AddVariation, RemoveVariation, ListVariations
│   ├── AddVariationStock, RemoveVariationStock
│   └── DTO/                             # input objects dos use cases
│
├── Infrastructure/Persistence/Eloquent/ # implementação concreta da interface
│   ├── ProductModel.php                 # Eloquent — só vive na infra
│   ├── ProductVariationModel.php
│   └── EloquentProductRepository.php    # persiste o agregado inteiro em transação
│
└── Http/                                # adaptador HTTP (controllers “finos”)
    ├── Controllers/                     # ProductController, ProductVariationController
    ├── Requests/                        # validação + mapeamento para DTO
    └── Resources/                       # serialização do domínio para JSON
```

### Princípios aplicados

| Camada           | Conhece                          | Não conhece                        |
| ---------------- | -------------------------------- | ---------------------------------- |
| Domain           | nada externo                     | Laravel, Eloquent, HTTP, DB        |
| Application      | Domain + interface do repositório| Eloquent, HTTP                     |
| Infrastructure   | Domain (implementa interface)    | HTTP                               |
| Http             | Application (use cases)          | Eloquent diretamente               |

O bind `ProductRepository → EloquentProductRepository` mora em `AppServiceProvider`. Trocar a persistência (Doctrine, MongoDB, in-memory) é trocar o bind — nada mais.

## Modelo de domínio

**Product** (aggregate root)
- VOs imutáveis: `Sku` (formato A-Z, 0-9, '-'), `Price` (armazena `cents:int`, sem float em dinheiro), `Stock` (≥ 0)
- Operações de negócio: `addStock`, `removeStock`, `rename`, `changePrice`
- Gerencia a coleção de variações: `addVariation`, `removeVariation`, `findVariation`
- Invariantes protegidas no próprio agregado:
  - SKU único dentro do produto entre variações
  - Atributos cor+tamanho não podem se repetir (`Red/P` ≠ `Blue/P`, mas `Red/P` = `red/p` colide)
  - Estoque nunca fica negativo (lança `InsufficientStockException`)

**ProductVariation** (entidade filha)
- Possui SKU próprio, preço próprio (`Price`), estoque próprio (`Stock`) e `VariationAttributes`
- `VariationAttributes` exige **pelo menos um** entre `Color` e `Size`
- Operações: `addStock`, `removeStock`, `changePrice`

**Exceções de domínio** mapeadas para HTTP no `bootstrap/app.php`:

| Exceção                                | HTTP |
| -------------------------------------- | ---- |
| `ProductNotFoundException` / `VariationNotFoundException` | 404 |
| `SkuAlreadyExistsException` / `DuplicateVariationException` | 409 |
| `InsufficientStockException`           | 422 |
| `InvalidSkuException` / `InvalidPriceException` / `InvalidStockException` / `InvalidVariationAttributeException` | 422 |

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Para usar MySQL em vez de SQLite, ajuste no `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mentoria
DB_USERNAME=root
DB_PASSWORD=
```

As migrations usam tipos portáveis, então não é preciso mudar nada no código.

## Como rodar

```bash
php artisan serve            # API em http://127.0.0.1:8000
php artisan test             # roda 77 testes (~0.4s)
```

## Endpoints

### Produtos

| Método | Rota                              | Body                                                  | Descrição              |
| ------ | --------------------------------- | ----------------------------------------------------- | ---------------------- |
| GET    | `/api/products`                   | —                                                     | Lista todos            |
| GET    | `/api/products/{id}`              | —                                                     | Detalhe + variações    |
| POST   | `/api/products`                   | `{ name, sku, price_cents, initial_stock? }`          | Cria produto           |
| POST   | `/api/products/{id}/stock/add`    | `{ quantity }`                                        | Entrada de estoque     |
| POST   | `/api/products/{id}/stock/remove` | `{ quantity }`                                        | Saída de estoque       |

### Variações

| Método | Rota                                                       | Body                                                         |
| ------ | ---------------------------------------------------------- | ------------------------------------------------------------ |
| GET    | `/api/products/{id}/variations`                            | —                                                            |
| POST   | `/api/products/{id}/variations`                            | `{ sku, color?, size?, price_cents, initial_stock? }`        |
| DELETE | `/api/products/{id}/variations/{varId}`                    | —                                                            |
| POST   | `/api/products/{id}/variations/{varId}/stock/add`          | `{ quantity }`                                               |
| POST   | `/api/products/{id}/variations/{varId}/stock/remove`       | `{ quantity }`                                               |

### Exemplo de fluxo

```bash
# cria produto simples
curl -X POST http://127.0.0.1:8000/api/products \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"name":"Camiseta","sku":"TS-1","price_cents":5990}'

# adiciona variações
curl -X POST http://127.0.0.1:8000/api/products/1/variations \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"sku":"TS-1-RED-P","color":"Red","size":"P","price_cents":5990,"initial_stock":10}'

curl -X POST http://127.0.0.1:8000/api/products/1/variations \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"sku":"TS-1-BLU-M","color":"Blue","size":"M","price_cents":6490,"initial_stock":4}'

# saída de estoque na variação
curl -X POST http://127.0.0.1:8000/api/products/1/variations/1/stock/remove \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"quantity":3}'

# detalhe do agregado (produto + variações + total_stock)
curl http://127.0.0.1:8000/api/products/1 -H 'Accept: application/json'
```

Resposta de `GET /api/products/1`:

```json
{
  "data": {
    "id": 1,
    "name": "Camiseta",
    "sku": "TS-1",
    "price_cents": 5990,
    "price": 59.9,
    "stock": 0,
    "has_variations": true,
    "total_stock": 11,
    "variations": [
      { "id": 1, "sku": "TS-1-RED-P", "color": "Red", "size": "P", "label": "Red / P", "price_cents": 5990, "price": 59.9, "stock": 7 },
      { "id": 2, "sku": "TS-1-BLU-M", "color": "Blue", "size": "M", "label": "Blue / M", "price_cents": 6490, "price": 64.9, "stock": 4 }
    ]
  }
}
```

## Estratégia de testes

```
tests/
├── Unit/Domain/              # PHPUnit puro, sem Laravel — VOs e entidades
├── Unit/Application/         # use cases com InMemoryProductRepository
├── Feature/                  # tocam o banco (SQLite em memória)
│   ├── EloquentProductRepositoryTest.php
│   ├── EloquentVariationPersistenceTest.php
│   ├── ProductHttpTest.php
│   └── VariationHttpTest.php
└── Support/
    └── InMemoryProductRepository.php   # fake implementando ProductRepository
```

A interface de repositório torna os testes da camada de aplicação rápidos e independentes do banco: o `InMemoryProductRepository` implementa o mesmo contrato e atribui IDs como o Eloquent. Os testes de infraestrutura validam separadamente o round-trip de persistência (incluindo o diff de variações: insert/update/delete).

```bash
php artisan test                              # tudo
php artisan test --testsuite=Unit             # só domínio + aplicação
php artisan test --filter VariationHttpTest   # um arquivo
```

## Decisões de design

- **Dinheiro em centavos (`int`), nunca float** — `Price::fromCents()` é o caminho preferido.
- **Value Objects imutáveis** — operações em `Stock` retornam novo `Stock`.
- **Variação é entidade dentro do agregado**, não agregado próprio: isso garante consistência transacional (criação, movimentação e remoção sempre passam pelo `Product`, que valida invariantes antes do `save`).
- **Variação tem preço próprio**, não apenas delta sobre o pai — modela o caso real (GG custa mais).
- **`total_stock` é computado**: produto sem variações usa `stock` do produto; com variações, soma das variações.
- **Equality dos atributos é case-insensitive** em cor; tamanho é normalizado para uppercase. `Red/P` colide com `red/p` (evita variações fantasma).
- **Exceções de domínio são tipadas e mapeadas para HTTP no boot** — controllers não precisam de try/catch.

## Estrutura completa de arquivos

```
app/Domain/Product/
├── Product.php
├── ProductVariation.php
├── ProductRepository.php
├── ValueObjects/{Sku,Price,Stock,Color,Size,VariationAttributes}.php
└── Exceptions/
    ├── DomainException.php
    ├── InsufficientStockException.php
    ├── InvalidPriceException.php
    ├── InvalidSkuException.php
    ├── InvalidStockException.php
    ├── InvalidVariationAttributeException.php
    ├── ProductNotFoundException.php
    ├── SkuAlreadyExistsException.php
    ├── DuplicateVariationException.php
    └── VariationNotFoundException.php

app/Application/Product/
├── CreateProduct, AddStock, RemoveStock, FindProduct, ListProducts.php
├── AddVariation, RemoveVariation, ListVariations.php
├── AddVariationStock, RemoveVariationStock.php
└── DTO/{CreateProductInput,StockMovementInput,AddVariationInput,VariationStockMovementInput}.php

app/Infrastructure/Persistence/Eloquent/
├── ProductModel.php
├── ProductVariationModel.php
└── EloquentProductRepository.php

app/Http/
├── Controllers/{ProductController,ProductVariationController}.php
├── Requests/{CreateProductRequest,StockMovementRequest,AddVariationRequest,VariationStockMovementRequest}.php
└── Resources/{ProductResource,ProductVariationResource}.php
```
