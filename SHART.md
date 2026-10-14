# SHART --- Frontend MVP Website & Workflow

## Project

**Name:** SHART\
**Type:** Social Prediction Platform\
**Initial version:** Frontend-only prototype\
**Language:** HTML, CSS, JavaScript, PHP, MySQL\
**Theme:** Retro / arcade-inspired

Shart is a social prediction platform where users create private
prediction groups, invite friends, choose outcomes, and compete using
virtual **Shart Coins**.

## MVP Rules

-   Virtual Shart Coins only
-   No real-money deposits or withdrawals
-   No cash value for coins
-   No platform commission
-   Frontend only initially
-   Use mock data / localStorage instead of a backend

## Design Direction

Create a **retro arcade / early-computer** look with a modern layout.
Use a dark background, pixel-inspired typography, neon accents, pixel
borders, CRT details, large buttons, simple animations, and strong hover
states.

Suggested palette: - Background: `#101010` - Surface: `#1A1A1A` -
Primary: `#00FF66` - Secondary: `#FFD400` - Accent: `#FF3B81` - Text:
`#F5F5F5`

## Frontend Structure

``` text
SHART/
├── index.php
├── login.php
├── signup.php
├── dashboard.php
├── create.php
├── shart.php
├── earn.php
├── profile.php
├── css/style.css
├── js/app.js
├── js/auth.js
├── js/dashboard.js
├── js/create.js
├── js/shart.js
├── db/schema.sql
├── db/db.php
└── assets/
```

## Pages

### 1. Landing

Show: **SHART**, "Make your prediction. Play with friends." and two
CTAs: **Create a Shart** / **Join a Shart**. Clearly show
`🪙 Virtual Coins Only`.

### 2. Signup

Fields only: Username, Password, Confirm Password. After signup show
**+500 Shart Coins** and buttons for Create / Join. No OTP, email
verification, or social connection.

### 3. Login

Username + Password → Dashboard.

### 4. Dashboard

Show greeting, coin balance, Create button, My Sharts, and Earn Coins.
Keep it compact.

Example:

``` text
GOOD EVENING!
🪙 500 SHART COINS
[ + CREATE SHART ]

MY SHARTS
Created | Joined | Completed

[ EARN COINS ]
```

### 5. Create Shart

Fields: Shart Name, Question, Options, Entry Coins, Maximum Players,
Deadline, optional Location, Verification Method.

Verification options: - Automatic - Host decides - Community consensus -
Evidence - Multiple verification

JavaScript validates the form, generates a code such as `X7K92P`, saves
mock data, then opens the Shart Room.

### 6. Shart Room

Show the question, options, entry, players, pool, verification method,
code, Share button, and Join button. Host sees **Lock Shart**. After
locking, joining and prediction changes are disabled.

Example:

``` text
INDIA VS AUSTRALIA
Who will win?

[ 🇮🇳 INDIA ] [ 🇦🇺 AUSTRALIA ]
🪙 100   👥 7/10   🪙 700 POOL
🟢 AUTOMATIC
CODE: X7K92P
[ SHARE SHART ]
```

### 7. Join Shart

Allow joining by Shart code or shared link. Show Shart details before
confirmation.

### 8. Result

Show winning option, pool, winners, and coin distribution. Example:
`1,000 pool → 3 winners → 334 / 333 / 333`.

### 9. Earn Coins

Simple cards: Share a Shart `+50 🪙`, Invite a Friend `+250 🪙`, Daily
Bonus `+25 🪙`. Rewards can be simulated in the prototype.

### 10. Profile

Username, current coins, recent transaction history, and Logout.

### 11. Tournament Bets (Admin Matchups)

Admin-created fixed-odds bets (e.g. sports tournaments). A **root admin**
(`users.role = 'admin'`) creates a matchup with two sides and a fixed odds
multiplier for each side. Users stake coins on either side.

- **Payout** = `FLOOR(stake × odds)` on the winning side; losers forfeit the stake.
- Users may change their bet while the matchup is `OPEN`; only the stake
  difference is charged (switching sides is free).
- Matchups appear on **`index.php`** (landing) and **`dashboard.php`**
  under a **🏆 TOURNAMENT BETS** section with **OPEN** / **RESULTS** tabs.
- Lifecycle: `OPEN → LOCKED → SETTLED` (or `→ CANCELLED → refunded`).
- Ledger types: `MATCHUP_STAKE` (debit), `MATCHUP_WIN` (credit),
  `MATCHUP_REFUND` (credit).
- DB tables: `matchups`, `matchup_options` (odds per side), `matchup_bets`.
- Admin APIs ready for the future admin panel (in `js/matchup.js`):
  `createMatchup()`, `lockMatchup()`, `settleMatchup(id, side)`,
  `cancelMatchup(id)`. Demo admin login: **`admin` / `admin123`**.


## Shart Lifecycle

``` text
DRAFT → OPEN → FULL/DEADLINE → LOCKED → RESULT DECLARED → SETTLED
                                      ↘ CANCELLED → REFUNDED
```

Use visible badges: `🟢 OPEN`, `🟡 FULL`, `🔒 LOCKED`, `🏆 SETTLED`,
`🔴 CANCELLED`.

## Main Interaction Flow

``` text
Landing → Sign Up → +500 Coins → Dashboard
Dashboard → Create Shart → Share → Friend Joins → Predict → Lock → Result → Coins → Share Again
```

## Mock Data

``` javascript
const currentUser = {
  username: "player01",
  coins: 500
};

const shart = {
  code: "X7K92P",
  name: "India vs Australia",
  question: "Who will win?",
  options: ["India", "Australia"],
  entryCoins: 100,
  maxPlayers: 10,
  players: 7,
  pool: 700,
  status: "OPEN",
  verification: "Automatic"
};
```

## JavaScript Behavior

1.  Signup creates a mock session and gives 500 coins.
2.  Create Shart validates fields and generates a code.
3.  Join checks the balance, records a prediction, deducts entry coins,
    and increases the pool.
4.  Lock disables joins and prediction changes.
5.  Result selects a winning option and calculates integer rewards.
6.  Settlement updates mock balances and transaction history.
7.  Share uses the native Web Share API when available, otherwise
    displays a copyable mock link.

## Coin Ledger

Use mock transaction records such as: - `WELCOME_BONUS` -
`SHART_ENTRY` - `SHART_WIN` - `SHART_REFUND` - `REFERRAL_REWARD` -
`SOCIAL_SHARE_REWARD` - `DAILY_BONUS`

## Responsive UX

Desktop: top navigation with Home, My Sharts, Create, Earn, Profile.\
Mobile: compact header and bottom navigation: **Home \| Sharts \| + \|
Earn \| Profile**.

## Development Order

### Phase 1 --- Visual

Retro theme, layout, buttons, forms, cards, badges, coin display.

### Phase 2 --- Screens

Landing → Login → Signup → Dashboard → Create → Shart Room → Join → Earn
→ Profile.

### Phase 3 --- JavaScript

Mock authentication, coins, Shart creation, joining, prediction,
locking, result, settlement, sharing.

### Phase 4 --- Polish

Retro animations, hover effects, toast messages, modal dialogs,
loading/empty states, responsive layout.

## Future Architecture

Do not build the backend initially. The frontend should be structured so
it can later become:

``` text
HTML + CSS + JS
       ↓
REST API
       ↓
Node.js + Express
       ↓
PostgreSQL / MySQL
       ↓
Future Mobile App
```

## Final Goal

The first prototype should make the complete loop immediately
understandable:

**Create → Invite → Predict → Verify → Win → Earn → Share**

Keep the interface **fast, social, competitive, retro, and fun**. Avoid
paragraphs and unnecessary screens.
