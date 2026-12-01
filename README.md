# ColdGuard: Multi-tenant Cold-Chain Alert Engine

**GitHub Repository:** `https://github.com/milon-kumar/cold-chain-engine.git` <br/>
**Api Documentation:** `https://documenter.getpostman.com/view/17293494/2sBYPwYCJP`<br/>
**Test Webhook Site:** `https://webhook.site/1b51c0a9-8368-4f48-a905-6e751e4bc24c`

ColdGuard একটি **API-first backend** সিস্টেম। ওষুধ ও খাদ্য উৎপাদনকারী কোম্পানিগুলোর (Tenant) ফ্রিজ বা কোল্ড-স্টোরেজের সেন্সর প্রতি মিনিটে তাপমাত্রার ডাটা পাঠায়। সিস্টেমটি সেই রিডিং গ্রহণ করে, কোম্পানির নির্ধারিত রুল যাচাই করে এবং রুল ভঙ্গ হলে কোম্পানির নিজস্ব URL-এ **HMAC-সাইন করা webhook** পাঠায়। এখানে সম্পূর্ণ ডাটা আইসোলেশন নিশ্চিত করা হয়েছে, যাতে এক কোম্পানির ডাটা অন্য কোম্পানি কোনোভাবেই দেখতে না পায়।

---



## ১. Setup Instructions

### পূর্বশর্ত
- PHP 8.2+ এবং Composer
- MySQL
- Redis ( অথবা `.env`-এ `QUEUE_CONNECTION=database` ব্যবহার করা )

### ইনস্টলেশন ধাপসমূহ

১. রিপোজিটরি ক্লোন এবং ডিপেন্ডেন্সি ইনস্টল করুন:
```bash
git clone https://github.com/milon-kumar/cold-chain-engine.git cold-chain-engine
cd cold-chain-engine

composer install
cp .env.example .env
php artisan key:generate
```

২. MySQL-এ ডাটাবেস তৈরি করুন:
```bash
mysql -u root -p -e "CREATE DATABASE cold_chain CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

৩. `.env` ফাইলে ডাটাবেস ও কিউ (Queue) কনফিগার করুন:
```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cold_chain
DB_USERNAME=root
DB_PASSWORD=your_password

QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

৪. ডাটাবেস মাইগ্রেশন ও সিড (Seed) চালান:
```bash
php artisan migrate:fresh --seed
```
*(Seeder দুটি ডেমো কোম্পানি তৈরি করবে এবং টার্মিনালে প্রতিটি কোম্পানির সেন্সর API Key একবারই প্রিন্ট করবে। ডাটাবেসে শুধু SHA-256 হ্যাশ থাকে, তাই এখান থেকেই কপি করে সংরক্ষণ করুন।)*

### Seed করা ডেমো ইউজারসমূহ

| Tenant | Role | Email | Password |
|---|---|---|---|
| Square Pharma (id: 1) | Owner | `owner@square.test` | `password` |
| Square Pharma (id: 1) | Staff | `staff@square.test` | `password` |
| Beximco (id: 2) | Owner | `owner@beximco.test` | `password` |
| Beximco (id: 2) | Staff | `staff@beximco.test` | `password` |

### প্রজেক্ট রান করা
লোকাল এনভায়রনমেন্টে ৪টি আলাদা টার্মিনালে নিচের প্রসেসগুলো চালু রাখুন:
```bash
php artisan serve                              # API সার্ভার চালু করা
php artisan queue:work --queue=readings        # Alert engine worker
php artisan queue:work --queue=webhooks        # Webhook delivery worker (আলাদা)
php artisan schedule:work                      # Offline sensor detection (প্রতি মিনিটে)
```

*(বিকল্প: `docker compose up --build` কমান্ডের মাধ্যমেও পুরো সিস্টেমটি একবারে চালানো যাবে।)*

---

## ২. Architecture Overview (সিস্টেম আর্কিটেকচার)

সিস্টেমটি মূলত দুটি প্রধান প্রবাহে (Data Flow) কাজ করে: **সেন্সর ইনজেশন পথ** (API Key ভিত্তিক) এবং **ড্যাশবোর্ড/ইউজার পথ** (Sanctum Token ভিত্তিক)।

```mermaid
flowchart LR
    S[Sensor] -->|POST /api/readings<br/>X-Api-Key| API[Ingestion API]
    API -->|Validate + 202 Accepted| Q1[(Queue: readings)]
    Q1 --> W1[ProcessSensorReadingJob]
    W1 -->|insertOrIgnore + lockForUpdate| DB[(Database)]
    W1 -->|Alert হলে| Q2[(Queue: webhooks)]
    Q2 --> W2[SendWebhookJob]
    W2 -->|HMAC Signed POST| T[Tenant Webhook URL]
    W2 -->|প্রতি চেষ্টার লগ| DB

    U[Owner / Staff] -->|Bearer Token + X-Tenant-ID| D[Dashboard API]
    D -->|Policy via can: middleware| DB

    CRON[Scheduler: প্রতি মিনিট] -->|Silent sensor খোঁজে| DB
    CRON -->|sensor.offline| Q2
```

- **Fast Flow:** `POST /api/readings` রিকোয়েস্ট আসার সাথে সাথে API Key ও ইনপুট ভ্যালিডেট করে ডাটা `readings` Queue-তে পাঠিয়ে দেয় এবং তাৎক্ষণিক `202 Accepted` রেসপন্স দেয়। HTTP রিকোয়েস্টের ভেতরে কোনো ডাটাবেস রাইট অপারেশন হয় না, ফলে হাজার হাজার সেন্সর একসাথে ডাটা পাঠালেও সিস্টেম স্লো হয় না।
- **Isolated Queues:** রিডিং প্রসেসিং (`readings`) এবং ওয়েবহুক ডেলিভারি (`webhooks`) সম্পূর্ণ আলাদা Queue and Worker চলে। ফলে কোনো একটি কোম্পানির ওয়েবহুক সার্ভার ডাউন বা স্লো থাকলেও অন্য কোম্পানির রিডিং প্রসেসিং বা অ্যালার্ট ডেলিভারিতে কোনো প্রভাব পড়ে না।
- **Offline Sensor Monitoring:** প্রতি মিনিটে চলা Laravel Scheduler (`sensors:check-offline`) যেসব সেন্সর নির্ধারিত সময়ের (`offline_after_minutes`) বেশি সময় ধরে কোনো ডাটা পাঠায়নি, সেগুলো শনাক্ত করে একবারই `sensor.offline` ইভেন্ট ট্রিগার করে।

---

## ৩. Multi-tenancy Strategy (মাল্টি-টেন্যান্সি ও সিকিউরিটি কৌশল)

সিস্টেমটি **Single-Database Shared-Schema** মডেলে কঠোরভাবে টেন্যান্ট আইসোলেশন নিশ্চিত করে:

- **দুই স্তরের অথেনটিকেশন:**
  - **Dashboard Users (Owner/Staff):** Laravel Sanctum টোকেনের পাশাপাশি হেডারে `X-Tenant-ID` পাঠাতে হয়। `ResolveTenantFromUser` মিডলওয়্যার যাচাই করে ইউজারটি উক্ত টেন্যান্টের সদস্য কি না।
  - **Sensors:** সেন্সরগুলো হেডারে `X-Api-Key` পাঠায়, যা SHA-256 হ্যাশ করে ডাটাবেসের `tenants.api_key_hash`-এর সাথে মিলিয়ে টেন্যান্ট শনাক্ত করা হয়।
- **Global Scope ও স্বয়ংক্রিয় ফিল্টারিং:** `tenants` বাদে প্রতিটি টেবিলে `tenant_id` কলাম রয়েছে। `BelongsToTenant` ট্রেইট এবং `TenantScope` (Global Scope) ব্যবহারের ফলে প্রতিটি ডাটাবেস কুয়েরিতে স্বয়ংক্রিয়ভাবে `WHERE tenant_id = ?` যুক্ত হয়। নতুন রেকর্ড তৈরির সময় `creating` হুক নিজে থেকেই `tenant_id` বসিয়ে দেয় এবং `$guarded` থাকার কারণে ইউজার চাইলেও অন্যের `tenant_id` ইনজেক্ট করতে পারে না।
- **Existence Leak প্রতিরোধ (404 vs 403):** কোনো ইউজার অন্য টেন্যান্টের রিসোর্স অ্যাক্সেস করার চেষ্টা করলে সিস্টেম `403 Forbidden`-এর বদলে `404 Not Found` রিটার্ন করে, যাতে অন্য কোম্পানির ডাটার অস্তিত্বও বোঝা না যায়।
- **Queue Worker Context Safety:** ব্যাকগ্রাউন্ড জবে HTTP মিডলওয়্যার চলে না বলে প্রতিটি জব শুরুতে নিজস্ব `tenant_id` সেট করে এবং `finally` ব্লকে তা মুছে ফেলে, যাতে একই ওয়ার্কার প্রসেসে পরবর্তী জবে ডাটা লিক না হয়।
- **RBAC (Gate + Policy):** কন্ট্রোলারে কোনো অথরাইজেশন লজিক নেই। `Owner` সব কাজ করতে পারে, কিন্তু `Staff` শুধু ডাটা ও রিপোর্ট দেখতে পারে (কোনো রুল বা ওয়েবহুক তৈরি/পরিবর্তন করতে গেলে `403` পায়)।

---

## ৪. How Alert States and Webhook Retries Work

### ক) Alert State Machine (`OK → ALERTING → RESOLVED`)
প্রতিটি অ্যালার্ট রুল একটি স্টেট মেশিন অনুসরণ করে এবং সার্ভারের সময়ের বদলে **সেন্সরের নিজস্ব `timestamp`** ধরে হিসাব করে:

```
        রুল ভঙ্গ হলে, ঘড়ি চালু
   OK ──────────────────────────► (breach_started_at সেট হয়)
    ▲                                     │ টানা duration_minutes পূর্ণ হলে
    │ স্বাভাবিক হলে ঘড়ি রিসেট              ▼
    │                                 ALERTING ──► alert.triggered webhook (একবারই)
    │                                     │
    │                                     │ তাপমাত্রা স্বাভাবিক হলে
    └─────────────────────────────── RESOLVED ──► alert.resolved webhook
```

1. **OK → Breach Tracking:** তাপমাত্রা নির্ধারিত সীমা অতিক্রম করলে `breach_started_at` টাইমস্ট্যাম্প রেকর্ড হয়, কিন্তু সাথে সাথে অ্যালার্ট হয় না।
2. **ALERTING:** টানা `duration_minutes` সময় ধরে তাপমাত্রা সীমার বাইরে থাকলে স্টেট `ALERTING`-এ যায় এবং একবারই `alert.triggered` ওয়েবহুক পাঠানো হয়। পরবর্তী রিডিংগুলোতে তাপমাত্রা খারাপ থাকলেও বারবার ডুপ্লিকেট ওয়েবহুক পাঠানো হয় না।
3. **RESOLVED:** তাপমাত্রা স্বাভাবিক সীমায় ফিরে এলে স্টেট `RESOLVED` হয় এবং `alert.resolved` ওয়েবহুক পাঠানো হয়।
4. **Concurrency & Edge Cases:**
   - **Duplicate Readings:** `UNIQUE(sensor_id, recorded_at)` ইনডেক্স ও `insertOrIgnore` ব্যবহার করায় একই রিডিং একাধিকবার এলে সিস্টেম তা উপেক্ষা করে।
   - **Race Condition:** `lockForUpdate()` এবং ডাটাবেস ট্রানজ্যাকশন ব্যবহার করায় একই সেন্সরের একাধিক জব একসাথে চললেও স্টেট নষ্ট হয় না।
   - **Out-of-Order Data:** `last_processed_at`-এর চেয়ে পুরনো টাইমস্ট্যাম্পের রিডিং ডাটাবেসে সেভ হলেও বর্তমান অ্যালার্ট স্টেট পরিবর্তন করে না।

### খ) Webhook Delivery ও Retry মেকানিজম
- **HMAC-SHA256 Signing:** প্রতিটি ওয়েবহুক রিকোয়েস্টের র' বডি (Raw Body) এন্ডপয়েন্টের সিক্রেট কী দিয়ে সাইন করে `X-Signature` হেডারে পাঠানো হয়, যাতে রিসিভার তথ্যের সত্যতা যাচাই করতে পারে।
- **Exponential Backoff Retry:** রিসিভার সার্ভার `2xx` রেসপন্স না দিলে বা ৫ সেকেন্ডের মধ্যে টাইমআউট হলে জবটি স্বয়ংক্রিয়ভাবে **১ মিনিট, ২ মিনিট, ৪ মিনিট, ৮ মিনিট এবং ১৬ মিনিট** পরপর মোট ৫ বার রিট্রাই করে (সর্বমোট ৬ বার চেষ্টা)।
- **Idempotency (`X-Event-Id`):** প্রতিটি রিট্রাইয়ে একই `X-Event-Id` (UUID) পাঠানো হয়, যাতে রিসিভার সার্ভার ডুপ্লিকেট ইভেন্ট শনাক্ত করতে পারে।
- **Delivery Logs & Manual Resend:** প্রতিটি চেষ্টার স্ট্যাটাস, রেসপন্স কোড ও বডি `webhook_deliveries` টেবিলে লগ থাকে। Owner চাইলে `POST /api/webhook-deliveries/{id}/resend` দিয়ে ম্যানুয়ালিও পুনরায় পাঠাতে পারেন।
- **SSRF Protection:** লোকালহোস্ট বা প্রাইভেট আইপিতে রিকোয়েস্ট যাওয়া আটকাতে URL সেভ করার সময় এবং ওয়েবহুক পাঠানোর ঠিক আগমুহূর্তে দুই স্তরে DNS ও IP যাচাই করা হয় এবং HTTP রিডাইরেক্ট বন্ধ রাখা হয়।

---

## ৫. Key Design Decisions and Trade-offs

### মূল ডিজাইন সিদ্ধান্তসমূহ (Key Design Decisions)
- **API Key-র জন্য bcrypt-এর বদলে SHA-256:** `bcrypt` প্রতিবার আলাদা সল্ট (Salt) তৈরি করে বলে হ্যাশ দিয়ে সরাসরি ডাটাবেসে টেন্যান্ট খোঁজা সম্ভব নয়। যেহেতু API Key একটি দীর্ঘ র‍্যান্ডম স্ট্রিং, তাই দ্রুত লুকআপের জন্য `SHA-256` হ্যাশ ব্যবহার করা হয়েছে।
- **DB Transaction-এর পর ওয়েবহুক ডিসপ্যাচ (`afterCommit`):** ডাটাবেস ট্রানজ্যাকশন সফলভাবে কমিট হওয়ার পরেই ওয়েবহুক জব কিউ-তে পাঠানো হয়, যাতে ওয়ার্কার জবটি তুলে নেওয়ার সময় ডাটাবেসে অ্যালার্টের ডাটা অবশ্যই উপস্থিত থাকে।
- **পেলোড ছাড়া সাধারণ ডাটা কিউ করা:** কিউ-তে পুরো Eloquent মডেল সিরিয়ালাইজ না করে শুধুমাত্র প্রিমিটিভ ডাটা (ID, ভ্যালু, টাইমস্ট্যাম্প) পাঠানো হয়, যা Redis মেমোরি সাশ্রয় করে এবং স্টেল (Stale) মডেল জনিত বাগ এড়ায়।
- **N+1 মুক্ত রিপোর্টিং API:** সেন্সর স্ট্যাটাস রিপোর্টে প্রতিটি সেন্সরের সর্বশেষ রিডিং আনার জন্য আলাদা কুয়েরির বদলে `correlated subquery` এবং ইনডেক্সিং ব্যবহার করা হয়েছে।

### সীমাবদ্ধতা ও ট্রেড-অফ (Known Trade-offs)
- **Out-of-Order রিডিং স্টেট বদলায় না:** দেরিতে আসা (Late-arriving) পুরনো রিডিং শুধু হিস্ট্রি টেবিলে সেভ হয়, কিন্তু বর্তমান অ্যালার্ট স্টেট পরিবর্তন করে না। বাস্তব সময়ের অ্যালার্টিংয়ে পুরনো ডাটা দিয়ে বর্তমান অবস্থা উল্টে দেওয়া ঝুঁকিপূর্ণ হওয়ায় এই ট্রেড-অফ নেওয়া হয়েছে।
- **At-Least-Once Webhook Delivery:** নেটওয়ার্ক জটিলতায় রিসিভার সার্ভার রিকোয়েস্ট প্রসেস করার পর যদি রেসপন্স পাঠাতে দেরি করে (৫ সেকেন্ডের বেশি), তবে সিস্টেম সেটিকে ফেইল ধরে আবার পাঠাতে পারে। তাই রিসিভার প্রান্তে `X-Event-Id` ব্যবহার করে Idempotency নিশ্চিত করতে হবে।
- **Webhook Secret সংরক্ষণ:** HMAC সিগনেচার তৈরির জন্য মূল সিক্রেট কী প্রয়োজন হয় বলে এটি হ্যাশ করা সম্ভব নয় (বর্তমানে প্লেইন টেক্সটে আছে; প্রোডাকশনে Laravel-এর `encrypted` কাস্ট ব্যবহার করে অ্যাপ্লিকেশন লেভেলে এনক্রিপ্ট করে রাখা উচিত)।
- **অনলাইন/অফলাইন স্ট্যাটাস:** যেসব সেন্সর রেজিস্ট্রেশনের পর কখনোই কোনো ডাটা পাঠায়নি (`last_seen_at` ফাঁকা), সেগুলোকে অফলাইন হিসেবে অ্যালার্ট না দিয়ে `no_data` স্ট্যাটাসে রাখা হয়েছে।

---

## ৬. API Reference ও Demo Tools

### প্রধান Endpoints
- `POST /api/login` — লগইন করে Bearer Token নেওয়া
- `POST /api/readings` — সেন্সর রিডিং পাঠানো (`X-Api-Key` হেডারসহ)
- `GET/POST/PUT/DELETE /api/sensors` — সেন্সর ম্যানেজমেন্ট
- `GET/POST/PUT/DELETE /api/alert-rules` — অ্যালার্ট রুল ম্যানেজমেন্ট
- `GET/POST/PUT/DELETE /api/webhook-endpoints` — ওয়েবহুক এন্ডপয়েন্ট ম্যানেজমেন্ট
- `POST /api/webhook-deliveries/{id}/resend` — ফেইল হওয়া ওয়েবহুক পুনরায় পাঠানো
- `GET /api/reports/alerts`, `/sensor-status`, `/webhook-deliveries` — রিপোর্টিং API

### Automated Tests ও Simulation চালানো
```bash
# টেস্ট স্যুট রান করা
php artisan config:clear
php artisan test

# সেন্সর সিমুলেটর চালানো (Breach ও Alert টেস্ট করার জন্য)
php scripts/simulate-sensors.php --key=sk_live_... --scenario=breach

# লোকাল মক ওয়েবহুক রিসিভার চালানো
WEBHOOK_SECRET=whsec_... php -S 127.0.0.1:9000 scripts/mock-receiver.php
```