This is a much better project than a simple wishlist. If you scope it correctly, it becomes a personal game release & price intelligence dashboard that solves a real pain point: “What games am I interested in, when are they coming out, where can I play them, and where is the cheapest place to buy them?”

Think of it as Steam Wishlist + DekuDeals + IGDB + IsThereAnyDeal, but focused on your own collection, preferences, and alerts.

### Project vision

### Core goal

MVP

Help a user track upcoming games, release dates, supported platforms, and current best prices across stores.

Future goal

Become a personalized gaming planner with alerts, backlog management, and deal tracking.

### MVP scope (what you should build first)

### 1. User accounts

WebHatchery Auth login, guest account option still available

### 2. Game database

Must have

Store:

Title

Monster Hunter Wilds

Release date

2026-02-28

Platforms

PC, PS5, Xbox

Developer / Publisher

Capcom

Genres

Action RPG

Cover image

URL

IGDB / Steam IDs

External IDs

### 3. Wishlist

Must have

Users can:

* Add/remove games

* Mark as Interested, Buying Day One, Waiting for Sale

* Add personal notes

* Set a target price (e.g. “Alert me when under A$60”)

### 4. Release tracking

Must have

Dashboard sections:

7 days

### Coming this week

Games releasing in the next 7 days

30 days

### This month

Upcoming releases over the next 30 days

Released

### Just released

Newly available games from your wishlist

Changed

### Date changed

Release dates that were delayed or updated

### 5. Price tracking

Must have

For released games show:

| Store             | Price   |
| ----------------- | ------- |
| Steam             | A$89.95 |
| GreenManGaming    | A$79.99 |
| Fanatical         | A$76.95 |
| PlayStation Store | A$89.95 |

Best price highlighted

A$76.95

### 6. Platform support

Must have

Show badges:

PCSteam Deck VerifiedPS5Xbox Series X|SSwitch 2

And let users filter by platforms they own.

### Recommended architecture

### Frontend

* React + TypeScript

* Vite

* Tailwind CSS

* Zustand or React Query

### Backend

* PHP (fits your existing stack)

* REST API

* JWT authentication

### Database

* MySQL

* Games

* Platforms

* Prices

* User wishlists

### Data ingestion

* IGDB API

* Steam API

* Price APIs / scraping workers

* Cron jobs

### Where to get the data

| Data                    | Source               |
| ----------------------- | -------------------- |
| Game metadata           | IGDB                 |
| Release dates           | IGDB                 |
| Platforms               | IGDB                 |
| Steam store info        | Steam                |
| Steam Deck verification | Steam                |
| PC prices               | IsThereAnyDeal       |
| Console prices          | Manual/API per store |

### Suggested database schema

games

core

id (PK)

igdb_id

title

release_date

developer

publisher

cover_url

status (upcoming/released)

platforms

lookup

id

name (PC, PS5, Xbox, Switch 2)

game_platforms

join

game_id

platform_id

wishlist

user

user_id

game_id

priority

target_price

notes

prices

history

game_id

store

price_aud

currency

checked_at

### Key pages

Home

### Dashboard

Upcoming releases, recent releases, price drops, and alerts.

Browse

### Explore games

Search, filter, and add games to your wishlist.

Personal

### My Wishlist

Priorities, target prices, and personal notes.

Detail

### Game detail

Platforms, release info, trailers, and current prices.

Automation

### Alerts

Price drops, releases, delays, and platform launches.

Preferences

### Settings

Owned platforms, currency, and notification preferences.

### The killer feature

### Price & release intelligence

Differentiator

Most wishlist sites only show one store price.

Your differentiator:

Best available price

A$76.95

Historical low

A$69.95

Current discount

15% off

Released

4 days ago

Target price

A$60

Notify me when it hits my target

Automatic alert when price ≤ A$60

Alert armed

### Nice-to-have features (Phase 2)

### Backlog manager

Phase 2

Track owned, playing, completed, and dropped games.

### Review aggregation

Phase 2

Pull Metacritic and OpenCritic scores into the detail page.

### Release calendar

Phase 2

Monthly and yearly views of upcoming launches.

### Social features

Phase 2

Share wishlists with friends and compare interests.

### Email digests

Phase 2

Weekly summary of releases and price drops.

### Mobile app

Future

React Native wrapper around the same API.
