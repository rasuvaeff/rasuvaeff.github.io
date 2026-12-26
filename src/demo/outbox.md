---
title: "The server went down in the middle of an order: what happened to the letter"
description: "Two shops, one crash. Real PHP in your browser shows why order letters disappear and how an outbox keeps them."
outline: false
---

# The server went down in the middle of an order

The customer has paid. The shop saved the order and was about to send a letter, but the server went down. What does the customer get?

<ProblemDemo id="outbox" />

## What it means for a business

Without an outbox the customer paid and heard nothing. The order is in the database, but the unsent letter is recorded nowhere, so the loss comes to light through a complaint. The same happens to receipts, warehouse notifications and messages to partners.

With an outbox the letter is written down together with the order, in one operation: either both are saved or neither is. After a crash, sending continues from where it stopped.

## What an outbox does not promise

If the server goes down right after sending, before it could mark the letter as sent, the letter goes out again. It cannot be lost, but it can be repeated. Where a repeat is dangerous, as with charging money, the receiver has to recognise repeats. For incoming requests [idempotency](/packages/idempotency) does that.

## How the experiment works

This is not an animation. When you press the button, the browser loads PHP once (7.7 MB) and runs the code of [outbox](/packages/outbox) and [outbox-pdo](/packages/outbox-pdo) on an SQLite database. The crash is a PHP process that ends right after the order is saved; the restart is a new process on the same database. Nothing is sent to a server.
