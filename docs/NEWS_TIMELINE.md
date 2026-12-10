# News timeline

The timeline puts positions, trading sessions and scheduled high-impact economic events on one Chart.js chart. It is a **timing and context** view, not a price chart and not proof of causation.

## What is shown

- **Positions:** a horizontal bar from entry to exit; open positions end at the current time. Bars are green/red by net result and orange when there is no result yet.
- **Sessions:** Tokyo, London and New York bands, calculated from each city's local session hours and converted to UTC, then rendered in your browser timezone.
- **Events:** high-impact scheduled economic events as yellow triangles and vertical guide lines.
- **Event list:** title, currency, time, actual, forecast and previous values.
- Hover tooltips show position details and event details.

## Providers

The calendar is abstracted behind `EconomicCalendarProvider`, selected by `ECONOMIC_CALENDAR_DRIVER`:

| Driver | Status | Coverage | Notes |
|---|---|---|---|
| `forexfactory` | Default | Current week | Free JSON feed from `nfs.faireconomy.media`; no historical backfill |
| `finnhub` | Supported, currently unauthorized | Paid calendar API | The current Finnhub key returns HTTP 403 for `calendar/economic`; the driver is ready for a plan with access |

If you want historical high-impact events, use a paid provider (Finnhub calendar, Trading Economics, FMP, etc.) or switch to a provider adapter that supports historical ranges. The current free feed can only accumulate history from the point you start syncing it forward.

## Sync

- `./bin/journal news:sync` — fetch now.
- `./bin/journal news:sync --force` — bypass the 30-minute cache.
- `./bin/journal schedule:work` — run the scheduler; the calendar sync is scheduled every 30 minutes.
- Opening the timeline also refreshes a stale cache, but it never calls the provider more than once per 30 minutes.

Events are stored in UTC in `economic_events`. Only high-impact events are persisted. The sync action is idempotent by `source + external_id`.

## Interpreting the chart

The chart can show that a position was open across an event, or opened after one. It cannot know whether you were aware of the event or whether the event caused your stop/target. Use your notes and tags for intent (`news-aware`, `news-avoided`, etc.). The summary/time window is intentionally left to you and, later, the AI review agent.

## Limitations

- No price candles: the journal does not ingest market data.
- No historical backfill with the free Forex Factory feed.
- Session bands are standard city sessions; brokers may use different server-day definitions.
- The chart is an observation tool, not an attribution engine.
