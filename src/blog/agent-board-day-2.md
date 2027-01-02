---
title: "A board for coding agents, day two: 16 green tests and the ninth discount"
description: "One item of a review goes all the way across the board: the agent asks a question, writes the code, and a second model finds a crash the tests did not see. Also ten ideas from other projects, plans on the board, answers to agents from Telegram, and a voice I took out."
date: 2027-01-02
outline: [2, 3]
figures:
  - ["10", "ideas taken from other projects"]
  - ["200", "tests of the board"]
  - ["16", "green tests over broken code"]
  - ["9", "discounts in a row crashed the cart"]
---

In the [first post](/blog/agent-board-day-1) I promised remarks on exact lines and a stop for an agent that walks in circles. Both are done, and along the way it became clear what the second model on the board is for.

![The board: two agents are working, two tasks on the desk wait for a decision](/blog/agent-board/day-2-board.png)

*Two agents at work, two finished tasks waiting for me. The interface is in Russian. As before, the screenshots come from a demo board: its repositories and its GitHub are invented, the agents are real.*

First, everything new on a single task, from an item in a plan to the merge. Then the rest, briefly.

## One item of a plan

My reviews and plans are Markdown files, 144 of them at the moment. The board could not see them: to hand an item to an agent I had to find it in a file and retell it. Now the board reads them itself, shows what is open and which package it belongs to, and turns an item into a task.

![A review of the cart on the board: open items A2 and A3, each with a button that makes a task of it](/blog/agent-board/day-2-plan.png)

I did not move them into the database. In git a plan has a history and a diff, and agents read it with ordinary tools. The board remembers only which item became which task.

I take item A2: "Two discounts in a row: the second replaces the first without a warning". The board filled in the repository and the text, and I added one sentence: how to count is for the owner to decide.

### The agent asks

GLM 5.3 found the place in the code, confirmed the bug and stopped with a question. Add the percentages, 10% + 20% = 30%? Multiply them, which gives 28%? Or forbid a second discount?

![A notice in the corner: GLM 5.3 asks](/blog/agent-board/day-2-bell.png)

The question appears as a card in the corner and stays until it is closed. I chose the second option and added: "Do not limit how many discounts there can be". Remember that sentence.

### The tests are green, the code crashes

The agent did careful work. It avoided fractions so that half a cent would not be lost in rounding, and it added seven tests. The board ran all sixteen in a clean copy: green.

Then the second model read the code and sent it back:

![The task's log: the review returned the work because total() crashes on many discounts](/blog/agent-board/day-2-review.png)

*The reviewer: "total() crashes with a fatal TypeError at roughly 8–10 discounts in a row, and the owner asked not to limit their number."*

Every discount multiplied the denominator by 100. After several of them the number no longer fits into an integer, PHP silently turns it into a float, and `intdiv()` throws a `TypeError`. The reviewer could not run PHP, it worked the limits out separately. I checked by running the code, with an item for 10.00 and discounts of 10%:

```text
2 -> 810
7 -> 478
8 -> 430
9 -> TypeError: intdiv(): Argument #1 ($num1) must be of type int, float given
```

No test saw it: the longest one tried three discounts. But I had asked not to limit their number, and the reviewer compared the code with my words.

The author began by reproducing the crash itself. It also checked the reviewer's advice, showed that it does not help with discounts of 7%, and chose another way. It added six more tests. I ran the new code: 9, 10 and even 40 discounts in a row are counted.

### The board made a mistake too

While the agent was fixing the code, the connection to the model broke. OpenCode reconnected by itself, the agent finished the work and made a commit. The board, however, remembered the old error and stopped the task as broken. Now an error that the session outlived does not count, and after a real break the board tries again by itself in a couple of minutes. I would not have thought of this case in advance: the connection had to break for real.

### The second round and the merge

The reviewer read the fix again. It has no PHP, so it wrote a model of PHP arithmetic in Python and, by its own account, compared about 560 thousand cases. It found no crashes, accepted the work and left optional remarks about totals no cart will ever have.

![The card on the desk: checks are green, the review has passed, repairing CI and merging are ticked](/blog/agent-board/day-2-decide.png)

I ticked "merge without me" and pressed "Send". Two minutes later the pull request was in the main branch. From an item in the plan to the merge it took half an hour. From me it needed an answer to the question and two buttons, "Start" and "Send". The third one, "Continue", I had to press because of the board's mistake.

### A remark on a line

When work comes back a second time, there is no need to read all of it again. After my remark the board shows only what is new, with the whole diff one press away. The remark itself is put on a line: press its number and `README.md:4` goes into the text, with Shift a range does.

![Changes after a remark: a section is renamed, the rest is hidden](/blog/agent-board/day-2-part.png)

*An example from a neighbouring task: I asked to rename a section of the README, lines 4–7.*

## Ten ideas from other projects

Before that I had asked for a look at what others already have: Cline Kanban, Sortie, Optio, Orbi, ctrlrelay and a few more. I took ten ideas and no code. The most visible ones:

| What | Why |
|---|---|
| A stop for circles | Five identical calls with an identical answer, and the session is stopped |
| A pause for new launches | One button: what has started finishes, nothing new begins |
| Shared files | When two tasks change the same file, both cards say so |
| A red main branch | When main itself is broken, the board does not repair that in every pull request but opens one task |
| A subscription limit | The board waits for the reset and goes on, the attempt is not spent |
| Keys in logs | The model's key is replaced with a "key hidden" mark |

![A finished task's card with a warning that another task changes the same files](/blog/agent-board/day-2-overlap.png)

There is also a summary of what was redone during the week: who sent work back and for what. From it I can have an agent propose rules for the project, so that the same mistake does not come back.

![What was redone during the week: returns from the review, the owner and CI](/blog/agent-board/day-2-week.png)

The same picture shows something that only tests had proven by the first post. CI failed, the board returned the task to the agent, the agent fixed the cause, and the pull request was merged by my earlier order. The night queue has fired too: its window opened, the task started by itself and got to "ready". GitHub there is a stand-in, so the real one is still ahead.

## The voice lasted less than a day

The board could say aloud who was doing what. In practice the button got pressed twice, the message queued up, and the voice repeated itself. First that was fixed, and an hour and a half later I asked to take the voice out altogether. System notifications are off too.

Notices now live on the page itself: a card in the corner, a list, and the number of new ones in the tab's title.

When I am not at the computer, an agent's question comes to Telegram. I reply to the message, and the reply reaches the agent. The first trial on my working board took about two minutes: GLM asked, I answered, it wrote the answer into the log and finished. Merging, sending and deploying through Telegram is not possible.

I also tried speech recognition for dictating tasks: TinyASR from Telegram, which works offline and fast. On synthesised Russian voices 24% of the words came out wrong, even with a hint of rare words, and "Return it to the agent" once turned into something about being dressed. Put aside for now.

## Small things

There is a dark theme, by choice or following the system.

![The board in the dark theme](/blog/agent-board/day-2-dark.png)

And while I was taking pictures for this post, two more bugs of the board turned up. The drawing on my desk vanished after a change of theme, and short items of a plan got needless scroll bars. The tests were green. Both are fixed.

## What the board does not see

I gave A3, another item of the same review, to GLM 5.3 Flash. It came back with a question: the `mailer` repository has no letter and no tests, only a README. That is true, the demo repository is empty. The agent did not invent code to fit the task.

![A question from GLM 5.3 Flash: there is no code in the repository, what should it do](/blog/agent-board/day-2-question.png)

The same question holds a reproach to the board: the agent cannot see the plan file, it gets only the text of the item. And after the merge the item still has to be marked in the plan by hand.

Next I want review remarks to survive between rounds: the author answers each one, and on the second round the reviewer sees its own earlier list. Today the board does not pass it on, and this time the reviewer found its own remark in the log. The repository is still closed.
