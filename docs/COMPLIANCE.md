# Legal compliance (Ghana)

This page lists the Ghanaian laws that apply to the Taifa Auto Works website, what the code does about
each one, and what the business still has to do itself. It was last reviewed on **7 December
2026**.

> **This is not legal advice.** It is a developer's mapping of the law to the website's features.
> Have a Ghanaian lawyer review the privacy notice (`/privacy`), the terms (`/terms`) and your
> registration with the Data Protection Commission before launch.

## Contents

1. [Laws that apply](#laws-that-apply)
2. [Data Protection Act, 2012 (Act 843): what the website does](#data-protection-act-2012-act-843-what-the-website-does)
3. [Cybersecurity Act, 2020 (Act 1038)](#cybersecurity-act-2020-act-1038)
4. [Other laws](#other-laws)
5. [What the business must do (operator checklist)](#what-the-business-must-do-operator-checklist)
6. [Breach response plan](#breach-response-plan)
7. [Retention periods](#retention-periods)
8. [Opening hours and public holidays](#opening-hours-and-public-holidays)
9. [Hosting outside Ghana](#hosting-outside-ghana)
10. [Bills that are not law yet](#bills-that-are-not-law-yet)
11. [Sources](#sources)

---

## Laws that apply

| Law | Why it applies |
|---|---|
| **Data Protection Act, 2012 (Act 843)** | The site collects names, phone numbers, emails, car plates and booking history from people in Ghana. It also applies to a data controller outside Ghana that processes data in Ghana (s.45). |
| **Cybersecurity Act, 2020 (Act 1038)** | Incident reporting duties and the national CERT. Taifa Auto Works does not provide cybersecurity services or run critical information infrastructure, so it needs no CSA licence (s.49). |
| **Electronic Transactions Act, 2008 (Act 772)** | Online bookings and newsletters: who the supplier is, and the rules on unsolicited marketing (s.50). |
| **Revenue Administration Act, 2016 (Act 915)** | Business records (including job records) must be kept for **6 years** and kept in Ghana (s.27). |
| **Public Holidays and Commemorative Days Act, 2001 (Act 601)**, as amended in 2025 (Act 1142) | Which days the workshop is closed and bookings are blocked. |

---

## Data Protection Act, 2012 (Act 843): what the website does

| Section | Requirement | How the website meets it |
|---|---|---|
| s.17–18 | Process personal data lawfully, fairly and with the person's privacy in mind | Data is used only to run bookings, accounts, messages and (opt-in) newsletters. Nothing is sold (see s.88–89). |
| s.19 | Collect only what is needed | Booking asks for name, phone, email, car and plate, which are needed to do the job. Year, mileage and notes are optional. No ID numbers, birth dates or location tracking. |
| s.20 | A legal basis for each use; right to object | The privacy notice table states the purpose and legal basis (contract, legal duty, consent, legitimate interest) for every kind of data. Objection is one of the request types on `/privacy`. |
| s.21 | Collect directly from the person | All data is entered by the person or by staff from what the person tells them. |
| s.22–23 | A specific purpose, and the person is told about it | A short "how we use this" notice sits next to every form (booking, register, contact, newsletter), with a link to the full notice. |
| s.24, s.24(5)–(6) | Keep data no longer than needed, then destroy or de-identify it so it can't be rebuilt | `RetentionService` runs once a day (on the first visit, from the CLI `bin/retention.php`, and when the Docker container starts). It de-identifies old bookings, deletes old messages, inactive accounts, unconfirmed sign-ups, old timesheets, audit entries and log files. SQLite runs with `secure_delete=ON` and is checkpointed afterwards, so deleted rows are overwritten on disk. See [Retention periods](#retention-periods). |
| s.25 | No further use for an unrelated purpose | Booking data is not reused for marketing. Newsletters only go to people who confirmed a separate sign-up. |
| s.26 | Keep data accurate | Customers edit their profile and cars in *My garage*; correction is a request type. |
| s.27 | Register with the Data Protection Commission (DPC) and tell people the required facts | The privacy notice covers the controller, purposes, recipients, retention, transfers abroad, rights and how to complain to the DPC. The DPC number is shown in the footer once set in `config/site.php → legal.dpc_registration`. **You must register:** see the checklist. |
| s.28 | Appropriate security measures | Argon2id passwords, CSRF tokens, prepared statements, strict CSP and security headers, HTTPS-only cookies in production, rate limiting, role-based access, audit log of sign-ins and data access, IP addresses truncated and emails masked in logs. |
| s.29–30 | Processors (host, email provider) act on a written contract; foreign processors must comply with Ghana law | `HOSTING_PROVIDER`, `HOSTING_COUNTRY`, `EMAIL_PROVIDER` and `EMAIL_PROVIDER_COUNTRY` are shown in the privacy notice. The compliance checklist in *Admin → Privacy* flags them when they are missing. **You must sign data-processing agreements:** see the checklist. |
| s.31 | Tell the DPC and the people affected about a security breach | See [Breach response plan](#breach-response-plan). The audit log (*Admin → Privacy → Audit log*) helps work out what was accessed. |
| s.32, s.35 | Right of access, in a permanent, readable form | Customers download everything held about them as JSON (*Account settings → Download my data*). Anyone can ask through the form on `/privacy`; staff answer with *Admin → Privacy → Export*. |
| s.33 | Right to correction and deletion | Self-service profile editing and **account deletion** (password confirmed), at any time. From *Admin → Privacy*, an admin can erase people without an account after checking their identity, but a customer account only after 2 years without a sign-in or booking (`admin.erase_after_inactive_years`). If an active customer asks you to delete their account, point them to *Account settings*; a request must still be answered within its deadline. Booking records are de-identified rather than deleted, because tax law requires the job record (see Act 915). |
| s.35(10) | Answer an access request within **40 days** | Every request gets a deadline (`privacy_requests.due_at`). The admin overview warns when requests are due soon or overdue. |
| s.37 | Data about children is special personal data | Booking and registration ask the person to confirm they are 18 or older, or have a parent's or guardian's permission. |
| s.39 | Answer an objection within **21 days** | Objections get a 21-day deadline. |
| s.40 | Direct marketing only with prior consent | The newsletter uses **double opt-in**: an address is only added after its owner clicks the emailed link. The consent date and source are stored and exported. Every email links to a one-click unsubscribe page, which deletes the address. |
| s.41 | Automated decisions | None are made. The privacy notice says so. |
| s.45 | The Act applies to processing in Ghana, wherever the controller is | Covered the same way whether the site is hosted in Ghana or abroad. |
| s.46–56 | The Data Protection Register; renew every **2 years** (s.50); processing without registration is an offence (s.53, s.56) | `legal.dpc_registration_expires` drives a reminder in *Admin → Privacy* 60 days before expiry. |
| s.58 | A Data Protection Supervisor | Name them in `legal.data_protection_supervisor`. They are shown in the privacy notice. |
| s.88–89 | No sale of personal data | The site has no feature that shares or sells data. The privacy notice states this. |

### Other privacy-by-design choices

- **No tracking cookies.** There is one essential session cookie. There are no analytics,
  advertising or social-media scripts, so no cookie banner is needed.
- **The map loads only on request.** The contact page shows a placeholder. OpenStreetMap is
  contacted only when the visitor clicks *Show map*, so their IP address isn't sent to a third
  party without them choosing it.
- **Fonts and icons are self-hosted**, so loading a page sends nothing to Google or another CDN.
- **Logs:** files are split by day and deleted after 30 days. Email addresses are masked
  (`k***@example.com`) and IP addresses truncated (IPv4 /24, IPv6 /48).
- **`/.well-known/security.txt`** (RFC 9116) tells security researchers where to report issues.

---

## Cybersecurity Act, 2020 (Act 1038)

| Section | What it means for Taifa Auto Works |
|---|---|
| s.47(5) | The person in charge of an organisation must report a **cybersecurity incident** to the sector CERT or the national CERT (CERT-GH) **within 24 hours** of becoming aware of it. See [Breach response plan](#breach-response-plan). |
| s.48 | The CSA is the national point of contact for incidents. |
| s.49 | Licences are for **cybersecurity service providers** only. A garage website is not one, so no licence is needed. |
| s.35–40 | Critical information infrastructure duties. A garage website is not designated CII. |
| s.77 | Retention duties for communication service providers. Taifa Auto Works is not one. |

The **Cybersecurity (Amendment) Bill, 2025** has been published for consultation but is **not law**
as of the review date. Re-check before launch.

---

## Other laws

| Law | What the website does |
|---|---|
| **Electronic Transactions Act, 2008 (Act 772)**: supplier identity | The footer shows the legal entity name, its registration number and its DPC number once set in `config/site.php → legal`. The terms page names the business, address and contact details. |
| **Act 772 s.50**: unsolicited communications | Newsletter double opt-in and one-click unsubscribe (see s.40 above). Booking and account emails are transactional and carry no marketing. |
| **Revenue Administration Act, 2016 (Act 915) s.27**: keep records 6 years, in Ghana | Completed booking records are kept for **6 years** (`completed_bookings_years`), then de-identified. Timesheets are kept 6 years. If you host abroad, keep a backup copy in Ghana (see [Hosting outside Ghana](#hosting-outside-ghana)). |
| **Consumer fairness** | Terms (`/terms`) explain that bookings are free, nothing is charged online, how cancellation works, and that quotes are confirmed before work starts. They list the customer's rights and responsibilities. Customers get a reason for every cancellation by the workshop and for every late job, can question a delay, and are told about mediation (Alternative Dispute Resolution Act, 2010, Act 798) and the courts. |

---

## What the business must do (operator checklist)

The code can't do these. They are listed in priority order, and most also show up as warnings in
*Admin → Privacy → Compliance checklist*.

- [ ] **Register with the Data Protection Commission** at [dataprotection.org.gh](https://dataprotection.org.gh) before processing
      customer data. Put the registration number and expiry date in `config/site.php → legal`.
      **Renew every 2 years.**
- [ ] **Appoint a Data Protection Supervisor** (s.58). This can be a staff member who has done
      the DPC's training. Put their name in `legal.data_protection_supervisor`.
- [ ] Fill in the rest of `config/site.php → legal`: registered entity name, legal status,
      Registrar of Companies number, TIN, and a real `privacy_email` and `security_email`.
- [ ] Replace the placeholder phone number and email addresses in `config/site.php → business`.
- [ ] **Sign data-processing agreements** with the hosting provider and the email provider
      (s.30). Most providers offer a standard DPA. Then set `HOSTING_PROVIDER`, `HOSTING_COUNTRY`,
      `EMAIL_PROVIDER` and `EMAIL_PROVIDER_COUNTRY` in the production `.env`.
- [ ] **Have a lawyer review** `/privacy` and `/terms` (`templates/pages/privacy.php` and
      `terms.php`). Update `legal.privacy_notice_updated` and `legal.terms_updated` when they change.
- [ ] **Write down the breach response plan** below, with names and phone numbers, and make
      sure the person in charge knows about the 24-hour CERT-GH deadline.
- [ ] **Answer privacy requests** in *Admin → Privacy* before their deadline: 40 days, or 21 for
      objections. Check the person's identity before exporting or erasing anything.
- [ ] **Keep a backup in Ghana** if the site is hosted abroad (Act 915).
- [ ] **Confirm Eid dates** each year in *Admin → Calendar* once the government announces them.
- [ ] Train staff: don't share customer data by WhatsApp or personal email, sign out on shared
      computers, and use the admin export only to answer a request.

---

## Breach response plan

A breach is any loss, theft or unauthorised access to personal data. Examples: a stolen laptop
with the database on it, a hacked admin account, or a backup left publicly readable.

1. **Contain it.** Change the admin passwords (`php bin/create-admin.php …`), deactivate
   compromised staff accounts, rotate `MAILER_DSN` credentials, and take the server offline if
   needed.
2. **Within 24 hours, report it to CERT-GH** (Act 1038 s.47(5)). Use any of these:
   - Call or SMS **292**
   - WhatsApp **0501 603 111**
   - Email **report@csa.gov.gh**
   - The online form at [csa.gov.gh/report](https://www.csa.gov.gh/report)
3. **As soon as reasonably possible, notify the Data Protection Commission** (Act 843 s.31),
   with what happened, what data was involved and what you're doing about it.
4. **Notify the people affected** (s.31) by email, using the addresses in the database, unless
   the DPC tells you otherwise. Tell them what happened, what data was involved, and what they
   should do (for example, change their password).
5. **Investigate.** *Admin → Privacy → Audit log* shows sign-ins, failed sign-ins, exports and
   erasures with a timestamp and a truncated IP address. Server logs are in
   `storage/logs/app-YYYY-MM-DD.log` or `docker logs`.
6. **Record it.** Keep a written record of the breach, the decisions you made and the
   notifications you sent.

---

## Retention periods

Set in `config/site.php → retention`. Change them there, and update the privacy notice text if
you do (the notice reads the same values, so it updates automatically).

| Data | Kept for | Then | Reason |
|---|---|---|---|
| Completed bookings (job records) | 6 years | Name, contact details, plate and notes removed; job type and date kept for statistics | Act 915 s.27 |
| Other bookings (cancelled, no-show) | 12 months | De-identified | Dispute handling |
| Customer accounts with no sign-in or booking | 3 years | Account and cars deleted | Act 843 s.24 |
| Contact messages | 24 months | Deleted | Follow-up questions |
| Newsletter sign-ups never confirmed | 30 days | Deleted | No consent was given |
| Staff timesheets | 6 years | Deleted | Act 915, employment records |
| Audit log | 24 months | Deleted | Security investigations |
| Closed privacy requests | 3 years | Deleted | Evidence of compliance |
| Log files | 30 days | Deleted | Troubleshooting |
| Rate-limit records | 1 day | Deleted | Abuse prevention |

**How it runs:**

- Automatically on the first visit each day (`RETENTION_AUTO=true`).
- When the Docker container starts.
- On demand with *Admin → Privacy → Run clean-up now*.
- From the command line with `php bin/retention.php` or `composer retention`.

On a server you can schedule it with cron and set `RETENTION_AUTO=false`:

```cron
15 3 * * * cd /var/www/carekar && php bin/retention.php >> /dev/null 2>&1
```

---

## Opening hours and public holidays

### Hours

| Day | Open | Bookable slots |
|---|---|---|
| Monday–Friday | 09:00–17:00 | 09:00 to 15:00, every hour (7 slots) |
| Saturday | 09:00–13:00 | 09:00 to 11:00 (3 slots) |
| Sunday | Closed | – |

The last slot is 2 hours before closing (`last_slot_before_close`), so a job booked at the last
slot can be finished the same day. Workshops in Accra commonly open Monday to Saturday with a
shorter Saturday; the half-day Saturday follows that. To close on Saturdays, set `6 => null`
in `config/site.php → hours`. To keep a full Saturday, set `6 => ['09:00', '17:00']`.

### Public holidays (calculated automatically)

From Act 601 as amended in 2025 (Act 1142):

| Holiday | Date |
|---|---|
| New Year's Day | 1 January |
| Constitution Day | 7 January |
| Independence Day | 6 March |
| Good Friday, Easter Monday | Calculated from Easter each year |
| May Day | 1 May |
| Republic Day | 1 July (restored in 2025) |
| Founders' Day (Kwame Nkrumah Memorial Day) | 21 September |
| Farmers' Day | First Friday of December |
| Christmas Day, Boxing Day | 25 and 26 December |

- When a fixed holiday falls on a weekend, the next free weekday is closed instead, marked
  "(observed)".
- **4 August** (Founders' Day) and **25 May** (African Union Day) are commemorative days, not days off.
- **Eid al-Fitr and Eid al-Adha** depend on the moon and are announced by the government close to
  the date. The migration adds the expected 2027 dates (10 March and 17 May) as estimates. Correct
  them in *Admin → Calendar* when the dates are announced.
- The 2025 amendment lets the government **move a mid-week holiday** to a Monday or Friday by
  declaration. When that happens, use *Admin → Calendar*: add an *Open* entry for the original
  day and a *Closed* entry for the new day.

*Admin → Calendar* lists every closure for the next 12 months. When you close a day, it warns
you about bookings that already exist on it.

---

## Hosting outside Ghana

The website runs the same anywhere (all dates use `APP_TIMEZONE=Africa/Accra`). If the server or
email provider is outside Ghana:

1. State it: set `HOSTING_COUNTRY` and `EMAIL_PROVIDER_COUNTRY`. The privacy notice then explains
   the transfer abroad.
2. Have a **data-processing agreement** that binds the provider to protect the data to the
   standard of Ghana law (s.30(4)).
3. Keep a **backup copy in Ghana** for tax records (Act 915), for example the daily backup from
   [DEPLOYMENT.md](DEPLOYMENT.md#backups) copied to a computer or storage in the shop.
4. If you start serving customers in the **EU or UK**, the GDPR may also apply. The features
   here (consent, access, deletion, retention, breach plan) are a good base, but take advice.

---

## Bills that are not law yet

Check their status before launch and every year after:

- **Consumer protection law**: we found no single Consumer Protection Act in force; groups were
  still [calling for one in 2026](https://www.modernghana.com/news/1516983/icedeg-africa-advocates-passage-of-ghanas-consume.html).
  If one passes, review `/terms`.
- **Data Protection Bill, 2025**: meant to replace Act 843. It has been through stakeholder
  consultation and is **not yet passed**.
- **Cybersecurity (Amendment) Bill, 2025**: published as a draft for consultation and **not yet
  passed**.

---

## Sources

Laws:

- [Data Protection Act, 2012 (Act 843), official PDF from the Data Protection Commission](https://dataprotection.org.gh/wp-content/uploads/2025/05/data-protection-act-2012-act-843.pdf)
- [Cybersecurity Act, 2020 (Act 1038), Parliament of Ghana repository](https://repository.parliament.gh/server/api/core/bitstreams/5c1b35b6-922b-4291-9eea-00df1c8d9c95/content)
- [Electronic Transactions Act, 2008 (Act 772), CSA](https://csa.gov.gh/resources/Electronic%20Transactions%20Act.pdf)
- [Alternative Dispute Resolution Act, 2010 (Act 798), WIPO Lex](https://www.wipo.int/wipolex/en/text/493506)

Regulators:

- [Data Protection Commission](https://dataprotection.org.gh)
- [Cyber Security Authority: report an incident](https://www.csa.gov.gh/report)
- [CERT-GH](https://www.csa.gov.gh/cert-gh.php)
- [CSA licensing and accreditation](https://www.csa.gov.gh/licensing_and_accreditation.php)

Bills and commentary:

- [Cybersecurity (Amendment) Draft Bill 2025](https://csa.gov.gh/resources/Cybersecurity%20%28Amendment%29%20Draft%20Bill%202025%20final%2015102025.pdf)
- [B&FT: Rethinking the Cybersecurity Amendment Bill](https://thebftonline.com/2025/11/25/rethinking-the-cybersecurity-amendment-bill/)
- [B&FT: The Data Protection Bill 2025](https://thebftonline.com/2026/05/20/the-data-protection-bill-2025-a-stronger-shield-what-is-it-meant-to-enable/)
- [AmCham Ghana: stakeholder engagement on the draft Data Protection Bill](https://amchamghana.org/2026/09/17/stakeholder-engagement-on-the-draft-data-protection-bill/)
- [B&FT: How Ghana's 2008 digital law shields online shoppers](https://thebftonline.com/2026/04/21/clicks-carts-and-consumer-rights-how-ghanas-2008-digital-law-shields-online-shoppers/)
- [Lex Africa: Ghana direct marketing and privacy](https://lexafrica.com/2026/08/ghana-direct-marketing-privacy-the-obligations-on-businesses-and-the-rights-of-consumers/)
- [Chambers: Advertising and Marketing 2025, Ghana](https://gpg-pdf.chambers.com/Advertising-and-Marketing-2025/161/)
- [TaxLawGH: record keeping under Act 915](https://www.taxlawgh.com/ghana-taxpayer-rights-record-keeping)

Public holidays:

- [Graphic Online: July 1 reinstated as a public holiday](https://www.graphic.com.gh/news/politics/july-1-reinstated-as-public-holiday-as-parliament-passes-public-holidays-amendment-bill.html)
- [Starr FM: midweek holidays moved to Fridays or Mondays](https://starrfm.com.gh/parliament-passes-law-to-move-midweek-public-holidays-to-fridays-or-mondays/)
- [Ghanaian Times: Public Holidays Amendment Bill 2025 approved](https://ghanaiantimes.com.gh/parliament-approves-public-holidays-and-commemorative-days-amendment-bill-2025/)
- [Office Holidays: Ghana 2027](https://www.officeholidays.com/countries/ghana/2027)
- [timeanddate: Ghana holidays 2027](https://www.timeanddate.com/holidays/ghana/2027)
- [Wikipedia: Public holidays in Ghana](https://en.wikipedia.org/wiki/Public_holidays_in_Ghana)

Workshop opening hours (listings of Accra garages):

- [Jiji: auto repair services in Greater Accra](https://jiji.com.gh/greater-accra/141-auto-repair-services)
- [goAfricaOnline: Boaz Auto Services](https://www.goafricaonline.com/gh/912447-boaz-auto-services-key-programming-brake-skimming-vehicle-repairs-auto-parts)
