---
title: "The customer pressed “Pay” twice: how much is charged"
description: "Two shops, two clicks. Real PHP in your browser shows where double charges come from and how to prevent them."
outline: false
---

# The customer pressed “Pay” twice

The shop was slow to answer, so the customer decided the payment had failed and pressed again. How much will they be charged?

<ProblemDemo id="double-pay" />

## What it means for a business

A double charge is a support request, a refund, the fee for that refund, and a customer who no longer trusts the checkout. It does not take a second click: a phone repeats the request by itself when the connection drops.

With idempotency every payment form has its own number. The shop remembers the answer to the first request and gives it back to a repeat with the same number, without charging again.

## What idempotency does not promise

A second click that arrives while the first is still being handled is refused and asked to wait; it does not get the finished answer. And if the server goes down between the charge and saving the answer, the shop does not know the money was taken. So pass the same number on to the payment provider: most of them recognise repeats too.

## How the experiment works

This is not an animation. When you press the button, the browser loads PHP once (7.7 MB) and runs the code of [idempotency](/packages/idempotency) and [idempotency-pdo](/packages/idempotency-pdo) on an SQLite database. Each click is a separate PHP process, and the second comes after the first has finished. A “charge” is a row in a table; no real money is involved. Nothing is sent to a server.
