# ERD — Kedai Kopi Senja (database `ukcafe`)

```mermaid
erDiagram
    users ||--o{ orders : "pelanggan (user_id)"
    users ||--o{ orders : "kasir (dibuat_oleh)"
    users ||--o{ stock_ins : "mencatat"
    categories ||--o{ menus : "mengelompokkan"
    menus ||--o{ recipes : "terdiri dari"
    ingredients ||--o{ recipes : "dipakai di"
    orders ||--|{ order_items : "berisi"
    menus ||--o{ order_items : "dipesan"
    orders ||--o{ order_usages : "memotong stok"
    ingredients ||--o{ order_usages : "terpakai"
    ingredients ||--o{ stock_ins : "stok masuk"

    users { bigint id PK
        string name
        string username UK "staf"
        string phone UK "pelanggan"
        string password
        enum role "kasir|manajer|pelanggan"
        bool must_change_password
        string api_token UK "sha256" }
    categories { bigint id PK
        string kode
        string nama UK }
    ingredients { bigint id PK
        string kode UK
        string nama
        string nama_key UK "lower+trim"
        enum satuan "g|ml|pcs"
        decimal stok "CHECK >= 0"
        decimal stok_minimum "default 0"
        decimal harga_per_satuan
        date harga_diperbarui }
    menus { bigint id PK
        string kode UK
        string nama
        bigint category_id FK
        int harga_jual
        bool aktif }
    recipes { bigint id PK
        bigint menu_id FK
        bigint ingredient_id FK
        decimal takaran "CHECK > 0"
        string UK "menu_id+ingredient_id" }
    orders { bigint id PK
        string nomor UK
        bigint user_id FK
        bigint dibuat_oleh FK
        tinyint meja "CHECK 1..10"
        enum metode_bayar "Tunai|QRIS"
        enum status "Baru|Diproses|Selesai|Dibatalkan"
        bigint subtotal
        bigint service
        bigint pajak
        bigint total }
    order_items { bigint id PK
        bigint order_id FK
        bigint menu_id FK
        string nama_menu "snapshot"
        int harga "snapshot harga jual"
        int qty
        bigint subtotal }
    order_usages { bigint id PK
        bigint order_id FK
        bigint ingredient_id FK
        decimal jumlah "untuk pengembalian stok" }
    stock_ins { bigint id PK
        bigint ingredient_id FK
        date tanggal
        decimal jumlah
        bigint total_biaya
        string pemasok
        bigint user_id FK }
    settings { string key PK
        text value }
```

Catatan desain: harga jual, nama menu, service, pajak, dan total **dibekukan** di `order_items`/`orders`
saat pesanan dibuat, sehingga struk lama dan laporan tidak berubah saat harga menu diubah.
`order_usages` menyimpan bahan yang benar-benar dipotong, supaya pembatalan mengembalikan jumlah yang tepat
walau resep sudah diubah sesudahnya.
