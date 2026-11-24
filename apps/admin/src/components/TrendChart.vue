<!--
  A line (or bar) chart of values per day, in the theme's colours. Chart.js draws on a canvas: no inline style or HTML
  that the Content-Security-Policy would refuse.
-->
<script setup lang="ts">
import { computed } from 'vue'
import {
  BarElement,
  CategoryScale,
  Chart,
  Filler,
  LinearScale,
  LineElement,
  PointElement,
  Tooltip,
  type ChartData,
  type ChartOptions,
} from 'chart.js'
import { Bar, Line } from 'vue-chartjs'
import { useTokens } from '@/composables/useTokens'

Chart.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, Filler, Tooltip)

export interface Series {
  label: string
  values: number[]
  tone?: 'primary' | 'pit'
}

const props = withDefaults(
  defineProps<{ labels: string[]; series: Series[]; kind?: 'line' | 'bar'; label: string }>(),
  {
    kind: 'line',
  },
)
const t = useTokens()

/** "#2e6a3b" at an opacity, for the soft fill under a line (a canvas does not understand color-mix). */
function alpha(hex: string, a: number): string {
  const m = /^#([0-9a-f]{6})$/i.exec(hex)
  if (!m) return hex
  const n = parseInt(m[1]!, 16)
  return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${a})`
}

const data = computed<ChartData<'line' | 'bar'>>(() => ({
  labels: props.labels,
  datasets: props.series.map((s) => {
    const colour = s.tone === 'pit' ? t.value.pit : t.value.primary
    return {
      label: s.label,
      data: s.values,
      borderColor: colour,
      backgroundColor: props.kind === 'bar' ? colour : alpha(colour, 0.12),
      fill: props.kind === 'line' && props.series.length === 1,
      tension: 0.3,
      borderWidth: 2,
      pointRadius: 0,
      pointHoverRadius: 4,
      borderRadius: 6,
      maxBarThickness: 18,
    }
  }),
}))

const options = computed<ChartOptions<'line' | 'bar'>>(() => ({
  responsive: true,
  maintainAspectRatio: false,
  animation: false,
  interaction: { mode: 'index', intersect: false },
  plugins: {
    legend: {
      display: props.series.length > 1,
      align: 'end',
      labels: {
        color: t.value.soft,
        usePointStyle: true,
        pointStyle: 'circle',
        boxWidth: 8,
        boxHeight: 8,
        font: { family: t.value.fontBody },
      },
    },
    tooltip: {
      backgroundColor: t.value.ink,
      titleColor: t.value.surface,
      bodyColor: t.value.surface,
      padding: 10,
      cornerRadius: 10,
      displayColors: props.series.length > 1,
    },
  },
  scales: {
    x: {
      grid: { display: false },
      border: { color: t.value.line },
      ticks: { color: t.value.soft, maxTicksLimit: 8, maxRotation: 0, font: { family: t.value.fontBody } },
    },
    y: {
      beginAtZero: true,
      grid: { color: t.value.line },
      border: { display: false },
      ticks: { color: t.value.soft, precision: 0, maxTicksLimit: 5, font: { family: t.value.fontBody } },
    },
  },
}))
</script>

<template>
  <div class="mp-chart" role="img" :aria-label="label">
    <Bar v-if="kind === 'bar'" :data="data as ChartData<'bar'>" :options="options as ChartOptions<'bar'>" />
    <Line v-else :data="data as ChartData<'line'>" :options="options as ChartOptions<'line'>" />
  </div>
</template>
