# Student Card details — what this stores, and why it is safe here

The site accepts cards the **institute prints itself**. The number, expiry date and
CVC are codes the institute assigned to each student. They are **not issued by any
bank** and are **not linked to any payment network** — they are access codes on a
plastic card that happens to look like a Visa or Mastercard.

Because of that, storing all three fields is the same as storing a membership number:
there is no PCI-DSS scope, and the data is only ever useful inside the institute.

## Where it lives

* Table: `{prefix}sri_videos_student_cards`
* Screen: **Videos → Student Cards** (administrators only, `manage_options`)
* Export: a CSV button on that screen
* Every card entered at checkout is recorded, whether the payment is approved or
  declined — a declined attempt is still a student to identify.

## Always-decline

`Videos → Settings → Demo mode → Always decline` is on by default, at the client's
request. Every card entered comes back "declined - this card is invalid", nothing is
unlocked, and the card is still recorded. Turn it off to let approved cards unlock the
whole library. The decision is made in one place, `sri_videos_pay()` in
`inc/checkout.php`.

## IF this ever changes to real bank cards

Everything above becomes illegal. Real Visa/Mastercard numbers may only pass through a
PCI-compliant gateway (Stripe, PayHere, etc.), and a real CVC may **never** be stored,
encrypted or not. If the institute switches to real cards:

1. Delete this table and the `Student Cards` screen.
2. Send the card straight to the gateway from the browser using the gateway's own
   fields — the server never sees the number.
3. Store only the gateway's token and the last four digits.

`sri_videos_pay()` is the seam where a real gateway is wired in.
