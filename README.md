# SHART

## College Project — Social Prediction Platform

**SHART** is a social prediction platform where users create private prediction groups ("sharts"), invite friends, choose outcomes, and compete using virtual **Shart Coins** (no real money, no cash value).

### 🎮 MVP Rules
- Virtual Shart Coins only
- No real-money deposits or withdrawals
- No cash value for coins
- No platform commission
- Frontend-only prototype (can later connect to a REST API + backend)

### 🎨 Design Direction
- Retro / arcade-inspired look
- Dark background (`#101010`), pixel-inspired typography, neon accents (`#00FF66`, `#FFD400`, `#FF3B81`)
- Pixel borders, CRT details, large buttons, simple animations, strong hover states

### 📁 File Structure
```
SHART/
├── index.php          # Landing page
├── login.php          # Login / quickplay
├── signup.php         # Sign up (+500 welcome bonus)
├── dashboard.php      # Dashboard — balance, my sharts, tournament bets
├── create.php         # Create a shart (form + JS)
├── shart.php          # Shart room — predict, lock, result, share
├── earn.php           # Earn coins — share (+50), invite (+250), daily (+25)
├── profile.php        # Profile + transaction history
├── db/schema.sql      # MySQL 8.x / MariaDB schema (11 tables + view)
├── api/auth.php       # Signup / login / logout / me (PHP sessions)
├── api/sharts.php     # CRUD + join / lock / cancel / settle
├── api/wallet.php     # Balance / daily / invite / share
├── inc/player_auth.php# Session guard, rate limiting, CSRF
├── js/app.js          # Core helpers, storage, ledger, theme
├── js/auth.js         # Auth UI, CSRF token handling
├── js/create.js       # Create shart form + submit
├── js/dashboard.js    # Dashboard UI, shart/matchup tabs
├── js/shart.js        # Shart room UI, join logic
├── js/matchup.js      # Admin fixed-odds matchups
├── css/style.css      # Retro arcade UI (Press Start 2P + VT323 fonts)
└── assets/            # Admin panel assets
```

### 👤 Main Interaction Flow
```
Landing → Sign Up → +500 Coins → Dashboard
Dashboard → Create Shart → Share → Friend Joins → Predict → Lock → Result → Coins → Share Again
```

### 📄 Pages

#### 1. Landing (`index.php`)
- Hero with SHART logo and tagline
- Two CTAs: **Create a Shart** / **Join a Shart**
- 🪙 Virtual Coins notice
- Public 🏆 Tournament Bets section (admin-created fixed-odds matchups)
- Session-aware: shows "GO TO DASHBOARD" after login

#### 2. Signup (`signup.php`)
- Fields: Username, Password, Confirm Password
- After signup: **+500 Shart Coins** granted
- Buttons for Create / Join

#### 3. Login (`login.php`)
- Username + Password → Dashboard
- Quickplay as `player01` / `demo123`
- CSRF-protected form

#### 4. Dashboard (`dashboard.php`)
- Greeting + coin balance (server-verified)
- **My Sharts** tab: created + joined + completed filters
- **Tournament Bets** tab: OPEN / RESULTS filters
- Create Shart button (launches to `create.php`)
- Earn Coins button (launches to `earn.php`)
- Profile button (launches to `profile.php`)
- Root-admin public matchups rendered by PHP, hydrated by JS

#### 5. Create Shart (`create.php`)
- Fields: Shart Name, Question, 2–5 options, Entry Coins, Max Players, Deadline (optional), Location (optional), Verification Method
- Verification options: Automatic | Host Decides | Community Consensus | Evidence | Multiple Verification
- JavaScript validates fields, creates the shart via the API, and returns to the Dashboard
- The launch button disables while the request is in progress and is restored if creation fails

#### 6. Shart Room (`shart.php`)
- Shows: question, options, entry fee, players/pool, verification method, code
- Buttons: **Share Shart**, **Join** (if not already in), prediction options
- **Lock**: host freezes predictions
- **Result**: host declares winner, pool splits integer rewards
- Share uses native Web Share API (fallback: copyable mock link)

#### 7. Join Shart (from dashboard)
- Enter a 6-character shart code
- Server checks MySQL first, then local cache
- Navigates to `shart.php?code=<code>`
- **Freeze fix**: 8s AbortController timeout, backdrop click to close, ESC to close, error messages

#### 8. Earn Coins (`earn.php`)
- **Share a Shart**: +50 🪙 per share (posts to social media or copies link)
- **Invite a Friend**: +250 🪙 per friend (sends link or copies to clipboard)
- **Daily Bonus**: +25 🪙 per day (check-in, once per day)
- Shows current balance + recent transactions
- **Freeze fix**: immediate `addTransaction()` so `getBalance()` updates instantly

#### 9. Profile (`profile.php`)
- Username, current coins, recent transaction history
- Logout button
- Per-user detail: balance, transactions, matchup bets, shart picks

#### 10. Admin Panel (`admin/`)
- **Dashboard**: system stats (users, transactions, coins, sharts, matchups)
- **Sharts**: list all sharts, status badges, entry/player/pool info
- **Matchups**: create / lock / settle / cancel fixed-odds bets
- **Transactions**: full coin ledger with filters (type + user search)
- **Users**: list all users with balances, per-user detail (transactions, matchup bets, shart picks)
- Demo login: `admin` / `admin123`

### 🗄️ Database (`db/schema.sql`)
MySQL 8.x / MariaDB schema with 11 tables + `v_user_balances` view:

| Table | Key purpose |
|-------|-------------|
| `users` | User accounts (username, password_hash, role) |
| `sharts` | Prediction groups (code, name, question, options, entry, maxPlayers, status, host) |
| `shart_options` | Options per shart (position-preserving) |
| `predictions` | One pick per user per shart |
| `transactions` | Coin ledger (signed amounts: credit / debit) |
| `matchups` | Admin fixed-odds bets (title, category, odds, stake_min, deadline, admin_only) |
| `matchup_options` | Two sides with fixed odds per matchup |
| `matchup_bets` | One bet per user per matchup |
| `matchup_payouts` | Winnings recorded at settlement |
| `sessions` | Optional server-side session store |
| `v_user_balances` | View: SUM of signed ledger amounts per user |

**Seed data** includes: `player01` / `demo123`, `admin` / `admin123`, demo shart `X7K92P` (7 players, 700 pool), and two demo matchups.

### ⚙️ API Endpoints (all JSON, PHP sessions + CSRF)

| Endpoint | Auth | Description |
|----------|------|-------------|
| `POST api/auth.php` | signup / login / logout / me | Returns user + balance + CSRF token |
| `POST api/sharts.php` | join / create / get / lock / cancel / settle | CRUD + shart actions (CSRF required except `get`) |
| `POST api/wallet.php` | balance / daily / invite / share | Balance checks + earn bonuses (CSRF on state-changing actions) |

**CSRF**: `X-CSRF-TOKEN` header required for all state-changing calls. Token returned on login/signup, stored in `localStorage.shart_csrf`.

### ⚡ Security Features
- **`admin_only` column** on `matchups` table (0 = visible to all, 1 = admin panel only)
- **Rate-limited login**: max 5 failures per 15 min per username+IP
- **Session hardening**: `httponly`, `samesite=Lax`, `secure` (HTTPS), `use_only_cookies`
- **CSRF protection** on all state-changing API calls
- **Password hashing**: `password_hash()` / `password_verify()` (bcrypt)
- **Prepared statements** everywhere (PDO, no emulation)

### 🛠️ Development Order (per SHARD.md)
1. **Phase 1** — Visual: retro theme, layout, buttons, forms, cards, badges, coin display
2. **Phase 2** — Screens: Landing → Login → Signup → Dashboard → Create → Shart Room → Join → Earn → Profile
3. **Phase 3** — JavaScript: mock auth, coins, shart creation, joining, prediction, locking, result, sharing
4. **Phase 4** — Polish: retro animations, hover effects, toast messages, modals, loading states, responsive layout

### 🔧 Running Locally
```bash
# 1. Import the database
mysql -uroot -p1234 < db/schema.sql

# 2. Start the PHP development server
php -S 127.0.0.1:8000

# 3. Open http://127.0.0.1:8000 in your browser

# Demo credentials:
#   Player: player01 / demo123
#   Admin:   admin   / admin123
```

## 📊 Diagrams

### 🎯 Use Case Diagram
```mermaid
use case:
    actor Player
    actor Admin
    package SHART System {
        use case Create_Shart {
            <<include>> submitForm
            <<include>> generateCode
        }
        use case Join_Shart {
            player >> enterCode
            <<include>> verifyCode
        }
        use case Earn_Coins {
            player >> shareShart
            player >> inviteFriend
            player >> claimDaily
        }
        use case View_Dashboard {
            player >> seeBalance
            player >> seeSharts
            admin >> viewStats
            admin >> manageMatchups
            admin >> viewUsers
        }
        use case Admin_Panel {
            admin >> createShart
            admin >> lockSettleCancel
            admin >> manageUsers
        }
    }
```

### 📈 Data Flow Diagram (DFD) Level 0
```mermaid
flowchart TD
    subgraph UI["User Interface"]
        direction LR
        LC[Landing Page] -->|Sign Up/Log In| AU[Auth API]
        LC -->|Create/Join Shart| CA[Create API]
        LC -->|Earn Coins| WA[Wallet API]
        LC -->|View Profile| PA[Profile API]
    end
    subgraph BACKEND["Backend (PHP + MySQL)"]
        direction TB
        AU -->|Auth + Session| DB[(MySQL Database)]
        CA -->|CRUD ops| DB
        WA -->|Balance + Ledger| DB
        PA -->|User data| DB
    end
    DB -->|Return data| AU
    DB -->|Return data| CA
    DB -->|Return data| WA
    DB -->|Return data| PA
```

### 🗂️ ER Diagram
```mermaid
erDiagram
    USERS ||--|| SHARTS : hosts
    USERS ||--|| PREDICTIONS : makes
    USERS ||--|| TRANSACTIONS : receives/initiates
    SHARTS ||--|| PREDICTIONS : has
    SHARTS ||--|| TRANSACTIONS : triggers
    SHARTS ||--|| SHART_OPTIONS : has
    PREDICTIONS ||--|| SHART_OPTIONS : references
    TRANSACTIONS ||--|| USERS : for user_id
    TRANSACTIONS ||--|| SHARTS : for shart_id
    MATCHUPS ||--|| MATCHUP_OPTIONS : has
    MATCHUPS ||--|| MATCHUP_BETS : has
    MATCHUP_BETS ||--|| USERS : placed by
```

### 🔄 Sequence Diagram — Player Joins a Shart
```mermaid
sequenceDiagram
    participant Player
    participant Browser
    participant PHP_Server
    participant MySQL
    Player->>Browser: Enter shart code
    Browser->>PHP_Server: POST api/sharts.php?action=get&code=X7K92P
    PHP_Server->>MySQL: SELECT * FROM sharts WHERE code='X7K92P'
    MySQL-->>PHP_Server: shart row + options + predictions
    PHP_Server-->>Browser: JSON shart data
    Browser->>PHP_server: POST api/auth.php?action=login
    PHP_Server->>MySQL: SELECT * FROM users WHERE username/password
    MySQL-->>PHP_Server: user row + password_hash verify
    PHP_Server-->>Browser: JSON {ok, balance, csrf}
    Browser->>PHP_Server: POST api/sharts.php?action=join&code=X7K92P&option=0&csrf=token
    PHP_Server->>MySQL: CHECK shart status + player balance + insert prediction + insert transaction
    MySQL-->>PHP_Server: updated shart data + new balance
    PHP_Server-->>Browser: JSON {ok, shart, balance}
    Browser->>Window: location.href="shart.php?code=X7K92P"
```

### 🚀 Deployment
```mermaid
graph TD
    subgraph Client["Client Side"]
        direction LTR
        L1[Browser] -->|HTTPS| CDN[Static Assets]
        L1 -->|CSS/JS| style[css/style.css]
        L1 -->|JS Logic| scripts[js/app.js, js/auth.js, ...]
    end
    subgraph Server["Server Side"]
        direction TB
        S1[PHP Development Server] -->|port 8000| L1
        S1 -->|MySQL queries| DB[(MySQL 8.x / MariaDB)]
        S1 -->|PHP Sessions| PHP_Sessions
    end
    style Server fill:#f9f9f9,stroke:#333,stroke-width:2px
    style Client fill:#e8f4fc,stroke:#333,stroke-width:2px
```
