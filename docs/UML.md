# Diagram UML

Semua diagram ditulis dengan Mermaid sehingga tampil langsung di GitHub dan mudah diperbarui bersama kode.

## 1. Use case diagram

```mermaid
flowchart LR
    P([Pelapor])
    T([Teknisi])
    A([Admin IT])
    S([Penjadwal sistem])

    subgraph Sistem["Helpdesk IT"]
        UC1(Login dan ganti password)
        UC2(Membuat tiket + lampiran)
        UC3(Melihat status dan riwayat tiket)
        UC4(Membalas tiket)
        UC5(Membatalkan tiket Baru)
        UC6(Menutup tiket dan memberi nilai)
        UC7(Membuka ulang tiket)
        UC8(Mencari basis pengetahuan)
        UC9(Mengubah status tiket)
        UC10(Menulis catatan internal)
        UC11(Menugaskan ulang dan mengubah prioritas)
        UC12(Mengelola artikel)
        UC13(Melihat dashboard)
        UC14(Melihat laporan dan ekspor CSV)
        UC15(Mengelola pengguna, kategori, SLA)
        UC16(Menutup otomatis tiket Selesai)
        UC17(Menerima notifikasi)
    end

    P --- UC1 & UC2 & UC3 & UC4 & UC5 & UC6 & UC7 & UC8 & UC13 & UC17
    T --- UC1 & UC3 & UC4 & UC9 & UC10 & UC11 & UC12 & UC8 & UC13 & UC17
    A --- UC14 & UC15
    A -. mewarisi semua hak .-> T
    S --- UC16
```

Admin IT memiliki semua hak Teknisi ditambah laporan dan administrasi.

## 2. Class diagram (domain)

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +Role role
        +string department
        +bool is_active
        +isStaff() bool
        +isAdmin() bool
        +scopeAssignable()
    }
    class Ticket {
        +int id
        +string code
        +string title
        +TicketStatus status
        +TicketPriority priority
        +datetime first_response_due_at
        +datetime resolution_due_at
        +datetime first_responded_at
        +datetime sla_paused_at
        +int sla_paused_minutes
        +int satisfaction_rating
        +scopeVisibleTo(User)
        +scopeActive()
        +scopeSearch(string)
        +log(type, actor, properties)
    }
    class TicketComment {
        +string body
        +bool is_internal
    }
    class TicketAttachment {
        +string original_name
        +string path
        +string mime_type
        +int size
    }
    class TicketActivity {
        +string type
        +array properties
    }
    class Category {
        +string name
        +bool is_active
    }
    class SlaPolicy {
        +TicketPriority priority
        +int response_minutes
        +int resolution_minutes
        +for(priority)$ SlaPolicy
    }
    class Article {
        +string title
        +string slug
        +string body
        +bool is_published
        +scopePublished()
        +scopeSearch(string)
    }
    class TicketStatus {
        <<enumeration>>
        open
        in_progress
        waiting_user
        resolved
        closed
        cancelled
        +canTransitionTo(TicketStatus) bool
        +isActive() bool
    }
    class TicketService {
        +create(User, data, files) Ticket
        +assign(Ticket, User, actor)
        +changeStatus(Ticket, TicketStatus, actor)
        +changePriority(Ticket, TicketPriority, actor)
        +addComment(Ticket, actor, body, internal, files)
        +rate(Ticket, rating, comment, actor)
        +autoCloseResolved(days) int
    }
    class SlaService {
        +dueDates(priority, createdAt, pausedMinutes) array
        +recalculate(Ticket)
        +pause(Ticket, at)
        +resume(Ticket, at)
        +state(Ticket) array
    }
    class AssignmentService {
        +pickAgent(Category) User?
    }
    class BusinessHours {
        +addMinutes(from, minutes) CarbonImmutable
        +minutesBetween(from, to) int
        +nextWorkingMoment(at) CarbonImmutable
    }
    class TicketPolicy {
        +view(User, Ticket) bool
        +comment(User, Ticket) bool
        +manage(User, Ticket) bool
        +changeStatus(User, Ticket, TicketStatus) bool
        +rate(User, Ticket) bool
    }

    User "1" --> "*" Ticket : requester
    User "1" --> "*" Ticket : assignee
    Category "1" --> "*" Ticket
    Category "0..1" --> "1" User : default agent
    Ticket "1" *-- "*" TicketComment
    Ticket "1" *-- "*" TicketAttachment
    Ticket "1" *-- "*" TicketActivity
    TicketComment "1" o-- "*" TicketAttachment
    Ticket ..> TicketStatus
    Article "*" --> "0..1" Category
    TicketService ..> SlaService
    TicketService ..> AssignmentService
    SlaService ..> BusinessHours
    SlaService ..> SlaPolicy
    TicketPolicy ..> Ticket
```

## 3. Sequence diagram: membuat tiket

```mermaid
sequenceDiagram
    autonumber
    actor P as Pelapor
    participant UI as Tickets/Create.vue
    participant TC as TicketController
    participant TS as TicketService
    participant SLA as SlaService
    participant AS as AssignmentService
    participant DB as MySQL
    participant FS as Disk privat

    P->>UI: ketik judul
    UI->>TC: GET /tickets/create?q=judul (partial: suggestions)
    TC-->>UI: maks. 5 artikel terkait
    P->>UI: isi form + lampiran, klik Kirim
    UI->>TC: POST /tickets (multipart)
    TC->>TC: StoreTicketRequest (validasi, tipe & ukuran file)
    TC->>TS: create(user, data, files)
    TS->>SLA: dueDates(priority, createdAt)
    SLA-->>TS: tenggat respons & penyelesaian (jam kerja)
    TS->>AS: pickAgent(category)
    AS-->>TS: teknisi terpilih
    TS->>DB: BEGIN, insert ticket, set code TKT-YYYY-NNNNN
    TS->>FS: simpan lampiran
    TS->>DB: insert attachments, activities (created, assigned), COMMIT
    TS->>DB: notifikasi ke teknisi
    TS-->>TC: Ticket
    TC-->>UI: redirect /tickets/{id} + flash "Tiket TKT-... berhasil dibuat"
```

## 4. State machine diagram: status tiket

```mermaid
stateDiagram-v2
    direction LR
    [*] --> Baru
    Baru --> Dikerjakan: balasan publik pertama staf / staf mulai
    Baru --> MenungguPelapor: staf minta info
    Baru --> Selesai
    Baru --> Dibatalkan: pelapor membatalkan
    Dikerjakan --> MenungguPelapor: SLA dijeda
    MenungguPelapor --> Dikerjakan: pelapor membalas / staf lanjut (SLA lanjut)
    Dikerjakan --> Selesai
    MenungguPelapor --> Selesai
    Selesai --> Ditutup: pelapor konfirmasi + nilai, atau otomatis 3 hari
    Selesai --> Dikerjakan: dibuka ulang
    Ditutup --> [*]
    Dibatalkan --> [*]
```

## 5. Activity diagram: penanganan tiket oleh teknisi

```mermaid
flowchart TD
    A([Notifikasi tiket baru]) --> B[Buka tiket, baca deskripsi & lampiran]
    B --> C{Informasi cukup?}
    C -- Tidak --> D[Balas meminta info<br/>status: Menunggu Pelapor]
    D --> E[SLA penyelesaian dijeda]
    E --> F{Pelapor membalas?}
    F -- Ya --> G[Status kembali Dikerjakan<br/>tenggat digeser]
    F -- Tidak dalam waktu wajar --> H[Teknisi menindaklanjuti / menutup]
    G --> C
    C -- Ya --> I[Kerjakan perbaikan]
    I --> J{Perlu koordinasi tim?}
    J -- Ya --> K[Tulis catatan internal / tugaskan ulang]
    K --> I
    J -- Tidak --> L[Balas solusi, tandai Selesai]
    L --> M{Pelapor konfirmasi?}
    M -- Masalah selesai --> N[Pelapor menutup + memberi nilai]
    M -- Belum selesai --> O[Pelapor membuka ulang]
    O --> I
    M -- Tidak ada respons 3 hari --> P[Penjadwal menutup otomatis]
    N --> Q([Ditutup])
    P --> Q
```

## 6. Deployment diagram

```mermaid
flowchart LR
    subgraph Client["Perangkat pengguna"]
        BR[Browser modern]
    end
    subgraph Host["Server / VM dengan Docker"]
        subgraph APP["Kontainer app (image helpdesk-it)"]
            NG[Nginx :8080]
            FPM[PHP-FPM 8.3<br/>Laravel 13]
            SCH[schedule:work]
        end
        subgraph DBC["Kontainer mysql:8.0"]
            MY[(MySQL :3306)]
        end
        V1[(volume storage)]
        V2[(volume mysql)]
    end
    subgraph GH["GitHub"]
        CI[Actions: CI]
        PG[Pages: mode demo statis]
    end
    BR -- HTTPS via reverse proxy --> NG
    NG --> FPM --> MY
    SCH --> FPM
    FPM --- V1
    MY --- V2
    BR -. demo .-> PG
```
