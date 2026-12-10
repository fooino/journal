# Metrics

All monetary values are in the account currency. R metrics use the **initial** risk, not the current stop.

## Risk

- **Risk per unit** = `|entry_price − initial_stop_loss|`
- **Risk amount** = `risk_per_unit × contract_size × lot_size × conversion_rate`
- **Risk percent** = `risk_amount ÷ account.balance × 100`
- **Planned reward/risk** = `|initial_take_profit − entry_price| ÷ |entry_price − initial_stop_loss|`

`account.balance` is the reference balance, as requested. Current equity is not used as the risk denominator, so historical risk percentages do not drift when the account grows or shrinks.

## Result

For each exit:

```text
leg = (exit_price − entry_price) × direction_sign × contract_size × lot_size × conversion_rate
direction_sign = +1 for buy, −1 for sell
```

- **Gross PnL** = sum of all exit legs
- **Net PnL** = `gross_pnl − commission + swap`
- **Average exit price** = `Σ(exit_price × exit_lots) ÷ Σ(exit_lots)`
- **R multiple** = `net_pnl ÷ initial_risk_amount`

`commission` is stored as a positive cost. `swap` is signed: positive credit, negative charge.

## Excursions

`MAE` (maximum adverse excursion) and `MFE` (maximum favorable excursion) are entered as chart prices. They are converted to signed R values:

```text
signed move = (price − entry) × direction_sign
R value      = signed move ÷ |entry − initial_stop_loss|
```

MAE is typically negative; MFE positive. The dashboard shows averages across trades with values.

## Summary statistics

- **Wins / losses / breakevens** — net PnL > 0, < 0, = 0.
- **Win rate** = `wins ÷ total_closed × 100`.
- **Gross profit** = sum of positive net results.
- **Gross loss** = sum of absolute negative net results.
- **Profit factor** = `gross_profit ÷ gross_loss`; undefined (`—`) when there are no losses.
- **Average win** = `gross_profit ÷ wins`; **average loss** = `gross_loss ÷ losses`.
- **Payoff ratio** = `average_win ÷ average_loss`.
- **Expectancy** = `net_pnl ÷ total_closed` (currency per trade); average R is also shown.
- **Equity curve** = `starting_balance + cumulative net PnL`, ordered by close time.
- **Drawdown** = peak equity minus current equity. **Max drawdown %** = largest `drawdown ÷ peak × 100`.
- **Streaks** = consecutive wins/losses; breakeven resets the streak.
- **Hold time** = `closed_at − opened_at`, averaged.

## Management analysis

For each behavior, the journal compares two groups:

| Behavior | With | Without |
|---|---|---|
| Stop management | at least one stop-loss move | untouched stop |
| Risk-free | stop crossed entry at least once | never risk-free |
| Partial exits | more than one exit row | exactly one exit row |

Each group reports trade count, net PnL, average R and win rate. This is evidence, not proof: sample size matters.

## Breakdowns

Performance is grouped by symbol, tag, direction, order type, weekday and local close hour. A trade can contribute to multiple tags; tag group counts can therefore exceed the number of trades. Groups are sorted by net PnL for review.
