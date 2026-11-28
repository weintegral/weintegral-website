# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Primary: owners and operations leads at small-to-mid businesses who need software and automation built but have no in-house engineering team. They arrive evaluating whether WeIntegral can take a messy manual process (or an app idea) and ship something that works.

## Product Purpose

Public marketing site for WeIntegral, a software consulting firm. It explains what the firm builds, how an engagement runs, and gets qualified visitors to start a conversation via the contact page. It also hosts reference directories used internally by the staffing team (resources, vendors, job portals, client list, job groups).

## Positioning

A consulting firm that builds both sides: custom AI agents and workflow automation, and the conventional software, testing, DevOps and support around them, so an SMB gets one accountable team instead of stitching together an AI vendor and a dev shop.

## Capabilities and Constraints

- Services, in priority order: AI agents & AI workflows (headline, new), application development (web/mobile), QA / maintenance support / DevOps, IT staffing.
- Stack: Laravel Blade pages styled with Tailwind CSS v4, with React + shadcn/ui islands for interactive parts (built by Vite+). The Eterna/Bootstrap template was removed in the 2026-11 redesign.
- Contact details come from `App\Services\ContactInfo`; marketing copy (services, use cases, FAQs, industries) lives in `App\Services\SiteContent`.
- Per-service routes: `/ai-agents`, `/app-development`, `/app-support`, `/testing`, `/devops`, `/staffing`.
- Contact form posts JSON to `POST /api/visitor-request` (name, email, subject, message ≤ 1000 chars).

## Brand Commitments

- Name: WeIntegral (legal name WestEastIntegral). Tagline in README: "Where IT meets Business".
- Visual system is pinned in DESIGN.md (warm paper neutrals, sage accent, Newsreader + Inter).

## Evidence on Hand

- No client logos, case studies, metrics or testimonials are confirmed. The user will supply them later; until then the site uses clearly marked placeholders and must not invent numbers, client names or quotes.
- The template's stock photos, fake testimonials, invented counters and placeholder team members were removed; there is no real photography yet.
- The integrations named on the home page (Gmail/Outlook, Sheets/Excel, QuickBooks/Xero, Salesforce/HubSpot, Slack/Teams) are examples of tools we can connect to, pending owner confirmation.

## Product Principles

1. Lead with business outcomes (hours saved, processes automated), not technology buzzwords.
2. Be concrete about how an engagement runs; process is the proof until case studies exist.
3. Never fabricate proof.
4. One accountable team from idea to production support.
