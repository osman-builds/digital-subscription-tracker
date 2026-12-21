<p align="center">
  <img src="public/favicon.svg" width="84" height="84" alt="SubShield Logo">
</p>

<h1 align="center">SubShield</h1>

<p align="center">
  <strong>Privacy-First Digital Subscription Tracker &amp; Personal Spending Overview</strong><br>
  Track recurring subscriptions, catch silent price hikes, forecast upcoming renewal spikes, and convert bills across 160+ currencies — with zero bank logins required.
</p>

<p align="center">
  <a href="https://mysubshield.me"><img src="https://img.shields.io/badge/Live_App-mysubshield.me-10B981?style=for-the-badge" alt="Live App"></a>
  <img src="https://img.shields.io/badge/Version-v2.0.0-6366F1?style=for-the-badge" alt="Version 2.0.0">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Web_%26_Mobile-Installable_App-6366F1?style=flat-square" alt="Installable App">
  <img src="https://img.shields.io/badge/Currencies-160%2B_Supported-38BDF8?style=flat-square" alt="160+ Currencies">
  <img src="https://img.shields.io/badge/Privacy-Zero_Bank_Logins-10B981?style=flat-square" alt="Zero Bank Logins">
  <img src="https://img.shields.io/badge/Receipts-Never_Stored-0EA5E9?style=flat-square" alt="Receipts Never Stored">
</p>

<p align="center">
  <img src="docs/subshield-preview.gif" alt="SubShield product walkthrough — multi-currency preview, demo workspace, dark-mode dashboard, subscriptions manager, receipt and PDF scanner, expenditure analytics, AI assistant, and mobile app" width="900">
</p>

---

## Try SubShield Live

Use SubShield directly in your browser or install it to your phone's home screen at **[https://mysubshield.me](https://mysubshield.me)**.

* **10-Minute Instant Demo:** Explore the full dashboard with sample subscriptions and analytics — no sign-up needed, and temporary demo data clears automatically when you exit.
* **Free Personal Account:** Sign up with email verification to track your own subscriptions, set a monthly budget cap, receive renewal reminders, and scan invoices.

---

## Product Overview

```mermaid
flowchart LR
    Home["Landing Page\n(Live Currency Preview & Product Assistant)"]
    Demo["10-Min Instant Demo\n(Guest Workspace)"]
    Account["Personal Account\n(Sign Up & Sign In)"]

    Dash["Dashboard\n(Spending KPIs, Health Score & Alerts)"]
    Subs["Subscriptions\n(Cards, Filters, Trials & Cancel Links)"]
    Scan["Add & Receipt Scanner\n(Upload Image or PDF, Review & Save)"]
    Spend["Expenditure Analytics\n(Monthly Trends, Spikes & CSV/PDF Export)"]
    Cats["Categories\n(Default & Custom Tags)"]
    Settings["Settings & Privacy\n(Currency, Budget, Theme & Account Control)"]
    Assistant["AI Spending Assistant\n(Portfolio Q&A)"]

    Home --> Demo
    Home --> Account
    Demo --> Dash
    Account --> Dash

    Dash --> Subs
    Dash --> Scan
    Dash --> Spend
    Dash --> Cats
    Dash --> Settings
    Dash -.-> Assistant
    Subs --> Scan
```

---

## Key Features

* **Automatic Multi-Currency Normalization:** Detects your local display currency (`USD`, `EUR`, `GBP`, `CAD`, `AUD`, `SGD`, `MYR`, and 30+ display currencies) and converts bills across 160+ world currencies using daily reference rates.
* **Zero Bank Connections:** Stay in full control of your financial information without ever linking bank accounts, debit cards, or payment logins.
* **AI Receipt &amp; PDF Scanner:** Upload a billing screenshot or PDF invoice to pre-fill subscription details, spot price changes, and confirm everything before saving. Uploaded receipts are never stored.
* **AI Spending Assistant:** Ask plain-English questions about your monthly spend, upcoming renewals, duplicate categories, and savings opportunities.
* **0–100 Subscription Health Score:** Evaluates your active subscriptions and flags budget overruns, expiring free trials, and overlapping services.
* **Silent Price-Hike Tracking &amp; 12-Month Forecast:** Tracks price changes over time and visualizes upcoming renewal spikes over the next 12 months.
* **Free Trial &amp; Cancellation Management:** Get renewal reminders before billing hits, advance billing cycles in one click, and keep direct provider cancellation links handy.
* **Exportable Reports:** Download CSV spreadsheets or clean printable PDF summaries of your subscriptions and annual spending.
* **Comfortable Viewing &amp; Accessibility:** Includes instant light and dark themes plus a built-in accessibility menu for text sizing, high contrast, readable spacing, link highlights, monochrome mode, and reduced motion.
* **Desktop &amp; Mobile App Experience:** Works seamlessly across desktop browsers (Chrome, Firefox, Safari) and installs directly on Android and iOS home screens with mobile navigation and offline fallback support.

---

## Privacy First

* **Your Data Stays Yours:** Every account is strictly private, with one-click permanent account deletion whenever you choose to leave.
* **No Stored Receipts:** Uploaded receipt images and PDF invoices are processed in memory and discarded immediately after extraction.
* **Always Review Before Saving:** Extracted details are always shown in an editable form for your approval before anything is added to your list.

---

## Author

**Osman Abdullahi Ahmed**  
Bachelor of Software Engineering (Honours), Universiti Tenaga Nasional (UNITEN)  
Live App: [https://mysubshield.me](https://mysubshield.me)

---

## Notice

&copy; Osman Abdullahi Ahmed. All rights reserved. This repository is published for portfolio and academic review purposes. Unauthorized reproduction, redistribution, or commercial reuse is not permitted without prior written permission.
