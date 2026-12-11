<?php

declare(strict_types=1);

namespace App\View\Components\Ui;

use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Fooino\Core\Facades\Date;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Time extends Component
{
    public function __construct(
        public readonly ?DateTimeInterface $value = null,
        public readonly bool $showDate = true,
        public readonly string $align = 'left',
    ) {}

    /**
     * Render a local timestamp with a UTC and calendar-aware popover.
     */
    public function render(): View
    {
        if ($this->value === null) {
            return view(view: 'components.ui.time', data: [
                'iso'      => null,
                'label'    => null,
                'utc'      => null,
                'local'    => null,
                'jalali'   => null,
                'timezone' => null,
                'align'    => $this->align,
            ]);
        }

        $utc = CarbonImmutable::createFromInterface($this->value)->utc();
        $timezone = app(TimezoneContext::class)->get();
        $local = $utc->setTimezone($timezone);

        return view(view: 'components.ui.time', data: [
            'iso'    => $utc->toIso8601String(),
            'label'  => $this->showDate ? $local->format('M j, Y · H:i') : $local->format('H:i'),
            'utc'    => $utc->format('Y-m-d H:i:s') . ' UTC',
            'local'  => $local->format('Y-m-d H:i:s P'),
            'jalali' => Date::convert(
                date: $utc->format('Y-m-d H:i:s'),
                format: 'Y-m-d H:i:s',
                from: 'UTC',
                to: $timezone,
                fallback: '—',
            ),
            'timezone' => $timezone,
            'align'    => $this->align,
        ]);
    }
}
