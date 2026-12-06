# MediShare

Projekt në lëndën **Dizajni i Sistemit të Softuerit** – Kolegji UBT, 2026.

MediShare është një platformë për rishpërndarjen e barnave mes barnatoreve. Barnatorja që ka barna afër skadimit i ofron ato, barnatorja që ka mungesë krijon kërkesë, dhe sistemi gjen përputhjen më të mirë dhe e ndjek transferin deri te pranimi (duke respektuar zinxhirin e ftohtë dhe rregullat për barnat e kontrolluara).

**Stili arkitekturor:** shtresor (layered) – presentation → business → data.

## Përgjegjësitë

| Anëtari | Moduli | Paketat / klasat |
|---|---|---|
| Jon Korca | Moduli 1 – Inventari | `presentation/inventory`: BatchController, OfferController<br>`business/inventory`: InventoryService, InventoryServiceImpl, ExpiryMonitor, BatchFactory<br>`data/inventory`: StockBatchRepository, MedicineRepository, PharmacyRepository |
| Jon Korca| Moduli 2 – Rishpërndarja | `presentation/redistribution`: RequestController, TransferController<br>`business/redistribution`: RedistributionService, MatchingStrategy, NearestExpiryFirst, ShortestDistance, TransferStateMachine<br>`data/redistribution`: ShortageRequestRepository, MatchRepository, TransferRepository |
| Jon Korca | E përbashkët (common) | AuthService, EventBus, Database, UserRepository |

## Struktura e repozitorit

```
docs/        dokumentet (Modeli konceptual, SAD; më vonë DDD)
diagrams/    MediShare.drawio (të gjitha diagramet) + eksportet PNG
backend/     kodi në Laravel (Kërkesa 4)
```

## Shtresat në kod

| Shtresa (SAD) | Folderi në Laravel | Inventari | Rishperndarja |
|---|---|---|---|
| presentation | `app/Http/Controllers` | `Inventari/BatchController`, `OfferController` | `Rishperndarja/RequestController`, `TransferController` |
| business | `app/Application`, `app/Domain` | `InventoryService`, `InventoryServiceImpl`, `ExpiryMonitor`, `BatchFactory`, `ExpiryPolicy` | `RedistributionService`, `MatchingStrategy`, `NearestExpiryFirst`, `ShortestDistance`, `TransferStateMachine` |
| data | `app/Infrastructure`, `app/Models`, `database/migrations` | `StockBatchRepository`, `MedicineRepository`, `ReservationRepository` … | `ShortageRequestRepository`, `MatchRepository`, `TransferRepository` … |

Design patterns: **Strategy** (`MatchingStrategy`), **Observer** (`EventBus` + `ExpiryMonitor`), **Factory** (`BatchFactory`, `MatchingStrategyFactory`), **Facade** (`InventoryService`).

## Si ekzekutohet

```bash
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed
php artisan medishare:check-expiry   # krijon ofertat për seritë afër skadimit
php artisan serve                    # API në http://127.0.0.1:8000/api
php artisan test                     # testet (R1, R2, S1, rrjedha e plotë)
```

## Renditja e punës

1. Modeli konceptual done
2. SAD done
3. DDD
4. Implementimi
