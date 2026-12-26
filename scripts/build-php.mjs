// Builds everything the runnable examples need into src/public/php/:
//   runner.js + assets/   PHP 8.4 compiled to WebAssembly (php-runner/, other PHP versions removed)
//   <package>.zip         vendor/ installed from Packagist at the package's latest tag, plus its examples/ at that tag
//   demo-<id>.zip         the demos of demos.json: scripts/php/demo-<id>/ over the package
//   sources.json          the example scripts as text, shown next to the Run buttons, and the output of the recorded ones
// "recorded" in runnable.json: the example is run here, at build time, and the page shows what it printed.
// For code the WebAssembly build cannot run: it has no Fibers, and mcp/sdk is built on them.
// Usage: node scripts/build-php.mjs [package ...]   with names, only those bundles are rebuilt and the runtime is kept
// Needs Composer: `composer` on PATH, or Docker (the composer:2 image) as a fallback.
import { execFile, execFileSync } from 'node:child_process'
import { cpSync, existsSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { dirname, join, relative } from 'node:path'
import { promisify } from 'node:util'
import { zipSync } from 'fflate'

const root = join(import.meta.dirname, '..')
const out = join(root, 'src', 'public', 'php')
const runnable = JSON.parse(readFileSync(join(root, 'src', '.vitepress', 'data', 'runnable.json'), 'utf8'))
const packages = JSON.parse(readFileSync(join(root, 'src', '.vitepress', 'data', 'packages.json'), 'utf8'))

// What an example needs beyond the package's own dependencies: its dev dependencies, by constraint.
const EXTRA = {
    'mcp-openapi': { 'nyholm/psr7': '^1.8', 'yiisoft/test-support': '^3.0' },
    'property-testing-openapi': { 'nyholm/psr7': '^1.8' },
    schema: { 'yiisoft/validator': '^2.6.2' },
}
const only = process.argv.slice(2)
const demos = JSON.parse(readFileSync(join(root, 'src', '.vitepress', 'data', 'demos.json'), 'utf8'))
const demoId = (slug) => (slug.startsWith('demo-') ? slug.slice(5) : null)
for (const slug of only) if (!runnable[slug] && !demos[demoId(slug)]) throw new Error(`${slug} is neither in runnable.json nor in demos.json`)

const hasComposer = (() => {
    try {
        execFileSync('composer', ['--version'], { stdio: 'ignore' })
        return true
    } catch {
        return false
    }
})()
const exec = promisify(execFile)
const cache = join(root, 'node_modules', '.cache', 'composer')
function composerOnce(cwd, args) {
    const options = { cwd, maxBuffer: 64 * 1024 * 1024 }
    if (hasComposer) return exec('composer', args, options)
    mkdirSync(cache, { recursive: true })
    const uid = `${process.getuid()}:${process.getgid()}`

    return exec('docker', ['run', '--rm', '-u', uid, '-e', 'HOME=/tmp', '-e', 'COMPOSER_HOME=/tmp/c', '-v', `${cache}:/tmp/c`, '-v', `${cwd}:/app`, '-w', '/app', 'composer:2', 'composer', ...args], options)
}
// Downloads from GitHub occasionally time out; a second attempt usually succeeds.
async function composer(cwd, args) {
    for (let attempt = 1; ; attempt++) {
        try {
            return await composerOnce(cwd, args)
        } catch (e) {
            if (attempt >= 3) throw e
            console.log(e.stderr)
            console.log(`composer failed (attempt ${attempt}), retrying`)
        }
    }
}
const hasPhp = (() => {
    try {
        return Number(execFileSync('php', ['-r', 'echo PHP_VERSION_ID;'], { encoding: 'utf8' })) >= 80300
    } catch {
        return false
    }
})()
async function record(dir, file) {
    const script = `examples/${file}`
    const { stdout } = hasPhp
        ? await exec('php', [script], { cwd: dir })
        : await exec('docker', ['run', '--rm', '-v', `${dir}:/app:ro`, '-w', '/app', 'composer:2', 'php', script])
    if (stdout.trim() === '') throw new Error(`${script} printed nothing`)

    return stdout
}
async function text(url) {
    let problem = ''
    for (const pause of [0, 2, 5, 15]) {
        await new Promise((resolve) => setTimeout(resolve, pause * 1000))
        try {
            const res = await fetch(url, { signal: AbortSignal.timeout(15_000) })
            if (res.ok) return await res.text()
            problem = `HTTP ${res.status}`
        } catch (e) {
            problem = String(e.cause ?? e)
        }
        if (problem === 'HTTP 404') break
    }
    throw new Error(`could not fetch ${url}: ${problem}`)
}
const walk = (dir) => readdirSync(dir).flatMap((n) => (statSync(join(dir, n)).isDirectory() ? walk(join(dir, n)) : [join(dir, n)]))

// 1. Runtime
if (only.length === 0) {
    const runner = join(root, 'php-runner')
    if (!existsSync(join(runner, 'node_modules'))) execFileSync('npm', ['ci', '--no-audit', '--no-fund'], { cwd: runner, stdio: 'inherit' })
    execFileSync('npm', ['run', 'build'], { cwd: runner, stdio: 'inherit' })
    rmSync(out, { recursive: true, force: true })
    cpSync(join(runner, 'dist'), out, { recursive: true })
    for (const f of readdirSync(join(out, 'assets'))) {
        const unused = (/^php_\d+_\d+.*\.wasm$/.test(f) && !f.startsWith('php_8_4')) || /\.(so|dat|data)$/.test(f)
        if (unused) rmSync(join(out, 'assets', f))
    }
}

// 2. One bundle per package
const sources = only.length ? JSON.parse(readFileSync(join(out, 'sources.json'), 'utf8')) : {}
async function bundle(slug) {
    const examples = runnable[slug]
    const pkg = packages.find((p) => p.slug === slug)
    const tag = pkg.releases[0].tag
    const dir = mkdtempSync(join(tmpdir(), `php-${slug}-`))
    writeFileSync(join(dir, 'composer.json'), JSON.stringify({ require: { [`rasuvaeff/${slug}`]: tag.replace(/^v/, ''), ...EXTRA[slug] }, config: { platform: { php: '8.4' } } }))
    await composer(dir, ['install', '--no-dev', '--no-interaction', '--no-progress', '--classmap-authoritative', '--ignore-platform-req=ext-*'])
    mkdirSync(join(dir, 'examples'))
    sources[slug] = {}
    const helpers = new Set()
    for (const { file } of examples) {
        const code = await text(`https://raw.githubusercontent.com/rasuvaeff/${slug}/${tag}/examples/${file}`)
        mkdirSync(dirname(join(dir, 'examples', file)), { recursive: true })
        writeFileSync(join(dir, 'examples', file), code)
        sources[slug][file] = code
        // Helpers the example pulls in from its own directory, such as understudy's _check.php.
        for (const m of code.matchAll(/__DIR__\s*\.\s*'\/([\w.-]+\.php)'/g)) helpers.add(m[1])
    }
    for (const helper of helpers) {
        if (existsSync(join(dir, 'examples', helper))) continue
        writeFileSync(join(dir, 'examples', helper), await text(`https://raw.githubusercontent.com/rasuvaeff/${slug}/${tag}/examples/${helper}`))
    }
    if (slug === 'property-testing-core') {
        writeFileSync(join(dir, 'examples', 'readme-sample.php'), readFileSync(join(root, 'scripts', 'php', 'readme-sample.php')))
    }
    const recorded = {}
    for (const { file, recorded: atBuild } of examples) if (atBuild) recorded[file] = await record(dir, file)
    sources[slug].__recorded = recorded
    sources[slug].__tag = tag
    if (examples.every((e) => e.recorded)) {
        rmSync(join(out, `${slug}.zip`), { force: true })
        rmSync(dir, { recursive: true, force: true })
        console.log(`${slug} ${tag}: ${examples.length} examples, output recorded`)

        return
    }
    const files = {}
    for (const f of walk(dir)) {
        const rel = relative(dir, f)
        if (rel.startsWith('vendor/') || rel.startsWith('examples/')) files[rel] = new Uint8Array(readFileSync(f))
    }
    writeFileSync(join(out, `${slug}.zip`), zipSync(files, { level: 9 }))
    rmSync(dir, { recursive: true, force: true })
    console.log(`${slug} ${tag}: ${examples.length} examples, ${Object.keys(files).length} files`)
}
// 3. The demos (theme/ProblemDemo.vue): two shops, the same trouble, with a package and without it. The page states the
// outcome before anyone presses the button, so the build runs the same scripts and refuses a different one.
async function bundleDemo(id) {
    const demo = demos[id]
    const slug = `demo-${id}`
    const tag = packages.find((p) => p.slug === demo.package).releases[0].tag
    const dir = mkdtempSync(join(tmpdir(), `php-${slug}-`))
    writeFileSync(join(dir, 'composer.json'), JSON.stringify({ require: { [`rasuvaeff/${demo.package}`]: tag.replace(/^v/, ''), ...demo.extra }, config: { platform: { php: '8.4' } } }))
    await composer(dir, ['install', '--no-dev', '--no-interaction', '--no-progress', '--classmap-authoritative', '--ignore-platform-req=ext-*'])
    cpSync(join(root, 'scripts', 'php', slug), dir, { recursive: true })
    const scripts = ['setup', ...['without', 'with'].flatMap((shop) => demo.steps.map((step) => `${shop}-${step}`))]
    const steps = scripts.map((script) => `php ${script}.php >&2`).join(' && ') + ' && php state.php'
    const { stdout } = hasPhp
        ? await exec('sh', ['-c', steps], { cwd: dir })
        : await exec('docker', ['run', '--rm', '-v', `${dir}:/app:ro`, '-w', '/app', 'composer:2', 'sh', '-c', steps])
    if (stdout.trim() !== JSON.stringify(demo.outcome)) throw new Error(`${slug}: demos.json promises ${JSON.stringify(demo.outcome)}, PHP says ${stdout}`)
    sources[slug] = { __tag: tag }
    const files = {}
    for (const f of walk(dir)) {
        const rel = relative(dir, f)
        if (rel.startsWith('vendor/') || !rel.includes('/')) files[rel] = new Uint8Array(readFileSync(f))
        if (!rel.includes('/') && rel.endsWith('.php')) sources[slug][rel] = readFileSync(f, 'utf8')
    }
    writeFileSync(join(out, `${slug}.zip`), zipSync(files, { level: 9 }))
    rmSync(dir, { recursive: true, force: true })
    console.log(`${slug} (${demo.package} ${tag}): outcome as promised`)
}
const queue = [...Object.keys(runnable), ...Object.keys(demos).map((id) => `demo-${id}`)].filter((slug) => only.length === 0 || only.includes(slug))
await Promise.all(Array.from({ length: 4 }, async () => {
    while (queue.length) {
        const next = queue.shift()
        await (runnable[next] ? bundle(next) : bundleDemo(demoId(next)))
    }
}))
writeFileSync(join(out, 'sources.json'), JSON.stringify(sources))
const size = walk(out).reduce((sum, f) => sum + statSync(f).size, 0)
console.log(`php: ${(size / 1e6).toFixed(1)} MB in ${relative(root, out)}`)
