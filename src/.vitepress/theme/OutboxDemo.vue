<script setup lang="ts">
// Two shops, one crash. Every step is a separate PHP run over a database file, so the "crash" is a process that ended
// and the restart is a new one. The outcome shown before the first press is checked by scripts/build-php.mjs.
import { withBase } from 'vitepress'
import { onMounted, reactive, ref } from 'vue'
import { renderAnnotatedPhp } from '../annotated'
import { useLocale } from './i18n'
import { runExample } from './php'

type Shop = 'without' | 'with'
type Phase = 'promise' | 'loading' | 'saved' | 'crashed' | 'done'
const { ru } = useLocale()
const t = (en: string, rus: string) => (ru.value ? rus : en)
const PKG = 'outbox-demo'
const SHOPS: Shop[] = ['without', 'with']
const phase = ref<Phase>('promise')
const running = ref(false)
const failed = ref('')
const printed = reactive<Record<Shop, string[]>>({ without: [], with: [] })
const state = ref<Record<Shop, { orders: number; letters: number }>>({ without: { orders: 1, letters: 0 }, with: { orders: 1, letters: 1 } })
const sources = ref<Record<string, string>>({})

onMounted(async () => {
    try {
        sources.value = (await (await fetch(withBase('/php/sources.json'))).json())[PKG] ?? {}
    } catch {
        sources.value = {}
    }
})

const pause = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms))
async function php(script: string): Promise<string> {
    const r = await runExample(PKG, `${script}.php`)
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
        for (const s of SHOPS) printed[s].push(await php(`${s}-order`))
        phase.value = 'saved'
        await pause(1100)
        phase.value = 'crashed'
        await pause(1300)
        for (const s of SHOPS) printed[s].push(await php(`${s}-restart`))
        state.value = JSON.parse(await php('state'))
        phase.value = 'done'
    } catch (e) {
        failed.value = String(e)
        phase.value = 'promise'
    } finally {
        running.value = false
    }
}

const ended = () => phase.value === 'promise' || phase.value === 'done'
const letter = (s: Shop) => {
    if (phase.value === 'loading') return '…'
    if (!ended()) return s === 'with' ? t('written down, not sent yet', 'записано, ещё не отправлено') : t('not sent yet', 'ещё не отправлено')

    return state.value[s].letters > 0 ? t('sent after the restart', 'отправлено после перезапуска') : t('lost for good', 'потеряно навсегда')
}
const status = () =>
    ({
        promise: t('This is how it ends. Press the button to check it on real PHP.', 'Вот чем всё закончится. Нажмите кнопку, чтобы проверить на настоящем PHP.'),
        loading: t('Your browser is loading PHP…', 'Браузер загружает PHP…'),
        saved: t('The customer has paid. Both shops saved the order.', 'Клиент заплатил. Оба магазина сохранили заказ.'),
        crashed: t('The server went down before the letter was sent.', 'Сервер упал раньше, чем ушло письмо.'),
        done: t('The server is back. This is what the two databases hold.', 'Сервер снова работает. Вот что лежит в двух базах.'),
    })[phase.value]
const code = (file: string) => renderAnnotatedPhp((sources.value[file] ?? '').replace(/^[\s\S]*?bootstrap\.php';\n+/, '').trimEnd())
</script>

<template>
  <div class="crash" :class="phase">
    <button type="button" class="run-btn" :disabled="running" @click="run">{{ running ? t('Running…', 'Идёт…') : phase === 'done' ? t('Crash it again', 'Уронить ещё раз') : t('Place an order and crash the server', 'Оформить заказ и уронить сервер') }}</button>
    <p class="crash-status" role="status" aria-live="polite">{{ status() }}</p>
    <p v-if="failed" class="crash-status bad">{{ t('PHP did not run: ', 'PHP не запустился: ') }}{{ failed }}</p>

    <div class="crash-shops">
      <section v-for="s in SHOPS" :key="s">
        <h3>{{ s === 'with' ? t('With outbox', 'С outbox') : t('Without outbox', 'Без outbox') }}</h3>
        <dl>
          <dt>{{ t('Order', 'Заказ') }}</dt>
          <dd>{{ phase === 'loading' ? '…' : t('saved', 'сохранён') }}</dd>
          <dt>{{ t('Letter to the customer', 'Письмо клиенту') }}</dt>
          <dd :class="{ bad: ended() && state[s].letters === 0, good: ended() && state[s].letters > 0 }">{{ letter(s) }}</dd>
        </dl>
        <template v-if="printed[s].length">
          <p class="run-label">{{ t('What PHP printed:', 'Что напечатал PHP:') }}</p>
          <pre class="run-out">{{ printed[s].join(phase === 'saved' || phase === 'loading' ? '\n' : t('\n--- server down ---\n', '\n--- сервер упал ---\n')) }}<template v-if="phase === 'crashed'">{{ t('\n--- server down ---', '\n--- сервер упал ---') }}</template></pre>
        </template>
      </section>
    </div>

    <details v-if="sources['with-order.php']">
      <summary>{{ t('Show the code', 'Показать код') }}</summary>
      <template v-for="s in SHOPS" :key="s">
        <p class="run-label">{{ s === 'with' ? t('With outbox: the order', 'С outbox: заказ') : t('Without outbox: the order', 'Без outbox: заказ') }}</p>
        <div class="run-code" v-html="code(`${s}-order.php`)" />
        <p class="run-label">{{ t('After the restart', 'После перезапуска') }}</p>
        <div class="run-code" v-html="code(`${s}-restart.php`)" />
      </template>
    </details>
  </div>
</template>
