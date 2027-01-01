# Verification process for account recovery by the support

This template describes how staff verify a customer before they release an account on the admin page "Account recovery". Adapt it to your business. The release is the only way back into the account when a customer lost every way to log in. Treat it like handing out a password.

## What the release does

- The account is locked at once. All sessions end.
- Password, passkeys, authenticator app and recovery codes are gone.
- The customer gets a link to the address of the account. The link is valid for one hour and works once. After opening it the customer has 30 minutes to complete the recovery.
- With the link the customer sets up a new method and saves new recovery codes. After that the account is open again.
- If the link expires or the mail gets lost, the account stays locked. A staff member then sends a new link, with a new reason.

## Check before the release

1. **Address:** The link goes to the address in the account. If the customer's address differs, clarify first which one is right. Change the address in the customer management before you release. The change discards open requests and the confirmation of the address.
2. **Proof:** The customer proves to be the account owner. See below.
3. **Account:** Only the main admin releases admin accounts. The account of the main admin (ID 1) cannot be released.
4. **Method:** With the link the customer sets up a new method. For that the kind of account needs passkeys at the address of the shop or the authenticator app together with the password. Without either, the page shows a note instead of the release. Then switch one of them on at the page "Customer sign-in" first.

## Suitable proofs

A proof is suitable if only the account owner can give it and the staff member checks it personally:

- A call back to the phone number you stored before the incident (not to a number from the request).
- A video call with an official ID whose name matches the account, if you offer this way and have it covered under data protection law.
- A detail only the account owner knows and that is not in an order confirmation or invoice, for example a case you noted internally.
- For business customers: a confirmation by the known contact person over a channel you already know.

Combine two independent proofs if the account has orders, stored payment data or special prices.

## Unsuitable proofs

These alone are never enough:

- **Access to the e-mail mailbox.** Whoever took over the mailbox gets the link too. The mailbox is the target of the release, not proof of it.
- **Postal address.** It is on every parcel and in many address databases.
- **Order number or invoice number.** Both appear in mails and documents that get forwarded or stolen.
- Name, date of birth or customer number.
- Pressure or urgency ("I need my order right now") replaces no proof.

## Four-eyes recommendation

- One staff member checks the proof, a second one releases. Both appear in the reason.
- The person who triggers the release is not the one who talks to the customer.
- Give the right `customers_auth_support` to a few staff members you know by name.
- The main admin alone handles admin accounts. Here too, involve a second person.

## Documentation

The page writes a log entry for every release, new link, completion and expired link, with time, staff member and target address. The reason belongs to it:

- which proof was checked (kind and date, no copy of the ID);
- who checked it and who released;
- how the customer got in touch and why every way to log in is missing.

The reason has at least 20 characters. Write it so a third person can understand in a year why you released. Do not store ID copies or credentials in the log.

You set the retention of the log on the page "Customer sign-in" in the tab "Data" (default 24 months). Match the period with your data protection documentation.

## After the release

- Tell the customer that the mail went to the address of the account, that the link is valid for one hour and that they have 30 minutes after opening it.
- A customer who opens the link shortly before it expires can still work on the recovery up to 90 minutes after it was sent. If nobody completes the recovery by then, the page still shows the account as locked. Send a new link when the customer gets in touch and the verification still holds.
- A new link ends a recovery the customer started with the old link. So ask the customer first whether they stopped it.
- If the customer does not respond and made no request, look into the case. It may have been an abuse attempt.
