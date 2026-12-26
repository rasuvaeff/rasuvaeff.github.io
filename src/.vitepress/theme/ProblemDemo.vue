<script setup lang="ts">
// Two shops, the same trouble. Every step is a separate PHP run, so a "crash" is a process that ended and a restart is a
// new one over the same database file. The outcome shown before the first press is checked by scripts/build-php.mjs.
import { withBase } from 'vitepress'
import { onMounted, reactive, ref } from 'vue'
import { renderAnnotatedPhp } from '../annotated'
import data from '../data/demos.json'
import { DEMOS, type Outcome } from './demos'
import { useLocale } from './i18n'
import { runExample } from './php'

type Shop = 'without' | 'with'
const props = defineProps<{ id: string }>()
const { ru } = useLocale()
const t = (en: string, rus: string) => (ru.value ? rus : en)
const tt = (text: [string, string]) => t(...text)
const SHOPS: Shop[] = ['without', 'with']
const pkg = `demo-${props.id}`
const text = DEMOS[props.id]
const { steps, outcome } = (data as Record<string, { steps: string[]; outcome: Record<Shop, Outcome> }>)[props.id]

const phase = ref<'promise' | 'loading' | 'between' | 'done'>('promise')
const step = ref(0)
const running = ref(false)
const failed = ref('')
const printed = reactive<Record<Shop, string[]>>({ without: [], with: [] })
const state = ref(outcome)
const sources = ref<Record<string, string>>({})

onMounted(async () => {
    try {
        sources.value = (await (await fetch(withBase('/php/sources.json'))).json())[pkg] ?? {}
    } catch {
        sources.value = {}
    }
})

async function php(script: string): Promise<string> {
    const r = await runExample(pkg, `${script}.php`)
    if (r.exitCode !== 0 || r.errors) throw new Error(r.errors || r.text)

    return r.text.trim()
}
async function run(): Promise<void> {
    running.value = true
    failed.value = ''
    printed.without = []
    printed.with = []
    phase.value = 'loading'
    try {
        await php('setup')
        for (const [i, name] of steps.entries()) {
            for (const s of SHOPS) printed[s].push(await php(`${s}-${name}`))
            if (i < steps.length - 1) {
                step.value = i
                phase.value = 'between'
                await new Promise((resolve) => setTimeout(resolve, 2200))
            }
        }
        state.value = JSON.parse(await php('state'))
        phase.value = 'done'
    } catch (e) {
        failed.value = String(e)
        state.value = outcome
        phase.value = 'promise'
    } finally {
        running.value = false
    }
}

const ended = () => phase.value === 'promise' || phase.value === 'done'
const verdict = (good: ((o: Outcome) => boolean) | null, s: Shop) => (!ended() || !good ? '' : good(state.value[s]) ? 'good' : 'bad')
const status = () => {
    if (phase.value === 'loading') return t('Your browser is loading PHP…', 'Браузер загружает PHP…')
    if (phase.value === 'between') return tt(text.between[step.value].status)
    if (phase.value === 'done') return tt(text.done)

    return t('This is how it ends. Press the button to check it on real PHP.', 'Вот чем всё закончится. Нажмите кнопку, чтобы проверить на настоящем PHP.')
}
const output = (s: Shop) => printed[s].map((out, i) => (text.between[i] && phase.value !== 'loading' ? `${out}\n--- ${tt(text.between[i].mark)} ---` : out)).join('\n')
const code = (file: string) => renderAnnotatedPhp((sources.value[file] ?? '').replace(/^[\s\S]*?bootstrap\.php';\n+/, '').trimEnd())
</script>

<template>
  <div class="crash" :class="phase">
    <button type="button" class="run-btn" :disabled="running" @click="run">{{ running ? t('Running…', 'Идёт…') : tt(phase === 'done' ? text.again : text.button) }}</button>
    <p class="crash-status" role="status" aria-live="polite">{{ status() }}</p>
    <p v-if="failed" class="crash-status bad">{{ t('PHP did not run: ', 'PHP не запустился: ') }}{{ failed }}</p>

    <div class="crash-shops">
      <section v-for="s in SHOPS" :key="s">
        <h3>{{ tt(text[s]) }}</h3>
        <dl>
          <template v-for="row in text.rows" :key="row.label[0]">
            <dt>{{ tt(row.label) }}</dt>
            <dd :class="verdict(row.good, s)">{{ ended() ? tt(row.value(state[s])) : '…' }}</dd>
          </template>
        </dl>
        <template v-if="printed[s].length">
          <p class="run-label">{{ t('What PHP printed:', 'Что напечатал PHP:') }}</p>
          <pre class="run-out">{{ output(s) }}</pre>
        </template>
      </section>
    </div>

    <details v-if="Object.keys(sources).length">
      <summary>{{ t('Show the code', 'Показать код') }}</summary>
      <template v-for="s in SHOPS" :key="s">
        <template v-for="(label, name) in text.code" :key="name">
          <p class="run-label">{{ tt(text[s]) }}. {{ tt(label) }}</p>
          <div class="run-code" v-html="code(`${s}-${name}.php`)" />
        </template>
      </template>
    </details>
  </div>
</template>
