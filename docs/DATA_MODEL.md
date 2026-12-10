# Data model

## Entities

```mermaid
erDiagram
    ACCOUNTS ||--o{ TRADES : has
    SYMBOLS  ||--o{ TRADES : has
    TRADES   ||--o{ TRADE_EXITS : "partial / full exits"
    TRADES   ||--o{ TRADE_ADJUSTMENTS : "SL / TP history"
    TRADES   }o--o{ TAGS : "trade_tag"
    TRADES   ||--o{ TRADE_ATTACHMENTS : screenshots
    IMPORT_BATCHES ||--o{ TRADES : "imported"
```

### `accounts`

| Column | Type | Notes |
|---|---|---|
| `name`, `firm_name` | string | Firm optional |
| `type` | enum string | `demo` / `real` |
| `currency` | char(3) | Account currency |
| `balance` | decimal(40,10) | **Reference/risk balance** |
| `is_archived` | bool | Archives without deleting history |

`current_balance` is **derived**: `balance + SUM(net_pnl of closed trades)`. It is an accessor, not a second mutable number, so it cannot drift.

### `symbols`

| Column | Type | Notes |
|---|---|---|
| `name` | string(40), unique | Broker symbol, e.g. `XAUUSD` |
| `display_name` | string | e.g. Gold |
| `type` | enum | forex, metal, crypto, index, commodity, stock, other |
| `base_currency`, `quote_currency` | string | Used to compute PnL |
| `contract_size` | decimal(40,10) | Units of base per 1.00 lot |
| `point_size` | decimal(40,10), nullable | Display precision |
| `logo_path` | string, nullable | Public disk |
| `is_active` | bool | Inactive symbols are hidden from new trades |

### `trades`

Plan + cached aggregate result.

| Column | Type | Notes |
|---|---|---|
| `account_id`, `symbol_id` | FK | restrict on delete |
| `direction` | enum | buy / sell |
| `order_type` | enum | market, limit, stop, stop_limit |
| `status` | enum | planned, open, closed, cancelled, not_filled |
| `opened_at`, `closed_at` | datetime UTC, nullable | |
| `entry_price` | decimal(40,10) | |
| `initial_stop_loss`, `initial_take_profit` | decimal, nullable | Initial plan |
| `current_stop_loss`, `current_take_profit` | decimal, nullable | Latest management state |
| `lot_size` | decimal(40,10) | |
| `risk_amount`, `risk_percent` | decimal(40,10) / decimal(10,5) | Frozen at plan time |
| `planned_rr` | decimal(40,10), nullable | Initial reward/risk |
| `conversion_rate` | decimal(40,10) | Quote → account currency |
| `commission` | decimal(40,10) | Positive cost |
| `swap` | decimal(40,10) | Signed credit/charge |
| `gross_pnl`, `net_pnl`, `r_multiple` | decimal, nullable | Derived |
| `average_exit_price`, `exited_lots` | decimal, nullable / default 0 | Derived |
| `mae_price`, `mfe_price` | decimal, nullable | Manual chart extremes |
| `became_risk_free_at` | datetime UTC, nullable | Set when stop crosses entry |
| `notes` | text, nullable | |
| `source` | enum | manual / mt5_html |
| `external_id` | string, nullable | `position:{ticket}` or `order:{ticket}` |
| `import_batch_id` | FK, nullable | |
| soft deletes | | Accidental deletions remain recoverable |

Unique `(source, external_id)` makes MT5 imports idempotent.

### `trade_exits`

One row per partial or full close: `exited_at`, `price`, `lot_size`, `note`. Source of truth for the final result. Sum of lots drives the trade status.

### `trade_adjustments`

One row per stop/target change: `type` (`stop_loss_moved`, `take_profit_moved`), `occurred_at`, `from_price`, `to_price`, `note`. The original values remain on the trade.

### `tags` and `trade_tag`

Dynamic tag vocabulary. Tags are created on Enter from the trade form and can be renamed/deleted from the Tags page.

### `trade_attachments`

Private screenshot metadata: `disk`, `path`, `original_name`, `mime_type`, `size`, `sort_order`. Files are stored on the `local` disk and streamed through an authenticated route; a trade supports up to 8 images.

### `import_batches`

Audit envelope for statement imports: source, original filename, status, account, statement timezone, date range, counts, warnings and broker header metadata. `statement_timezone` is **source metadata**, not a user preference.

## Lifecycle

1. **Plan** — `entry_price`, initial SL/TP and lot size are recorded; risk is calculated from the account's reference balance and the symbol contract size.
2. **Open** — status `open`, `opened_at` set.
3. **Manage** — partial exits, stop/target moves and risk-free events are appended. The trade's `current_*` fields reflect the latest state; initial fields never change.
4. **Close** — when exits cover the full lot size, `RecalculateTradeResultAction` sets `closed_at`, status `closed`, gross/net PnL, average exit, exited lots and R.
5. **Analyse** — only `closed` trades enter the result analytics. Canceled/not-filled orders remain visible for discipline review.

## Why both initial and current values?

Taursa is designed to compare **the plan** with **the intervention**. `initial_stop_loss` is the denominator of R and the basis for risk. `current_stop_loss` and the adjustment timeline describe what actually happened. Moving a stop to break-even does not rewrite history.

## Daily notes

`daily_journals` stores (legacy table name, kept for data continuity) one row per local calendar date:

- `journal_date` — unique local date (`YYYY-MM-DD`).
- `pre_session_notes` — plan, bias, levels, news expectations.
- `post_session_notes` — review, discipline, lessons.
- `market_notes` — context and surprises.

The calendar groups positions by local **entry** date and realized P&L by local **close** date. The user's timezone is request-scoped, not stored.

## Emotions

`emotions` is a shared vocabulary (calm, confident, FOMO, greedy, fearful, revengeful, tired, …). `trade_emotions` links a trade to an emotion with a `phase`:

- `before` — recorded at entry;
- `after` — recorded after close.

The composite primary key is `(trade_id, emotion_id, phase)`. Emotions are deliberately separate from tags: tags remain free-form context/mistakes, while emotions are normalized and reportable.

## Economic events

`economic_events` stores high-impact scheduled events:

| Column | Notes |
|---|---|
| `source`, `external_id` | Unique pair; idempotent sync |
| `title`, `currency` | Event label and affected currency |
| `impact` | Currently only `high` is persisted |
| `scheduled_at` | UTC datetime |
| `actual`, `forecast`, `previous`, `unit` | Display values |
| `raw` | Provider payload for troubleshooting |

The table is filled by `news:sync` and read by the timeline. It is not part of the trading result calculation.
