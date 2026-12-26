---
layout: page
title: Resume
description: "Victor Razuvaev, senior backend engineer. The core of an ad network with up to 150 million requests a day, legacy migrations, reliable event delivery."
---

<article class="cv">
  <header class="cv-top">
    <div>
      <p class="kicker">Resume · Senior backend</p>
      <h1>Victor Razuvaev</h1>
      <p class="role">More than 15 years of PHP. For ten of them I built the core of an advertising network: ad selection, impressions and clicks, at up to 150 million requests a day. I design backends where a failure costs money or data. I use AI agents in development and answer for the architecture, the checks and the release myself.</p>
    </div>
    <p class="cv-contact">
      <a href="https://github.com/rasuvaeff">github.com/rasuvaeff</a><br>
      <a href="https://t.me/rasuvaeff">t.me/rasuvaeff</a><br>
      <a href="mailto:rasuvaeff@gmail.com">rasuvaeff@gmail.com</a><br>
      <a href="/">rasuvaeff.github.io</a><br>
      <a class="no-print" href="/resume-en.pdf" download="victor-razuvaev-resume-en.pdf">Download PDF</a>
    </p>
  </header>

  <h2 id="experience">Experience</h2>
  <div class="job">
    <h3>Backend engineer, a social media company</h3>
    <p class="period">February 2025 — present</p>
    <p>A new platform for working with creators (Yii3, PHP 8.5) and live SaaS tools for social networks (Yii2, PHP 8.3).</p>
    <ul>
      <li><strong>Creator catalogue.</strong> Search, filters, a profile card and contacts revealed within a subscription quota, with legal requirements in mind.</li>
      <li><strong>Access for AI assistants.</strong> The catalogue is open to a customer's agents over MCP with a personal key. Quotas and contact masking are the same as on the site, and key events go to a security journal.</li>
      <li><strong>Analytics that loses no events.</strong> Events reach ClickHouse through a transactional outbox.</li>
      <li><strong>A codebase that can be changed.</strong> About 300,000 lines of code and tests in 21 layers; Deptrac checks the boundaries between them.</li>
      <li><strong>Support for the Yii2 SaaS.</strong> Fixes, new features and less technical debt in a large inherited project.</li>
    </ul>
  </div>
  <div class="job">
    <h3>Backend engineer, <a href="https://buymedia.biz">buymedia.biz</a> advertising network</h3>
    <p class="period">April 2014 — July 2024</p>
    <p>The network connects its own advertisers with publishers; RTB is an additional channel. Up to 150 million ad requests a day, about 100 million of them matched with an ad. 110 countries, more than 2,000 sites.</p>
    <ul>
      <li><strong>Ad serving core.</strong> Built and maintained the whole chain: choosing the ad, showing it, counting impressions and clicks.</li>
      <li><strong>Customer accounts and admin panel.</strong> Built the account areas and the network's internal admin panel together with one other developer.</li>
      <li><strong>Ad formats.</strong> Preroll, popunder/clickunder and in-page push, from development to maintenance.</li>
      <li><strong>RTB.</strong> Integrated external networks for buying and selling traffic.</li>
      <li><strong>Data under load.</strong> MySQL for operations, ClickHouse for statistics, Redis and Memcached to take load off the database.</li>
    </ul>
  </div>
  <div class="job">
    <h3>Before 2014</h3>
    <p>The official website of a football club, online shops, a website for a real-estate agency.</p>
  </div>

  <h2 id="projects">Own product: <a href="https://cska.in">cska.in</a></h2>
  <p>A fan community that has been online since 2003. I moved it from an old CodeIgniter to Yii3 and PHP 8.5 on my own and run it in production. <a href="/cases/cska-in">Case study: how the move went</a>.</p>
  <ul class="facts">
    <li><strong>A move without losing history.</strong> More than 470,000 guestbook messages, matches, statistics and private messages. Totals were checked against the old database, profile and message numbers are unchanged, and addresses of the main sections lead to the new ones.</li>
    <li><strong>Releases without downtime.</strong> Copies of the application are replaced one by one; if a new one fails its check, the old one keeps working.</li>
    <li><strong>Nothing is lost or duplicated.</strong> Letters and video processing are recorded in one transaction with the data, and sending a form twice does not create a duplicate.</li>
    <li><strong>PHP without a start on every request.</strong> The application stays in memory between requests; a separate check makes sure one visitor's data never reaches another.</li>
    <li><strong>Fast search and quality that can be checked.</strong> 35 ms instead of 283 ms across the whole guestbook. More than 5,300 tests catch 96% of deliberately introduced bugs.</li>
  </ul>

  <h2 id="open-source">Open source: the problems it solves</h2>
  <p>See for yourself in half a minute: <a href="/demo/double-pay">the customer pressed “Pay” twice</a>, and you see how much is charged with the package and without it. On real PHP, right in the browser.</p>
  <ul class="facts">
    <li><strong>An event or a letter is lost in a crash.</strong> <a href="/packages/outbox">outbox</a> records it together with the data and sends it with retries.</li>
    <li><strong>A repeated request creates a duplicate or a second charge.</strong> <a href="/packages/idempotency">idempotency</a> runs the same request once.</li>
    <li><strong>A user's link opens the way into the internal network.</strong> <a href="/packages/pinned-http-client">pinned-http-client</a> checks every address.</li>
    <li><strong>Giving an AI agent access to a system is risky.</strong> <a href="/packages/mcp">mcp</a> limits calls and which operations are visible; there are integrations for <a href="/packages/laravel-mcp">Laravel</a> and <a href="/packages/symfony-mcp">Symfony</a>.</li>
    <li><strong>Ordinary tests miss rare failures.</strong> <a href="/packages/property-testing-core">property-testing</a> runs code on hundreds of random inputs and reduces a failure to a simple example.</li>
    <li><strong>Contributions to other projects.</strong> Fixed migration discovery in <a href="https://github.com/yiisoft/db-migration/pull/350">yiisoft/db-migration</a>: the command reported success without creating any tables. A PR to <a href="https://github.com/yiisoft/yii-runner-rapira/pull/7">yiisoft/yii-runner-rapira</a> was accepted.</li>
  </ul>
  <p>There are more than 100 libraries on Packagist, and the <a href="/packages">catalogue</a> names the problem each one solves.</p>

  <h2 id="how">How I work with AI</h2>
  <ul class="facts">
    <li><strong>The agent writes, I answer for it.</strong> It works by my rules and passes automatic checks; it does not merge or release without my command. <a href="https://github.com/rasuvaeff/php-package-toolkit">The rules and tools are open</a>.</li>
    <li><strong>I check the checks too.</strong> I found that the test quality metric was inflated: only 4 packages of 75 really met their own threshold. The thresholds stayed, and the tests had to improve.</li>
  </ul>

  <h2 id="stack">Stack</h2>
  <div>
    <div class="stack-row"><b>Core</b><ul class="stack-group"><li>PHP 8.3–8.5</li><li>Yii3</li><li>Yii2</li><li>SQL</li><li>PSR</li></ul></div>
    <div class="stack-row"><b>Data</b><ul class="stack-group"><li>MySQL</li><li>PostgreSQL</li><li>ClickHouse</li><li>Redis</li><li>Memcached</li></ul></div>
    <div class="stack-row"><b>Events</b><ul class="stack-group"><li>Temporal</li><li>Queues</li><li>Transactional outbox</li><li>Centrifugo</li><li>Webhooks</li></ul></div>
    <div class="stack-row"><b>Operations</b><ul class="stack-group"><li>Docker</li><li>Linux</li><li>Nginx</li><li>GitHub Actions</li><li>OpenTelemetry</li><li>Prometheus</li><li>Grafana</li></ul></div>
    <div class="stack-row"><b>Quality</b><ul class="stack-group"><li>Psalm</li><li>Deptrac</li><li>Rector</li><li>Infection</li><li>PHPUnit</li><li>Testo</li><li>Codeception</li></ul></div>
    <div class="stack-row"><b>AI</b><ul class="stack-group"><li>Model Context Protocol</li><li>Claude Code</li></ul></div>
  </div>
</article>
