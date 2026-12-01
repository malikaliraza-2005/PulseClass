# Demo rehearsal (SM-1) and Lighthouse check

This page is the owner's checklist for the two Phase 7 checks that need real devices or a real browser: the 5-device LAN rehearsal (SM-1, Phase 7 D2) and the Lighthouse run (TC-17 part 3, Phase 7 D3). It takes about 20 minutes with 4 helpers.

## Before you start (laptop)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Find the laptop's address: run `ipconfig` and read the **IPv4 Address** on the Wi-Fi line (for example `192.168.1.9`). It can change after a restart, so check it every time.
3. Check that it answers: open `http://<address>/pulseclass/` in the laptop's browser. Use the address, **not** `localhost`, or phones can't use the QR code.
4. Everyone joins the **same Wi-Fi** as the laptop. If phones can't open the page, the Wi-Fi may block device-to-device traffic: turn on Windows **Mobile Hotspot** on the laptop and use the address on that network (usually `192.168.137.1`).

## The rehearsal (5 or more devices)

| Step | Who | What to do | Pass if |
| --- | --- | --- | --- |
| 1 | Instructor (laptop) | Log in at `http://<address>/pulseclass/instructor/login.php` as `demo@pulseclass.test` / `Demo@1234`. Click **New lecture**, add a title and 4 topics, **Create lecture**. | The live page shows a 6-character code and a QR code. |
| 2 | 4+ students (phones) | Scan the QR code, or open `http://<address>/pulseclass/` and type the code. | Each phone shows the lecture title and the topics. "Voters" on the laptop stays at 0 until someone votes. |
| 3 | Students | Each votes on every topic: mix **Got It**, **A Bit Confused** and **Lost**. | Within about 3 seconds the laptop's rows change colour and score, and "Voters" counts each phone once. |
| 4 | Students | Two students each ask a question. A third student upvotes one of them. | The questions appear on every phone (within 5 s) and on the laptop (within 3 s), the upvoted one first. |
| 5 | Student | Ask a second question straight away. | "Please wait 30 seconds between questions." |
| 6 | Instructor | On the laptop, **Mark answered** one question and **Hide** the other. | Both leave every phone within 5 s. "Answered (1)" appears on the laptop. |
| 7 | Instructor | Click **End lecture** (top bar), then **End lecture** in the dialog. | The laptop opens the summary. Within 5 s every phone says "This session has ended." |
| 8 | Instructor | On the summary, click **Print** and look at the preview. | No menu or buttons in the preview; band words such as "Needs attention" are printed. |
| 9 | Late student | Try to join with the same code. | "That session has ended." |
| 10 | Any phone | Open `http://<address>/dashboard/` (XAMPP's own page). | **403 Forbidden**: XAMPP's pages are for the laptop only (SEC-7-1). |

Write down anything that looked wrong, with the step number and the device, and send it to the Lead.

## Lighthouse (TC-17 part 3)

1. Open Chrome in an **Incognito** window (Ctrl+Shift+N), so no extensions run.
2. Go to `http://<address>/pulseclass/`.
3. Press **F12**, open the **Lighthouse** tab (it may be under the `»` menu).
4. Choose **Mobile**, tick **Performance** and **SEO**, and click **Analyze page load**.
5. Pass if **SEO is 95 or more** and **Performance is 90 or more**. Send the Lead both numbers, plus a screenshot of anything listed under "Opportunities" or "Diagnostics".

## The 3 m projector check (UI-4-7)

With a lecture open on the projector (or the laptop at 1366×768 with the browser full screen), stand about 3 m away. Pass if you can read every topic name, every score and band word, and the "Voters" count. Note anything you had to squint at.
