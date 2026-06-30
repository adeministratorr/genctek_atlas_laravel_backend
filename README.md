# GençTek Atlas Laravel Backend API

Bu repo, GençTek Atlas için hazırlanmış Laravel tabanlı REST API sunucusudur.
React/Vite Laravel frontend, Android istemci veya başka istemciler bu API üzerinden veri alır ve yazar.

Mevcut ana GençTek Atlas web uygulaması Firebase tabanlı ayrı bir projedir. Bu backend, Firebase yerine SQL veritabanı ve Laravel API kullanmak isteyen alternatif mimari içindir.

## Proje Bilgilendirmesi (TR)

GençTek Atlas, Türkiye genelindeki teknoloji etkinliklerini, öğrenci projelerini ve okul çalışmalarını harita tabanlı bir platformda görünür kılmayı amaçlayan eğitim odaklı bir projedir.

Platformun ana hedefi; öğrencilerin ürettiği projeleri, öğretmenlerin yürüttüğü etkinlikleri ve okulların teknoloji çalışmalarını tek bir Atlas deneyiminde toplamaktır. Ziyaretçiler onaylanmış etkinlik ve projeleri keşfedebilir. Öğrenci, öğretmen, okul yöneticisi, koordinatör, komisyon ve admin rolleri ise kendi yetkilerine göre başvuru, moderasyon, grup, mesajlaşma, bildirim ve analiz ekranlarını kullanır.

Bu Laravel backend, GençTek Atlas'ın API ve veri katmanıdır. React/Vite frontend ve ileride geliştirilecek mobil istemciler bu API'ye bağlanır. Backend; kullanıcı girişi, rol kontrolü, etkinlik/proje kayıtları, moderasyon, çalışma grupları, görevler, duyurular, direkt mesajlaşma, bildirimler, dosya yükleme ve dashboard özetlerinden sorumludur.

### Backend'in Projedeki Görevi

| Alan | Açıklama |
| --- | --- |
| Kimlik doğrulama | Kullanıcı kayıt, giriş, çıkış ve token yönetimi Laravel Sanctum ile yapılır. |
| Rol sistemi | Öğrenci, öğretmen, müdür, koordinatör, komisyon ve admin rolleri ayrı yetkilerle çalışır. |
| Atlas verileri | Etkinlikler, projeler, şehirler, ilçeler ve okullar API üzerinden sunulur. |
| Moderasyon | Yeni etkinlik, proje, kullanıcı ve başvurular onay akışına girer. |
| Portal | Çalışma grupları, görevler, duyurular, mesajlar ve bildirimler yönetilir. |
| Dosya yükleme | Görsel, belge ve prompt dosyaları Laravel Storage ile saklanır. |
| Güvenlik | Onay bekleyen kayıtlar, özel mesajlar, grup verileri ve öğrenci bilgileri yetkiye göre korunur. |

### Kullanıcı Rolleri

| Rol | Kısa Açıklama |
| --- | --- |
| Ziyaretçi | Onaylanmış etkinlik ve projeleri inceler. |
| Öğrenci | Proje gönderir, gruplara katılır, görevlerini ve bildirimlerini takip eder. |
| Öğretmen | Etkinlik başvuruları, öğrenciler ve çalışma gruplarıyla ilgilenir. |
| Müdür | Okul düzeyindeki öğrenci, grup ve etkinlik özetlerini takip eder. |
| Koordinatör | Şehir veya bölge düzeyindeki kayıtları ve özetleri inceler. |
| Komisyon | Yetki alanındaki başvuru ve moderasyon süreçlerine destek olur. |
| Admin | Kullanıcı, kayıt, moderasyon, rol ve sistem yönetimini yapar. |

## Project Information (EN)

GençTek Atlas is an education-focused platform designed to make technology events, student projects, and school activities across Turkey visible through a map-based experience.

The main goal is to collect student-made projects, teacher-led events, and school technology work in one Atlas interface. Public visitors can explore approved events and projects. Students, teachers, principals, coordinators, commission users, and admins use different dashboards and workflows based on their roles.

This Laravel backend is the API and data layer of GençTek Atlas. The React/Vite frontend and future mobile clients connect to this API. The backend is responsible for authentication, role-based access, event and project records, moderation, study groups, tasks, announcements, direct messaging, notifications, file uploads, and dashboard summaries.

### Backend Responsibilities

| Area | Description |
| --- | --- |
| Authentication | Registration, login, logout, and token management are handled with Laravel Sanctum. |
| Role system | Student, teacher, principal, coordinator, commission, and admin roles have separate permissions. |
| Atlas data | Events, projects, cities, districts, and schools are served through API endpoints. |
| Moderation | New events, projects, users, and applications go through an approval workflow. |
| Portal | Study groups, tasks, announcements, messages, and notifications are managed here. |
| File uploads | Images, documents, and prompt files are stored with Laravel Storage. |
| Security | Pending records, private messages, group data, and student information are protected by authorization checks. |

### User Roles

| Role | Short Description |
| --- | --- |
| Visitor | Views approved events and projects. |
| Student | Submits projects, joins groups, and follows tasks and notifications. |
| Teacher | Manages event applications, students, and study groups. |
| Principal | Follows school-level student, group, and event summaries. |
| Coordinator | Reviews city or region-level records and summaries. |
| Commission | Supports application and moderation workflows in an assigned scope. |
| Admin | Manages users, records, moderation, roles, and system operations. |

## Etkinlik Haritası Boilerplate'i Olarak Kullanım (TR)

Bu backend yalnızca GençTek Atlas'a özel bir API değildir. Şehir, okul, kurum veya topluluk bazlı etkinlik haritası (activity map) projeleri için yeniden kullanılabilir bir Laravel başlangıç altyapısıdır. Buradaki "boilerplate", yeni bir projeye temel olacak hazır iskelet anlamına gelir.

Bu iskelet şu tür projelere uyarlanabilir:

- Okul, il veya bölge bazlı etkinlik haritası
- Öğrenci proje atlası
- Kurum içi etkinlik ve başvuru portalı
- Hackathon, fuar, çalıştay veya kamp haritası
- Şehir bazlı duyuru, başvuru ve üretim izleme paneli

Backend tarafında hazır gelen tekrar kullanılabilir parçalar:

| Parça | Boilerplate İçindeki Görevi |
| --- | --- |
| Laravel API yapısı | Harita, etkinlik, proje, başvuru, okul ve kullanıcı verilerini REST endpointleriyle sunar. |
| Kimlik doğrulama | Laravel Sanctum ile token tabanlı kayıt, giriş ve çıkış akışı sağlar. |
| Rol ve yetki modeli | Öğrenci, öğretmen, müdür, koordinatör, komisyon ve admin benzeri rollere ayrılabilen bir yetki zemini verir. |
| Moderasyon akışı | Yeni etkinlik, proje, kullanıcı ve başvuruların onay bekleyen durumdan yayınlanmasına uygun yapı sunar. |
| Konum ve okul verisi | İl, ilçe ve okul listeleriyle harita ve form seçimlerini besler. |
| Çalışma grupları | Grup, davet kodu, görev, duyuru ve mesajlaşma gibi portal işlevleri için temel sağlar. |
| Dosya yükleme | Etkinlik görselleri, belgeler ve prompt dosyaları için Laravel Storage tabanlı upload akışı sunar. |
| Seed verileri | Demo etkinlik, proje, grup, şehir, ilçe ve okul verileriyle hızlı başlangıç yapılmasını sağlar. |

Yeni bir activity map projesine uyarlarken genelde şu alanlar değiştirilir:

- Proje adı, logo, görseller ve public asset yolları
- Tema adları, renkleri ve kategori mantığı
- Şehir, ilçe, okul veya kurum veri dosyaları
- Rol adları ve hangi rolün hangi işlemi yapabileceği
- Moderasyon kuralları, onay akışları ve dashboard özetleri
- Demo seed verileri ve production ortamında kullanılacak gerçek veriler
- CORS, frontend adresleri, veritabanı, dosya depolama ve mail ayarları

Production kullanımı için bu repoyu doğrudan kopyalamadan önce `.env` değerleri, varsayılan demo kullanıcıları, dosya yükleme limitleri, rate limit ayarları ve rol bazlı güvenlik kontrolleri proje ihtiyacına göre yeniden gözden geçirilmelidir.

## Activity Map Boilerplate Usage (EN)

This backend is not only a GençTek Atlas-specific API. It is also a reusable Laravel starter backend for city, school, organization, or community-based activity map projects. In this context, "boilerplate" means a ready project skeleton that can be adapted for a new product.

It can be adapted for projects such as:

- School, city, or regional activity maps
- Student project atlases
- Internal event and application portals
- Hackathon, fair, workshop, or camp maps
- City-based announcement, application, and production tracking dashboards

Reusable backend building blocks:

| Building Block | Role in the Boilerplate |
| --- | --- |
| Laravel API structure | Serves map, event, project, application, school, and user data through REST endpoints. |
| Authentication | Provides token-based registration, login, and logout with Laravel Sanctum. |
| Role and permission model | Gives a flexible base for roles similar to student, teacher, principal, coordinator, commission, and admin. |
| Moderation workflow | Supports publishing flows where new events, projects, users, and applications start as pending records. |
| Location and school data | Feeds map screens and form selections with city, district, and school lists. |
| Study groups | Provides a base for groups, invite codes, tasks, announcements, and messaging. |
| File uploads | Uses Laravel Storage for event images, documents, and prompt files. |
| Seed data | Enables a fast local start with demo events, projects, groups, cities, districts, and schools. |

When adapting it to a new activity map project, the usual changes are:

- Project name, logo, images, and public asset paths
- Theme names, colors, and category logic
- City, district, school, or organization data files
- Role names and role-based permissions
- Moderation rules, approval flows, and dashboard summaries
- Demo seed data and real production data
- CORS, frontend URLs, database, file storage, and mail settings

Before using this repository in production, review `.env` values, default demo users, upload limits, rate limits, and role-based security checks according to the needs of the new project.

## Önemli Veri Dosyaları (TR)

Bu backend bazı verileri Laravel migration ve seeder akışıyla SQL veritabanına aktarır. Aşağıdaki dosyalar uygulamanın başlangıç verisi, okul/ilçe araması ve görsel URL'lerinin çalışması için önemlidir.

| Dosya / Klasör | Ne İçerir? | Nerede Kullanılır? |
| --- | --- | --- |
| `database/seeders/data/firebase_seed.json` | Firebase uygulamasındaki örnek içeriklerden dışa aktarılan 47 etkinlik, 3 proje ve 5 çalışma grubu. | `FirebaseSeedSeeder` bu dosyayı okuyarak `events`, `projects` ve `study_groups` tablolarını doldurur. |
| `database/seeders/data/districts.json` | İl, ilçe, plaka kodu ve okul sayısı bilgileri. | `DistrictSeeder` tarafından `districts` tablosuna aktarılır; `/api/locations/districts` endpointini besler. |
| `database/seeders/data/schools/*.json` | 81 il için okul listeleri. Toplam 54.800 okul kaydı içerir. | `SchoolSeeder` tarafından `schools` tablosuna aktarılır; `/api/locations/schools` endpointini besler. |
| `public/assets/robotics_coding_fest.png` | Robotik kodlama etkinliği için yerel görsel. | Seed etkinliklerinde `/assets/robotics_coding_fest.png` olarak referanslanır. |
| `public/assets/konya-innopark-20260521.jpg` | Konya GençTEK Teknolojiye Yolculuk etkinliği için yerel görsel. | Seed etkinliklerinde `/assets/konya-innopark-20260521.jpg` olarak referanslanır. |
| `public/assets/hero.png` | Genel tanıtım ve fallback görseli. | Frontend bazı tema veya kart görselleri için `/assets/hero.png` yolunu kullanır. |
| `public/assets/logo.png` ve `public/logo.png` | GençTek Atlas logo görselleri. | Frontend fallback görseli, favicon/marka alanları ve public logo yolu için kullanılır. |
| `public/assets/map/turkey.svg` | Türkiye haritası SVG dosyası. | Backend doğrudan işlemez; aynı public yolun istemcilerde çalışması için tutulur. |
| `public/favicon.svg` ve `public/icons.svg` | Tarayıcı ve ikon varlıkları. | Frontend veya statik istemci çıktıları bu public dosyaları kullanabilir. |
| `database/database.sqlite` | Yerel geliştirme veritabanı. | `php artisan migrate --seed` sonrası oluşan/yenilenen lokal veridir; kaynak veri kabul edilmemelidir. |

> Not: `database/seeders/data/*` altındaki dosyalar kaynak veri gibi düşünülmelidir. `database/database.sqlite` ise yerel çalışma çıktısıdır; production için MySQL/MariaDB gibi ayrı bir veritabanı önerilir.

## Important Data Files (EN)

This backend imports some initial data into the SQL database through Laravel migrations and seeders. The files below are important for seed content, school/district lookup, and public image URLs.

| File / Folder | What It Contains | Where It Is Used |
| --- | --- | --- |
| `database/seeders/data/firebase_seed.json` | Exported sample content from the Firebase app: 47 events, 3 projects, and 5 study groups. | `FirebaseSeedSeeder` reads this file and fills the `events`, `projects`, and `study_groups` tables. |
| `database/seeders/data/districts.json` | City, district, plate code, and school count data. | Imported by `DistrictSeeder` into the `districts` table; feeds `/api/locations/districts`. |
| `database/seeders/data/schools/*.json` | School lists for all 81 provinces. It contains 54,800 school records in total. | Imported by `SchoolSeeder` into the `schools` table; feeds `/api/locations/schools`. |
| `public/assets/robotics_coding_fest.png` | Local image for the robotics coding event. | Referenced by seeded events as `/assets/robotics_coding_fest.png`. |
| `public/assets/konya-innopark-20260521.jpg` | Local image for the Konya GençTEK Technology Journey event. | Referenced by seeded events as `/assets/konya-innopark-20260521.jpg`. |
| `public/assets/hero.png` | General hero and fallback image. | Used by the frontend for some theme or card fallback images through `/assets/hero.png`. |
| `public/assets/logo.png` and `public/logo.png` | GençTek Atlas logo images. | Used for fallback visuals, branding areas, and public logo paths. |
| `public/assets/map/turkey.svg` | Turkey SVG map file. | The backend does not process it directly; it is kept so the same public path works for clients. |
| `public/favicon.svg` and `public/icons.svg` | Browser and icon assets. | Can be used by the frontend or static client builds. |
| `database/database.sqlite` | Local development database. | Local output generated or refreshed after `php artisan migrate --seed`; it should not be treated as canonical source data. |

> Note: Files under `database/seeders/data/*` should be treated as source seed data. `database/database.sqlite` is a local runtime artifact; use a separate database such as MySQL/MariaDB for production.

## Kısa Özet

- Laravel 13 ve PHP 8.3 kullanır.
- API kimlik doğrulaması Laravel Sanctum token sistemiyle yapılır.
- Yerel geliştirmede SQLite, canlı ortamda MySQL veya MariaDB kullanılabilir.
- Etkinlik ve proje kayıtları önce bekleyen durumda açılır.
- Public kullanıcılar sadece onaylanmış etkinlik ve projeleri görebilir.
- Admin, koordinatör ve komisyon rolleri moderasyon ekranlarına erişebilir.
- Dosya yükleme Laravel Storage `public` diskiyle çalışır.
- Mesajlaşma için REST endpointleri ve hafif WebSocket sunucusu vardır.

## Gereksinimler

- PHP 8.3 veya üzeri
- Composer
- Node.js ve npm
- SQLite, MySQL veya MariaDB
- Görsel optimizasyonu için PHP `gd` eklentisi önerilir

## Yerel Kurulum

```bash
cd /Users/ademyuce/Documents/GencTek_Atlas_Backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

API sunucusunu frontend ile uyumlu portta başlatın:

```bash
php artisan serve --host=127.0.0.1 --port=8001
```

Health check:

```bash
curl http://127.0.0.1:8001/api/health
```

Beklenen cevap şuna benzer:

```json
{
  "status": "ok",
  "service": "genctek-atlas-api",
  "timestamp": "2026-06-29T09:00:00.000000Z"
}
```

## Frontend ile Bağlantı

Laravel frontend varsayılan olarak şu API adresine bağlanır:

```text
http://127.0.0.1:8001/api
```

Backend `.env` içinde şu değerlerin frontend adresiyle uyumlu olduğundan emin olun:

```env
APP_URL=http://127.0.0.1:8001
FRONTEND_URL=http://localhost:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173,http://localhost:5175,http://127.0.0.1:5175
SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173,localhost:5175,127.0.0.1:5175
```

Frontend projesi `5175` portunda çalışıyorsa `CORS_ALLOWED_ORIGINS` içinde `http://127.0.0.1:5175` bulunmalıdır.

## Demo Kullanıcıları

Seed işleminden sonra geliştirme ortamında bu kullanıcılar kullanılabilir:

| Rol | E-posta | Şifre |
| --- | --- | --- |
| Admin | `admin@genctek.org` | `password` |
| Öğretmen | `teacher@genctek.org` | `password` |
| Öğrenci | `student@genctek.org` | `password` |

Canlı ortamda bu varsayılan şifreleri kullanmayın. Production veritabanında gerçek kullanıcıları güvenli şekilde oluşturun.

## Ortam Değişkenleri

Örnek dosya: `.env.example`

| Değişken | Açıklama |
| --- | --- |
| `APP_NAME` | Uygulama adı |
| `APP_ENV` | `local`, `staging` veya `production` |
| `APP_KEY` | `php artisan key:generate` ile üretilir |
| `APP_DEBUG` | Canlı ortamda `false` olmalıdır |
| `APP_URL` | Backend kök adresi |
| `FRONTEND_URL` | İzin verilen ana frontend adresi |
| `CORS_ALLOWED_ORIGINS` | API'ye istek atabilecek frontend origin listesi |
| `DB_CONNECTION` | Yerelde `sqlite`, canlıda genelde `mysql` |
| `DB_DATABASE` | SQLite için dosya yolu veya MySQL veritabanı adı |
| `FILESYSTEM_DISK` | Public upload için `public` |
| `CHAT_WEBSOCKET_HOST` | WebSocket sunucusunun dinleyeceği host |
| `CHAT_WEBSOCKET_PUBLIC_HOST` | Frontend'e bildirilecek WebSocket host |
| `CHAT_WEBSOCKET_PORT` | Varsayılan sohbet portu, `6001` |
| `CHAT_WEBSOCKET_URL` | Boş bırakılırsa host ve porttan otomatik üretilir |
| `SANCTUM_STATEFUL_DOMAINS` | Sanctum için izin verilen frontend domainleri |

Gerçek `.env` dosyasını repoya eklemeyin.

## Ana API Alanları

### Public Endpointler

| Metot | URL | Açıklama |
| --- | --- | --- |
| `GET` | `/api` | API servis özeti |
| `GET` | `/api/health` | Sağlık kontrolü |
| `POST` | `/api/auth/register` | Yeni kullanıcı kaydı |
| `POST` | `/api/auth/login` | Token ile giriş |
| `GET` | `/api/events` | Onaylı etkinlikleri listeler |
| `GET` | `/api/events/{event}` | Onaylı etkinlik detayı |
| `GET` | `/api/projects` | Onaylı projeleri listeler |
| `GET` | `/api/projects/{project}` | Onaylı proje detayı |
| `GET` | `/api/locations/districts` | İlçe listesi |
| `GET` | `/api/locations/schools` | Okul listesi |
| `POST` | `/api/event-applications` | Etkinlik başvurusu |

### Oturum Gerektiren Endpointler

İsteklerde header kullanılmalıdır:

```http
Authorization: Bearer TOKEN
Accept: application/json
```

| Metot | URL | Açıklama |
| --- | --- | --- |
| `GET` | `/api/auth/me` | Giriş yapan kullanıcı bilgisi |
| `PATCH` | `/api/auth/me` | Profil güncelleme |
| `POST` | `/api/auth/logout` | Token çıkışı |
| `POST` | `/api/events` | Yeni etkinlik gönderimi |
| `POST` | `/api/projects` | Yeni proje gönderimi |
| `POST` | `/api/uploads` | Dosya yükleme |
| `GET` | `/api/dashboard` | Role göre dashboard özeti |
| `GET` | `/api/groups` | Kullanıcının grupları |
| `POST` | `/api/groups` | Grup oluşturma |
| `POST` | `/api/groups/join` | Davet koduyla gruba katılma |
| `GET` | `/api/groups/{group}` | Grup detayı |
| `POST` | `/api/groups/{group}/conversation` | Grup sohbeti açma |
| `POST` | `/api/groups/{group}/announcements` | Grup duyurusu oluşturma |
| `POST` | `/api/groups/{group}/tasks` | Grup görevi oluşturma |
| `PATCH` | `/api/tasks/{task}` | Görev durumunu güncelleme |
| `GET` | `/api/conversations` | Konuşma listesi |
| `POST` | `/api/conversations` | Yeni konuşma |
| `GET` | `/api/conversations/{conversation}/messages` | Mesaj listesi |
| `POST` | `/api/conversations/{conversation}/messages` | Mesaj gönderme |
| `PATCH` | `/api/messages/{message}/read` | Mesajı okundu yapma |
| `GET` | `/api/notifications` | Bildirim listesi |
| `PATCH` | `/api/notifications/{notification}/read` | Bildirimi okundu yapma |

### Moderasyon Endpointleri

Bu endpointler `admin`, `coordinator` veya `commission` rolleri içindir. Silme, öne çıkarma ve rol atama gibi bazı işlemler sadece `admin` rolüne açıktır.

| Metot | URL | Açıklama |
| --- | --- | --- |
| `GET` | `/api/admin/pending` | Bekleyen kayıtlar |
| `GET` | `/api/admin/events` | Moderasyon etkinlik listesi |
| `GET` | `/api/admin/projects` | Moderasyon proje listesi |
| `GET` | `/api/admin/users` | Kullanıcı listesi |
| `PATCH` | `/api/admin/users/{target}` | Kullanıcı bilgisi güncelleme |
| `PATCH` | `/api/admin/users/{target}/approve` | Kullanıcı onaylama |
| `PATCH` | `/api/admin/users/{target}/reject` | Kullanıcı reddetme |
| `PATCH` | `/api/admin/users/{target}/representative` | Okul temsilcisi durumunu değiştirme |
| `PATCH` | `/api/admin/users/{target}/role` | Kullanıcı rolünü değiştirme |
| `DELETE` | `/api/admin/users/{target}` | Kullanıcı silme |
| `PATCH` | `/api/admin/events/{event}/approve` | Etkinlik onaylama |
| `PATCH` | `/api/admin/events/{event}/reject` | Etkinlik reddetme |
| `PATCH` | `/api/admin/events/{event}` | Etkinlik düzenleme |
| `PATCH` | `/api/admin/events/{event}/feature` | Etkinliği öne çıkarma |
| `DELETE` | `/api/admin/events/{event}` | Etkinlik silme |
| `PATCH` | `/api/admin/projects/{project}/approve` | Proje onaylama |
| `PATCH` | `/api/admin/projects/{project}/reject` | Proje reddetme |
| `PATCH` | `/api/admin/projects/{project}` | Proje düzenleme |
| `PATCH` | `/api/admin/projects/{project}/feature` | Projeyi öne çıkarma |
| `DELETE` | `/api/admin/projects/{project}` | Proje silme |
| `PATCH` | `/api/admin/applications/{application}/approve` | Başvuru onaylama |
| `PATCH` | `/api/admin/applications/{application}/reject` | Başvuru reddetme |

## API Cevap Formatı

Başarılı veri cevapları genellikle `data` alanı içinde döner:

```json
{
  "data": {
    "user": {
      "id": 1,
      "adSoyad": "GençTek Öğrenci",
      "role": "student"
    }
  }
}
```

Mesaj cevapları şu formdadır:

```json
{
  "message": "Cikis yapildi."
}
```

Validasyon hatalarında Laravel standart `errors` alanı döner. Frontend bu alanları sade Türkçe hata mesajına çevirir.

## Kimlik Doğrulama Akışı

1. Kullanıcı `/api/auth/register` ile kayıt olur.
2. Public kayıt rolleri mevcut kodda `student`, `teacher` ve `principal` olarak tanımlıdır.
3. Admin, koordinatör ve komisyon gibi yüksek yetkili roller kayıt formundan verilmemelidir.
4. Yeni normal kullanıcılar `is_approved=false` ile açılır.
5. Yetkili kullanıcı hesabı onayladıktan sonra kullanıcı `/api/auth/login` ile token alır.
6. Frontend sonraki isteklerde `Authorization: Bearer TOKEN` header'ını gönderir.

## Dosya Yükleme

Endpoint:

```text
POST /api/uploads
```

`multipart/form-data` alanları:

| Alan | Açıklama |
| --- | --- |
| `file` | Yüklenecek dosya |
| `category` | `image`, `profile`, `event`, `project`, `gallery`, `prompt`, `document`, `event_file` |

Sınırlar:

- Görseller: `jpg`, `jpeg`, `png`, `gif`, `webp`, en fazla 5 MB
- Prompt dosyaları: `md`, `txt`, en fazla 2 MB
- Dokümanlar: `pdf`, `doc`, `docx`, görsel türleri, en fazla 10 MB

Public dosyaların webden görünmesi için şu komut gerekir:

```bash
php artisan storage:link
```

## Sohbet WebSocket Sunucusu

REST mesajlaşma endpointleri her zaman kullanılabilir. Canlı sohbet için ayrı terminalde WebSocket sunucusunu başlatın:

```bash
php artisan chat:websocket --host=127.0.0.1 --port=6001
```

Frontend WebSocket adresini iki şekilde bulabilir:

- `.env` içindeki `VITE_CHAT_WEBSOCKET_URL`
- Backend endpointi: `GET /api/chat/websocket`

WebSocket aboneliği Sanctum token ile yapılır. Kullanıcı sadece katılımcısı olduğu konuşmaları dinleyebilir.

## Veritabanı

Yerel geliştirme için SQLite:

```env
DB_CONNECTION=sqlite
```

Canlı ortam için MySQL veya MariaDB örneği:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=genctek_atlas
DB_USERNAME=genctek_atlas
DB_PASSWORD=guclu_bir_sifre
```

Migration ve seed:

```bash
php artisan migrate --seed
```

Veritabanını sıfırlayıp seed verisini yeniden kurmak için sadece geliştirme ortamında kullanın:

```bash
php artisan migrate:fresh --seed
```

## Test ve Kalite Komutları

```bash
php artisan test
php artisan route:list --path=api
./vendor/bin/pint --test
```

Kod stilini otomatik düzeltmek için:

```bash
./vendor/bin/pint
```

## Klasör Yapısı

```text
app/
  Console/Commands/ChatWebSocketServer.php
  Http/Controllers/Api/
  Http/Middleware/EnsureRole.php
  Models/
database/
  migrations/
  seeders/
routes/
  api.php
tests/
  Feature/
  Unit/
storage/
  app/public/
```

Önemli dosyalar:

- `routes/api.php`: API route listesi
- `app/Http/Controllers/Api`: API controller sınıfları
- `app/Models/User.php`: Rol sabitleri ve kullanıcı API formatı
- `database/seeders/DatabaseSeeder.php`: Demo verileri
- `tests/Feature`: API davranış ve güvenlik testleri

## Güvenlik Notları

- `.env` dosyasını ve gerçek şifreleri repoya eklemeyin.
- `APP_DEBUG` canlı ortamda `false` olmalıdır.
- Public listeleme sadece onaylı etkinlik ve projeleri döndürmelidir.
- Yeni etkinlik ve projeler admin onayı beklemelidir.
- Admin dışındaki roller silme, global öne çıkarma ve rol atama işlemlerini yapmamalıdır.
- Mesaj ve grup verileri sadece katılımcılara veya yetkili personele açık olmalıdır.
- CORS listesini sadece gerçek frontend domainleriyle sınırlayın.
- Dosya yüklemede tür ve boyut sınırlarını kaldırmayın.

## Sorun Giderme

| Sorun | Kontrol |
| --- | --- |
| Frontend API'ye bağlanamıyor | Backend `8001` portunda açık mı, `VITE_API_BASE_URL` doğru mu? |
| CORS hatası | `CORS_ALLOWED_ORIGINS` içinde frontend origin var mı? |
| Login 403 dönüyor | Kullanıcı onay bekliyor olabilir. Admin panelinden onaylayın. |
| Görseller açılmıyor | `php artisan storage:link` çalıştı mı, `APP_URL` doğru mu? |
| WebSocket bağlanmıyor | `php artisan chat:websocket` çalışıyor mu, port `6001` açık mı? |
| Test verisi yok | `php artisan migrate --seed` çalıştırıldı mı? |
