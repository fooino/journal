# MetaTrader 5 HTML import

## Export from MT5

1. Open the **History** tab in the MT5 terminal.
2. Right-click inside history and choose the date range.
3. Right-click again → **Report** → **HTML**.
4. Save the `.html` file.

The journal accepts **HTML only**. CSV, Excel and live broker sync are out of scope for 0.1.

## What the parser reads

An MT5 trade history report is one large table with sections: **Positions**, **Orders**, **Deals**, **Summary**, and sometimes **Working Orders**.

- **Positions** is the primary source. Each row is a closed position with open/close times, ticket, symbol, direction, volume, entry price, close price, final S/L, final T/P, commission, swap and broker profit.
- **Orders** is used for:
  - the **original** stop loss / take profit from the filled entry order (matched by ticket);
  - canceled, expired or rejected orders (optional).
- **Deals** is intentionally ignored: it is deal-level execution noise for this journal version, while Positions already gives the final position result.

### Mapping

| MT5 report | Journal |
|---|---|
| Positions row | one closed trade + one full exit |
| Position ticket | `external_id = position:{ticket}` |
| Entry order S/L, T/P | initial stop/target |
| Position S/L, T/P | current/final stop/target |
| Position close time/price | exit time/price and `closed_at` |
| Position volume | lot size and exit lot size |
| Commission / swap / profit | commission cost / signed swap / computed gross PnL |
| Canceled/expired order | unfilled trade (`cancelled` or `not_filled`), `external_id = order:{ticket}` |

Symbol names are normalized for matching: punctuation and suffixes are ignored, so `BTCUSD!` maps to the journal symbol `BTCUSD`. If a symbol does not exist, the row is skipped with a warning; add the symbol first and import again.

## Statement timezone

MT5 report timestamps are **broker server time**, not necessarily UTC and not necessarily your browser timezone. Before importing, choose the statement timezone in the preview step.

The preview shows the converted UTC range so you can verify the choice. The original statement timezone is stored on `import_batches` as source metadata; the user's display timezone is never stored.

## Idempotency and duplicates

`trades.external_id` + `trades.source` is unique. Re-importing the same statement skips existing tickets and reports them as duplicates. This makes it safe to re-run after adding symbols or after an interrupted import.

## Current limitations

- Partial exits inside a position are represented by one exit at the position's close price/volume, not by the individual out-deals. A later version can reconstruct deal legs.
- MAE/MFE are not available in the MT5 report; enter them manually if you have them from the chart.
- The broker's reported profit may differ by a cent from the journal calculation due to rounding or contract-size assumptions. The journal computes from price, volume and contract size; if you see a meaningful difference, verify the symbol's contract size.
- Non-account-quoted symbols need a conversion rate. The importer assumes 1 and warns. You can correct the trade after import.
- Original SL/TP is only as good as the entry order in the report. If no matching order exists, the position's final S/L and T/P are used as the plan and a warning may be appropriate.
- No live synchronization and no Expert Advisor bridge in this version.

## Privacy

The uploaded statement contains account information. It is not committed to git. The app stores trade data in your local MySQL database; screenshot files stay on the private local disk. Add a backup routine before relying on the journal as your only record.
