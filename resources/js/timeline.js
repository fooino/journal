import Chart from 'chart.js/auto'

let timelineChart = null

function formatTimestamp(value) {
    return new Date(value).toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

function sessionBands(data) {
    return {
        id: 'journalSessions',
        beforeDatasetsDraw(chart) {
            const { ctx, chartArea, scales } = chart

            if (!chartArea || !scales.x) return

            for (const session of data.sessions || []) {
                const start = scales.x.getPixelForValue(session.start)
                const end = scales.x.getPixelForValue(session.end)
                const left = Math.max(chartArea.left, start)
                const right = Math.min(chartArea.right, end)

                if (right <= left) continue

                ctx.save()
                ctx.fillStyle = session.color
                ctx.fillRect(left, chartArea.top, right - left, chartArea.bottom - chartArea.top)
                ctx.restore()
            }

            const drawn = new Set()

            for (const session of data.sessions || []) {
                const start = scales.x.getPixelForValue(session.start)
                const end = scales.x.getPixelForValue(session.end)
                const left = Math.max(chartArea.left, start)
                const right = Math.min(chartArea.right, end)

                if (right - left < 34) continue

                const key = `${session.label}-${Math.floor(left / 120)}`
                if (drawn.has(key)) continue
                drawn.add(key)

                ctx.save()
                ctx.fillStyle = 'rgba(140,140,150,0.75)'
                ctx.font = '9px Inter, sans-serif'
                ctx.textAlign = 'left'
                ctx.fillText(session.label, left + 4, chartArea.top + 11)
                ctx.restore()
            }
        },
    }
}

function eventLines(data) {
    return {
        id: 'journalEvents',
        afterDatasetsDraw(chart) {
            const { ctx, chartArea, scales } = chart

            if (!chartArea || !scales.x) return

            for (const event of data.events || []) {
                const x = scales.x.getPixelForValue(event.time)

                if (x < chartArea.left || x > chartArea.right) continue

                ctx.save()
                ctx.strokeStyle = 'rgba(255, 214, 10, 0.25)'
                ctx.setLineDash([3, 4])
                ctx.lineWidth = 1
                ctx.beginPath()
                ctx.moveTo(x, chartArea.top)
                ctx.lineTo(x, chartArea.bottom)
                ctx.stroke()
                ctx.restore()
            }
        },
    }
}

function render(data) {
    const canvas = document.getElementById('timeline-canvas')

    if (!canvas || !data) return

    const positions = data.positions || []
    const events = data.events || []
    const labels = [...positions.map((position) => position.label), 'High-impact events']

    if (timelineChart) {
        timelineChart.destroy()
    }

    timelineChart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Positions',
                    data: [...positions.map((position) => [position.start, position.end]), null],
                    backgroundColor: [...positions.map((position) => position.color), 'transparent'],
                    borderColor: [...positions.map((position) => position.color), 'transparent'],
                    borderWidth: 1,
                    borderSkipped: false,
                    barThickness: 13,
                },
                {
                    type: 'scatter',
                    label: 'High-impact event',
                    data: events.map((event) => ({ x: event.time, y: 'High-impact events' })),
                    backgroundColor: '#ffd60a',
                    borderColor: '#08080a',
                    borderWidth: 1,
                    pointStyle: 'triangle',
                    rotation: 0,
                    radius: 5,
                    hoverRadius: 7,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            interaction: {
                mode: 'nearest',
                intersect: true,
            },
            scales: {
                x: {
                    type: 'linear',
                    min: data.range?.min,
                    max: data.range?.max,
                    grid: {
                        color: 'rgba(255,255,255,0.045)',
                    },
                    border: {
                        display: false,
                    },
                    ticks: {
                        color: '#5b5b64',
                        maxTicksLimit: 8,
                        callback: (value) => formatTimestamp(value),
                    },
                },
                y: {
                    type: 'category',
                    grid: {
                        display: false,
                    },
                    border: {
                        display: false,
                    },
                    ticks: {
                        color: '#8c8c96',
                        font: {
                            size: 10,
                        },
                    },
                },
            },
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    backgroundColor: '#15151a',
                    borderColor: '#35353e',
                    borderWidth: 1,
                    titleColor: '#f3f3f5',
                    bodyColor: '#8c8c96',
                    padding: 10,
                    callbacks: {
                        title: (items) => {
                            if (!items.length) return ''

                            const item = items[0]

                            if (item.datasetIndex === 1) {
                                return events[item.dataIndex]?.title ?? 'High-impact event'
                            }

                            const position = positions[item.dataIndex]

                            if (!position) return ''

                            return `${position.symbol} · ${position.side}`
                        },
                        label: (context) => {
                            if (context.datasetIndex === 1) {
                                const event = events[context.dataIndex]

                                if (!event) return ''

                                return [
                                    `${event.currency} · ${event.timeLabel}`,
                                    `Actual ${event.actual ?? '—'} / Forecast ${event.forecast ?? '—'}`,
                                    `Previous ${event.previous ?? '—'}`,
                                ]
                            }

                            const position = positions[context.dataIndex]

                            if (!position) return ''

                            return [
                                `${position.status}${position.open ? ' · live' : ''}`,
                                `${position.pnlLabel} ${position.currency}${position.rLabel ? ` · ${position.rLabel}R` : ''}`,
                                formatTimestamp(position.start),
                                '→',
                                position.open ? 'now' : formatTimestamp(position.end),
                            ]
                        },
                    },
                },
            },
        },
        plugins: [sessionBands(data), eventLines(data)],
    })
}

window.JournalTimeline = { render }
