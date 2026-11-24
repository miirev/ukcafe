# UML Class Diagram — menu, resep, bahan, pesanan

```mermaid
classDiagram
    class Category { +nama }
    class Menu { +kode +nama +harga_jual +aktif
        +hpp() float
        +margin() float
        +ketersediaan() string }
    class Recipe { +takaran }
    class Ingredient { +nama +satuan(g/ml/pcs) +stok +stok_minimum +harga_per_satuan +harga_diperbarui
        +menipis() bool }
    class Order { +nomor +meja +metode_bayar +status +subtotal +service +pajak +total
        +statusBerikutnya() string }
    class OrderItem { +nama_menu +harga +qty +subtotal }
    class OrderUsage { +jumlah }
    class StockIn { +tanggal +jumlah +total_biaya +pemasok }
    class User { +role +phone +username +must_change_password }
    class OrderService { +hitung(subtotal)$ +buat() +ubahStatus() +batalkan() }
    class SupplierService { +sinkron() +sinkronBerkala() }

    Category "1" --> "*" Menu
    Menu "1" *-- "1..*" Recipe
    Ingredient "1" --> "*" Recipe
    Order "1" *-- "1..*" OrderItem
    Menu "1" --> "*" OrderItem
    Order "1" *-- "*" OrderUsage
    Ingredient "1" --> "*" OrderUsage
    Ingredient "1" --> "*" StockIn
    User "1" --> "*" Order : pelanggan / kasir
    OrderService ..> Order
    OrderService ..> Ingredient : potong / kembalikan stok
    SupplierService ..> Ingredient : perbarui harga
```
