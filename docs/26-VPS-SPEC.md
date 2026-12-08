# Jarist — VPS Specification (Outside Iran)

**نسخه:** 1.0  
**وضعیت:** مشخصات خرید؛ پس از خرید، بخش «اطلاعات VPS خریداری‌شده» تکمیل می‌شود.  
**مخاطب:** بنیان‌گذار، DevOps، بک‌اند

---

## ۱. تصمیم معماری

برای فاز ۱، یک **VPS واحد خارج از ایران** با Docker Compose کافی است. سرویس‌ها:

- `web` — Caddy/Nginx + SSL
- `api` — Laravel
- `worker` — Horizon / صف
- `scheduler` — `schedule:work`
- `agent` — سرویس Python (در صورت فعال‌سازی)
- `postgres` — دیتابیس
- `redis` — صف/کش
- `minio` — S3-compatible (یا سرویس خارجی)
- `website` — Astro/Next (استاتیک/SSR)
- `app` — React PWA (استاتیک)

> در فاز ۲، دیتابیس و Object Storage را از VPS جدا کنید.

---

## ۲. مشخصات پیشنهادی

### فاز ۱ — راه‌اندازی و ۰ تا ۳۰۰ کاربر

| مورد | حداقل | پیشنهادی |
|---|---|---|
| CPU | ۴ vCPU | **۸ vCPU** |
| RAM | ۸ GB | **۱۶ GB** |
| دیسک | ۱۰۰ GB SSD | **۲۰۰–۳۲۰ GB NVMe** |
| پورت شبکه | ۱ Gbps | **۱ Gbps shared یا ۲.۵ Gbps** |
| ترافیک | ۵ TB | **۱۰ TB** |
| IPv4 | ۱ | ۱ |
| IPv6 | اختیاری | **بله** |
| مجازی‌سازی | KVM | **KVM** |
| OS | Ubuntu 22.04 | **Ubuntu 24.04 LTS** |
| Snapshot | اختیاری | **هفتگی** |
| DDoS | پایه | **حداقل L3/L4** |
| Location | — | **آلمان/هلند/ترکیه/امارات** (بر اساس latency ایران) |

### فاز ۲ — ۳۰۰ تا ۱٬۰۰۰ کاربر

- ۱۶ vCPU
- ۳۲ GB RAM
- ۵۰۰ GB NVMe
- دیتابیس جدا (Managed Postgres یا VPS جدا)
- Object Storage جدا
- ۲ worker جدا
- CDN
- **render worker اختیاری** برای ویدیو (CPU/GPU) یا provider ابری

### فاز ۳ — مقیاس

- چند app node پشت load balancer
- DB managed با replica
- Redis cluster
- Object Storage + CDN
- صف توزیع‌شده
- مانیتورینگ مرکزی
- **render farm / GPU autoscale** برای رسانه

---

## ۳. انتخاب Location

معیارها:

1. **Latency به ایران**: هدف < ۸۰ms برای API؛ تست با ping/mtr از چند اپراتور.
2. **پایداری مسیر**: بعضی مسیرها در ساعات پیک افت دارند.
3. **دسترسی پرداخت**: امکان پرداخت بین‌المللی یا واسطه.
4. **قوانین/تحریم**: بررسی حقوقی و امکان استفاده پایدار.
5. **دیتاسنتر**: Tier III+، برق/شبکه پشتیبان.

گزینه‌های رایج برای تست:

- آلمان (Frankfurt)
- هلند (Amsterdam)
- ترکیه (Istanbul)
- امارات (Dubai)
- فنلاند (Helsinki)

> هیچ provider خاصی تأیید نمی‌شود؛ قبل از خرید، latency و شرایط پرداخت/تحریم را بررسی کنید.

---

## ۴. مشخصات نرم‌افزاری

```text
OS: Ubuntu 24.04 LTS
Docker: 27+
Docker Compose: v2
PHP: 8.3
Node: 22 LTS
Python: 3.12
PostgreSQL: 16
Redis: 7
Caddy/Nginx: latest stable
MinIO: latest (یا S3 خارجی)
```

**پورت‌های باز:**

- 22 (فقط IPهای مدیر، ترجیحاً WireGuard)
- 80 (redirect)
- 443
- بقیه بسته

---

## ۵. امنیت اولیه

- SSH فقط با کلید؛ PasswordAuthentication no.
- کاربر non-root با sudo.
- UFW/فایروال.
- Fail2ban.
- unattended-upgrades.
- 2FA برای پنل provider.
- Backup خودکار.
- Secrets در `.env` با دسترسی 600؛ در آینده Secret Manager.
- بدون expose دیتابیس/Redis به اینترنت.
- Docker network داخلی.
- TLS با Let’s Encrypt.
- HSTS.
- Rate limit در reverse proxy.
- Log rotation.
- Monitoring agent (Sentry/Netdata/Uptime).

---

## ۶. DNS و دامنه

| رکورد | مقصد |
|---|---|
| `jarist.ir` | website |
| `www.jarist.ir` | redirect |
| `app.jarist.ir` | app |
| `api.jarist.ir` | API |
| `admin.jarist.ir` | Filament/Admin |
| `staging.jarist.ir` | staging |
| `cdn.jarist.ir` | CDN/static |
| `status.jarist.ir` | status page |

- IPv4 + IPv6 (A/AAAA).
- TTL پایین در زمان مهاجرت.
- SSL خودکار.
- DMARC/SPF/DKIM برای ایمیل.

---

## ۷. بکاپ

| داده | فرکانس | محل |
|---|---|---|
| PostgreSQL | روزانه | Offsite S3 |
| Object Storage | Versioning | S3 |
| Snapshot VPS | هفتگی | Provider |
| Config/Secrets | تغییر | Password Manager |
| Logs | ۳۰ روز | Loki/S3 |

- تست restore ماهانه.
- RPO < 24h.
- RTO < 4h.
- Backup رمزنگاری‌شده.

---

## ۸. چک‌لیست خرید

- [ ] Latency ایران تست شد.
- [ ] پرداخت و تمدید بررسی شد.
- [ ] KVM و Ubuntu 24.04.
- [ ] ۸ vCPU / ۱۶ GB / ۲۰۰ GB NVMe.
- [ ] IPv4 + IPv6.
- [ ] Snapshot هفتگی.
- [ ] DDoS پایه.
- [ ] پنل/API برای مدیریت.
- [ ] Backup/restore.
- [ ] شرایط بازپرداخت.
- [ ] دسترسی root/SSH.
- [ ] مستندات provider.

---

## ۹. اطلاعات VPS خریداری‌شده

> این بخش را بعد از خرید تکمیل کنید. **رمزها را اینجا ذخیره نکنید؛ فقط به Password Manager اشاره کنید.**

| فیلد | مقدار |
|---|---|
| Provider | — |
| Plan / Product | — |
| Location / Datacenter | — |
| Hostname | — |
| IPv4 | — |
| IPv6 | — |
| SSH Port | 22 |
| SSH User | deploy |
| SSH Key Fingerprint | — |
| Root Password | در Password Manager |
| Control Panel URL | — |
| Billing Cycle | — |
| Renewal Date | — |
| Support Contact | — |
| CPU / RAM / Disk | — |
| Bandwidth | — |
| OS | Ubuntu 24.04 LTS |
| Snapshot Policy | — |
| Backup Policy | — |
| Notes | — |

---

## ۱۰. بعد از خرید

1. تغییر رمز/کلید.
2. ساخت کاربر deploy.
3. نصب Docker/Compose.
4. تنظیم فایروال.
5. اتصال دامنه.
6. نصب Caddy/SSL.
7. استقرار compose.
8. migration + seed.
9. health check.
10. backup + monitoring.
11. ثبت اطلاعات در جدول بالا.
12. تست latency از ایران.
