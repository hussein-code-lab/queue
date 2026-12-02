# Smart Queue SaaS — Architecture & Coding Rules
# قواعد الهندسة المعمارية وكتابة الكود لنظام إدارة الطوابير الذكية

---

## 1. Tech Stack & Forbidden Tools
## التقنيات المعتمدة والأدوات الممنوعة

- **Backend:** PHP 8.4+, Laravel 13, MySQL 8.4, Redis / Database Queue, Laravel Reverb (WebSockets).
- **Frontend:** Blade Components (`resources/views/components`), Tailwind CSS (Dark Mode default), Alpine.js.
- **STRICTLY FORBIDDEN (ممنوع تماماً):**
  - Do NOT install or use FilamentPHP, Livewire, React, Vue, or Inertia.js.
  - ممنوع استخدام FilamentPHP أو Livewire أو React أو Vue؛ الاعتماد الكامل على Blade + Alpine.js + Tailwind CSS.
  - Do NOT write raw SQL queries unless strictly needed for performance; use Eloquent with proper eager loading (`with()`) to prevent N+1 queries.

---

## 2. Architectural Patterns (Mandatory)
## الأنماط المعمارية الإلزامية

1. **Thin Controllers & Action Pattern:**
   - Controllers must only validate input (via `FormRequest`), call a single Action class, and return a View, Redirect, or JSON response.
   - All business logic MUST live inside single-purpose classes in `app/Actions/{Domain}/` (e.g., `IssueTicketAction`, `CallNextTicketAction`).
   - ممنوع وضع منطق الأعمال داخل الـ Controllers؛ كل عملية تجارية توضع في كلاس Action مستقل.

2. **State Machine via PHP 8.4 Enums:**
   - All status fields (e.g., `TicketStatus`) MUST be backed PHP Enums in `app/Enums/`.
   - State transitions must be validated inside the Enum (e.g., `canTransitionTo(TicketStatus $next): bool`).
   - إدارة حالات التذكرة تتم حصرياً عبر PHP Enum مع التحقق من صحة الانتقال بين الحالات.

3. **Data Transfer Objects (DTOs):**
   - Pass structured data between Controllers, Actions, and Services using `readonly` DTO classes in `app/DTOs/`.
   - استخدام كلاسات DTO للقراءة فقط لتمرير البيانات بين الطبقات.

4. **Strategy Pattern for Notifications:**
   - External notifications (WhatsApp via Meta Cloud API, SMS, Log) must implement `NotificationChannelInterface` inside `app/Services/Notifications/`.
   - فصل قنوات الإشعارات بنمط Strategy لتسهيل إضافة أو تبديل مزودي الخدمة.

---

## 3. Concurrency, Multi-Tenancy & Real-Time Rules
## قواعد التزامن، تعدد المستأجرين، والبث اللحظي

- **Race Condition Prevention (منع تضارب الأرقام):**
  - Ticket sequence generation and "Call Next Ticket" operations MUST run inside `DB::transaction()` using pessimistic locking (`->lockForUpdate()`).
  - توليد أرقام التذاكر واستدعاء التذكرة التالية يجب أن يتم داخل Transaction مع قفل `lockForUpdate()`.

- **Multi-Tenancy Isolation (عزل بيانات الشركات):**
  - Every tenant-owned model MUST include `tenant_id` (or inherit scope via `branch_id`) and apply `TenantScope` automatically.
  - Guest ticket pages (`/t/{uuid}`) and TV screens (`/tv/{slug}`) authenticate via unguessable `UUID` or `tv_access_token` without requiring user login.

- **Real-Time Broadcasting (Laravel Reverb):**
  - Events implementing `ShouldBroadcast` MUST dispatch `afterCommit` (or implement `ShouldBroadcastAfterCommit`) so WebSockets never fire before database commit.
  - Broadcast channels: `branch.{branch_uuid}` (TV & Counter) and `ticket.{ticket_uuid}` (Customer mobile).

---

## 4. UI / UX & Blade Standards
## معايير الواجهات وتصميم Blade

- **Language & RTL:** Support Arabic (`dir="rtl"`) and English (`dir="ltr"`), using the **Cairo** font for Arabic interfaces.
- **Dark Mode First:** All dashboards, TV displays, and customer ticket views must default to a high-contrast Dark Mode palette (`bg-slate-950`, `text-slate-100`).
- **Componentization:** Reuse `<x-ui.*>` Blade components for buttons, badges, cards, and modals instead of repeating Tailwind utility classes.
- **TV Display Resilience:** The TV display Blade view must handle WebSocket disconnects gracefully via Alpine.js and sync state silently on reconnect.

---

## 5. Code Quality & Testing Gates
## معايير جودة الكود والاختبارات

- **Strict Types:** Every PHP file MUST start with `declare(strict_types=1);` and use full parameter and return type hints.
- **Code Style:** Follow Laravel Pint standards (`./vendor/bin/pint`).
- **Testing:** Write Feature and Architecture tests using Pest / PHPUnit covering:
  - Ticket sequence locking under concurrent requests.
  - Valid and invalid `TicketStatus` transitions.
  - Tenant data isolation.
