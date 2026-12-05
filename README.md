<p align="center">
  <img src="public/favicon.svg" width="84" height="84" alt="SubShield Logo">
</p>

<h1 align="center">SubShield</h1>

<p align="center">
  <strong>Privacy-First Digital Subscription Tracker &amp; Personal Financial Intelligence</strong><br>
  Track recurring subscriptions, catch silent price hikes, forecast upcoming renewal spikes, and normalize spending across 160+ currencies — with zero bank logins and a native mobile PWA experience.
</p>

<p align="center">
  <a href="https://mysubshield.me"><img src="https://img.shields.io/badge/Live_App-mysubshield.me-10B981?style=for-the-badge" alt="Live Production"></a>
  <img src="https://img.shields.io/badge/Release-v1.0.0-6366F1?style=for-the-badge" alt="Version 1.0.0">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/App-Installable_PWA-6366F1?style=flat-square" alt="Installable PWA">
  <img src="https://img.shields.io/badge/UI-Tailwind_CSS_v4-38BDF8?style=flat-square" alt="Tailwind CSS v4">
  <img src="https://img.shields.io/badge/Privacy-Zero_Bank_Logins-10B981?style=flat-square" alt="Zero Bank Logins">
  <img src="https://img.shields.io/badge/Receipts-Not_Stored-0EA5E9?style=flat-square" alt="Receipts Not Stored">
  <img src="https://img.shields.io/badge/Tests-187_Passed-success?style=flat-square" alt="Test Suite">
  <img src="https://img.shields.io/badge/Lighthouse-100%2F100-success?style=flat-square" alt="Lighthouse 100/100">
</p>

<p align="center">
  <img src="docs/subshield-preview.gif" alt="SubShield walkthrough — live FX landing page, accessibility widget, dark-mode dashboard, subscriptions, expenditure analytics, AI receipt scanner, AI Copilot, and native mobile PWA" width="900">
</p>

<p align="center"><sub>Recorded automatically with Playwright against the 1-hour demo sandbox.</sub></p>

---

## Live Access

Explore the live platform at **[https://mysubshield.me](https://mysubshield.me)** — on desktop or installed directly to your phone's home screen as a PWA.

* **1-Hour Interactive Demo Sandbox:** Try the full dashboard with pre-loaded sample subscriptions and analytics — no sign-up required.
* **Personal Account:** Create a free account with automatic local currency detection to manage your own subscriptions, receive renewal reminders, and scan invoices.

---

## User Screenmap

```mermaid
flowchart LR
    Splash["Landing Page\n(Live Currency Preview & AI Concierge)"]
    Demo["1-Hour Demo Sandbox\n(Instant Guest Workspace)"]
    Auth["Sign Up / Sign In\n(Email OTP Verification)"]

    Dash["Dashboard\n(KPIs, Health Score & Alerts)"]
    Subs["Subscriptions\n(Cards, Filters, Renew & Cancel Links)"]
    Scan["Add / AI Receipt Scanner\n(Upload Image/PDF, Review & Accept)"]
    Spend["Expenditure Analytics\n(Monthly Charts, Spikes & CSV/PDF)"]
    Cats["Categories\n(Default & Custom Tags)"]
    Settings["Settings & Privacy\n(Currency, Budget Cap, Theme & Security)"]
    Copilot["AI Financial Copilot\n(Portfolio Q&A Assistant)"]

    Splash --> Demo
    Splash --> Auth
    Demo --> Dash
    Auth --> Dash

    Dash --> Subs
    Dash --> Scan
    Dash --> Spend
    Dash --> Cats
    Dash --> Settings
    Dash -.-> Copilot
    Subs --> Scan
```

---

## Modern Interface

* **Rebuilt on Tailwind CSS v4 + CSP-safe Alpine.js:** The entire UI moved off Bootstrap to a lightweight utility-first design system (~17 kB CSS gzipped) with no inline-script exceptions to the Content Security Policy.
* **Dark-First Design:** Glassy sidebar, floating 3D hero preview with auto-cycling live FX currencies, hover-lift cards, and a one-tap light/dark toggle that syncs across devices.
* **Native Mobile PWA Shell:** Slim frosted top bar, 5-tab bottom navigation with a centre quick-add button, 2×2 KPI grids, and touch-friendly subscription cards tested at 360px and 390px widths.
* **Floating Accessibility Widget:** A bottom-left control panel with text size, high contrast, dyslexia-friendly spacing, link highlighting, monochrome, and pause-motion options — saved per browser and applied before first paint.
* **AI Copilot & Concierge Popups:** Compact chat panels with suggested questions that never collide with the navigation bars, drawers, or modals.

---

## Key Capabilities

* **Installable Mobile PWA:** Works as a standalone mobile app on iOS & Android with a native 5-tab bottom navigation bar, 2×2 KPI grids, touch-friendly subscription cards, dark/light theming, and offline fallback handling.
* **Automatic Local Currency Detection:** Automatically adapts display currency (`USD`, `EUR`, `GBP`, `CAD`, `AUD`, `SGD`, `MYR`, and 30+ currencies) to your region while normalizing 160+ world currencies via live reference exchange rates.
* **Zero Bank Credentials:** Maintain complete custody of your financial data without linking bank accounts or sharing credentials with third-party aggregators.
* **AI Receipt &amp; PDF Auto-Scanner:** Upload a billing screenshot or PDF invoice to pre-fill subscription details, detect price changes, and review everything before saving. Uploaded documents are processed ephemerally and never stored.
* **AI Financial Copilot &amp; Product Concierge:** Ask natural-language questions about your monthly spend, upcoming renewals, price creep, and optimization score.
* **0–100 Optimization Health Score:** Benchmarks your active subscriptions and highlights actionable opportunities such as budget overruns, expiring free trials, and overlapping categories.
* **Stealth Price Creep &amp; 12-Month Forecasting:** Tracks historical price changes over time and visualizes upcoming renewal spikes across the next 12 months.
* **Free Trial &amp; Cancellation Controls:** Monitor trial expiration dates, advance billing cycles in one click, and store direct provider cancellation links.
* **Exportable Reports:** Download clean CSV spreadsheets or generate printable A4 PDF summaries of your subscriptions and annual expenditure.

---

## Privacy &amp; Trust Principles

* **User-Owned Data:** Subscriptions are strictly isolated per account with permanent self-serve account deletion.
* **Ephemeral Document Processing:** Receipt images and PDFs are analyzed in memory and discarded immediately after extraction.
* **Human-in-the-Loop Saving:** AI-extracted subscription details always require explicit user review and confirmation before being saved.
* **Abuse-Resistant by Default:** Rate limits, automated-script blocking, sandbox storage caps, port-scan-safe URL validation, and escalating cooldowns on repeated AI prompt-injection attempts protect the platform — even from signed-in accounts.

---

## Quality &amp; Verification

* **Automated Test Suite:** 187 automated PHPUnit tests (1,051 assertions) + Playwright browser E2E checks across desktop and mobile viewports (360px, 390px), including popup and dropdown bounds.
* **Static Analysis &amp; Formatting:** Continuously verified via automated CI pipelines.
* **Lighthouse Scores:** Accessibility **100/100**, Best Practices **100/100**, SEO **100/100**, CLS **0.00**.

---

## Author

**Osman Abdullahi Ahmed**  
Bachelor of Software Engineering (Honours), Universiti Tenaga Nasional (UNITEN)  
Live Platform: [https://mysubshield.me](https://mysubshield.me)

---

## Notice

&copy; Osman Abdullahi Ahmed. All rights reserved. This repository is published for portfolio and academic review purposes. Unauthorized reproduction, redistribution, or commercial reuse is not permitted without prior written permission.

