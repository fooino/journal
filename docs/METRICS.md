# Metrics

All monetary values are in USD (the account currency is fixed). R metrics use the **initial** risk, not the current stop.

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

For each behavior, Taursa compares two groups:

| Behavior | With | Without |
|---|---|---|
| Stop management | at least one stop-loss move | untouched stop |
| Risk-free | stop crossed entry at least once | never risk-free |
| Partial exits | more than one exit row | exactly one exit row |

Each group reports trade count, net PnL, average R and win rate. This is evidence, not proof: sample size matters.

## Breakdowns

Performance is grouped by symbol, tag, direction, order type, weekday and local close hour. A trade can contribute to multiple tags; tag group counts can therefore exceed the number of trades. Groups are sorted by net PnL for review.

## Baseline comparison

The Analytics Overview compares the selected period with the immediately preceding period of the same length:

- no date filter — last 30 days vs the previous 30;
- a custom range — that range vs the preceding range of equal length;
- the baseline selector supports 30 or 90 days when no explicit range is chosen.

The table shows current, baseline and percentage change for net P&L, win rate, average R, profit factor, expectancy, trade count and max drawdown. A **low sample** badge appears when either side has fewer than 20 closed trades.

A baseline is not a target. It answers: “Is this week meaningfully different from my normal?” It reduces overreacting to ordinary variance.

## Risk bands

Risk bands use the fixed tiers agreed for the future position-score system:

| Band | Key |
|---|---|
| ≤ 0.25% | `0.25` |
| > 0.25% to 0.50% | `0.50` |
| > 0.50% to 0.75% | `0.75` |
| > 0.75% | `above` |
| no risk data | `none` |

Each band reports trade count, win rate, net P&L, average R and profit factor.

## Exit efficiency

Trades with a manually recorded MFE are plotted as **MFE R** versus **realized R**.

- Diagonal line = perfect exit at the favorable extreme.
- Below the diagonal = money left on the table.
- **Average capture** = `realized R ÷ MFE R × 100`.
- **Early exits** = trades with MFE ≥ 1R that still closed below +1R.
- **Left on table** = Σ `(MFE R − realized R)` over the plotted trades.

MT5 imports do not contain MFE/MAE, so those trades are excluded until you enter the excursions manually.

## Concentration

- **Net without top N** = total net P&L minus the N largest winning trades.
- **Largest winner share** = largest winner ÷ gross profit.
- **Top 5% share** = sum of the largest 5% of winners ÷ gross profit.
- **Trades for 50% / 80%** = how many winning trades are needed to accumulate 50% / 80% of gross profit.

High concentration means the result depends on a few decisions. It is a risk to understand, not automatically a mistake.

## Advanced metrics

- **Standard deviation (R):** dispersion of per-trade R around the mean.
- **Sortino:** mean R ÷ downside deviation of negative R values.
- **Sharpe:** mean R ÷ total standard deviation; treats upside and downside volatility the same.
- **Updraw:** average favorable excursion as a percentage of the distance to the planned target.
- **Drawdown:** average adverse excursion as a percentage of the distance to the initial stop.
- **R:R quality:** groups planned R:R into `<1`, `1–1.5`, `1.5–2`, `2–3`, `3+`; required win rate is `100 ÷ (1 + average planned R:R)`. Green/amber/red compares the required rate to the actual rate in that band.

These are per-trade statistics, not annualized.

## Monte Carlo

The simulator samples historical R multiples with replacement to build 400 possible equity paths over a horizon. It reports 5th/50th/95th percentile bands, median final R, 95th-percentile maximum drawdown and a final-R distribution. It is an illustrative risk lens, not a forecast. At least five R observations are required; a low-sample warning appears under 20.
